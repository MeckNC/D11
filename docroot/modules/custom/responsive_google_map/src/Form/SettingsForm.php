<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\responsive_google_map\MapData;
use Drupal\responsive_google_map\MapRenderer;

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
    // 1.2.0: the key is entered on Keys and settings.
    $form['api_key_where'] = [
      '#type' => 'item',
      '#title' => $this->t('Google Maps Embed API key (optional)'),
      '#markup' => $this->t('@status Enter or change it on <a href=":url">Configuration > Meck Components > Keys and settings</a> (Google Map tab). Maps use Google’s keyless embed for now, so the key is kept but not used.', [
        '@status' => MapRenderer::apiKey() !== '' ? $this->t('A key is set.') : $this->t('No key is set.'),
        ':url' => Url::fromRoute('meck_keys.settings')->toString(),
      ]),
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
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config(MapData::CONFIG)
      ->set('click_to_load_default', (bool) $form_state->getValue('click_to_load_default'));
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
