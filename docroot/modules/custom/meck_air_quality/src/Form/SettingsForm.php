<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\State\StateInterface;
use Drupal\meck_air_quality\KeyProvider;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * ZIP code (config) and write-only API key override (State, not exported).
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * Key resolver (reports the source, never the value).
   *
   * @var \Drupal\meck_air_quality\KeyProvider
   */
  protected KeyProvider $keys;

  /**
   * Site state (holds the optional admin-entered key).
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected StateInterface $state;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $form = parent::create($container);
    $form->keys = $container->get('meck_air_quality.key_provider');
    $form->state = $container->get('state');
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'meck_air_quality_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['meck_air_quality.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $source = $this->keys->source();
    $form['zip'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Forecast ZIP code'),
      '#default_value' => $this->config('meck_air_quality.settings')->get('zip'),
      '#size' => 6,
      '#maxlength' => 5,
      '#required' => TRUE,
    ];
    $form['key_status'] = [
      '#type' => 'item',
      '#title' => $this->t('AirNow API key'),
      '#markup' => $source ? $this->t('A key is configured (source: @s). The value is never displayed.', ['@s' => $source]) : $this->t('No key configured. The forecast cards will say "Forecast unavailable".'),
    ];
    $form['api_key'] = [
      '#type' => 'password',
      '#title' => $this->t('Set or replace the key stored in site state'),
      '#description' => $this->t('Preferred: the @s setting in settings.php or the @e environment variable, which take priority. Leave blank to keep the current value.', [
        '@s' => KeyProvider::SETTING,
        '@e' => KeyProvider::ENV,
      ]),
      '#attributes' => ['autocomplete' => 'off'],
    ];
    $form['clear_key'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Remove the key stored in site state'),
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if (!preg_match('/^\d{5}$/', (string) $form_state->getValue('zip'))) {
      $form_state->setErrorByName('zip', $this->t('Enter a five-digit ZIP code.'));
    }
    $key = trim((string) $form_state->getValue('api_key'));
    if ($key !== '' && !preg_match('/^[A-Za-z0-9-]{8,64}$/', $key)) {
      $form_state->setErrorByName('api_key', $this->t('That does not look like an AirNow API key.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('meck_air_quality.settings')->set('zip', $form_state->getValue('zip'))->save();
    $state = $this->state;
    if ($form_state->getValue('clear_key')) {
      $state->delete(KeyProvider::STATE);
    }
    elseif (($key = trim((string) $form_state->getValue('api_key'))) !== '') {
      $state->set(KeyProvider::STATE, $key);
    }
    Cache::invalidateTags(['rendered']);
    parent::submitForm($form, $form_state);
  }

}
