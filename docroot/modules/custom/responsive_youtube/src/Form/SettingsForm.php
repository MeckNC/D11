<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Site-wide settings for Responsive YouTube.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'responsive_youtube_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['responsive_youtube.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('responsive_youtube.settings');
    $form['privacy_enhanced'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use privacy-enhanced mode (youtube-nocookie.com)'),
      '#default_value' => $config->get('privacy_enhanced') ?? TRUE,
      '#description' => $this->t('Recommended. Players load from www.youtube-nocookie.com, which does not set YouTube cookies until a video is played. Untick to use www.youtube.com.'),
    ];
    $form['poster'] = [
      '#type' => 'radios',
      '#title' => $this->t('Poster image for click-to-load players'),
      '#default_value' => $config->get('poster') ?? 'local',
      '#options' => [
        'local' => $this->t('Copy the YouTube thumbnail to this site (recommended)'),
        'remote' => $this->t('Show the thumbnail from i.ytimg.com'),
        'none' => $this->t('No thumbnail: show a plain placeholder'),
      ],
      'local' => ['#description' => $this->t('The server downloads the thumbnail once and stores it in public files (responsive_youtube folder). Visitors’ browsers contact Google only after they press Play.')],
      'remote' => ['#description' => $this->t('Visitors’ browsers load the image from Google with the page. Needs img-src https://i.ytimg.com in a Content Security Policy.')],
      'none' => ['#description' => $this->t('Nothing is fetched from YouTube until Play is pressed.')],
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $poster = (string) $form_state->getValue('poster');
    $this->config('responsive_youtube.settings')
      ->set('privacy_enhanced', (bool) $form_state->getValue('privacy_enhanced'))
      ->set('poster', in_array($poster, ['local', 'remote', 'none'], TRUE) ? $poster : 'local')
      ->save();
    parent::submitForm($form, $form_state);
  }

}
