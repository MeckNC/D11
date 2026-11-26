<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery;

use Drupal\meck_component_base\DisplayOptions;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\ImageStyleInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Psr7\Uri;
use Psr\Log\LoggerInterface;

/**
 * Builds video gallery render arrays, items and the shared settings form.
 *
 * Used by the Layout Builder block and the link field formatter so both
 * render the same accessible component.
 */
final class VideoGalleryBuilder {

  use StringTranslationTrait;

  /**
   * Image styles for Media Library posters (16:9), smallest first.
   */
  public const POSTER_STYLES = ['ryg_poster_640', 'ryg_poster_1280'];

  /**
   * Layouts.
   */
  public const LAYOUTS = ['grid', 'featured', 'carousel'];

  /**
   * Button colours saved by 1.0.x, mapped to the meck color values.
   */
  public const LEGACY_THEMES = [
    'purple' => 'primary-color-purple',
    'teal' => 'primary-color-teal',
    'neutral' => 'text-color-black',
  ];

  /**
   * Text button groups => where they are (labels in settingsForm()).
   */
  public const BUTTONS = ['carousel', 'stop', 'player'];

  /**
   * Background behind the dialog player's buttons.
   */
  public const PLAYER_BACKGROUND = '#1b1b1b';

  /**
   * Solid meck background classes => color, for outline button text checks.
   *
   * Gradients use their darker first color.
   */
  public const BACKGROUNDS = [
    'bg-meckco-color-white' => '#ffffff',
    'bg-meckco-color-faded-purple' => '#f5f5fa',
    'bg-meckco-color-overlay-gray' => '#f5f5f6',
    'bg-meckco-secondary-color-cool-gray' => '#a1a1a4',
    'bg-meckco-primary-color-teal' => '#00768a',
    'bg-meckco-primary-color-poppy-red' => '#ef3e3d',
    'bg-meckco-primary-color-poppy-red-adjusted' => '#d93838',
    'bg-meckco-primary-color-purple' => '#211746',
    'bg-meckco-secondary-color-logo-blue' => '#001e62',
    'bg-meckco-secondary-color-gold' => '#c1962e',
    'bg-meckco-secondary-color-blue' => '#5aa3d2',
    'bg-meckco-secondary-color-green' => '#b0d239',
    'bg-meckco-gradient-color-teal' => '#00768a',
    'bg-meckco-gradient-color-gray' => '#5d594d',
    'bg-meckco-gradient-color-purple' => '#211746',
    'bg-meckco-gradient-color-purple-footer' => '#211746',
    'bg-meckco-gradient-color-red' => '#ef3e3d',
    'bg-meckco-gradient-color-gold' => '#5d594d',
    'bg-meckco-gradient-color-green' => '#22582b',
    'bg-meckco-gradient-color-blue' => '#4251a3',
  ];

  /**
   * The Acquia DAM image source plugin id and its fields.
   */
  public const DAM_IMAGE_SOURCE = 'acquia_dam_asset:image';
  public const DAM_SOURCE_FIELD = 'acquia_dam_asset_id';

