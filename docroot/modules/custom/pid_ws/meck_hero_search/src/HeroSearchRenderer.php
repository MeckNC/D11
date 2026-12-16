<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\meck_colors\Palette;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ImageSizes;
use Drupal\meck_component_base\LinkField;

/**
 * Builds the Hero search render array from normalized block data.
 *
 * Reads only the block's own saved settings. The suggestion store is never
 * read here, so a suggestion cannot reach the page until an editor has
 * approved it into the block's pills.
 *
 * Since 1.4.0 the search input is marked data-meck-suggest, and the shared
 * combobox library of Search suggest (meck_search_suggest/combobox) is
 * attached when that module is on and this environment has a usable
 * auto-suggest endpoint. Otherwise nothing is attached and the page is the
 * same as 1.3.2.
 */
final class HeroSearchRenderer {

  /**
   * Background photo widths asked of the Widen CDN (1.15.1).
   */
  const BACKDROP_WIDTHS = [480, 768, 960, 1280, 1920];

  /**
   * Default CSS variable values (the component stylesheet's own defaults).
   */
  private const DEFAULT_TEXT = [
    'bg' => HeroColors::BLACK,
    'pill' => HeroColors::WHITE,
    'button' => HeroColors::BLACK_DEEP,
    'tag' => HeroColors::WHITE,
    'card_button' => HeroColors::BLACK_DEEP,
  ];

