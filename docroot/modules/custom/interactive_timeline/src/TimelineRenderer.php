<?php

declare(strict_types=1);

namespace Drupal\interactive_timeline;

use Drupal\meck_component_base\AltText;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the timeline component render array from block settings.
 */
final class TimelineRenderer {

  use HeadingSettingsTrait;

  /**
   * Backgrounds offered (theme names, 1.0.18).
   */
  public const BACKGROUNDS_OFFERED = [
    'color-white',
    'color-faded-purple',
  ];

  /**
   * Theme name => the template's background key (unchanged markup).
   */
  public const BACKGROUND_KEYS = [
    '' => 'none',
    'color-white' => 'white',
    'color-faded-purple' => 'faded-purple',
  ];

  /**
   * The template background key for a saved value (any older shape).
   */
  public static function backgroundKey(mixed $value): string {
    if (is_string($value) && in_array($value, self::BACKGROUND_KEYS, TRUE)) {
      return $value;
    }
    $name = ComponentColors::key($value, 'background', TRUE, self::BACKGROUNDS_OFFERED);
    // 1.1.0: any other visible palette color is the "palette" key; its color
    // is --meck-block-bg on the root (rootStyle()).
    return self::BACKGROUND_KEYS[$name] ?? (ComponentColors::refPick($name) !== '' ? 'palette' : 'faded-purple');
  }

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $entries = [];
    // 1.0.13: "Open on entry" is the entry's number in the saved list; find
    // its position among the entries actually shown.
    $want = (int) ($section['start'] ?? 0) - 1;
    $start = 0;
    foreach (array_values($section['entries']) as $n => $e) {
      if (TimelineData::isEmptyItem('entries', $e) || $e['title'] === '' || $e['date_label'] === '') {
        continue;
      }
      if ($n === $want) {
        $start = count($entries);
      }
      $datetime = $e['datetime'];
      if ($datetime === '' && preg_match('/^\d{4}$/', $e['date_label'])) {
        $datetime = $e['date_label'];
      }
      $image = $e['image'] !== '' ? TimelineMedia::image($e['image'], $cacheability, 'wide') : NULL;
      if ($image !== NULL) {
        // 1.0.15: the shared "Alternative text" choice.
        $image['alt'] = AltText::resolve((string) ($e['image_alt'] ?? 'media'), (string) ($e['image_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $e['image'])), (string) $image['alt']);
      }
      $more = static::html($e['more'], $cacheability);
      $url = TimelineData::safeUrl($e['link_url']);
      $entries[] = [
        'date_label' => $e['date_label'],
        'datetime' => $datetime,
        'title' => $e['title'],
        'summary' => static::html($e['summary'], $cacheability),
        'more' => $more,
        'image' => $image,
        'caption' => $image ? $e['caption'] : '',
        'link_text' => $url ? $e['link_text'] : '',
        'link_url' => $url ?? '',
      ];
    }
    if (!$entries) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $level = $heading['level'];
    $build = [
      '#type' => 'component',
      '#component' => 'interactive_timeline:timeline',
      '#attached' => static::headingAttached(),
      '#props' => [
        'id' => Html::getUniqueId('itl-' . substr(hash('sha256', $seed), 0, 8)),
        'heading' => $section['heading'],
        // "No heading": no heading element; the region keeps the name
        // "Timeline" for screen readers.
        'heading_none' => !empty($section['heading_none']) || trim((string) $section['heading']) === '',
        'heading_level' => $level,
        'heading_classes' => $heading['classes'],
        'entry_level' => 'h' . min(6, (int) substr($level, 1) + 1),
        'layout' => $section['layout'],
        'collapse_more' => $section['collapse_more'],
        'animate' => $section['animate'],
        'background' => static::backgroundKey($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        'start' => $start,
        'entries' => $entries,
      ],
    ];
    if ($section['intro']['value'] !== '') {
      $build['#slots']['intro'] = FormattedText::build((string) $section['intro']['value'], $section['intro']['format'] ?? NULL, 'the intro of the "Interactive timeline" block');
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function html(array $text, CacheableMetadata $cacheability): string {
    if (trim(strip_tags($text['value'] ?? '', '<img>')) === '') {
      return '';
    }
    // Filtered with the format saved with the text; a missing or disabled
    // format falls back to plain text instead of rendering nothing.
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Interactive timeline" block');
  }

}
