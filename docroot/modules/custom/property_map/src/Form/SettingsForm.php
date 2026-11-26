<?php

namespace Drupal\property_map\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\PropertyMapKeys;

/**
 * Browser configuration only; no server secret can be saved to config.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'property_map_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['property_map.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('property_map.settings');
    $form['policy'] = ['#markup' => '<p>' . $this->t('Google coordinates expire after 28 days. Run Drupal cron at least daily and exclude property_map_geocode from long-lived backups. Editors must explicitly retry after expiry; no visitor request geocodes. Independently sourced manual coordinates remain with the block.') . '</p>'];
    // 1.2.0: both Google keys are entered on Keys and settings.
    $form['keys_where'] = [
      '#type' => 'item',
      '#title' => $this->t('Google API keys'),
      '#markup' => $this->t('Browser key: @b. Geocoding server key: @g. Enter or change them on <a href=":url">Configuration > Meck Components > Keys and settings</a> (Property map tab).', [
        '@b' => PropertyMapKeys::browser() !== '' ? $this->t('set') : $this->t('not set'),
        '@g' => PropertyMapKeys::geocoding() !== '' ? $this->t('set') : $this->t('not set'),
        ':url' => Url::fromRoute('meck_keys.settings')->toString(),
      ]),
    ];
    foreach ([
      'map_id' => $this->t('Google Map ID'),
    ] as $key => $label) {
      $form[$key] = [
        '#type' => 'textfield',
        '#title' => $label,
        '#default_value' => $config->get($key),
        '#maxlength' => 255,
      ];
    }
    foreach ([
      'latitude' => [
        -90,
        90,
      ],
      'longitude' => [
        -180,
        180,
      ],
      'zoom' => [
        1,
        20,
      ],
    ] as $key => $bounds) {
      $form[$key] = [
        '#type' => 'number',
        '#title' => ucfirst($key),
        '#default_value' => $config->get($key),
        '#min' => $bounds[0],
        '#max' => $bounds[1],
        '#step' => $key === 'zoom' ? 1 : 'any',
        '#required' => TRUE,
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    if (!DirectoryData::coordinatesValid($form_state->getValue('latitude'), $form_state->getValue('longitude'))) {
      $form_state->setErrorByName('latitude', $this->t('Enter valid latitude and longitude.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('property_map.settings');
    foreach ([
      'map_id',
      'latitude',
      'longitude',
      'zoom',
    ] as $key) {
      $value = $form_state->getValue($key);
      $config->set($key, $key === 'zoom' ? (int) $value : (in_array($key, ['latitude', 'longitude'], TRUE) ? (float) $value : trim((string) $value)));
    }
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
