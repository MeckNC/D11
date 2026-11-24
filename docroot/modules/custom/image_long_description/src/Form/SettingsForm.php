<?php

declare(strict_types=1);

namespace Drupal\image_long_description\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\image_long_description\DamBrowserPicker;

/**
 * Chooses the image picker used in the Image with Long Description block form.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'image_long_description_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['image_long_description.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $browsers = DamBrowserPicker::browserOptions();
    $current = $this->config('image_long_description.settings')->get('picker_browser');
    $current = is_string($current) ? $current : DamBrowserPicker::BROWSER;
    $form['picker_browser'] = [
      '#type' => 'select',
      '#title' => $this->t('Image picker in the block form'),
      '#description' => $this->t('The entity browser editors pick the image with. "DAM images (modal, Mecklenburg components)" is the site’s DAM Images browser (the one the meck components use) in a normal pop-up. When the chosen browser, Entity Browser or its view is missing, the Media Library picker is used (or a media name autocomplete without Media Library).'),
      '#options' => ['' => $this->t('Media Library')] + $browsers,
      '#default_value' => isset($browsers[$current]) ? $current : '',
    ];
    if (!$browsers) {
      $form['picker_browser']['#access'] = FALSE;
      $form['none'] = [
        '#markup' => '<p>' . $this->t('No entity browser with a modal or iframe display exists (Entity Browser and the DAM Images view are needed), so editors use the Media Library picker.') . '</p>',
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if ($form_state->hasValue('picker_browser')) {
      $this->config('image_long_description.settings')->set('picker_browser', (string) $form_state->getValue('picker_browser'))->save();
    }
    parent::submitForm($form, $form_state);
  }

}
