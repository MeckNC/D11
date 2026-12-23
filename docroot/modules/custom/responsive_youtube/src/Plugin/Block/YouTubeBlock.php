<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_youtube\DisplayForm;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_youtube\ThumbnailCache;
use Drupal\responsive_youtube\VideoData;
use Drupal\responsive_youtube\VideoRenderer;
use Drupal\responsive_youtube\YouTubeUrl;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;
use Drupal\meck_component_base\BlockWidth;

/**
 * A responsive, accessible YouTube video from a link.
 *
 * Intended for Layout Builder (any section and column) and the regular block
 * layout. The video is stored in the block configuration.
 */
#[Block(
  id: 'responsive_youtube',
  admin_label: new TranslatableMarkup('Responsive YouTube video'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class YouTubeBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * The renderer for videos.
   */
  protected VideoRenderer $videoRenderer;

  /**
   * The thumbnail cache.
   */
  protected ThumbnailCache $thumbnails;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->videoRenderer = $container->get('responsive_youtube.renderer');
    $instance->thumbnails = $container->get('responsive_youtube.thumbnails');
    $instance->setMessenger($container->get('messenger'));
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The video title is shown below the player; hide the block title.
      'label_display' => '0',
      ...Heading::defaults(),
      'video' => VideoData::defaults(),
      'display' => VideoData::displayDefaults(),
      // A block saved without a width fills its column. New blocks start at
      // 75% in the form (blockForm()), so saved videos never change.
      'width' => 'full',
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   *
   * Core adds the Title field before blockForm(), so it is relabelled here.
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    // "Admin label (editors only)", and no core "Display title" checkbox.
    Heading::adminLabelField($form);
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state) {
    // "Watch how to update this component", once
    // responsive_youtube/howto/responsive_youtube.mp4 is added. A plain type="button"; it never submits the form.
    HowtoVideo::addToForm($form, 'responsive_youtube', $this->t('Responsive YouTube video'));
    $form['heading_settings'] = static::headingForm($this->configuration, [
      'title_description' => $this->t('Optional heading above the video, for example “Commissioners meeting highlights”. The accessible video title below is separate and still required.'),
    ]);
    $form['video'] = [
      '#type' => 'responsive_youtube_video',
      '#title' => $this->t('Video'),
      '#default_value' => $this->configuration['video'],
      '#required' => TRUE,
    ];
    $form['display'] = [
      '#type' => 'details',
      '#title' => $this->t('Player options'),
      '#open' => FALSE,
      '#tree' => TRUE,
    ] + DisplayForm::elements($this->configuration['display']);
    // 1.3.0 (Mike, Dec. 9, 2026): the shared width and placement, as on the
    // Meck Text block.
    // 1.4.0: a new video (no URL yet) starts at 75%, on the left.
    $new = trim((string) ($this->configuration['video']['url'] ?? '')) === '';
    $form += BlockWidth::elements($new ? '75' : ($this->configuration['width'] ?? 'full'), $new ? 'left' : ($this->configuration['place'] ?? NULL), $this->t('video'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked, use the block Title
    // as the heading instead.
    if (!empty($this->configuration['label_display'])) {
      if ($this->configuration['heading'] === '') {
        $this->configuration['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
    $video = VideoData::normalize((array) $form_state->getValue('video'));
    $this->configuration['video'] = $video;
    $this->configuration['display'] = VideoData::normalizeDisplay((array) $form_state->getValue('display'));
    $this->configuration['width'] = BlockWidth::width($form_state->getValue('width'));
    $this->configuration['place'] = BlockWidth::place($form_state->getValue('place'));
    $parsed = YouTubeUrl::parse($video['url']);
    if ($parsed && $parsed['id'] !== NULL) {
      // Warm the local poster now so the first visitor does not wait.
      $this->thumbnails->get($parsed['id']);
    }
    if (!$video['captions_verified']) {
      $this->messenger()->addWarning($this->t('Captions for “@title” are not confirmed as accurate. Check them before publishing (WCAG 1.2.2).', ['@title' => $video['title']]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = $this->videoRenderer->build(
      (array) ($this->configuration['video'] ?? []),
      (array) ($this->configuration['display'] ?? []),
      'block:' . hash('sha256', serialize($this->configuration['video'] ?? [])),
    );
    return BlockWidth::wrap(static::wrapWithHeading($build, $this->withLabelFallback(static::normalizeHeading($this->configuration))), $this->configuration['width'] ?? 'full', $this->configuration['place'] ?? NULL);
  }

  /**
   * Whether the editor confirmed the captions (for the preview warning).
   */
  public function captionsVerified(): bool {
    return !empty($this->configuration['video']['captions_verified']);
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.1.2 often have the title only in the block's
   * own Title field (Layout Builder fills it with the block name) and an
   * empty heading Title, so no heading was shown. Now an empty heading
   * uses the block Title unless "No heading" is checked or the core title
   * is displayed separately. Read at render time: no update hook needed.
   *
   * @param array<string, mixed> $heading
   *   Normalized heading settings.
   *
   * @return array<string, mixed>
   *   The settings; from_label is TRUE when the block Title is used.
   */
  protected function withLabelFallback(array $heading): array {
    // Shared empty-title fallback and "No heading" (meck_component_base).
    $resolved = Heading::resolve($heading + ['heading_none' => !empty($this->configuration['heading_none'])], (string) ($this->configuration['label'] ?? ''), !empty($this->configuration['label_display']));
    // 1.2.2 (#408): a generic fallback heading ("YouTube video player", the
    // migrated block title) names nothing; the video shows its real title.
    if (\Drupal\responsive_youtube\ThumbnailCache::isGenericTitle((string) $resolved['text'])) {
      $resolved['text'] = '';
    }
    $resolved['heading'] = mb_substr($resolved['text'], 0, 255);
    return $resolved;
  }

}
