<?php

declare(strict_types=1);

namespace Drupal\meck_service_categories\Plugin\Field\FieldWidget;

use Drupal\Component\Utility\Html;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_service_categories\FacilityFields;

/**
 * Parent location: Yes / No, then the type, then the page (1.3.0).
 *
 * Mike, Dec. 14, 2026: "Is this facility part of a parent location?"
 * No (default) or Yes; for Yes, what type of property (Facility, Park,
 * Historic Property: the ones this site has pages of), then a list of that
 * type's pages on this site. Stores one node reference.
 */
#[FieldWidget(
  id: 'meck_parent_location',
  label: new TranslatableMarkup('Parent location (Yes / No, type, page)'),
  field_types: ['entity_reference'],
  multiple_values: FALSE,
)]
class ParentLocationWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public static function isApplicable(FieldDefinitionInterface $field_definition): bool {
    return $field_definition->getFieldStorageDefinition()->getSetting('target_type') === 'node'
      && $field_definition->getFieldStorageDefinition()->getCardinality() === 1;
  }

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $current = $items[$delta]->entity ?? NULL;
    $self = $items->getEntity();
    $options = FacilityFields::parentOptions($self->id() ? (int) $self->id() : NULL);
    $type = $current ? $current->bundle() : '';
    // A saved parent of a type no longer offered (or a page left out) stays.
    if ($current && !isset($options[$type])) {
      $options[$type] = ['label' => $current->bundle(), 'pages' => []];
    }
    if ($current) {
      $options[$type]['pages'][(int) $current->id()] ??= (string) $current->label();
    }
    $id = Html::getUniqueId('meck-parent-location');
    $name = $this->fieldDefinition->getName();
    $base = $name . '[' . $delta . ']';
    $element += [
      '#type' => 'fieldset',
      '#title' => $this->fieldDefinition->getLabel(),
      '#attributes' => ['id' => $id],
    ];
    $element['has_parent'] = [
      '#type' => 'radios',
      '#title' => $this->t('Is this facility part of a parent location?'),
      '#options' => ['no' => $this->t('No'), 'yes' => $this->t('Yes')],
      '#default_value' => $current ? 'yes' : 'no',
      '#description' => $this->t('For example, a dog park inside a larger park. The parent page can then list its facilities with a Meck Facility Listing (Filters > Parent location).'),
    ];
    if (!$options) {
      $element['has_parent']['#disabled'] = TRUE;
      $element['has_parent']['#description'] = $this->t('This site has no Facility, Park or Historic Property pages to choose from yet.');
      return $element;
    }
    $yes = [':input[name="' . $base . '[has_parent]"]' => ['value' => 'yes']];
    $element['type'] = [
      '#type' => 'radios',
      '#title' => $this->t('What type of property?'),
      '#options' => array_map(static fn(array $o) => $o['label'], $options),
      '#default_value' => $type !== '' ? $type : NULL,
      '#states' => ['visible' => $yes, 'required' => $yes],
    ];
    foreach ($options as $bundle => $option) {
      natcasesort($option['pages']);
      $element['page_' . $bundle] = [
        '#type' => 'select',
        '#title' => $this->t('Which @type?', ['@type' => mb_strtolower((string) $option['label'])]),
        '#options' => $option['pages'],
        '#empty_option' => $this->t('- Choose -'),
        '#default_value' => $type === $bundle ? (int) $current->id() : NULL,
        '#states' => [
          'visible' => $yes + [':input[name="' . $base . '[type]"]' => ['value' => $bundle]],
          'required' => $yes + [':input[name="' . $base . '[type]"]' => ['value' => $bundle]],
        ],
      ];
    }
    $element['#element_validate'][] = [static::class, 'validateParent'];
    return $element;
  }

  /**
   * Yes needs a type and a page.
   */
  public static function validateParent(array $element, FormStateInterface $form_state): void {
    $values = (array) $form_state->getValue($element['#parents']);
    if (($values['has_parent'] ?? 'no') !== 'yes') {
      return;
    }
    $type = (string) ($values['type'] ?? '');
    if ($type === '') {
      $form_state->setError($element['type'], t('Choose the type of the parent location, or answer No.'));
      return;
    }
    if (empty($values['page_' . $type])) {
      $form_state->setError($element['page_' . $type] ?? $element, t('Choose the parent location, or answer No.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    $out = [];
    foreach ($values as $value) {
      if (($value['has_parent'] ?? 'no') !== 'yes') {
        continue;
      }
      $type = (string) ($value['type'] ?? '');
      $id = (int) ($value['page_' . $type] ?? 0);
      if ($id > 0) {
        $out[] = ['target_id' => $id];
      }
    }
    return $out;
  }

}
