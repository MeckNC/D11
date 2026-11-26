<?php

declare(strict_types=1);

namespace Drupal\trash_lookup\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\trash_lookup\TrashLookupClient;

/**
 * Settings for the pickup day data service.
 */
final class TrashLookupSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'trash_lookup_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['trash_lookup.settings'];
  }

  /**
   * Path field labels.
   */
  protected function pathLabels(): array {
    return [
      'found' => $this->t('Found flag (optional)'),
      'matched_address' => $this->t('Matched address'),
      'trash_day' => $this->t('Trash day'),
      'trash_note' => $this->t('Trash note'),
      'recycling_day' => $this->t('Recycling day'),
      'recycling_note' => $this->t('Recycling note'),
      'yard_day' => $this->t('Yard waste day'),
      'yard_note' => $this->t('Yard waste note'),
      'holiday_day' => $this->t('Next holiday change'),
      'holiday_note' => $this->t('Holiday change note'),
      'notice' => $this->t('Service notice'),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('trash_lookup.settings');
    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The lookup block asks this service for pickup days. Until a real county data service is connected, keep <strong>demo mode</strong>: every lookup then shows fictional EXAMPLE data with an "Example data" label.') . '</p>',
    ];
    $form['mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('Mode'),
      '#options' => [
        'demo' => $this->t('Demo: show EXAMPLE data (no outside calls)'),
        'live' => $this->t('Live: call the service below'),
      ],
      '#default_value' => $config->get('mode') ?: 'demo',
    ];
    $form['endpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Lookup URL'),
      '#maxlength' => 2048,
      '#default_value' => $config->get('endpoint'),
      '#description' => $this->t('Must return JSON. Put {address} where the street address goes, for example https://data.example.gov/pickup?address={address}. Use https (http only for localhost testing). Redirects are not followed.'),
    ];
    $form['timeout'] = [
      '#type' => 'number',
      '#title' => $this->t('Timeout (seconds)'),
      '#min' => 1,
      '#max' => 30,
      '#default_value' => $config->get('timeout') ?: 5,
    ];
    $form['cache_ttl'] = [
      '#type' => 'number',
      '#title' => $this->t('Remember each answer for (seconds)'),
      '#min' => 60,
      '#max' => 604800,
      '#default_value' => $config->get('cache_ttl') ?: 3600,
    ];
    $form['flood_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('New lookups allowed per visitor per hour'),
      '#min' => 1,
      '#max' => 1000,
      '#default_value' => $config->get('flood_limit') ?: 30,
      '#description' => $this->t('Protects the data service. Remembered answers do not count.'),
    ];
    $has_key = TrashLookupClient::apiKey() !== '';
    $form['key'] = [
      '#type' => 'details',
      '#title' => $this->t('API key'),
      '#open' => $has_key,
    ];
    // 1.1.0: the key is entered on Keys and settings.
    $form['key']['status'] = [
      '#markup' => '<p>' . $this->t('@status Enter or change it on <a href=":url">Configuration > Meck Components > Keys and settings</a> (Trash lookup tab). <code>$settings[\'trash_lookup_api_key\']</code> in settings.php takes priority. The key is never shown here.', [
        '@status' => $has_key ? $this->t('An API key is set.') : $this->t('No API key is set.'),
        ':url' => Url::fromRoute('meck_keys.settings')->toString(),
      ]) . '</p>',
    ];
    $form['key']['api_key_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Header or query parameter name'),
      '#maxlength' => 64,
      '#default_value' => $config->get('api_key_name'),
      '#description' => $this->t('For example X-Api-Key. Letters, numbers, dashes and underscores.'),
    ];
    $form['key']['api_key_in'] = [
      '#type' => 'radios',
      '#title' => $this->t('Send the key in'),
      '#options' => ['header' => $this->t('A request header'), 'query' => $this->t('The query string')],
      '#default_value' => $config->get('api_key_in') ?: 'header',
    ];
    $form['paths'] = [
      '#type' => 'details',
      '#title' => $this->t('Where each value is in the JSON'),
      '#open' => TRUE,
      '#tree' => TRUE,
      '#description' => $this->t('Dot paths into the response, for example <code>result.trash.day</code> or <code>features.0.attributes.DAY</code>. Leave a path empty when the service does not have that value. When a found flag path is set and its value is false, 0 or empty, the address counts as not found. Without day values the address also counts as not found.'),
    ];
    $paths = $config->get('paths') ?? [];
    foreach ($this->pathLabels() as $key => $label) {
      $form['paths'][$key] = [
        '#type' => 'textfield',
        '#title' => $label,
        '#maxlength' => 255,
        '#size' => 40,
        '#default_value' => $paths[$key] ?? '',
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $endpoint = trim((string) $form_state->getValue('endpoint'));
    if ($endpoint !== '' && !TrashLookupClient::endpointAllowed($endpoint)) {
      $form_state->setErrorByName('endpoint', $this->t('The lookup URL must be a full https:// URL (http only for localhost) that contains {address}.'));
    }
    if ($form_state->getValue('mode') === 'live' && $endpoint === '') {
      $form_state->setErrorByName('endpoint', $this->t('Live mode needs a lookup URL.'));
    }
    $name = trim((string) $form_state->getValue('api_key_name'));
    if ($name !== '' && !preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $name)) {
      $form_state->setErrorByName('api_key_name', $this->t('Use only letters, numbers, dashes and underscores.'));
    }
    foreach ((array) $form_state->getValue('paths') as $key => $path) {
      if (trim((string) $path) !== '' && !preg_match('/^[A-Za-z0-9_\-]+(\.[A-Za-z0-9_\-]+)*$/', trim((string) $path))) {
        $form_state->setErrorByName("paths][$key", $this->t('Use a dot path such as result.trash.day.'));
      }
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $paths = [];
    foreach (array_keys($this->pathLabels()) as $key) {
      $paths[$key] = trim((string) $form_state->getValue(['paths', $key]));
    }
    $this->config('trash_lookup.settings')
      ->set('mode', $form_state->getValue('mode') === 'live' ? 'live' : 'demo')
      ->set('endpoint', trim((string) $form_state->getValue('endpoint')))
      ->set('timeout', (int) $form_state->getValue('timeout'))
      ->set('cache_ttl', (int) $form_state->getValue('cache_ttl'))
      ->set('flood_limit', (int) $form_state->getValue('flood_limit'))
      ->set('api_key_name', trim((string) $form_state->getValue('api_key_name')))
      ->set('api_key_in', $form_state->getValue('api_key_in') === 'query' ? 'query' : 'header')
      ->set('paths', $paths)
      ->save();
    parent::submitForm($form, $form_state);
  }

}
