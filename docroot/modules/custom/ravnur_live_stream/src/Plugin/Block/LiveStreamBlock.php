<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\ravnur_live_stream\StreamData;
use Drupal\ravnur_live_stream\StreamRenderer;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\HowtoVideo;

/**
 * A Ravnur live stream card for Layout Builder and the block layout.
 */
#[Block(
  id: 'ravnur_live_stream',
  admin_label: new TranslatableMarkup('Ravnur live stream'),
  category: new TranslatableMarkup('Mecklenburg Components'),
)]
final class LiveStreamBlock extends BlockBase implements ContainerFactoryPluginInterface {

  use HeadingSettingsTrait;

  /**
   * The stream renderer.
   */
  protected StreamRenderer $streamRenderer;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = new static($configuration, $plugin_id, $plugin_definition);
    $instance->streamRenderer = $container->get('ravnur_live_stream.renderer');
    $instance->setMessenger($container->get('messenger'));
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return [
      // The card has its own heading; hide the block title.
      'label_display' => '0',
      ...Heading::defaults(),
      'stream' => StreamData::defaults(),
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
    HowtoVideo::addToForm($form, 'ravnur_live_stream', $this->t('Ravnur live stream'));
    $form['heading_settings'] = static::headingForm($this->heading(), [
      'title_description' => $this->t('The card heading, for example “Watch MeckTV”.'),
    ]);
    $stream = (array) $this->configuration['stream'];
    $stream['heading'] = '';
    $form['stream'] = [
      '#type' => 'ravnur_live_stream',
      '#title' => $this->t('Live stream'),
      '#default_value' => $stream,
      '#required' => TRUE,
      '#rls_heading' => FALSE,
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $stream = StreamData::normalize((array) $form_state->getValue('stream'));
    // The heading lives in the block heading settings.
    $stream['heading'] = '';
    $stream['heading_level'] = 'h2';
    $this->configuration = Heading::fromForm((array) $form_state->getValue('heading_settings')) + $this->configuration;
    $this->configuration['stream'] = $stream;
    // The heading settings are the title, so the core "Display title" option
    // would print it a second time. When it is checked, use the block Title
    // as the heading instead.
    if (!empty($this->configuration['label_display'])) {
      if ($this->configuration['heading'] === '') {
        $this->configuration['heading_none'] = FALSE;
      }
      $this->configuration['label_display'] = '0';
    }
    if (!$stream['captions_live']) {
      $this->messenger()->addWarning($this->t('Live captions for “@title” are not confirmed. Live meetings need real-time captions (WCAG 1.2.4).', ['@title' => $stream['title']]));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $stream = (array) ($this->configuration['stream'] ?? []);
    $heading = static::normalizeHeading($this->configuration);
    // A 1.0.x block keeps its heading in the stream values (old H4 look).
    $legacy = $heading['heading'] === '' && trim((string) ($stream['heading'] ?? '')) !== '';
    if (!$legacy) {
      // The block heading settings win over a heading left in the stream.
      $stream['heading'] = '';
    }
    // 1.3.12: empty card colors (added by the post update) are left out of
    // the ID seed, so a card keeps the same HTML ID after the update.
    $seed = $stream;
    foreach (['text_color', 'accent_color'] as $key) {
      if (($seed[$key] ?? NULL) === '') {
        unset($seed[$key]);
      }
    }
    $seed = static::idSeed($seed);
    return $this->streamRenderer->build($stream, 'block:' . hash('sha256', serialize($seed)), $legacy ? NULL : $this->withLabelFallback($heading));
  }

  /**
   * Keeps the HTML ID of cards saved before 1.4.1.
   *
   * Up to 1.4.0 the plugin defaults put autostart_muted and try_sound (both
   * off by default) right after skip_link, so every saved card's ID seed
   * had them there. 1.4.1 dropped them from the defaults and its post update
   * removes them; they are put back at the same place in the ID seed (as
   * stored, or off when removed), so a card with both off keeps its ID
   * before and after the update.
   *
   * @param array<string, mixed> $seed
   *   The stream values used as the seed.
   *
   * @return array<string, mixed>
   *   The seed.
   */
  protected static function idSeed(array $seed): array {
    if (!array_key_exists('skip_link', $seed)) {
      return $seed;
    }
    $old = [
      'autostart_muted' => $seed['autostart_muted'] ?? FALSE,
      'try_sound' => $seed['try_sound'] ?? FALSE,
    ];
    unset($seed['autostart_muted'], $seed['try_sound']);
    $out = [];
    foreach ($seed as $key => $value) {
      $out[$key] = $value;
      if ($key === 'skip_link') {
        $out += $old;
      }
    }
    return $out;
  }

  /**
   * The heading settings, including a heading saved by 1.0.x.
   *
   * @return array<string, mixed>
   *   Normalized heading settings.
   */
  protected function heading(): array {
    $heading = static::normalizeHeading($this->configuration);
    $stream = StreamData::normalize((array) ($this->configuration['stream'] ?? []));
    if ($heading['heading'] === '' && $stream['heading'] !== '') {
      $heading = static::normalizeHeading([
        'heading' => $stream['heading'],
        'heading_level' => $stream['heading_level'],
        'heading_display' => '4',
      ]);
    }
    return $heading;
  }

  /**
   * Editor notes for the Layout Builder preview.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Notes (empty when there is nothing to flag).
   */
  public function editorNotes(): array {
    $stream = StreamData::normalize((array) ($this->configuration['stream'] ?? []));
    $notes = [];
    $display_heading = $this->withLabelFallback($this->heading());
    if (!empty($display_heading['from_label'])) {
      $notes[] = $this->t('Editor note: the heading Title is empty, so the block Title "@title" is shown as the H@level heading. Visitors do not see this note.', [
        '@title' => $display_heading['heading'],
        '@level' => $display_heading['heading_level'],
      ]);
    }
    if (!$stream['captions_live']) {
      $notes[] = $this->t('Editor note: live captions for this stream are not confirmed (WCAG 1.2.4). Visitors do not see this note.');
    }
    return $notes;
  }

  /**
   * Uses the block Title as the heading when the heading Title is empty.
   *
   * Blocks placed before 1.1.1 often have the title only in the block's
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
    $resolved['heading'] = mb_substr($resolved['text'], 0, 255);
    return $resolved;
  }

}
