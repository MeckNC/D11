<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\StreamWrapper\StreamWrapperInterface;
use Drupal\Core\StreamWrapper\StreamWrapperManager;
use Drupal\Core\StreamWrapper\StreamWrapperManagerInterface;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\file\FileInterface;
use Drupal\file\Plugin\Field\FieldType\FileItem;
use Drupal\image\ImageStyleInterface;
use Drupal\meck_component_base\ComponentColors;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageFocus;
use Drupal\media\MediaTypeInterface;
use Drupal\media\Plugin\media\Source\Image;
use GuzzleHttp\Psr7\Uri;
use Psr\Log\LoggerInterface;

/**
 * Builds gallery render arrays, image sources and the shared settings form.
 *
 * Used by the image formatter, the media formatter and the Layout Builder
 * block so all three render the same accessible component.
 */
final class GalleryBuilder {

  use StringTranslationTrait;

  /**
   * Image styles (shipped in config/optional) per crop, smallest first.
   */
  public const STYLE_SETS = [
    'natural' => ['rpg_natural_480', 'rpg_natural_960', 'rpg_natural_1600'],
    'square' => ['rpg_square_400', 'rpg_square_800'],
    'landscape' => ['rpg_landscape_480', 'rpg_landscape_960'],
  ];

  /**
   * Image styles used for the lightbox image.
   */
  public const LIGHTBOX_STYLES = ['rpg_natural_960', 'rpg_natural_1600'];

  /**
   * The Acquia DAM image media source plugin id.
   */
  public const DAM_IMAGE_SOURCE = 'acquia_dam_asset:image';

  /**
   * The Acquia DAM source field (MediaSourceField::SOURCE_FIELD_NAME).
   */
  public const DAM_SOURCE_FIELD = 'acquia_dam_asset_id';

  /**
   * The Acquia DAM alt text field (ImageAltTextField).
   */
  public const DAM_ALT_FIELD = 'acquia_dam_alt_text';

  /**
   * Button colour keys saved by 1.0.x, mapped to the meck theme values.
   */
  public const LEGACY_THEMES = [
    'purple' => 'primary-color-purple',
    'teal' => 'primary-color-teal',
    'neutral' => 'text-color-black',
  ];

  /**
   * Loaded image styles, keyed by id (FALSE when missing).
   *
   * @var array<string, \Drupal\image\ImageStyleInterface|false>
   */
  private array $styles = [];

