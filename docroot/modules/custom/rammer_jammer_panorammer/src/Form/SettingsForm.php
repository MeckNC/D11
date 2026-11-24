<?php

declare(strict_types=1);

namespace Drupal\rammer_jammer_panorammer\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\rammer_jammer_panorammer\DamBrowserPicker;

/**
 * Chooses the image picker used in the 360 viewer block form.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'rammer_jammer_panorammer_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['rammer_jammer_panorammer.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $browsers = DamBrowserPicker::browserOptions();
    $current = $this->config('rammer_jammer_panorammer.settings')->get('picker_browser');
    $current = is_string($current) ? $current : DamBrowserPicker::BROWSER;
    $form['picker_browser'] = [
      '#type' => 'select',
      '#title' => $this->t('Image picker in the block form'),
      '#description' => $this->t('The DAM image browser used by the panorama block. The block does not offer Media Library.'),
      '#options' => $browsers,
      '#default_value' => isset($browsers[$current]) ? $current : DamBrowserPicker::BROWSER,
    ];
    if (!$browsers) {
      $form['picker_browser']['#access'] = FALSE;
      $form['none'] = [
        '#markup' => '<p>' . $this->t('No entity browser with a modal or iframe display exists. The panorama block needs the DAM image browser.') . '</p>',
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    if ($form_state->hasValue('picker_browser')) {
      $this->config('rammer_jammer_panorammer.settings')->set('picker_browser', (string) $form_state->getValue('picker_browser'))->save();
    }
    parent::submitForm($form, $form_state);
  }

}
