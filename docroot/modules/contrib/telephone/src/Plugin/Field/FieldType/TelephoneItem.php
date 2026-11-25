<?php

namespace Drupal\telephone\Plugin\Field\FieldType;

use Drupal\Core\Field\Attribute\FieldType;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemBase;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\TypedData\DataDefinition;
use Drupal\Core\TypedData\Exception\MissingDataException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Plugin implementation of the 'telephone' field type.
 */
#[FieldType(
  id: "telephone",
  label: new TranslatableMarkup("Telephone number"),
  description: new TranslatableMarkup("A telephone number, optionally displayed as a telephone link"),
  default_widget: "telephone_default",
  default_formatter: "basic_string"
)]
class TelephoneItem extends FieldItemBase {

  /**
   * The maximum length for a telephone value.
   */
  const MAX_LENGTH = 256;

  /**
   * {@inheritdoc}
   */
  public static function defaultFieldSettings(): array {
    return [
      'default_country' => '',
      'validate_phone_number' => TRUE,
      'format' => PhoneNumberFormat::E164->value,
      'country' => [],
    ] + parent::defaultFieldSettings();
  }

  /**
   * {@inheritdoc}
   */
  public static function schema(FieldStorageDefinitionInterface $field_definition): array {
    return [
      'columns' => [
        'value' => [
          'type' => 'varchar',
          'length' => self::MAX_LENGTH,
        ],
        'e164' => [
          'type' => 'varchar',
          'length' => 20,
          'not null' => FALSE,
        ],
      ],
      'indexes' => [
        'e164' => ['e164'],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public static function propertyDefinitions(FieldStorageDefinitionInterface $field_definition): array {
    $properties['value'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Telephone number'))
      ->setRequired(TRUE);

    $properties['e164'] = DataDefinition::create('string')
      ->setLabel(new TranslatableMarkup('E.164 value'))
      ->setDescription(new TranslatableMarkup('The phone number in E.164 format.'));

    return $properties;
  }

  /**
   * {@inheritdoc}
   */
  public function fieldSettingsForm(array $form, FormStateInterface $form_state): array {
    $element = [];

    $element['default_country'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default country code'),
      '#description' => $this->t('ISO 3166-1 alpha-2 country code (e.g. US, GB, DE) used to parse phone numbers entered without an international prefix.'),
      '#default_value' => $this->getSetting('default_country'),
      '#size' => 5,
      '#maxlength' => 2,
    ];

    $element['validate_phone_number'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Validate phone number'),
      '#description' => $this->t('Reject input that cannot be parsed and represented in E.164 format.'),
      '#default_value' => $this->getSetting('validate_phone_number'),
    ];

    // Format and country allowlist — evaluated by the Telephone constraint.
    $validator = \Drupal::service('telephone.validator');
    // Read the pending value so the country widget swaps synchronously with
    // the format select via the AJAX callback below.
    $selected_format = $form_state->getValue([
      'settings',
      'format',
    ]) ?? $this->getSetting('format');
    $element['format'] = [
      '#type' => 'select',
      '#title' => $this->t('Format'),
      '#description' => $this->t('Validation format. It is recommended to use E164 validation format. Validator will automatically discover country of origin. If you want to limit field instance to only one country you can change it National format and choose country in field below.'),
      '#default_value' => $selected_format,
      '#options' => [
        PhoneNumberFormat::E164->value => $this->t('E164'),
        PhoneNumberFormat::NATIONAL->value => $this->t('National'),
      ],
      '#ajax' => [
        'callback' => [static::class, 'ajaxCountryWrapper'],
        'wrapper' => 'telephone-country-wrapper',
      ],
    ];
    $element['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Country'),
      '#description' => $this->t('If no country selected all countries are valid.'),
      '#default_value' => $this->getSetting('country'),
      // NATIONAL is single-country by definition; E164 supports an allowlist.
      '#multiple' => $selected_format !== PhoneNumberFormat::NATIONAL->value,
      '#options' => $validator->getCountryList(),
      '#prefix' => '<div id="telephone-country-wrapper">',
      '#suffix' => '</div>',
    ];

    return $element;
  }

  /**
   * AJAX callback: re-renders the country select when the format changes.
   */
  public static function ajaxCountryWrapper(&$form, FormStateInterface $form_state) {
    return $form['settings']['country'];
  }

  /**
   * {@inheritdoc}
   */
  public function isEmpty(): bool {
    $value = $this->get('value')->getValue();
    return $value === NULL || $value === '';
  }

  /**
   * {@inheritdoc}
   */
  public function getConstraints(): array {
    $constraint_manager = \Drupal::typedDataManager()->getValidationConstraintManager();
    $constraints = parent::getConstraints();

    $constraints[] = $constraint_manager->create('ComplexData', [
      'properties' => [
        'value' => [
          'Length' => [
            'max' => self::MAX_LENGTH,
            'maxMessage' => $this->t('%name: the telephone number may not be longer than @max characters.', [
              '%name' => $this->getFieldDefinition()
                ->getLabel(),
              '@max' => self::MAX_LENGTH,
            ]),
          ],
        ],
      ],
    ]);

    if ($this->getSetting('validate_phone_number')) {
      $constraints[] = $constraint_manager->create('TelephoneE164', []);
    }

    // Layer on the format/country allowlist check when the field has been
    // configured for NATIONAL parsing or restricts to specific countries.
    // Skipped when it would duplicate the E164 constraint above (E164 with
    // no allowlist is what TelephoneE164 already guarantees).
    $format = (int) $this->getSetting('format');
    $country = (array) $this->getSetting('country');
    if ($format === PhoneNumberFormat::NATIONAL->value || $country !== []) {
      $constraints[] = $constraint_manager->create('Telephone', [
        'format' => $format,
        'country' => $country,
      ]);
    }

    return $constraints;
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(): void {
    parent::preSave();
    try {
      $value = $this->get('value')->getValue();
      if ($value === NULL || $value === '') {
        $this->set('e164', NULL);
        return;
      }

      $phone_util = PhoneNumberUtil::getInstance();
      $default_country = $this->getSetting('default_country') ?: NULL;
      $number = $phone_util->parse($value, $default_country);
      $this->set('e164', $phone_util->format($number, PhoneNumberFormat::E164));
    }
    catch (NumberParseException | MissingDataException) {
      // Leave e164 empty for un-parseable input; the validation constraint
      // surfaces the error to the user when validation is enabled.
      $this->set('e164', NULL);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function generateSampleValue(FieldDefinitionInterface $field_definition): array {
    // Use a valid E.164-formatted number, so the value passes validation when
    // it is enabled on the field.
    $values['value'] = '+1202555' . str_pad((string) rand(0, 9999), 4, '0', STR_PAD_LEFT);
    return $values;
  }

}