  /**
   * The render array.
   *
   * @param array $data
   *   HeroSearchData::normalize() output.
   * @param string $seed
   *   Seed for the element id (stable per block).
   */
  public static function build(array $data, string $seed): array {
    $cacheability = new CacheableMetadata();
    $id = Html::getId('meck-hero-search-' . substr(hash('sha256', $seed), 0, 8));
    $props = static::props($data, $id, $cacheability);
    $build = [
      '#type' => 'component',
      '#component' => 'meck_hero_search:hero-search',
      '#props' => $props,
    ];
    // 1.6.2: the search and card buttons are Meck Buttons (enabled on every
    // site; not a hard dependency, so the module's own parent-site fetch
    // never runs in this module's tests).
    if (\Drupal::moduleHandler()->moduleExists('meck_buttons')) {
      $build['#attached']['library'][] = 'meck_buttons/buttons';
    }
    // 1.13.0: the shared heading style fallback, only when a style is set.
    if ($props['heading_class'] !== '' || $props['pills_heading_class'] !== '' || ($props['card']['heading_class'] ?? '') !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    if (class_exists('\\Drupal\\meck_colors\\Palette')) {
      $cacheability->addCacheTags(Palette::TAGS);
    }
    if ($data['show_search']) {
      static::attachSuggest($build, $cacheability);
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Attaches Search suggest's combobox when it is usable here (1.4.0).
   */
  public static function attachSuggest(array &$build, CacheableMetadata $cacheability): void {
    if (!\Drupal::hasService('meck_search_suggest.autosuggest')) {
      return;
    }
    try {
      $suggest = \Drupal::service('meck_search_suggest.autosuggest')->attachments();
    }
    catch (\Throwable) {
      // Fail silent: the form works without suggestions.
      return;
    }
    $cacheability->addCacheTags((array) ($suggest['tags'] ?? []));
    if (!empty($suggest['attached'])) {
      $build['#attached'] = array_merge_recursive($build['#attached'] ?? [], $suggest['attached']);
    }
  }

  /**
   * Component props.
   */
  public static function props(array $data, string $id, CacheableMetadata $cacheability): array {
    $colors = HeroColors::resolve($data);
    $pills = [];
    foreach ($data['pills'] as $pill) {
      $href = HeroSearchData::pillHref($data, $pill);
      if ($href === NULL || $pill['label'] === '') {
        continue;
      }
      $link = $pill['type'] === 'link' ? LinkField::attributes($href) : ['attributes' => [], 'suffix' => ''];
      $pills[] = [
        'label' => $pill['label'],
        'href' => static::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    $photo = $data['design'] === 'photo';
    return [
      'id' => $id,
      'design' => $photo ? 'photo' : 'classic',
      'backdrop' => $photo ? static::backdrop($data, $cacheability) : NULL,
      'wave' => $photo && $data['wave'],
      'heading' => $data['heading'],
      'show_search' => (bool) $data['show_search'],
      'buttons' => static::buttons($data),
      'heading_level' => 'h' . $data['heading_level'],
      'heading_class' => HeroSearchData::headingClass($data['heading_display'] ?? ''),
      'intro' => $data['intro'],
      'style' => static::style($colors, $photo ? $data : NULL),
      'search' => [
        'action' => static::href($data['search_path']),
        'param' => $data['search_param'],
        'label' => $data['search_label'] !== '' ? $data['search_label'] : 'Search mecknc.gov',
        'placeholder' => $data['search_placeholder'],
        'button' => $data['search_button'] !== '' ? $data['search_button'] : 'Search',
      ],
      'pills_heading' => $data['pills_heading'],
      'pills_heading_level' => 'h' . $data['pills_heading_level'],
      'pills_heading_class' => HeroSearchData::headingClass($data['pills_heading_display'] ?? ''),
      'pills' => $pills,
      'card' => static::card($data, $cacheability),
    ];
  }

  /**
   * The department hero's buttons (1.10.0): first solid orange, second white.
   *
   * @return array<int, array{text: string, href: string, attributes: array, suffix: string, class: string}>
   */
  public static function buttons(array $data): array {
    $out = [];
    foreach ([1 => 'meck-button--solid meck-button--orange', 2 => 'meck-button--white meck-button--orange'] as $i => $class) {
      $text = trim((string) ($data["button{$i}_text"] ?? ''));
      $href = LinkField::safe((string) ($data["button{$i}_link"] ?? ''));
      if ($text === '' || $href === NULL) {
        continue;
      }
      $link = LinkField::attributes($href);
      $out[] = ['text' => $text, 'href' => static::href($href), 'attributes' => $link['attributes'], 'suffix' => $link['suffix'], 'class' => $class];
    }
    return $out;
  }

  /**
   * A site path as a URL with the base path; full addresses unchanged.
   */
  public static function href(string $value): string {
    if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
      $base = rtrim(base_path(), '/');
      return $base . $value;
    }
    return $value;
  }

  /**
   * The inline style: only colors that differ from the stylesheet defaults.
   */
  public static function style(array $colors, ?array $design = NULL): string {
    $vars = [
      'bg' => ['--mhs-bg', '--mhs-text'],
      'pill' => ['--mhs-pill', '--mhs-pill-text'],
      'button' => ['--mhs-btn', '--mhs-btn-text'],
      'tag' => ['--mhs-tag', '--mhs-tag-text'],
      'card_button' => ['--mhs-cbtn', '--mhs-cbtn-text'],
    ];
    $defaults = HeroColors::DEFAULTS;
    $field = [
      'bg' => 'bg_color',
      'pill' => 'pill_color',
      'button' => 'button_color',
      'tag' => 'card_tag_color',
      'card_button' => 'card_button_color',
    ];
    $out = [];
    foreach ($vars as $key => [$fill, $text]) {
      if ($key === 'bg' && $design !== NULL) {
        // The photo design has no flat background; its text is white.
        continue;
      }
      $c = $colors[$key];
      if ($c['css'] === NULL) {
        continue;
      }
      if ($c['ref'] !== $defaults[$field[$key]]) {
        $out[] = $fill . ': ' . $c['css'];
      }
      if ($c['text'] !== NULL && $c['text'] !== self::DEFAULT_TEXT[$key]) {
        $out[] = $text . ': ' . HeroColors::textCss($c['text']);
      }
      // 1.12.6: buttons with light text darken on hover (the stylesheet
      // lightens, for its default black text).
      if (in_array($key, ['button', 'card_button'], TRUE) && $c['text'] !== NULL && HeroColors::luminance($c['text']) > 0.5) {
        $out[] = ($key === 'button' ? '--mhs-btn-shade' : '--mhs-cbtn-shade') . ': #000000';
      }
    }
    if ($design !== NULL) {
      // 1.6.0 photo design: tint and wave colors that differ from the CSS.
      $names = [
        'tint_start' => '--mhs-tint-a',
        'tint_end' => '--mhs-tint-b',
        'wave_start' => '--mhs-wave-a',
        'wave_end' => '--mhs-wave-b',
        'wave_base' => '--mhs-wave-base',
        'accent_color' => '--mhs-accent',
      ];
      foreach (HeroColors::designCss($design) as $key => $css) {
        if ($css !== NULL && $design[$key] !== HeroColors::PHOTO_DEFAULTS[$key]) {
          $out[] = $names[$key] . ': ' . $css;
        }
      }
    }
    return implode('; ', $out);
  }

  /**
   * Image styles of the background photo: [main, small].
   *
   * The Gradient hero styles (1920 and 960 wide) when this site has them,
   * otherwise "wide" and "large".
   */
  public static function backdropStyles(): array {
    $styles = \Drupal::entityTypeManager()->getStorage('image_style');
    return [
      $styles->load('meck_gradient_hero') ? 'meck_gradient_hero' : 'wide',
      $styles->load('meck_gradient_hero_phone') ? 'meck_gradient_hero_phone' : 'large',
    ];
  }

  /**
   * The background photo props (decorative: empty alt), or NULL.
   */
  public static function backdrop(array $data, CacheableMetadata $cacheability): ?array {
    if ($data['bg_media'] === '') {
      return NULL;
    }
    [$main, $small] = static::backdropStyles();
    $image = HeroSearchMedia::imageByUuid($data['bg_media'], $cacheability, $main, '', $small);
    if ($image === NULL) {
      return NULL;
    }
    $image['srcset'] = ImageSizes::heroQuality(static::damWidths($image));
    $image['src'] = ImageSizes::heroQuality((string) $image['src']);
    return array_intersect_key($image, array_flip(['src', 'width', 'height', 'srcset'])) + ['focus' => $data['bg_focus']];
  }

  /**
   * Phone and tablet widths for an Acquia DAM backdrop (1.15.1).
   *
   * The image styles give only 1920 and 960, so a phone with a 3x screen
   * downloads the 1920 image. For a Widen CDN image, the srcset asks Widen
   * for each width in BACKDROP_WIDTHS (never wider than the image); Widen
   * sends WebP to browsers that accept it. Local files keep their srcset.
   */
  public static function damWidths(array $image): string {
    $src = (string) ($image['src'] ?? '');
    $host = (string) parse_url($src, PHP_URL_HOST);
    if ($src === '' || !preg_match('/(^|\.)widen\.(net|com)$|widencollective\.com$/', $host)) {
      return (string) ($image['srcset'] ?? '');
    }
    $max = (int) ($image['width'] ?? 0);
    $sizes = [];
    foreach (self::BACKDROP_WIDTHS as $w) {
      if ($max > 0 && $w > $max) {
        $w = $max;
      }
      $sizes[$w] = (string) \GuzzleHttp\Psr7\Uri::withQueryValue(new \GuzzleHttp\Psr7\Uri($src), 'w', (string) $w) . ' ' . $w . 'w';
    }
    ksort($sizes);
    return implode(', ', $sizes);
  }

  /**
   * The feature card props, or NULL when the card is off or has no heading.
   */
  public static function card(array $data, CacheableMetadata $cacheability): ?array {
    if (empty($data['card_enabled']) || $data['card_heading'] === '') {
      return NULL;
    }
    $image = NULL;
    if ($data['card_media'] !== '') {
      $media = HeroSearchMedia::loadMedia($data['card_media']);
      $custom = $data['card_alt_mode'] === AltText::CUSTOM ? $data['card_alt_text'] : '';
      if ($media) {
        $image = HeroSearchMedia::image((string) $media->id(), $cacheability, 'wide', $custom);
      }
    }
    $button = NULL;
    $href = LinkField::safe($data['card_button_link']);
    if ($data['card_button_text'] !== '' && $href !== NULL) {
      $link = LinkField::attributes($href);
      $button = [
        'text' => $data['card_button_text'],
        'href' => static::href($href),
        'attributes' => $link['attributes'],
        'suffix' => $link['suffix'],
      ];
    }
    return [
      'image' => $image ? array_intersect_key($image, array_flip(['src', 'alt', 'width', 'height', 'srcset'])) : NULL,
      'tag' => $data['card_tag'],
      'heading' => $data['card_heading'],
      'heading_level' => 'h' . $data['card_heading_level'],
      'heading_class' => HeroSearchData::headingClass($data['card_heading_display'] ?? ''),
      'body' => $data['card_body'],
      'button' => $button,
    ];
  }

}
