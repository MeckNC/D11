<?php

declare(strict_types=1);

namespace Drupal\lb_plus\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Adds LB+ settings to the Plus Suite settings form.
 */
class SettingsFormAlter {

  use StringTranslationTrait;

  /**
   * Constructs a SettingsFormAlter object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_form_navigation_plus_settings_alter().
   */
  #[Hook('form_navigation_plus_settings_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state): void {
    $lb_config = $this->configFactory->get('lb_plus.settings');

    $form['lb_plus'] = [
      '#type' => 'details',
      '#title' => $this->t('Layout Builder +'),
      '#open' => TRUE,
    ];
    $form['lb_plus']['contextual_links'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show Block Contextual links'),
      '#default_value' => $lb_config->get('contextual_links'),
    ];

    $form['#submit'][] = [$this, 'submitForm'];
  }

  /**
   * Submit handler for LB+ settings.
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->configFactory->getEditable('lb_plus.settings')
      ->set('contextual_links', $form_state->getValue('contextual_links'))
      ->save();
  }

}
