<?php

declare(strict_types=1);

namespace Drupal\telephone\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\telephone\Service\TelephoneValidatorInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use libphonenumber\PhoneNumberFormat;

/**
 * Form for default validation settings.
 */
class SettingsForm extends ConfigFormBase {

  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typedConfigManager,
    protected TelephoneValidatorInterface $validator,
    protected ElementInfoManagerInterface $elementInfoManager,
  ) {
    parent::__construct($config_factory, $typedConfigManager);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('telephone.validator'),
      $container->get('plugin.manager.element_info'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'telephone_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [
      'telephone.settings',
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {

    // Retrieve configuration object.
    $config = $this->config('telephone.settings');

    // Define valid telephone format.
    $form['format'] = [
      '#type' => 'select',
      '#title' => $this->t('Format'),
      '#default_value' => $config->get('format') ?? PhoneNumberFormat::E164->value,
      '#options' => [
        PhoneNumberFormat::E164->value => $this->t('E164'),
        PhoneNumberFormat::NATIONAL->value => $this->t('National'),
      ],
      '#ajax' => [
        'callback' => '::getCountry',
        'wrapper' => 'telephone-country',
        'method' => 'replace',
      ],
    ];

    // Define available countries (or country if a format = NATIONAL).
    $val = $form_state->getValue('format') ?? $form['format']['#default_value'];
    $form['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Valid countries'),
      '#description' => $this->t('If no country selected all countries are valid.'),
      '#default_value' => $config->get('country') ?: [],
      '#multiple' => (int) $val !== PhoneNumberFormat::NATIONAL->value,
      '#options' => $this->validator->getCountryList(),
      '#prefix' => '<div id="telephone-country">',
      '#suffix' => '</div>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * Ajax callback.
   */
  public function getCountry(array &$form, FormStateInterface $form_state) {
    return $form['country'];
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $country = $form_state->getValue('country');
    // Save new config.
    $this->config('telephone.settings')
      ->set('format', $form_state->getValue('format'))
      ->set('country', is_array($country) ? $country : [$country])
      ->save();
    // Clear element info cache.
    $this->elementInfoManager->clearCachedDefinitions();

    parent::submitForm($form, $form_state);
  }

}