  /**
   * Loaded image styles, keyed by id (FALSE when missing).
   *
   * @var array<string, \Drupal\image\ImageStyleInterface|false>
   */
  private array $styles = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ClientInterface $httpClient,
    private readonly CacheBackendInterface $cache,
    private readonly LoggerInterface $logger,
    TranslationInterface $string_translation,
    private readonly StreamWrapperManagerInterface $streamWrapperManager,
    private readonly YouTubeData $youtubeData,
  ) {
    $this->setStringTranslation($string_translation);
  }

  /**
   * Default display settings shared by the block and the formatter.
   */
  public static function defaultSettings(): array {
    return [
      'layout' => 'grid',
      'columns_narrow' => 1,
      'columns_medium' => 2,
      'columns_wide' => 3,
      'player' => 'dialog',
      'per_view_narrow' => 1,
      'per_view_medium' => 2,
      'per_view_wide' => 2,
      'loop' => FALSE,
      'picker' => TRUE,
      'show_descriptions' => TRUE,
      // 1.5.0: YouTube tags (snippet.tags) under each video; needs the key.
      // Off by default so existing galleries look the same.
      'show_tags' => FALSE,
      'tags_max' => 6,
      // 1.5.0: switches for the length and CC labels on the thumbnails
      // (shown since 1.4.0). On by default so existing galleries look the
      // same.
      'show_length' => TRUE,
      'show_cc' => TRUE,
      'heading_level' => 'h3',
      'captions' => TRUE,
      'caption_lang' => '',
      'theme' => 'primary-color-purple',
      // 1.5.4: one Button style and Button color for the block (Optimizer).
      'button_style' => 'secondary',
      'button_color' => '',
      // Old per-group keys, filled from the pair so existing templates work.
      'button_style_carousel' => 'secondary',
      'button_color_carousel' => '',
      'button_style_stop' => 'secondary',
      'button_color_stop' => '',
      'button_style_player' => 'secondary_dark_bg',
      'button_color_player' => '',
      'button_color_play' => '',
      // 1.4.0: thumbnails and the dialog player: 'rounded' (12px) or 'square'.
      'corners' => 'rounded',
      'extra_classes' => '',
    ];
  }

  /**
   * Builds the shared display settings form elements.
   *
   * @param array $settings
   *   Current settings.
   * @param string $name_suffix
   *   The end of the form name of the parent of these elements, used for
   *   #states, for example "[gallery]" or "[settings]".
   */
  public function settingsForm(array $settings, string $name_suffix): array {
    $raw = $settings;
    $settings += static::defaultSettings();
    if (!array_key_exists('button_color', $raw)) {
      unset($settings['button_color']);
    }
    if (!array_key_exists('button_style', $raw)) {
      unset($settings['button_style']);
    }
    $settings = static::migrateButtons($settings);
    $layout = ':input[name$="' . $name_suffix . '[layout]"]';
    $grid = ['visible' => [$layout => ['value' => 'grid']]];
    $carousel = ['visible' => [$layout => ['value' => 'carousel']]];
    $numbers = fn (int $max): array => array_combine(range(1, $max), range(1, $max));

    $element['layout'] = [
      '#type' => 'radios',
      '#title' => $this->t('Layout'),
      '#options' => [
        'grid' => $this->t('Grid of videos'),
        'featured' => $this->t('Featured player with a list of videos'),
        'carousel' => $this->t('Carousel (Previous/Next buttons, no automatic rotation)'),
      ],
      '#default_value' => $settings['layout'],
    ];
    $element['corners'] = [
      '#type' => 'select',
      '#title' => $this->t('Corner style'),
      '#options' => [
        'rounded' => $this->t('Rounded'),
        'square' => $this->t('Square'),
      ],
      '#description' => $this->t('Corners of the thumbnails and the pop-up player. Rounded (12 pixels) is the default, the same as the live stream player.'),
      '#default_value' => $settings['corners'],
    ];
    $breakpoints = [
      'narrow' => $this->t('Columns, narrow (under 480px)'),
      'medium' => $this->t('Columns, medium (480–767px)'),
      'wide' => $this->t('Columns, wide (768px and up)'),
    ];
    foreach ($breakpoints as $key => $title) {
      $element['columns_' . $key] = [
        '#type' => 'select',
        '#title' => $title,
        '#options' => $numbers(4),
        '#default_value' => $settings['columns_' . $key],
        '#states' => $grid,
      ];
    }
    $per_view = [
      'narrow' => $this->t('Videos per view, narrow'),
      'medium' => $this->t('Videos per view, medium'),
      'wide' => $this->t('Videos per view, wide'),
    ];
    foreach ($per_view as $key => $title) {
      $element['per_view_' . $key] = [
        '#type' => 'select',
        '#title' => $title,
        '#options' => $numbers(4),
        '#default_value' => $settings['per_view_' . $key],
        '#states' => $carousel,
      ];
    }
    $element['picker'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show numbered slide buttons'),
      '#default_value' => $settings['picker'],
      '#states' => $carousel,
    ];
    $element['loop'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Loop (Next on the last video goes back to the first)'),
      '#default_value' => $settings['loop'],
      '#states' => $carousel,
    ];
    $element['player'] = [
      '#type' => 'radios',
      '#title' => $this->t('Where videos play'),
      '#options' => [
        'dialog' => $this->t('In a larger player that opens over the page (dialog)'),
        'inline' => $this->t('In place, inside the gallery'),
      ],
      '#description' => $this->t('The featured layout always plays in its main player. Only one video plays at a time.'),
      '#default_value' => $settings['player'],
      '#states' => ['invisible' => [$layout => ['value' => 'featured']]],
    ];
    $element['show_descriptions'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show descriptions under the videos'),
      '#default_value' => $settings['show_descriptions'],
    ];
    $element['show_length'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the length of each video'),
      '#description' => $this->t('A label such as 12:34 or 1:02:03 on the thumbnail, from YouTube. Screen readers hear it with the Play button, for example "length 12 minutes 34 seconds". Needs the YouTube API key.'),
      '#default_value' => $settings['show_length'],
    ];
    $element['show_cc'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show a CC label on videos with captions'),
      '#description' => $this->t('A "CC" text label on the thumbnail when the video has captions (from YouTube, or the per-video caption setting). Screen readers hear "captions available" with the Play button.'),
      '#default_value' => $settings['show_cc'],
    ];
    $element['show_tags'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show YouTube tags under the videos'),
      '#description' => $this->t('The tags the uploader added on YouTube, as a short list under each title. Needs the YouTube API key (Configuration > Media > YouTube gallery). Videos without tags show none.'),
      '#default_value' => $settings['show_tags'],
    ];
    $element['tags_max'] = [
      '#type' => 'select',
      '#title' => $this->t('Most tags per video'),
      '#options' => array_combine([3, 4, 5, 6, 8, 10, 12, 15, 20], [3, 4, 5, 6, 8, 10, 12, 15, 20]),
      '#default_value' => $settings['tags_max'],
      '#description' => $this->t('The first tags in YouTube’s order are shown.'),
      '#states' => ['visible' => [':input[name$="' . $name_suffix . '[show_tags]"]' => ['checked' => TRUE]]],
    ];
    $element['heading_level'] = [
      '#type' => 'select',
      '#title' => $this->t('Video titles are'),
      '#description' => $this->t('Use one level below the heading above the gallery, without skipping levels. When a title is set under "Title and heading", video titles are automatically one level below that heading (unless plain text is chosen).'),
      '#options' => [
        'h2' => $this->t('Heading level 2'),
        'h3' => $this->t('Heading level 3'),
        'h4' => $this->t('Heading level 4'),
        'p' => $this->t('Plain text, not a heading'),
      ],
      '#default_value' => $settings['heading_level'],
    ];
    $element['captions'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Turn captions on when a video starts'),
      '#description' => $this->t('Asks YouTube to show captions by default. Visitors can still turn them off in the player.'),
      '#default_value' => $settings['captions'],
    ];
    $element['caption_lang'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Caption and player language (optional)'),
      '#description' => $this->t('A language code such as <code>en</code> or <code>es</code>. Leave empty to use the visitor’s YouTube settings.'),
      '#default_value' => $settings['caption_lang'],
      '#size' => 8,
      '#maxlength' => 12,
      '#element_validate' => [[static::class, 'validateLanguage']],
    ];
    $element['theme'] = [
      '#type' => 'select',
      '#title' => $this->t('Link and accent color'),
      '#description' => $this->t('Video title links and the description border. Play buttons and slide numbers use the Button color below.'),
      '#options' => [
        'primary-color-purple' => $this->t('Purple'),
        'primary-color-teal' => $this->t('Teal'),
        'text-color-black' => $this->t('Black'),
      ],
      '#default_value' => static::LEGACY_THEMES[$settings['theme']] ?? $settings['theme'],
    ];
    // MeckNC Colors swatch picker (meck_component_base 1.4.2): the three
    // theme colors keep their names; 1.6.0 adds every visible palette color
    // that reaches 4.5:1 on white (the color is link text), saved as a ref.
    $keep = array_flip(['#title', '#description', '#weight']);
    $theme = $element['theme'];
    $names = array_keys($theme['#options']);
    $element['theme'] = ComponentColors::element('accent', $theme['#default_value'], array_intersect_key($theme, $keep) + [
      '#refs' => ComponentColors::textRefs('accent', $names),
    ], FALSE, $names, TRUE) ?? $theme;
    $element['button_style'] = [
      '#type' => 'select',
      '#title' => $this->t('Button style'),
      '#options' => ButtonStyles::styleOptions(),
      '#default_value' => ButtonStyles::style($settings['button_style'], 'secondary'),
      '#description' => $this->t('Used for the carousel Previous/Next buttons and the Stop button. Dialog player buttons stay “Primary on dark background” so they stay readable on the dark window.'),
    ];
    $element['button_color'] = [
      '#type' => 'select',
      '#title' => $this->t('Button color'),
      '#options' => ButtonStyles::colorOptions(),
      '#default_value' => ButtonStyles::color($settings['button_color']),
      '#description' => $this->t(DisplayOptions::BUTTON_COLOR_HELP) . ' ' . $this->t('Used for carousel, Stop, dialog, Play buttons and slide numbers.'),
    ];
    // Any palette color with readable button text (MeckNC Colors picker).
    $button = $element['button_color'];
    $extra = array_intersect_key($button, array_flip(['#title', '#description']));
    $element['button_color'] = ComponentColors::element('button', $button['#default_value'], $extra) ?? $button;
    $element['extra_classes'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Extra CSS classes (site staff only)'),
      '#description' => $this->t('Optional, separated by spaces, for example <code>bg-meckco-color-faded-purple</code>.'),
      // Site staff only (Optimizer: no CSS class names for editors). The
      // saved value is kept when the field is hidden.
      '#access' => \Drupal::currentUser()->hasPermission('administer site configuration'),
      '#default_value' => $settings['extra_classes'],
      '#maxlength' => 255,
    ];
    return $element;
  }

  /**
   * Element validate callback for the caption language code.
   */
  public static function validateLanguage(array &$element, FormStateInterface $form_state): void {
    $value = trim((string) ($element['#value'] ?? ''));
    if ($value !== '' && !YouTubeUrl::isLanguageCode($value)) {
      $form_state->setError($element, new TranslatableMarkup('Enter a language code such as en, es or pt-BR, or leave the language empty.'));
    }
  }

  /**
   * Fills the block-level button pair from old per-group colors and styles.
   *
   * Color is the majority of the four saved colors (first-wins on a tie);
   * plain Poppy red becomes the adjusted token. Style is the majority of
   * the carousel and Stop styles (the dialog player stays Primary on dark
   * background). Safe to call repeatedly: existing button_color / button_style
   * keys are kept.
   *
   * @param array<string, mixed> $settings
   *   Display settings.
   *
   * @return array<string, mixed>
   *   Settings with button_color, button_style, and the old per-group keys
   *   filled from the pair.
   */
  public static function migrateButtons(array $settings): array {
    if (!array_key_exists('button_color', $settings)) {
      $colors = [];
      foreach (['button_color_carousel', 'button_color_stop', 'button_color_player', 'button_color_play'] as $key) {
        if (array_key_exists($key, $settings)) {
          $colors[] = ButtonStyles::color($settings[$key]);
        }
      }
      $settings['button_color'] = static::majority($colors, '');
    }
    else {
      $settings['button_color'] = ButtonStyles::color($settings['button_color']);
    }
    if (!array_key_exists('button_style', $settings)) {
      $styles = [];
      foreach (['button_style_carousel', 'button_style_stop'] as $key) {
        if (array_key_exists($key, $settings)) {
          $styles[] = ButtonStyles::style($settings[$key], 'secondary');
        }
      }
      $settings['button_style'] = static::majority($styles, 'secondary');
    }
    else {
      $settings['button_style'] = ButtonStyles::style($settings['button_style'], 'secondary');
    }
    return static::applyButtonPair($settings);
  }

  /**
   * Copies the block-level pair onto the old per-group keys.
   *
   * Dialog player style stays secondary_dark_bg (readable on the dark window).
   *
   * @param array<string, mixed> $settings
   *   Display settings.
   *
   * @return array<string, mixed>
   *   Settings with per-group keys filled.
   */
  public static function applyButtonPair(array $settings): array {
    $color = ButtonStyles::color($settings['button_color'] ?? '');
    $style = ButtonStyles::style($settings['button_style'] ?? 'secondary', 'secondary');
    $settings['button_color'] = $color;
    $settings['button_style'] = $style;
    foreach (['carousel', 'stop', 'player'] as $key) {
      $settings['button_color_' . $key] = $color;
    }
    $settings['button_color_play'] = $color;
    $settings['button_style_carousel'] = $style;
    $settings['button_style_stop'] = $style;
    $settings['button_style_player'] = 'secondary_dark_bg';
    return $settings;
  }

  /**
   * The first value that shares the highest count, or $default when empty.
   *
   * @param list<string> $values
   *   Values in preference order (first-wins on a tie).
   * @param string $default
   *   Returned when $values is empty.
   */
  public static function majority(array $values, string $default): string {
    if (!$values) {
      return $default;
    }
    $counts = array_count_values($values);
    $max = max($counts);
    foreach ($values as $value) {
      if ($counts[$value] === $max) {
        return $value;
      }
    }
    return $default;
  }

  /**
   * Cleans submitted display settings.
   */
  public static function cleanSettings(array $values): array {
    $defaults = static::defaultSettings();
    $settings = [];
    foreach ($defaults as $key => $default) {
      $value = $values[$key] ?? $default;
      $settings[$key] = match (TRUE) {
        is_bool($default) => (bool) $value,
        is_int($default) => (int) $value,
        default => trim((string) $value),
      };
    }
    foreach (['columns_narrow', 'columns_medium', 'columns_wide', 'per_view_narrow', 'per_view_medium', 'per_view_wide'] as $key) {
      $settings[$key] = max(1, min(4, $settings[$key]));
    }
    if (!in_array($settings['layout'], static::LAYOUTS, TRUE)) {
      $settings['layout'] = 'grid';
    }
    if (!in_array($settings['player'], ['dialog', 'inline'], TRUE)) {
      $settings['player'] = 'dialog';
    }
    if (!in_array($settings['heading_level'], ['h2', 'h3', 'h4', 'p'], TRUE)) {
      $settings['heading_level'] = 'h3';
    }
    $settings['theme'] = static::LEGACY_THEMES[$settings['theme']] ?? $settings['theme'];
    // The MeckNC Colors picker submits palette refs ("county_2020/teal").
    if (is_string($settings['theme']) && !in_array($settings['theme'], static::LEGACY_THEMES, TRUE)) {
      $settings['theme'] = ComponentColors::key($settings['theme'], 'accent', FALSE, array_values(static::LEGACY_THEMES)) ?: $settings['theme'];
    }
    if (!in_array($settings['theme'], static::LEGACY_THEMES, TRUE) && !(ComponentColors::isRef($settings['theme']) && ComponentColors::textOk($settings['theme']) && ComponentColors::cssValue($settings['theme']) !== NULL)) {
      $settings['theme'] = 'primary-color-purple';
    }
    // Derive the pair from leftover per-group keys when this settings
    // array has not been migrated yet (defaults would otherwise wipe them).
    $source = $settings;
    if (!array_key_exists('button_color', $values)) {
      unset($source['button_color']);
    }
    if (!array_key_exists('button_style', $values)) {
      unset($source['button_style']);
    }
    $settings = static::migrateButtons($source);
    $settings['tags_max'] = max(1, min(20, $settings['tags_max']));
    if (!in_array($settings['corners'], ['rounded', 'square'], TRUE)) {
      $settings['corners'] = 'rounded';
    }
    if ($settings['caption_lang'] !== '' && !YouTubeUrl::isLanguageCode($settings['caption_lang'])) {
      $settings['caption_lang'] = '';
    }
    return $settings;
  }

  /**
   * Returns a short summary of the display settings.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Summary lines.
   */
  public function settingsSummary(array $settings): array {
    $settings = static::cleanSettings($settings);
    $layouts = [
      'grid' => $this->t('Grid'),
      'featured' => $this->t('Featured player with a list'),
      'carousel' => $this->t('Carousel'),
    ];
    $summary[] = $this->t('Layout: @layout', ['@layout' => $layouts[$settings['layout']]]);
    if ($settings['layout'] === 'grid') {
      $summary[] = $this->t('Columns: @n / @m / @w', [
        '@n' => $settings['columns_narrow'],
        '@m' => $settings['columns_medium'],
        '@w' => $settings['columns_wide'],
      ]);
    }
    elseif ($settings['layout'] === 'carousel') {
      $summary[] = $this->t('Videos per view: @n / @m / @w', [
        '@n' => $settings['per_view_narrow'],
        '@m' => $settings['per_view_medium'],
        '@w' => $settings['per_view_wide'],
      ]);
    }
    if ($settings['layout'] !== 'featured') {
      $summary[] = $settings['player'] === 'dialog' ? $this->t('Plays in a dialog') : $this->t('Plays in place');
    }
    $summary[] = $settings['captions'] ? $this->t('Captions on by default') : $this->t('Captions off by default');
    if (!$settings['show_length']) {
      $summary[] = $this->t('Video lengths hidden');
    }
    if (!$settings['show_cc']) {
      $summary[] = $this->t('CC labels hidden');
    }
    if ($settings['show_tags']) {
      $summary[] = $this->t('YouTube tags: up to @n', ['@n' => $settings['tags_max']]);
    }
    return $summary;
  }

  /**
   * Builds one gallery item.
   *
   * @param string $url
   *   The YouTube link (validated here).
   * @param string $title
   *   The video title (required; the caller supplies a fallback).
   * @param string $description
   *   Optional plain-text description.
   * @param string $transcript
   *   Optional transcript link (absolute http(s) or a path on this site).
   * @param array $settings
   *   Display settings.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   * @param \Drupal\media\MediaInterface|null $poster
   *   An optional poster image media item; access is checked by the caller.
   * @param bool|null $hd
   *   Whether YouTube has the 1280 thumbnail, when already known (playlist
   *   details); NULL checks it with hasHdThumbnail().
   *
   * @return array|null
   *   A component item, or NULL when the link is not a YouTube link.
   */
  public function videoItem(string $url, string $title, string $description, string $transcript, array $settings, CacheableMetadata $cacheability, ?MediaInterface $poster = NULL, ?bool $hd = NULL): ?array {
    $settings = static::cleanSettings($settings);
    $parsed = YouTubeUrl::parse($url);
    $title = trim($title);
    if ($parsed === NULL || $title === '') {
      return NULL;
    }
    $item = [
      'title' => $title,
      'description' => trim($description),
      'watch_url' => YouTubeUrl::watchUrl($parsed, $parsed['start']),
      'embed_url' => YouTubeUrl::embedUrl($parsed, [
        'privacy' => TRUE,
        'start' => $parsed['start'],
        'captions' => $settings['captions'],
        'lang' => $settings['caption_lang'],
        'autoplay' => TRUE,
      ]),
      'playlist' => $parsed['id'] === NULL,
    ];
    if ($parsed['id'] !== NULL) {
      // Used by applyYouTubeDetails(); removed before rendering.
      $item['video_id'] = $parsed['id'];
    }
    $thumb = $poster ? $this->posterThumb($poster, $cacheability) : NULL;
    if ($thumb === NULL && $parsed['id'] !== NULL) {
      $thumb = $this->youtubeThumb($parsed['id'], $hd);
    }
    if ($thumb !== NULL) {
      $item['thumb'] = $thumb;
    }
    $link = static::cleanLink($transcript);
    if ($link !== NULL) {
      $item['transcript_url'] = $link;
    }
    return $item;
  }

  /**
   * Adds length and the CC badge from the YouTube Data API to items.
   *
   * CC badge per video: 'show' always shows it, 'hide' never does, 'auto'
   * follows YouTube's contentDetails.caption when YouTube could be asked,
   * and otherwise the editor's "accurate captions" checkbox (1.3.0
   * behavior). Without a key or when YouTube fails, items get no length.
   *
   * @param array<int, array<string, mixed>> $items
   *   Items from videoItem(), keyed like $cc and $manual.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Gets the API cache tag and max-age.
   * @param array<int, string> $cc
   *   CC badge mode per item: 'auto' (default), 'show' or 'hide'.
   * @param array<int, bool> $manual
   *   The editor's "accurate captions" checkbox per item.
   * @param array<string, array<string, mixed>>|null $details
   *   Details already read with YouTubeData::videos(), or NULL to read them.
   *
   * @return array<int, array<string, mixed>>
   *   The items, without the internal video_id.
   */
  public function applyYouTubeDetails(array $items, CacheableMetadata $cacheability, array $cc = [], array $manual = [], ?array $details = NULL): array {
    $ids = array_values(array_filter(array_map(static fn(array $item) => $item['video_id'] ?? NULL, $items)));
    $details ??= $this->youtubeData->videos($ids, $cacheability);
    $details = is_array($details) ? $details : [];
    foreach ($items as $delta => &$item) {
      $info = isset($item['video_id']) ? ($details[$item['video_id']] ?? NULL) : NULL;
      // 1.5.7: details are optional extras; anything unusable is ignored.
      $info = is_array($info) ? $info : NULL;
      $duration = $info && is_numeric($info['duration'] ?? NULL) ? (int) $info['duration'] : 0;
      if ($duration > 0) {
        $item['length'] = [
          'clock' => YouTubeData::clock($duration),
          'words' => $this->youtubeData->words($duration),
          'seconds' => $duration,
        ];
      }
      $item['cc'] = static::showCc((string) ($cc[$delta] ?? 'auto'), $info && is_bool($info['caption'] ?? NULL) ? $info['caption'] : NULL, !empty($manual[$delta]));
      if ($info && !empty($info['tags'])) {
        // All tags; build() keeps the first "Most tags per video" or none.
        $item['tags'] = array_values(array_map('strval', (array) $info['tags']));
      }
      unset($item['video_id']);
    }
    unset($item);
    return $items;
  }

  /**
   * Whether the CC badge shows.
   *
   * @param string $mode
   *   'auto', 'show' or 'hide'.
   * @param bool|null $youtube
   *   YouTube's caption flag, or NULL when YouTube could not be asked.
   * @param bool $manual
   *   The editor's "accurate captions" checkbox.
   */
  public static function showCc(string $mode, ?bool $youtube, bool $manual): bool {
    return match ($mode) {
      'show' => TRUE,
      'hide' => FALSE,
      default => $youtube ?? $manual,
    };
  }

  /**
   * Returns a safe link (absolute http(s) or a local path), or NULL.
   */
  public static function cleanLink(string $value): ?string {
    $value = trim($value);
    if ($value === '' || preg_match('/[\s"\'<>\\\\]/', $value)) {
      return NULL;
    }
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      try {
        return Url::fromUserInput($value)->toString();
      }
      catch (\InvalidArgumentException) {
        return NULL;
      }
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], TRUE) && UrlHelper::isValid($value, TRUE)) {
      return $value;
    }
    return NULL;
  }

  /**
   * Returns YouTube's own thumbnails for a video.
   *
   * The 320×180 "mqdefault" and 480×360 "hqdefault" (letterboxed; cropped to
   * 16:9 in CSS) exist for every video; the 640 and 1280 wide versions only
   * for some, so they are added only when hasHdThumbnail() found them.
   */
  public function youtubeThumb(string $id, ?bool $hd = NULL): array {
    $base = 'https://img.youtube.com/vi/' . $id . '/';
    $srcset = [$base . 'mqdefault.jpg 320w', $base . 'hqdefault.jpg 480w'];
    if ($hd ?? $this->hasHdThumbnail($id)) {
      $srcset[] = $base . 'sddefault.jpg 640w';
      $srcset[] = $base . 'maxresdefault.jpg 1280w';
    }
    return [
      'src' => $base . 'hqdefault.jpg',
      'srcset' => implode(', ', $srcset),
      'small' => $base . 'mqdefault.jpg',
      'width' => 480,
      'height' => 360,
    ];
  }

  /**
   * Whether YouTube has the 1280×720 thumbnail for a video.
   *
   * Checked once with a short HEAD request (when the block is saved, or on
   * first render) and cached; any failure counts as "no".
   */
  public function hasHdThumbnail(string $id): bool {
    if (!preg_match(YouTubeUrl::ID_PATTERN, $id)) {
      return FALSE;
    }
    $cid = 'responsive_youtube_gallery:hd:' . $id;
    if ($cached = $this->cache->get($cid)) {
      return (bool) $cached->data;
    }
    $found = FALSE;
    $expire = 3600;
    try {
      $response = $this->httpClient->request('HEAD', 'https://img.youtube.com/vi/' . $id . '/maxresdefault.jpg', [
        'timeout' => 3,
        'connect_timeout' => 2,
        'http_errors' => FALSE,
        'allow_redirects' => FALSE,
      ]);
      $found = $response->getStatusCode() === 200;
      $expire = $found ? 30 * 86400 : 86400;
    }
    catch (\Throwable $e) {
      $this->logger->notice('Could not check the YouTube thumbnail for @id: @message', [
        '@id' => $id,
        '@message' => $e->getMessage(),
      ]);
    }
    $this->cache->set($cid, $found, time() + $expire, ['responsive_youtube_gallery_thumbnails']);
    return $found;
  }

  /**
   * Returns poster sources from an image media item, or NULL.
   *
   * The image comes from, in order: the local image file (core Image media,
   * Acquia DAM with "Download and sync assets"); for Acquia DAM images in
   * embed mode, the Widen CDN; the media thumbnail. When there is none, or
   * the file is missing, it is logged and NULL is returned so the YouTube
   * thumbnail is used instead of a broken image.
   */
  public function posterThumb(MediaInterface $media, CacheableMetadata $cacheability): ?array {
    $cacheability->addCacheableDependency($media);
    $type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
    if (!$type instanceof MediaTypeInterface) {
      return NULL;
    }
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    $field_name = $this->localImageFieldName($type);
    $image = ($field_name !== NULL && $media->hasField($field_name)) ? $media->get($field_name)->first() : NULL;
    if ($image instanceof FileItem && $image->entity instanceof FileInterface) {
      if ($this->fileIsReadable($image->entity)) {
        return $this->fileThumb($image, $cacheability);
      }
      $this->logger->warning('Poster media @id (@bundle) "@label": the image file @uri is missing or unreadable.', $context + ['@uri' => $image->entity->getFileUri()]);
    }
    if ($this->isDamImageType($type)) {
      $thumb = $this->damThumb($media, $cacheability);
      if ($thumb !== NULL) {
        return $thumb;
      }
    }
    $thumbnail = $media->get('thumbnail')->first();
    if ($thumbnail instanceof FileItem && $thumbnail->entity instanceof FileInterface && $this->fileIsReadable($thumbnail->entity)) {
      return $this->fileThumb($thumbnail, $cacheability);
    }
    $this->logger->warning('Poster media @id (@bundle) "@label" has no usable image; the YouTube thumbnail is used.', $context);
    return NULL;
  }

  /**
   * Whether a file exists and can be read (local stream wrappers only).
   */
  public function fileIsReadable(FileInterface $file): bool {
    $uri = (string) $file->getFileUri();
    $scheme = $uri !== '' ? StreamWrapperManager::getScheme($uri) : FALSE;
    $wrapper = $scheme ? $this->streamWrapperManager->getViaScheme($scheme) : FALSE;
    if (!$wrapper) {
      return FALSE;
    }
    // Remote stream wrappers (for example acquia-dam://) cannot be checked
    // cheaply; trust them.
    if (!($wrapper::getType() & StreamWrapperInterface::LOCAL)) {
      return TRUE;
    }
    return @is_file($uri) && @is_readable($uri);
  }

  /**
   * Builds poster sources from a local image file item.
   */
  private function fileThumb(FileItem $image, CacheableMetadata $cacheability): ?array {
    /** @var \Drupal\file\FileInterface $file */
    $file = $image->entity;
    $access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access)->addCacheableDependency($file);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $uri = (string) $file->getFileUri();
    $sources = [];
    foreach (static::POSTER_STYLES as $style_id) {
      $style = $this->style($style_id);
      // Formats image styles cannot change (for example SVG) use the file.
      if (!$style || !$style->supportsUri($uri)) {
        continue;
      }
      $cacheability->addCacheableDependency($style);
      $dimensions = [
        'width' => $image->get('width')->getValue(),
        'height' => $image->get('height')->getValue(),
      ];
      $style->transformDimensions($dimensions, $uri);
      $sources[] = [
        'url' => $this->fileUrlGenerator->transformRelative($style->buildUrl($uri)),
        'width' => (int) ($dimensions['width'] ?? 0),
      ];
    }
    if (!$sources) {
      $url = $this->fileUrlGenerator->generateString($uri);
      return ['src' => $url, 'small' => $url, 'width' => 1600, 'height' => 900];
    }
    return $this->thumbFromSources($sources);
  }

  /**
   * Builds poster sources for an Acquia DAM image from the Widen CDN.
   *
   * The original URL comes from Acquia DAM's own stream wrapper
   * (acquia-dam://ASSET/VERSION); the 16:9 poster styles are mapped to
   * Widen's crop=yes&k=ANCHOR&w=&h= the way Acquia DAM maps
   * "image_scale_and_crop".
   */
  private function damThumb(MediaInterface $media, CacheableMetadata $cacheability): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    if ($asset_id === '') {
      $this->logger->warning('Poster Acquia DAM media @id (@bundle) "@label" has no asset id.', $context);
      return NULL;
    }
    try {
      $version_id = trim((string) $media->get($field)->version_id);
      if ($version_id === '') {
        $version_id = (string) ($media->getSource()->getMetadata($media, 'version_id') ?? '');
      }
      $original = $this->fileUrlGenerator->generateString('acquia-dam://' . $asset_id . ($version_id !== '' ? '/' . $version_id : ''));
    }
    catch (\Throwable $e) {
      $this->logger->warning('Poster Acquia DAM media @id (@bundle) "@label" could not be loaded from the DAM: @message', $context + ['@message' => $e->getMessage()]);
      return NULL;
    }
    // Acquia DAM returns an empty URL when the asset is gone (404).
    if (!preg_match('#^https://#', $original)) {
      $this->logger->warning('Poster Acquia DAM media @id (@bundle) "@label": the asset was not found in the DAM.', $context);
      return NULL;
    }
    // The tag Acquia DAM invalidates when it syncs a new asset version.
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset_id]);
    $anchors = [
      'left-top' => 'nw',
      'center-top' => 'n',
      'right-top' => 'ne',
      'left-center' => 'w',
      'center-center' => 'c',
      'right-center' => 'e',
      'left-bottom' => 'sw',
      'center-bottom' => 's',
      'right-bottom' => 'se',
    ];
    $sources = [];
    foreach (static::POSTER_STYLES as $style_id) {
      $style = $this->style($style_id);
      if (!$style) {
        continue;
      }
      $cacheability->addCacheableDependency($style);
      // The poster styles crop to a fixed 16:9 size, whatever the original.
      $dimensions = ['width' => 1600, 'height' => 900];
      $style->transformDimensions($dimensions, 'acquia-dam://style.png');
      $w = (int) ($dimensions['width'] ?? 0);
      $h = (int) ($dimensions['height'] ?? 0);
      if ($w <= 0 || $h <= 0) {
        continue;
      }
      $query = ['w' => (string) $w];
      foreach ($style->getEffects() as $effect) {
        $configuration = $effect->getConfiguration();
        if (str_contains((string) $configuration['id'], 'crop')) {
          $query = [
            'crop' => 'yes',
            'k' => $anchors[$configuration['data']['anchor'] ?? ''] ?? 'c',
            'w' => (string) $w,
            'h' => (string) $h,
          ];
        }
      }
      $sources[] = ['url' => (string) Uri::withQueryValues(new Uri($original), $query), 'width' => $w];
    }
    if (!$sources) {
      return ['src' => $original, 'small' => $original, 'width' => 1600, 'height' => 900];
    }
    return $this->thumbFromSources($sources);
  }

  /**
   * Builds the thumb array from poster sources, smallest first.
   *
   * @param array<int, array{url: string, width: int}> $sources
   *   Poster sources.
   */
  private function thumbFromSources(array $sources): array {
    $srcset = [];
    foreach ($sources as $source) {
      if ($source['width'] > 0) {
        $srcset[$source['width']] = $source['url'] . ' ' . $source['width'] . 'w';
      }
    }
    ksort($srcset);
    $thumb = [
      'src' => $sources[0]['url'],
      'small' => $sources[0]['url'],
      'width' => 640,
      'height' => 360,
    ];
    if (count($srcset) > 1) {
      $thumb['srcset'] = implode(', ', $srcset);
    }
    return $thumb;
  }

  /**
   * Returns config dependencies on the poster image styles that exist.
   *
   * @return string[]
   *   Config dependency names.
   */
  public function styleDependencies(): array {
    $names = [];
    foreach (static::POSTER_STYLES as $id) {
      if ($style = $this->style($id)) {
        $names[] = $style->getConfigDependencyName();
      }
    }
    return $names;
  }

  /**
   * Loads an image style once.
   */
  private function style(string $id): ?ImageStyleInterface {
    if (!array_key_exists($id, $this->styles)) {
      $style = $this->entityTypeManager->getStorage('image_style')->load($id);
      $this->styles[$id] = $style instanceof ImageStyleInterface ? $style : FALSE;
    }
    return $this->styles[$id] ?: NULL;
  }

  /**
   * Returns the ids of media types that can be used as posters.
   *
   * Every media type whose source is an image: core Image media, Acquia DAM
   * images (in embed or "Download and sync assets" mode) and any other
   * source whose source field is an image field. Detected, never hardcoded.
   *
   * @return string[]
   *   Media type ids keyed by id.
   */
  public function posterMediaTypes(): array {
    $ids = [];
    if (!$this->moduleHandler->moduleExists('media')) {
      return $ids;
    }
    foreach ($this->entityTypeManager->getStorage('media_type')->loadMultiple() as $id => $type) {
      if ($this->isImageMediaType($type)) {
        $ids[(string) $id] = (string) $id;
      }
    }
    ksort($ids);
    return $ids;
  }

  /**
   * Returns the poster media types (1.0.0 name, kept for compatibility).
   *
   * Use posterMediaTypes() in new code.
   *
   * @return string[]
   *   Media type ids keyed by id.
   */
  public function localImageMediaTypes(): array {
    return $this->posterMediaTypes();
  }

  /**
   * Whether a media type holds images.
   */
  public function isImageMediaType(MediaTypeInterface $type): bool {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      // A source plugin from an uninstalled module.
      return FALSE;
    }
    if ($source instanceof Image || $this->isDamImageType($type)) {
      return TRUE;
    }
    $definition = $source->getSourceFieldDefinition($type);
    return $definition !== NULL && $definition->getType() === 'image';
  }

  /**
   * Whether a media type uses the Acquia DAM image source.
   */
  public function isDamImageType(MediaTypeInterface $type): bool {
    return $type->get('source') === static::DAM_IMAGE_SOURCE;
  }

  /**
   * Returns the image field holding a media type's local file.
   *
   * Core Image media use their source field; Acquia DAM images with
   * "Download and sync assets" expose it through getLocalFileAssetField().
   */
  public function localImageFieldName(MediaTypeInterface $type): ?string {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      return NULL;
    }
    if ($source instanceof Image) {
      return $source->getSourceFieldDefinition($type)?->getName();
    }
    $definitions = $this->entityFieldManager->getFieldDefinitions('media', (string) $type->id());
    if (method_exists($source, 'getLocalFileAssetField')) {
      $configuration = $source->getConfiguration();
      if (array_key_exists('download_assets', $configuration) && !$configuration['download_assets']) {
        return NULL;
      }
      $field_name = (string) $source->getLocalFileAssetField();
      if ($field_name !== '' && isset($definitions[$field_name]) && $definitions[$field_name]->getType() === 'image') {
        return $field_name;
      }
      return NULL;
    }
    $field_name = $source->getSourceFieldDefinition($type)?->getName();
    if ($field_name !== NULL && isset($definitions[$field_name]) && $definitions[$field_name]->getType() === 'image') {
      return $field_name;
    }
    return NULL;
  }

  /**
   * Logs a warning about a video that could not be shown.
   */
  public function logInvalid(string $where, string $reason): void {
    $this->logger->warning('A video in @where was left out: @reason', ['@where' => $where, '@reason' => $reason]);
  }

  /**
   * Builds the gallery component render array.
   *
   * @param array $items
   *   Items from videoItem().
   * @param array $settings
   *   Display settings.
   * @param string $label
   *   The accessible name of the gallery.
   * @param string $id
   *   A stable id prefix (unique on the page).
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Cacheability of the items.
   * @param int $title_level
   *   Level (1-6) of the "Title and heading" heading above the gallery, or 0.
   */
  public function build(array $items, array $settings, string $label, string $id, CacheableMetadata $cacheability, int $title_level = 0): array {
    $settings = static::cleanSettings($settings);
    if ($title_level > 0 && $settings['heading_level'] !== 'p') {
      // Under a "Title and heading" heading, video titles are one level
      // below it (capped at h6), whatever was chosen for untitled galleries.
      $settings['heading_level'] = 'h' . min(6, $title_level + 1);
    }
    $element = [];
    $items = array_values(array_map(static fn(array $item) => array_diff_key($item, ['video_id' => TRUE]), $items));
    foreach ($items as &$item) {
      if (!$settings['show_length']) {
        unset($item['length']);
      }
      if (!$settings['show_cc']) {
        $item['cc'] = FALSE;
      }
      if ($settings['show_tags'] && !empty($item['tags'])) {
        $item['tags'] = array_slice(array_values((array) $item['tags']), 0, $settings['tags_max']);
      }
      else {
        unset($item['tags']);
      }
    }
    unset($item);
    if ($items) {
      $layout = $settings['layout'];
      $sizes = match ($layout) {
        'featured' => '(min-width: 64em) 60vw, 100vw',
        'carousel' => $this->sizes($settings['per_view_narrow'], $settings['per_view_medium'], $settings['per_view_wide']),
        default => $this->sizes($settings['columns_narrow'], $settings['columns_medium'], $settings['columns_wide']),
      };
      $eager = $layout === 'carousel' ? $settings['per_view_wide'] : ($layout === 'featured' ? 1 : min(4, $settings['columns_wide']));
      foreach ($items as $delta => &$item) {
        if (isset($item['thumb'])) {
          $item['thumb']['sizes'] = $sizes;
        }
        $item['eager'] = $delta < $eager;
      }
      unset($item);
      $classes = [];
      foreach (preg_split('/\s+/', $settings['extra_classes']) ?: [] as $class) {
        if ($class !== '') {
          $classes[] = Html::getClass($class);
        }
      }
      $element = [
        '#type' => 'component',
        '#component' => 'responsive_youtube_gallery:gallery',
        '#props' => [
          'gallery_id' => Html::getClass($id),
          'label' => $label !== '' ? $label : (string) $this->t('Video gallery'),
          'layout' => $layout,
          'items' => $items,
          'columns' => [
            'narrow' => $settings['columns_narrow'],
            'medium' => $settings['columns_medium'],
            'wide' => $settings['columns_wide'],
          ],
          'player' => $layout === 'featured' ? 'inline' : $settings['player'],
          'carousel' => [
            'per_view_narrow' => $settings['per_view_narrow'],
            'per_view_medium' => $settings['per_view_medium'],
            'per_view_wide' => $settings['per_view_wide'],
            'loop' => $settings['loop'],
            'picker' => $settings['picker'],
          ],
          'show_descriptions' => $settings['show_descriptions'],
          'heading_level' => $settings['heading_level'],
          // A palette accent (1.6.0) is the "block" theme plus one inline
          // --meck-block-accent; theme names keep their classes.
          'theme' => ComponentColors::isRef($settings['theme']) ? 'block' : $settings['theme'],
          'block_style' => ComponentColors::isRef($settings['theme']) ? ComponentColors::blockStyle(['accent' => $settings['theme']]) : '',
          'corners' => $settings['corners'],
          'buttons' => $this->buttons($settings, $classes),
          'play' => static::play($settings['button_color_play']),
          'extra_classes' => $classes,
        ],
      ];
      if (!ButtonStyles::themeHasMeckButtons()) {
        $element['#attached']['library'][] = 'responsive_youtube_gallery/button_fallback';
      }
      $cacheability->addCacheContexts(['theme']);
    }
    $cacheability->applyTo($element);
    return $element;
  }

  /**
   * Classes and color properties for each text button group.
   *
   * @param array $settings
   *   Clean display settings.
   * @param string[] $classes
   *   Extra classes on the gallery (a meck background class is checked).
   *
   * @return array<string, array{classes: list<string>, style: string}>
   *   Button props keyed by group.
   */
  private function buttons(array $settings, array $classes): array {
    $background = '#ffffff';
    foreach ($classes as $class) {
      $background = static::BACKGROUNDS[$class] ?? $background;
    }
    $out = [];
    foreach (static::BUTTONS as $key) {
      $out[$key] = ButtonStyles::build($settings['button_style_' . $key], $settings['button_color_' . $key], 'ryg', $key === 'player' ? static::PLAYER_BACKGROUND : $background);
    }
    return $out;
  }

  /**
   * The Play button look: the site Primary button in a color.
   *
   * Always sets the color custom properties, because the pill sits inside the
   * cover link or button, so the theme's own :hover never fits it.
   *
   * @param string $color
   *   A ButtonStyles color key, or '' for the theme color (#d93838).
   *
   * @return array{classes: list<string>, style: string}
   *   Pill classes and the custom properties for the gallery wrapper.
   */
  public static function play(string $color): array {
    $color = ButtonStyles::color($color);
    $hex = $color === '' ? ButtonStyles::THEME_COLOR : ButtonStyles::COLORS[$color]['hex'];
    $vars = ButtonStyles::vars('primary', $hex) + [
      'on-white' => ButtonStyles::ratio($hex, '#ffffff') >= ButtonStyles::MIN_TEXT ? $hex : ButtonStyles::DARK_TEXT,
    ];
    $css = '';
    foreach ($vars as $name => $value) {
      $css .= '--ryg-play-' . $name . ':' . $value . ';';
    }
    if ($color === '') {
      // 1.6.5: left on the theme color, the pill is a Meck Buttons Solid
      // Orange button (colors from the Meck Buttons styles), not the
      // theme's usa-button.
      return ['classes' => ['meck-button', 'meck-button--solid', 'meck-button--orange'], 'style' => ''];
    }
    $classes = ['usa-button', 'usa-button--secondary', 'ryg__pill--' . $color];
    return ['classes' => $classes, 'style' => $css];
  }

  /**
   * Returns a "sizes" attribute for a number of columns per breakpoint.
   */
  private function sizes(int $narrow, int $medium, int $wide): string {
    return sprintf('(min-width: 64em) %dvw, (min-width: 40em) %dvw, %dvw', (int) ceil(100 / $wide), (int) ceil(100 / $medium), (int) ceil(100 / $narrow));
  }

}
