<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\responsive_google_map\MapData;

/**
 * Site-wide settings: optional Maps Embed API key and click-to-load default.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'responsive_google_map_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [MapData::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $editable = $this->config(MapData::CONFIG);
    $active = $this->configFactory->get(MapData::CONFIG);
    $overridden = $active->hasOverrides('api_key');

    $form['api_key'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Google Maps Embed API key (optional)'),
      '#description' => $overridden
        ? $this->t('The key is set in settings.php and overrides this field. The value here is not used.')
        : $this->t('Without a key, addresses and links use Google’s keyless embed. With a key, they use the Maps Embed API (place mode). Embed code always uses Google’s embed code and needs no key. Recommended: set the key in settings.php instead of here, so it is not exported with configuration: <code>@code</code>. Restrict the key to the Maps Embed API and your site’s domains in Google Cloud.', [
          '@code' => "\$config['responsive_google_map.settings']['api_key'] = 'YOUR-KEY';",
        ]),
      '#default_value' => $editable->get('api_key'),
      '#maxlength' => 100,
      '#disabled' => $overridden,
      '#attributes' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
    ];
    $form['click_to_load_default'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use "Click to load" for new maps'),
      '#description' => $this->t('New maps show a placeholder with a "Load interactive map" button, and nothing is loaded from Google until it is pressed. Editors can change this for each map.'),
      '#default_value' => (bool) $editable->get('click_to_load_default'),
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    $key = trim((string) $form_state->getValue('api_key'));
    if ($key !== '' && !preg_match('/^[A-Za-z0-9_\-]{20,100}$/', $key)) {
      $form_state->setErrorByName('api_key', $this->t('The API key can only contain letters, numbers, "-" and "_" (20 to 100 characters).'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config(MapData::CONFIG)
      ->set('click_to_load_default', (bool) $form_state->getValue('click_to_load_default'));
    if (!$this->configFactory->get(MapData::CONFIG)->hasOverrides('api_key')) {
      $config->set('api_key', trim((string) $form_state->getValue('api_key')));
    }
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
