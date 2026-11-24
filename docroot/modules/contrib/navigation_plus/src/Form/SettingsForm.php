<?php

namespace Drupal\navigation_plus\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure Plus Suite settings for this site.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('config.factory'),
      $container->get('config.typed'),
    );
  }

  /**
   * Constructs a SettingsForm.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typedConfigManager
   *   The typed config manager.
   */
  public function __construct(
    ConfigFactoryInterface $configFactory,
    TypedConfigManagerInterface $typedConfigManager,
  ) {
    parent::__construct($configFactory, $typedConfigManager);
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'navigation_plus_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['navigation_plus.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $colors = $this->config('navigation_plus.settings')->get('colors');

    $form['navigation_plus'] = [
      '#type' => 'details',
      '#title' => $this->t('Navigation +'),
      '#open' => TRUE,
    ];
    $form['navigation_plus']['colors'] = [
      '#tree' => TRUE,
    ];
    $form['navigation_plus']['colors']['main'] = [
      '#type' => 'color',
      '#title' => $this->t('Main color'),
      '#default_value' => $colors['main'] ?? '#4b9ae4',
      '#description' => $this->t('This is used for main items like toolbars, sidebars, top bars, etc.'),
      '#attributes' => [
        'css-rule' => '--navigation-plus-main-color',
      ],
    ];
    $form['navigation_plus']['colors']['secondary'] = [
      '#type' => 'color',
      '#title' => $this->t('Secondary color'),
      '#default_value' => $colors['secondary'] ?? '#4b9ae4',
      '#description' => $this->t('This is used for tool indicators.'),
      '#attributes' => [
        'css-rule' => '--navigation-plus-secondary-color',
      ],
    ];
    $form['navigation_plus']['colors']['highlight'] = [
      '#type' => 'color',
      '#title' => $this->t('Highlight color'),
      '#default_value' => $colors['highlight'] ?? '#4b9ae4',
      '#description' => $this->t('This is used for calling attention to something.'),
      '#attributes' => [
        'css-rule' => '--navigation-plus-highlight-color',
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('navigation_plus.settings')
      ->set('colors', $form_state->getValue('colors'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