  /**
   * Widen asset data by "asset/version", for this request.
   */
  private array $damAssets = [];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly EntityFieldManagerInterface $entityFieldManager,
    private readonly FileUrlGeneratorInterface $fileUrlGenerator,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly LoggerInterface $logger,
    TranslationInterface $string_translation,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StreamWrapperManagerInterface $streamWrapperManager,
  ) {
    $this->setStringTranslation($string_translation);
  }

  /**
   * Default display settings shared by the formatters and the block.
   */
  public static function defaultSettings(): array {
    return [
      'layout' => 'grid',
      'columns_narrow' => 1,
      'columns_medium' => 2,
      'columns_wide' => 3,
      'aspect' => 'square',
      'lightbox' => TRUE,
      'show_captions' => TRUE,
      'show_credit' => TRUE,
      'credit_display' => 'both',
      'corners' => 'rounded',
      'show_count' => TRUE,
      'download' => TRUE,
      'per_view_narrow' => 1,
      'per_view_medium' => 1,
      'per_view_wide' => 1,
      'loop' => FALSE,
      'autoplay' => FALSE,
      'interval' => 7,
      'picker' => TRUE,
      'theme' => 'primary-color-purple',
      'extra_classes' => '',
    ];
  }

  /**
   * Default settings for media sources (media formatter and block).
   */
  public static function defaultMediaSettings(): array {
    return [
      'caption_source' => '_title',
      'credit_field' => '',
      'missing_file' => 'thumbnail',
    ];
  }

  /**
   * Builds the shared display settings form elements.
   *
   * @param array $settings
   *   Current settings.
   * @param string $name_suffix
   *   The end of the form name of the parent of these elements, used for
   *   #states, for example "[gallery]" or "[settings]". Elements are flat so
   *   the same form works in Field UI and in Layout Builder field blocks.
   */
  public function settingsForm(array $settings, string $name_suffix): array {
    $settings += static::defaultSettings();
    $layout = ':input[name$="' . $name_suffix . '[layout]"]';
    $not_carousel = ['visible' => [$layout => ['!value' => 'carousel']]];
    $carousel = ['visible' => [$layout => ['value' => 'carousel']]];
    $autoplay = [
      'visible' => [
        $layout => ['value' => 'carousel'],
        ':input[name$="' . $name_suffix . '[autoplay]"]' => ['checked' => TRUE],
      ],
    ];
    $numbers = fn (int $max): array => array_combine(range(1, $max), range(1, $max));

    $is = fn (string $value): array => [$layout => ['value' => $value]];
    $element['layout'] = [
      '#type' => 'radios',
      '#title' => $this->t('Layout'),
      '#options' => static::layoutOptions(),
      '#description' => $this->t('All layouts read and tab in the same order as the Images list.'),
      '#default_value' => $settings['layout'],
      '#attributes' => ['class' => ['rpg-layout-cards']],
      '#wrapper_attributes' => ['class' => ['rpg-layout-cards-wrapper']],
      '#attached' => ['library' => ['responsive_photo_gallery/settings_form']],
      '#weight' => 0,
    ];
    // Picture cards: a small drawing of each layout and a short description.
    foreach (static::layoutDescriptions() as $key => $description) {
      $element['layout'][$key] = [
        '#description' => $description,
        '#wrapper_attributes' => ['class' => ['rpg-layout-card', 'rpg-layout-card--' . str_replace('_', '-', $key)]],
      ];
    }
    $breakpoints = [
      'narrow' => $this->t('Narrow (under 480px)'),
      'medium' => $this->t('Medium (480–767px)'),
      'wide' => $this->t('Wide (768px and up)'),
    ];
    foreach ($breakpoints as $key => $title) {
      $element['columns_' . $key] = [
        '#type' => 'select',
        '#title' => $title,
        '#options' => $numbers(6),
        '#default_value' => $settings['columns_' . $key],
        '#states' => ['invisible' => [$is('carousel'), 'or', $is('featured_strip')]],
        '#weight' => 1,
      ];
    }
    $element['aspect'] = [
      '#type' => 'radios',
      '#title' => $this->t('Image shape'),
      '#description' => $this->t('Masonry always uses the natural shape. The large photo in “Featured (large photo with thumbnails)” is always 16:9.'),
      '#weight' => 2,
      '#options' => [
        'square' => $this->t('Square crop'),
        'landscape' => $this->t('4:3 crop'),
        'natural' => $this->t('Natural (no crop)'),
      ],
      '#default_value' => $settings['aspect'],
    ];
    $element['aspect']['#states'] = ['invisible' => [$is('masonry'), 'or', $is('featured_strip')]];
    $element['corners'] = [
      '#type' => 'select',
      '#title' => $this->t('Corner style'),
      '#description' => $this->t('Corners of the photos and the overlay photo. Rounded (12 pixels) is the default, the same as the YouTube gallery and the live stream player.'),
      '#options' => [
        'rounded' => $this->t('Rounded'),
        'square' => $this->t('Square'),
      ],
      '#default_value' => $settings['corners'],
      '#weight' => 3,
    ];
    $element['show_count'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the number of photos above the gallery'),
      '#description' => $this->t('For example “12 photos”.'),
      '#default_value' => $settings['show_count'],
      '#weight' => 4,
    ];
    $element['lightbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open photos in an overlay'),
      '#description' => $this->t('An accessible dialog with the larger photo, caption, “Photo 3 of 12” counter, Previous/Next buttons that show the next caption, and arrow keys and swipe. Not used by the carousel.'),
      '#default_value' => $settings['lightbox'],
      '#states' => $not_carousel,
      '#weight' => 5,
    ];
    $element['show_captions'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show captions under the photos'),
      '#description' => $this->t('Captions are always shown in the overlay and in carousel slides.'),
      '#default_value' => $settings['show_captions'],
      '#states' => $not_carousel,
      '#weight' => 6,
    ];
    $element['credit_display'] = [
      '#type' => 'radios',
      '#title' => $this->t('Photo credits'),
      '#description' => $this->t('Credits fill in automatically from Widen’s Credit or Photographer metadata. Media Library photos use the credit field below. Type in a photo’s Photo credit box to change it.'),
      '#options' => [
        'both' => $this->t('In the overlay and under each photo'),
        'overlay' => $this->t('Only in the overlay'),
        'none' => $this->t('Don’t show'),
      ],
      '#default_value' => static::creditDisplay($settings),
      '#weight' => 7,
    ];
    $element['download'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add a Download link in the overlay'),
      '#description' => $this->t('Links to the full-size original. The link says the file type and size when known, for example “Download full size (JPG, 1.1 MB)”. Leave off for photos the county can’t share.'),
      '#default_value' => $settings['download'],
      '#states' => [
        'visible' => [
          $layout => ['!value' => 'carousel'],
          ':input[name$="' . $name_suffix . '[lightbox]"]' => ['checked' => TRUE],
        ],
      ],
      '#weight' => 9,
    ];
    $per_view = [
      'narrow' => $this->t('Slides per view, narrow'),
      'medium' => $this->t('Slides per view, medium'),
      'wide' => $this->t('Slides per view, wide'),
    ];
    foreach ($per_view as $key => $title) {
      $element['per_view_' . $key] = [
        '#type' => 'select',
        '#title' => $title,
        '#options' => $numbers(4),
        '#default_value' => $settings['per_view_' . $key],
        '#states' => $carousel,
        '#weight' => 10,
      ];
    }
    $element['picker'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show numbered slide buttons'),
      '#default_value' => $settings['picker'],
      '#states' => $carousel,
      '#weight' => 11,
    ];
    $element['loop'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Loop (Next on the last slide goes back to the first)'),
      '#default_value' => $settings['loop'],
      '#states' => $carousel,
      '#weight' => 11,
    ];
    $element['autoplay'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Rotate slides automatically'),
      '#description' => $this->t('Off by default and not recommended. Adds a Pause/Play button first in the tab order; rotation stops when a mouse pointer or keyboard focus enters the carousel and only restarts with Play. Never starts for visitors who prefer reduced motion.'),
      '#default_value' => $settings['autoplay'],
      '#states' => $carousel,
      '#weight' => 11,
    ];
    $element['interval'] = [
      '#type' => 'number',
      '#title' => $this->t('Seconds per slide'),
      '#min' => 5,
      '#max' => 20,
      '#default_value' => $settings['interval'],
      '#states' => $autoplay,
      '#weight' => 11,
    ];
    $element['theme'] = [
      '#type' => 'select',
      '#title' => $this->t('Button color'),
      '#options' => [
        'primary-color-purple' => $this->t('Purple'),
        'primary-color-teal' => $this->t('Teal'),
        'text-color-black' => $this->t('Black'),
      ],
      '#default_value' => static::LEGACY_THEMES[$settings['theme']] ?? $settings['theme'],
      '#weight' => 20,
    ];
    // MeckNC Colors swatch picker (meck_component_base 1.4.2): the same
    // three colors, saved as the same theme names.
    $keep = array_flip(['#title', '#description', '#weight']);
    $theme = $element['theme'];
    // 1.4.0: every visible palette color that reaches 4.5:1 on white (the
    // color fills buttons under white text), saved as a ref.
    $names = array_keys($theme['#options']);
    $element['theme'] = ComponentColors::element('accent', $theme['#default_value'], array_intersect_key($theme, $keep) + [
      '#refs' => ComponentColors::textRefs('accent', $names),
    ], FALSE, $names, TRUE) ?? $theme;
    $element['extra_classes'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Extra CSS classes (site staff only)'),
      '#description' => $this->t('Optional, separated by spaces, for example <code>bg-meckco-color-faded-purple</code>.'),
      // Site staff only (Optimizer: no CSS class names for editors). The
      // saved value is kept when the field is hidden.
      '#access' => \Drupal::currentUser()->hasPermission('administer site configuration'),
      '#default_value' => $settings['extra_classes'],
      '#maxlength' => 255,
      '#weight' => 21,
    ];
    return $element;
  }

  /**
   * The layouts, in the order editors see them.
   *
   * "featured" keeps its 1.2 meaning (the first photo as a big tile) so
   * saved galleries look the same; "featured_strip" is the 1.3 layout.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Labels keyed by layout.
   */
  public static function layoutOptions(): array {
    return [
      'grid' => new TranslatableMarkup('Grid'),
      'masonry' => new TranslatableMarkup('Masonry'),
      'featured_strip' => new TranslatableMarkup('Featured (large photo with thumbnails)'),
      'featured' => new TranslatableMarkup('Big first tile'),
      'carousel' => new TranslatableMarkup('Carousel'),
    ];
  }

  /**
   * Short descriptions for the layout picture cards.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Descriptions keyed by layout.
   */
  public static function layoutDescriptions(): array {
    return [
      'grid' => new TranslatableMarkup('Default. Same-size tiles.'),
      'masonry' => new TranslatableMarkup('Keeps each photo’s shape.'),
      'featured_strip' => new TranslatableMarkup('One large photo, thumbnails underneath.'),
      'featured' => new TranslatableMarkup('The first photo as a big tile beside the others (the 1.2 “Featured”).'),
      'carousel' => new TranslatableMarkup('One slide at a time.'),
    ];
  }

  /**
   * Where photo credits show: "both", "overlay" or "none".
   *
   * Settings saved before 1.3 only have the "show_credit" checkbox.
   */
  public static function creditDisplay(array $settings): string {
    $value = $settings['credit_display'] ?? NULL;
    if (!is_string($value) || !in_array($value, ['both', 'overlay', 'none'], TRUE)) {
      $value = array_key_exists('show_credit', $settings) && !$settings['show_credit'] ? 'none' : 'both';
    }
    return $value;
  }

  /**
   * Cleans submitted display settings.
   */
  public static function cleanSettings(array $values): array {
    $defaults = static::defaultSettings();
    $values['credit_display'] = static::creditDisplay($values);
    $settings = [];
    foreach ($defaults as $key => $default) {
      $value = $values[$key] ?? $default;
      $settings[$key] = match (TRUE) {
        is_bool($default) => (bool) $value,
        is_int($default) => (int) $value,
        default => (string) $value,
      };
    }
    foreach (['columns_narrow', 'columns_medium', 'columns_wide'] as $key) {
      $settings[$key] = max(1, min(6, $settings[$key]));
    }
    foreach (['per_view_narrow', 'per_view_medium', 'per_view_wide'] as $key) {
      $settings[$key] = max(1, min(4, $settings[$key]));
    }
    $settings['interval'] = max(5, min(20, $settings['interval']));
    if (!isset(static::layoutOptions()[$settings['layout']])) {
      $settings['layout'] = 'grid';
    }
    if (!in_array($settings['corners'], ['rounded', 'square'], TRUE)) {
      $settings['corners'] = 'rounded';
    }
    // Kept for code that reads the 1.2 checkbox.
    $settings['show_credit'] = $settings['credit_display'] !== 'none';
    if (!isset(static::STYLE_SETS[$settings['aspect']])) {
      $settings['aspect'] = 'square';
    }
    $settings['theme'] = static::LEGACY_THEMES[$settings['theme']] ?? $settings['theme'];
    // The MeckNC Colors picker submits palette refs ("county_2020/teal").
    if (is_string($settings['theme']) && !in_array($settings['theme'], static::LEGACY_THEMES, TRUE)) {
      $settings['theme'] = ComponentColors::key($settings['theme'], 'accent', FALSE, array_values(static::LEGACY_THEMES)) ?: $settings['theme'];
    }
    if (!in_array($settings['theme'], static::LEGACY_THEMES, TRUE) && !(ComponentColors::isRef($settings['theme']) && ComponentColors::textOk($settings['theme']) && ComponentColors::cssValue($settings['theme']) !== NULL)) {
      $settings['theme'] = 'primary-color-purple';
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
    $layouts = static::layoutOptions();
    $summary[] = $this->t('Layout: @layout', ['@layout' => $layouts[$settings['layout']]]);
    if ($settings['layout'] === 'carousel') {
      $summary[] = $this->t('Slides per view: @n / @m / @w', [
        '@n' => $settings['per_view_narrow'],
        '@m' => $settings['per_view_medium'],
        '@w' => $settings['per_view_wide'],
      ]);
      $summary[] = $settings['autoplay'] ? $this->t('Rotates every @s seconds (with Pause button)', ['@s' => $settings['interval']]) : $this->t('No automatic rotation');
    }
    else {
      $summary[] = $this->t('Columns: @n / @m / @w', [
        '@n' => $settings['columns_narrow'],
        '@m' => $settings['columns_medium'],
        '@w' => $settings['columns_wide'],
      ]);
      $summary[] = $settings['lightbox'] ? ($settings['download'] ? $this->t('Overlay on, with Download link') : $this->t('Overlay on')) : $this->t('Overlay off');
    }
    $summary[] = $settings['corners'] === 'square' ? $this->t('Square corners') : $this->t('Rounded corners');
    $credits = [
      'both' => $this->t('Credits in the overlay and under each photo'),
      'overlay' => $this->t('Credits only in the overlay'),
      'none' => $this->t('No credits'),
    ];
    $summary[] = $credits[$settings['credit_display']];
    return $summary;
  }

  /**
   * Builds one gallery item from an image file.
   *
   * @param \Drupal\file\FileInterface $file
   *   The image file. Access must be checked by the caller.
   * @param int|null $width
   *   The original width, if known.
   * @param int|null $height
   *   The original height, if known.
   * @param string $alt
   *   Alternative text.
   * @param string $caption
   *   Visible caption.
   * @param string $credit
   *   Photo credit.
   * @param array $settings
   *   Display settings.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   * @param bool $download
   *   Whether the overlay offers a Download full-size link for this image.
   *
   * @return array
   *   A component item.
   */
  public function imageItem(FileInterface $file, ?int $width, ?int $height, string $alt, string $caption, string $credit, array $settings, CacheableMetadata $cacheability, bool $download = TRUE): array {
    $settings = static::cleanSettings($settings);
    $uri = (string) $file->getFileUri();
    $cacheability->addCacheableDependency($file);
    $aspect = $settings['layout'] === 'masonry' ? 'natural' : $settings['aspect'];
    $sources = $this->sources($uri, $width, $height, static::STYLE_SETS[$aspect], $cacheability);
    $full = $this->sources($uri, $width, $height, static::LIGHTBOX_STYLES, $cacheability);
    $original = [];
    if ($download && $settings['download']) {
      try {
        $original = [
          'url' => $this->fileUrlGenerator->generateString($uri),
          'meta' => static::downloadMeta((string) pathinfo($file->getFilename() ?: $uri, PATHINFO_EXTENSION), $file->getSize() ? (int) $file->getSize() : NULL),
        ];
      }
      catch (\Throwable) {
        $original = [];
      }
    }
    return $this->itemFromSources($sources, $full, $alt, $caption, $credit, $settings, $original);
  }

  /**
   * Returns the file type and size for the Download link, e.g. "JPG, 1.1 MB".
   */
  public static function downloadMeta(string $type, ?int $bytes): string {
    $type = strtoupper(trim($type, ". \t"));
    $type = ['JPEG' => 'JPG', 'TIFF' => 'TIF'][$type] ?? $type;
    $parts = [];
    if ($type !== '' && preg_match('/^[A-Z0-9]{2,5}$/', $type)) {
      $parts[] = $type;
    }
    if ($bytes !== NULL && $bytes > 0) {
      $parts[] = static::formatSize($bytes);
    }
    return implode(', ', $parts);
  }

  /**
   * Formats a file size: "850 KB" below 1 MB, otherwise "1.1 MB".
   */
  public static function formatSize(int $bytes): string {
    if ($bytes < 1024 * 1024) {
      return (string) new TranslatableMarkup('@size KB', ['@size' => max(1, (int) round($bytes / 1024))]);
    }
    return (string) new TranslatableMarkup('@size MB', ['@size' => number_format($bytes / (1024 * 1024), 1)]);
  }

  /**
   * Builds a component item from gallery and lightbox sources.
   */
  private function itemFromSources(array $sources, array $full, string $alt, string $caption, string $credit, array $settings, array $original = []): array {
    $default = $sources[(int) floor((count($sources) - 1) / 2)];
    $largest = end($full);
    $item = [
      'src' => $default['url'],
      'alt' => $alt,
      'caption' => $caption,
      'credit' => $settings['credit_display'] !== 'none' ? $credit : '',
      'full_src' => $largest['url'],
    ];
    if (!empty($original['url']) && $settings['download'] && $settings['lightbox']) {
      $item['download_url'] = $original['url'];
      if (!empty($original['meta'])) {
        $item['download_meta'] = $original['meta'];
      }
    }
    if (count($sources) > 1) {
      $item['srcset'] = implode(', ', array_map(fn ($s) => $s['url'] . ' ' . $s['width'] . 'w', $sources));
    }
    if (count($full) > 1) {
      $item['full_srcset'] = implode(', ', array_map(fn ($s) => $s['url'] . ' ' . $s['width'] . 'w', $full));
    }
    if ($default['width'] && $default['height']) {
      $item['width'] = $default['width'];
      $item['height'] = $default['height'];
    }
    if ($largest['width'] && $largest['height']) {
      $item['full_width'] = $largest['width'];
      $item['full_height'] = $largest['height'];
    }
    return $item;
  }

  /**
   * Returns image style URLs and dimensions, deduplicated by width.
   *
   * Falls back to the original file when no style is available or the
   * image toolkit cannot derive the format (for example SVG).
   *
   * @return array<int, array{url: string, width: int, height: int}>
   *   Sources, smallest first.
   */
  private function sources(string $uri, ?int $width, ?int $height, array $style_ids, CacheableMetadata $cacheability): array {
    $sources = [];
    $unsized = NULL;
    foreach ($style_ids as $style_id) {
      $style = $this->style($style_id);
      if (!$style || !$style->supportsUri($uri)) {
        continue;
      }
      $cacheability->addCacheableDependency($style);
      $dimensions = ['width' => $width, 'height' => $height];
      $style->transformDimensions($dimensions, $uri);
      $source = [
        'url' => $this->fileUrlGenerator->transformRelative($style->buildUrl($uri)),
        'width' => (int) ($dimensions['width'] ?? 0),
        'height' => (int) ($dimensions['height'] ?? 0),
      ];
      if ($source['width'] > 0) {
        // Styles that do not upscale can produce the same width twice.
        $sources[$source['width']] ??= $source;
      }
      else {
        $unsized ??= $source;
      }
    }
    ksort($sources);
    if ($sources) {
      return array_values($sources);
    }
    return [
      $unsized ?? [
        'url' => $this->fileUrlGenerator->generateString($uri),
        'width' => (int) $width,
        'height' => (int) $height,
      ],
    ];
  }

  /**
   * Returns config dependencies on the gallery image styles that exist.
   *
   * @return string[]
   *   Config dependency names.
   */
  public function styleDependencies(): array {
    $names = [];
    foreach (array_merge(...array_values(static::STYLE_SETS)) as $id) {
      if ($style = $this->style($id)) {
        $names[] = $style->getConfigDependencyName();
      }
    }
    return array_values(array_unique($names));
  }

  /**
   * Logs a warning about an image without alternative text.
   */
  public function logMissingAlt(string $where): void {
    $this->logger->warning('An image in @where has no alternative text. Add alt text so screen reader users get the same information.', ['@where' => $where]);
  }

  /**
   * Logs a warning about an image file that is missing and was left out.
   */
  public function logMissingFile(string $where, string $uri): void {
    $this->logger->warning('An image in @where was left out of a photo gallery: the file @uri is missing or unreadable.', [
      '@where' => $where,
      '@uri' => $uri,
    ]);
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
   * Builds the gallery component render array.
   *
   * @param array $items
   *   Items from imageItem().
   * @param array $settings
   *   Display settings.
   * @param string $label
   *   The accessible name of the gallery.
   * @param string $id
   *   A stable id prefix (unique on the page).
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Cacheability of the items.
   * @param bool $editor_notes
   *   Whether to show editor-only notes (missing alt text warnings).
   */
  public function build(array $items, array $settings, string $label, string $id, CacheableMetadata $cacheability, bool $editor_notes = FALSE): array {
    $settings = static::cleanSettings($settings);
    $element = [];
    $items = array_values($items);
    if ($items) {
      $layout = $settings['layout'];
      $eager = match ($layout) {
        'carousel' => $settings['per_view_wide'],
        'featured' => 1,
        'featured_strip' => count($items),
        default => min(3, $settings['columns_wide']),
      };
      foreach ($items as $delta => &$item) {
        $item['sizes'] = $this->sizes($settings, $delta);
        if ($delta < $eager) {
          $item['eager'] = TRUE;
        }
      }
      unset($item);
      $classes = [];
      foreach (preg_split('/\s+/', trim($settings['extra_classes'])) ?: [] as $class) {
        if ($class !== '') {
          $classes[] = Html::getClass($class);
        }
      }
      $element = [
        '#type' => 'component',
        '#component' => 'responsive_photo_gallery:gallery',
        '#props' => [
          'gallery_id' => Html::getClass($id),
          'label' => $label !== '' ? $label : (string) $this->t('Photo gallery'),
          'layout' => $layout,
          'items' => $items,
          'columns' => [
            'narrow' => $settings['columns_narrow'],
            'medium' => $settings['columns_medium'],
            'wide' => $settings['columns_wide'],
          ],
          'aspect' => $layout === 'masonry' ? 'natural' : $settings['aspect'],
          'lightbox' => $settings['lightbox'],
          'show_captions' => $settings['show_captions'],
          'carousel' => [
            'per_view_narrow' => $settings['per_view_narrow'],
            'per_view_medium' => $settings['per_view_medium'],
            'per_view_wide' => $settings['per_view_wide'],
            'loop' => $settings['loop'],
            'autoplay' => $settings['autoplay'],
            'interval' => $settings['interval'],
            'picker' => $settings['picker'],
          ],
          // A palette accent (1.4.0) is the "block" theme plus one inline
          // --meck-block-accent; theme names keep their classes.
          'theme' => ComponentColors::isRef($settings['theme']) ? 'block' : $settings['theme'],
          'block_style' => ComponentColors::isRef($settings['theme']) ? ComponentColors::blockStyle(['accent' => $settings['theme']]) : '',
          'extra_classes' => $classes,
          'credit_display' => $settings['credit_display'],
          'corners' => $settings['corners'],
          'show_count' => $settings['show_count'],
          'download' => $settings['download'] && $settings['lightbox'],
          'editor_notes' => $editor_notes,
        ],
      ];
      if (!HeadingSettings::themeIsMeck()) {
        // The overlay buttons use the meck USWDS button classes.
        $element['#attached']['library'][] = 'responsive_photo_gallery/button_fallback';
      }
      $cacheability->addCacheContexts(['theme']);
    }
    $cacheability->applyTo($element);
    return $element;
  }

  /**
   * Returns the "sizes" attribute for an item.
   *
   * "auto" lets browsers that support it use the real (container) width of
   * lazy images; the rest is a viewport-based estimate.
   */
  private function sizes(array $settings, int $delta): string {
    if ($settings['layout'] === 'carousel') {
      [$n, $m, $w] = [$settings['per_view_narrow'], $settings['per_view_medium'], $settings['per_view_wide']];
    }
    elseif ($settings['layout'] === 'featured' && $delta === 0) {
      return 'auto, (min-width: 40em) 66vw, 100vw';
    }
    elseif ($settings['layout'] === 'featured_strip') {
      // Thumbnails: 4 across, 6 from 48em.
      return 'auto, (min-width: 48em) 17vw, 25vw';
    }
    else {
      [$n, $m, $w] = [$settings['columns_narrow'], $settings['columns_medium'], $settings['columns_wide']];
    }
    return sprintf('auto, (min-width: 64em) %dvw, (min-width: 40em) %dvw, %dvw', (int) ceil(100 / $w), (int) ceil(100 / $m), (int) ceil(100 / $n));
  }

  /**
   * Returns the ids of the image media types editors may pick.
   *
   * These are the detected image media types (see imageMediaTypes()),
   * limited to the ones chosen on the module settings page when any are
   * chosen there.
   *
   * @return string[]
   *   Media type ids keyed by id.
   */
  public function allowedMediaTypes(): array {
    $detected = $this->imageMediaTypes();
    $chosen = array_filter((array) ($this->configFactory->get('responsive_photo_gallery.settings')->get('allowed_media_types') ?? []), 'is_string');
    if ($chosen) {
      $limited = array_intersect_key($detected, array_flip($chosen));
      // A stale setting (every chosen type deleted) must not empty the picker.
      if ($limited) {
        $detected = $limited;
      }
    }
    return array_combine(array_keys($detected), array_keys($detected));
  }

  /**
   * Returns every media type whose source is an image.
   *
   * Detected, never hardcoded: core Image media (and sources extending it),
   * Acquia DAM image assets ("acquia_dam_asset:image", in embed or
   * "Download and sync assets" mode) and any other source whose source field
   * is an image field.
   *
   * @return array<string, string>
   *   Media type labels keyed by id.
   */
  public function imageMediaTypes(): array {
    $types = [];
    if (!$this->moduleHandler->moduleExists('media')) {
      return $types;
    }
    foreach ($this->entityTypeManager->getStorage('media_type')->loadMultiple() as $id => $type) {
      if ($this->isImageMediaType($type)) {
        $types[(string) $id] = (string) $type->label();
      }
    }
    asort($types, SORT_NATURAL | SORT_FLAG_CASE);
    return $types;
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
   * Returns the allowed media types (1.0.0 name, kept for compatibility).
   *
   * Use allowedMediaTypes() in new code.
   *
   * @return string[]
   *   Media type ids keyed by id.
   */
  public function localImageMediaTypes(): array {
    return $this->allowedMediaTypes();
  }

  /**
   * Returns the image field holding a media type's local file, if any.
   *
   * Core Image media use their source field. Acquia DAM with "Download and
   * sync assets" keeps a copy in "acquia_dam_managed_image"; in embed mode
   * (the Acquia DAM default) there is no local file and the image comes from
   * the Widen CDN instead (see damSources()).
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
   * Builds the media-specific settings form elements.
   *
   * @param array $settings
   *   Current settings.
   * @param string[] $bundles
   *   Media type ids to list text fields from (empty for all).
   */
  public function mediaSettingsForm(array $settings, array $bundles): array {
    $settings += static::defaultMediaSettings();
    $fields = $this->mediaTextFieldOptions($bundles);
    $element['caption_source'] = [
      '#type' => 'select',
      '#title' => $this->t('Caption'),
      '#description' => $this->t('For Acquia DAM (Widen) images, map the DAM "Description" metadata to a text field on the media type and choose it here. Media items without that field (or with it empty), such as core Image media, use their image Title text instead. The image Title is skipped when it only repeats the media name, which Acquia DAM puts there.'),
      '#options' => [
        '' => $this->t('No caption'),
        '_title' => $this->t('Image "Title" text'),
        '_alt' => $this->t('Same as the alt text (not recommended: screen readers hear it twice)'),
        '_name' => $this->t('Media name'),
      ] + ($fields ? [(string) $this->t('Media fields') => $fields] : []),
      '#default_value' => $settings['caption_source'],
      '#weight' => 6.5,
    ];
    $element['credit_field'] = [
      '#type' => 'select',
      '#title' => $this->t('Credit field for Media Library photos'),
      '#description' => $this->t('Widen photos use their Credit or Photographer metadata first.'),
      '#options' => ['' => $this->t('None')] + $fields,
      '#default_value' => $settings['credit_field'],
      '#weight' => 8,
    ];
    $element['missing_file'] = [
      '#type' => 'radios',
      '#title' => $this->t('When a media item has no usable image'),
      '#description' => $this->t('Acquia DAM (Widen) images are shown from the DAM even without "Download and sync assets". This applies when the image file is missing and, for DAM media, the DAM cannot provide it either. A warning is logged either way; a broken image is never shown.'),
      '#options' => [
        'thumbnail' => $this->t('Use the media thumbnail if there is one'),
        'hide' => $this->t('Leave it out'),
      ],
      '#default_value' => $settings['missing_file'],
      '#weight' => 30,
    ];
    return $element;
  }

  /**
   * Returns text fields on media types, for captions and credits.
   *
   * @return array<string, string>
   *   Field labels keyed by field name.
   */
  public function mediaTextFieldOptions(array $bundles): array {
    $options = [];
    if (!$this->moduleHandler->moduleExists('media')) {
      return $options;
    }
    $storage = $this->entityTypeManager->getStorage('media_type');
    $types = $bundles ? $storage->loadMultiple($bundles) : $storage->loadMultiple();
    foreach ($types as $type) {
      foreach ($this->entityFieldManager->getFieldDefinitions('media', (string) $type->id()) as $name => $definition) {
        if (in_array($name, ['name', 'acquia_dam_alt_text'], TRUE) || $definition->getFieldStorageDefinition()->isBaseField()) {
          continue;
        }
        if (in_array($definition->getType(), ['string', 'string_long', 'text', 'text_long', 'text_with_summary'], TRUE)) {
          $options[$name] = $definition->getLabel() . ' (' . $name . ')';
        }
      }
    }
    asort($options);
    return $options;
  }

  /**
   * Builds a gallery item for a media item.
   *
   * Entity access to the media item must be checked by the caller. The image
   * comes from, in order: the local image file (core Image media, Acquia DAM
   * with "Download and sync assets"); for Acquia DAM images, the Widen CDN
   * (embed mode, the Acquia DAM default, or a downloaded file that is gone);
   * the media thumbnail (unless "missing_file" is "hide"). An item with none
   * of these is left out and logged, never rendered as a broken image.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media item.
   * @param array $settings
   *   Display and media settings.
   * @param \Drupal\Core\Cache\CacheableMetadata $cacheability
   *   Collects cacheability.
   * @param string $caption_override
   *   A caption that replaces the media caption.
   * @param string $alt_override
   *   Alt text that replaces the media alt text (also used by the "Same as
   *   the alt text" caption source).
   * @param string $credit_override
   *   Photo credit that replaces the credit from Widen or the credit field.
   *
   * @return array|null
   *   The item, or NULL when there is nothing to show.
   */
  public function mediaItem(MediaInterface $media, array $settings, CacheableMetadata $cacheability, string $caption_override = '', string $alt_override = '', string $credit_override = ''): ?array {
    $alt_override = trim($alt_override);
    $item = $this->buildMediaItem($media, $settings, $cacheability, $caption_override, $alt_override, trim($credit_override));
    if ($item !== NULL && $alt_override !== '') {
      $item['alt'] = $alt_override;
    }
    if ($item !== NULL && $alt_override === '' && $this->mediaAltOrNull($media) === NULL) {
      // Only used for the editor-only badge; visitors never see it.
      $item['alt_missing'] = TRUE;
    }
    return $item;
  }

  /**
   * A gallery item from an Acquia DAM collection copy (1.6.0).
   *
   * $asset is one item of meck_dam_collections' copy (see
   * CollectionSync::item()): no media entity and no DAM call. The image
   * comes from the Widen CDN at the gallery's sizes, like an Acquia DAM
   * media image; alt text from the DAM Alt Text field, else the DAM
   * Description (as AltText does for DAM media); the credit from the DAM
   * Credit or Photographer field. Files that are not images are skipped.
   */
  public function collectionItem(array $asset, array $settings, CacheableMetadata $cacheability): ?array {
    $width = (int) ($asset['width'] ?? 0);
    $height = (int) ($asset['height'] ?? 0);
    $original = (string) ($asset['url'] ?? '');
    if ($width <= 0 || $height <= 0 || !preg_match('#^https://#', $original)) {
      return NULL;
    }
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset['asset_id']]);
    $settings = static::cleanSettings($settings);
    $aspect = $settings['layout'] === 'masonry' ? 'natural' : $settings['aspect'];
    $sources = $this->damSources($original, $width, $height, static::STYLE_SETS[$aspect], $cacheability, ImageFocus::widenAnchor(ImageFocus::position($media)));
    $full = $this->damSources($original, $width, $height, static::LIGHTBOX_STYLES, $cacheability);
    $meta = (array) ($asset['meta'] ?? []);
    $first = static fn(array $keys): string => (string) (array_values(array_filter(array_map(static fn(string $k): string => trim((string) (($meta[$k] ?? [])[0] ?? '')), $keys), 'strlen'))[0] ?? '');
    $alt = mb_substr(trim(Html::decodeEntities(strip_tags($first(['altText', 'alt_text', 'description'])))), 0, 512);
    $credit = trim((string) preg_replace('/^\s*(photo\s*(credit)?|credit)\s*:\s*/iu', '', $first(['credit', 'credits', 'photoCredit', 'photographer'])));
    $download = [];
    if ($settings['download']) {
      $ext = pathinfo((string) ($asset['filename'] ?? ''), PATHINFO_EXTENSION);
      $download = [
        'url' => $original,
        'meta' => static::downloadMeta($ext !== '' ? $ext : (string) ($asset['format'] ?? ''), ($asset['bytes'] ?? 0) > 0 ? (int) $asset['bytes'] : NULL),
      ];
    }
    $item = $this->itemFromSources($sources, $full, $alt, '', mb_substr($credit, 0, 512), $settings, $download);
    if ($alt === '') {
      // Editor-only badge; visitors get an empty alt.
      $item['alt_missing'] = TRUE;
    }
    return $item;
  }

  /**
   * Returns the automatic photo credit of a media item and where it is from.
   *
   * Order: Widen "Credit" (or "Photographer", "Photo credit") metadata for
   * Acquia DAM media, then the credit field chosen in the settings.
   *
   * @return array{text: string, source: string}
   *   The credit and its source: "widen", "field" or "" (none).
   */
  public function mediaCredit(MediaInterface $media, array $settings): array {
    $settings += static::defaultMediaSettings();
    $type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
    if ($type instanceof MediaTypeInterface && $this->isDamImageType($type)) {
      $credit = $this->widenCredit($media);
      if ($credit !== '') {
        return ['text' => $credit, 'source' => 'widen'];
      }
    }
    $credit = $this->mediaText($media, (string) $settings['credit_field']);
    return ['text' => $credit, 'source' => $credit !== '' ? 'field' : ''];
  }

  /**
   * Returns the Widen asset data of an Acquia DAM media item (cached).
   */
  public function damAsset(MediaInterface $media): ?array {
    $field = static::DAM_SOURCE_FIELD;
    if (!$media->hasField($field) || !\Drupal::hasService('acquia_dam.client.factory')) {
      return NULL;
    }
    $asset_id = trim((string) $media->get($field)->asset_id);
    if ($asset_id === '') {
      return NULL;
    }
    $version_id = trim((string) $media->get($field)->version_id);
    $key = $asset_id . '/' . $version_id;
    if (!array_key_exists($key, $this->damAssets)) {
      try {
        // The Acquia DAM client caches assets in its own cache bin.
        $asset = \Drupal::service('acquia_dam.client.factory')->getSiteClient()->getAsset($asset_id, $version_id);
      }
      catch (\Throwable $e) {
        $this->logger->notice('Widen metadata for media @id could not be read: @message', [
          '@id' => $media->id(),
          '@message' => $e->getMessage(),
        ]);
        $asset = NULL;
      }
      $this->damAssets[$key] = is_array($asset) && $asset ? $asset : NULL;
    }
    return $this->damAssets[$key];
  }

  /**
   * Returns the Credit (or Photographer) metadata from Widen, or ''.
   */
  public function widenCredit(MediaInterface $media): string {
    $asset = $this->damAsset($media);
    $fields = $asset['metadata']['fields'] ?? NULL;
    if (!is_array($fields)) {
      return '';
    }
    // Lower rank wins: any credit field before Photographer.
    $wanted = ['credit' => 0, 'credits' => 1, 'photocredit' => 2, 'photo_credit' => 2, 'photographer' => 10];
    $labels = ['credit' => 0, 'credits' => 1, 'photo credit' => 2, 'photographer' => 10];
    $keys = [];
    foreach ($asset['metadata_info']['field_set_fields'] ?? [] as $info) {
      $label = isset($info['key'], $info['label']) ? mb_strtolower(trim((string) $info['label'])) : '';
      if (isset($labels[$label])) {
        $keys[mb_strtolower((string) $info['key'])] = $labels[$label];
      }
    }
    $found = [];
    foreach ($fields as $key => $value) {
      $lower = mb_strtolower((string) $key);
      $rank = $wanted[$lower] ?? $keys[$lower] ?? NULL;
      if ($rank === NULL) {
        continue;
      }
      $values = array_filter(array_map(fn ($v) => is_scalar($v) ? trim(Html::decodeEntities(strip_tags((string) $v))) : '', (array) $value), 'strlen');
      if ($values) {
        // Credit before Photographer.
        $found[$rank] ??= implode(', ', $values);
      }
    }
    if (!$found) {
      return '';
    }
    ksort($found);
    // The gallery adds its own "Photo:" label, so drop one typed in Widen.
    $credit = trim((string) preg_replace('/^\s*(photo\s*(credit)?|credit)\s*:\s*/iu', '', (string) reset($found)));
    return mb_substr($credit, 0, 512);
  }

  /**
   * Builds a media item; see mediaItem().
   */
  private function buildMediaItem(MediaInterface $media, array $settings, CacheableMetadata $cacheability, string $caption_override, string $alt_override, string $credit_override = ''): ?array {
    $settings += static::defaultMediaSettings();
    $cacheability->addCacheableDependency($media);
    $type = $this->entityTypeManager->getStorage('media_type')->load($media->bundle());
    if (!$type instanceof MediaTypeInterface) {
      return NULL;
    }
    $credit = $credit_override !== '' ? $credit_override : $this->mediaCredit($media, $settings)['text'];
    $caption = function (?FileItem $image_item, string $alt) use ($media, $settings, $caption_override, $alt_override): string {
      // "Same as the alt text" follows an alt text override.
      $alt = $alt_override !== '' ? $alt_override : $alt;
      return trim($caption_override) !== '' ? trim($caption_override) : $this->mediaCaption($media, $image_item, (string) $settings['caption_source'], $alt);
    };

    // 1. A local image file that is really there.
    $field_name = $this->localImageFieldName($type);
    if ($field_name !== NULL && $media->hasField($field_name)) {
      $first = $media->get($field_name)->first();
      if ($first instanceof FileItem && $first->entity instanceof FileInterface) {
        if ($this->fileIsReadable($first->entity)) {
          return $this->fileItem($media, $first, $caption, $credit, $settings, $cacheability);
        }
        $this->logger->warning('Media @id (@bundle) "@label": the image file @uri is missing or unreadable.', [
          '@id' => $media->id(),
          '@bundle' => $media->bundle(),
          '@label' => $media->label(),
          '@uri' => $first->entity->getFileUri(),
        ]);
      }
    }

    // 2. Acquia DAM image: the Widen CDN.
    if ($this->isDamImageType($type)) {
      $item = $this->damItem($media, $caption, $credit, $settings, $cacheability);
      if ($item !== NULL) {
        return $item;
      }
    }
    elseif ($field_name === NULL) {
      $this->logger->warning('Media @id (@bundle) "@label" has no image file.', [
        '@id' => $media->id(),
        '@bundle' => $media->bundle(),
        '@label' => $media->label(),
      ]);
    }

    // 3. The media thumbnail.
    if ($settings['missing_file'] !== 'hide') {
      $thumbnail = $media->get('thumbnail')->first();
      if ($thumbnail instanceof FileItem && $thumbnail->entity instanceof FileInterface && $this->fileIsReadable($thumbnail->entity)) {
        $this->logger->notice('Media @id (@bundle) "@label" is shown with its thumbnail.', [
          '@id' => $media->id(),
          '@bundle' => $media->bundle(),
          '@label' => $media->label(),
        ]);
        return $this->fileItem($media, $thumbnail, $caption, $credit, $settings, $cacheability, FALSE);
      }
    }

    // 4. Nothing to show: leave it out rather than render a broken image.
    $this->logger->warning('Media @id (@bundle) "@label" was left out of a photo gallery: no image could be found.', [
      '@id' => $media->id(),
      '@bundle' => $media->bundle(),
      '@label' => $media->label(),
    ]);
    return NULL;
  }

  /**
   * Whether a file exists and can be read (local stream wrappers only).
   */
  public function fileIsReadable(FileInterface $file): bool {
    $uri = (string) $file->getFileUri();
    if ($uri === '') {
      return FALSE;
    }
    $scheme = StreamWrapperManager::getScheme($uri);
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
   * Builds an item from a local image file item.
   */
  private function fileItem(MediaInterface $media, FileItem $image_item, \Closure $caption, string $credit, array $settings, CacheableMetadata $cacheability, bool $download = TRUE): ?array {
    /** @var \Drupal\file\FileInterface $file */
    $file = $image_item->entity;
    $access = $file->access('view', NULL, TRUE);
    $cacheability->addCacheableDependency($access);
    if (!$access->isAllowed()) {
      return NULL;
    }
    $alt = $this->mediaAlt($media, $image_item);
    $width = $image_item->get('width')->getValue();
    $height = $image_item->get('height')->getValue();
    return $this->imageItem($file, $width ? (int) $width : NULL, $height ? (int) $height : NULL, $alt, $caption($image_item, $alt), $credit, $settings, $cacheability, $download);
  }

  /**
   * Builds an item for an Acquia DAM image from the Widen CDN.
   *
   * The URL of the original comes from Acquia DAM's own stream wrapper
   * (acquia-dam://ASSET/VERSION, the same URI its embed formatter renders),
   * so the CDN host, file name, version and GIF handling match Acquia DAM.
   * Sizes use the gallery image styles mapped to Widen's resize parameters
   * the way Acquia DAM maps image style effects.
   */
  private function damItem(MediaInterface $media, \Closure $caption, string $credit, array $settings, CacheableMetadata $cacheability): ?array {
    $field = static::DAM_SOURCE_FIELD;
    $asset_id = $media->hasField($field) ? trim((string) $media->get($field)->asset_id) : '';
    $context = ['@id' => $media->id(), '@bundle' => $media->bundle(), '@label' => $media->label()];
    if ($asset_id === '') {
      $this->logger->warning('Acquia DAM media @id (@bundle) "@label" has no asset id.', $context);
      return NULL;
    }
    try {
      $source = $media->getSource();
      $version_id = trim((string) $media->get($field)->version_id);
      if ($version_id === '') {
        $version_id = (string) ($source->getMetadata($media, 'version_id') ?? '');
      }
      $properties = (array) ($source->getMetadata($media, 'image_properties') ?? []);
      $original = $this->fileUrlGenerator->generateString('acquia-dam://' . $asset_id . ($version_id !== '' ? '/' . $version_id : ''));
    }
    catch (\Throwable $e) {
      $this->logger->warning('Acquia DAM media @id (@bundle) "@label" could not be loaded from the DAM: @message', $context + ['@message' => $e->getMessage()]);
      return NULL;
    }
    // Acquia DAM returns an empty URL when the asset is gone (404).
    if (!preg_match('#^https://#', $original)) {
      $this->logger->warning('Acquia DAM media @id (@bundle) "@label": the asset was not found in the DAM.', $context);
      return NULL;
    }
    // The tag Acquia DAM invalidates when it syncs a new asset version.
    $cacheability->addCacheTags(['acquia-dam-asset:' . $asset_id]);
    $width = isset($properties['width']) ? (int) $properties['width'] : NULL;
    $height = isset($properties['height']) ? (int) $properties['height'] : NULL;
    $settings = static::cleanSettings($settings);
    $aspect = $settings['layout'] === 'masonry' ? 'natural' : $settings['aspect'];
    $sources = $this->damSources($original, $width, $height, static::STYLE_SETS[$aspect], $cacheability, ImageFocus::widenAnchor(ImageFocus::position($media)));
    $full = $this->damSources($original, $width, $height, static::LIGHTBOX_STYLES, $cacheability);
    $alt = $this->mediaAlt($media, NULL);
    $download = [];
    if ($settings['download']) {
      $asset = $this->damAsset($media) ?? [];
      $format = (string) ($asset['file_properties']['format'] ?? '');
      $filename = (string) ($asset['filename'] ?? '');
      $ext = pathinfo($filename !== '' ? $filename : (string) parse_url($original, PHP_URL_PATH), PATHINFO_EXTENSION);
      $bytes = $asset['file_properties']['size_in_bytes'] ?? NULL;
      $download = [
        // The original from the Widen CDN, as Acquia DAM embeds it.
        'url' => $original,
        'meta' => static::downloadMeta($ext !== '' ? $ext : $format, is_numeric($bytes) ? (int) $bytes : NULL),
      ];
    }
    return $this->itemFromSources($sources, $full, $alt, $caption(NULL, $alt), $credit, $settings, $download);
  }

  /**
   * Widen's resizable rendition of an original file URL.
   *
   * Widen ignores w=, h= and crop= on /content/<id>/original/<name> and
   * always sends the full original (often 4,000+ px and several MB), so the
   * sizes are asked of the /jpeg/ rendition (/png/ for PNGs, to keep
   * transparency) at the same address. Download links keep the original.
   * Any other URL comes back unchanged.
   */
  public static function widenRendition(string $url): string {
    $uri = new Uri($url);
    if (!preg_match('/(^|\.)widen\.net$/i', $uri->getHost())) {
      return $url;
    }
    $path = $uri->getPath();
    if (!preg_match('#^(/content/[^/]+)/original/(.+)$#', $path, $m)) {
      return $url;
    }
    $format = preg_match('/\.png$/i', $m[2]) ? 'png' : 'jpeg';
    return (string) $uri->withPath($m[1] . '/' . $format . '/' . $m[2]);
  }

  /**
   * Returns Widen CDN URLs for the gallery image styles.
   *
   * Maps "image_scale_and_crop" to crop=yes&k=ANCHOR&w=&h= and "image_scale"
   * to w= (never wider than the original), as Acquia DAM's
   * EmbedCodeUrlBuilder does, deduplicated by width. 1.7.2: the URLs are
   * on Widen's resizable rendition (widenRendition()), since the original
   * ignores the size, at quality 80.
   *
   * @return array<int, array{url: string, width: int, height: int}>
   *   Sources, smallest first.
   */
  private function damSources(string $original, ?int $width, ?int $height, array $style_ids, CacheableMetadata $cacheability, string $focus = 'c'): array {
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
    $rendition = static::widenRendition($original);
    if ($width && $height) {
      foreach ($style_ids as $style_id) {
        $style = $this->style($style_id);
        if (!$style) {
          continue;
        }
        $cacheability->addCacheableDependency($style);
        $dimensions = ['width' => $width, 'height' => $height];
        $style->transformDimensions($dimensions, 'acquia-dam://style.png');
        $w = (int) ($dimensions['width'] ?? 0);
        $h = (int) ($dimensions['height'] ?? 0);
        if ($w <= 0 || $h <= 0) {
          continue;
        }
        $query = ['w' => (string) min($w, $width), 'quality' => '80'];
        foreach ($style->getEffects() as $effect) {
          $configuration = $effect->getConfiguration();
          if (str_contains((string) $configuration['id'], 'crop')) {
            $query = [
              'crop' => 'yes',
              // 1.7.3: a Focal Point crop has no anchor: use the image's point.
              'k' => $anchors[$configuration['data']['anchor'] ?? ''] ?? $focus,
              'w' => (string) $w,
              'h' => (string) $h,
              'quality' => '80',
            ];
          }
        }
        $url = $rendition === $original && $w >= $width && !isset($query['crop']) ? $original : (string) Uri::withQueryValues(new Uri($rendition), $query);
        $sources[$w] ??= ['url' => $url, 'width' => $w, 'height' => $h];
      }
    }
    ksort($sources);
    if ($sources) {
      return array_values($sources);
    }
    // No gallery styles: still never the original, at most 1600 px wide.
    if ($rendition !== $original && $width && $height) {
      $w = min((int) $width, 1600);
      return [[
        'url' => (string) Uri::withQueryValues(new Uri($rendition), ['w' => (string) $w, 'quality' => '80']),
        'width' => $w,
        'height' => (int) round($height * $w / $width),
      ]];
    }
    return [['url' => $original, 'width' => (int) $width, 'height' => (int) $height]];
  }

  /**
   * Returns the alt text of a media item, or NULL when it has none.
   *
   * 1.4.4: the shared AltText::mediaAlt() (meck_component_base 1.5.6): an
   * Acquia DAM image uses its DAM description only; other images their own
   * image alt. Never the media name, title or file name.
   */
  public function mediaAltOrNull(MediaInterface $media): ?string {
    $alt = AltText::mediaAlt($media);
    return $alt !== '' ? $alt : NULL;
  }

  /**
   * Returns the alt text for a media item, or '' when it has none.
   *
   * 1.4.4: never the media name. With no alt the editor must write one in
   * the block form (the picker asks for it); older saved galleries render
   * an empty alt, and the missing alt is logged as a warning.
   */
  private function mediaAlt(MediaInterface $media, ?FileItem $image_item): string {
    $alt = $this->mediaAltOrNull($media);
    if ($alt !== NULL) {
      return $alt;
    }
    $this->logger->warning('Media @id (@bundle) has no alternative text. Add a description to the image in the DAM, or write alt text for it in the gallery block.', [
      '@id' => $media->id(),
      '@bundle' => $media->bundle(),
    ]);
    return '';
  }

  /**
   * Returns the caption for a media item.
   */
  private function mediaCaption(MediaInterface $media, ?FileItem $image_item, string $source, string $alt): string {
    return match ($source) {
      '' => '',
      '_alt' => $alt,
      '_name' => pathinfo((string) $media->label(), PATHINFO_FILENAME),
      '_title' => $this->imageTitle($media, $image_item),
      // A media field, for example the Widen "Description" mapped to a text
      // field. Core Image media without that field fall back to the title.
      default => $this->mediaText($media, $source) ?: $this->imageTitle($media, $image_item),
    };
  }

  /**
   * Returns the image title unless it only repeats the media name.
   */
  private function imageTitle(MediaInterface $media, ?FileItem $image_item): string {
    if ($image_item === NULL || $image_item->getFieldDefinition()->getName() === 'thumbnail') {
      return '';
    }
    $title = trim((string) $image_item->get('title')->getValue());
    $label = trim((string) $media->label());
    return ($title === $label || $title === pathinfo($label, PATHINFO_FILENAME)) ? '' : $title;
  }

  /**
   * Returns plain text from a media field.
   */
  private function mediaText(MediaInterface $media, string $field_name): string {
    if ($field_name === '' || !$media->hasField($field_name) || $media->get($field_name)->isEmpty()) {
      return '';
    }
    return trim(Html::decodeEntities(strip_tags((string) $media->get($field_name)->value)));
  }

}
