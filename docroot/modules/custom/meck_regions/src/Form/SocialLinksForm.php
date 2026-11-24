<?php

namespace Drupal\meck_regions\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\meck_regions\CountySite;
use Drupal\meck_regions\SocialLinks;

/**
 * Edits the Meck Social links (Appearance > Meck Social).
 *
 * On the county site these are the links every department site inherits. On
 * a department site they are used when Social links is set to this site's
 * own links, and as the fallback when the county links are unavailable.
 */
class SocialLinksForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'meck_regions_social_links';
  }

  protected function getEditableConfigNames(): array {
    return [SocialLinks::CONFIG];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $values = SocialLinks::values();
    if (!CountySite::isCounty()) {
      $inherit = \Drupal::service('meck_regions.county_source')->elementMode('social') !== 'local';
      $form['intro'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $inherit
          ? $this->t('This site inherits the county social links (Appearance > Mecklenburg regions). The links below are used only if the county links are unavailable.')
          : $this->t("This site uses its own social links (Appearance > Mecklenburg regions). The links below show in this site's footer."),
      ];
    }
    foreach (SocialLinks::NETWORKS as $network => $label) {
      $form[$network] = [
        '#type' => 'url',
        '#title' => $this->t($label),
        '#default_value' => $values[$network] ?? '',
        '#maxlength' => 2048,
      ];
    }
    return parent::buildForm($form, $form_state);
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);
    foreach (SocialLinks::NETWORKS as $network => $label) {
      $url = trim((string) $form_state->getValue($network));
      if ($url !== '' && !SocialLinks::isHttpsUrl($url)) {
        $form_state->setErrorByName($network, $this->t('Enter an absolute HTTPS URL for @network.', ['@network' => $label]));
      }
      $form_state->setValue($network, $url);
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $links = [];
    foreach (SocialLinks::NETWORKS as $network => $label) {
      $links[$network] = $form_state->getValue($network);
    }
    $this->config(SocialLinks::CONFIG)->set('links', $links)->save();
    parent::submitForm($form, $form_state);
  }

}
