<?php

declare(strict_types=1);

namespace Drupal\plain_language;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the plain language component render array from block settings.
 */
final class PlainLanguageRenderer {

  use HeadingSettingsTrait;

  /**
   * Backgrounds offered (theme names, 1.1.3).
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
    // 1.2.0: any other visible palette color is the "palette" key; its color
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
    $plain = static::html($section['plain_body'], $cacheability);
    if ($plain === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $id = Html::getUniqueId('plg-' . substr(hash('sha256', $seed), 0, 8));
    $heading = static::headingProps($section);
    $level = (int) substr($heading['level'], 1);
    $has_title = $section['heading'] !== '';
    $sub = $has_title ? min(6, $level + 1) : $level;
    $full = static::html($section['full_body'], $cacheability);
    if ($full !== '') {
      $full = static::shiftHeadings($full, min(6, $sub + 1));
    }
    $link_url = PlainLanguageData::safeUrl($section['link_url']);
    if ($link_url === NULL && $full !== '') {
      $link_url = '#' . $id . '-full';
    }
    $build = [
      '#type' => 'component',
      '#component' => 'plain_language:plain-language',
      '#attached' => static::headingAttached(),
      '#props' => [
        // 1.1.5: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => 'h' . $level,
        'heading_classes' => $heading['classes'],
        'sub_level' => 'h' . $sub,
        'tag' => $section['tag'],
        'intro' => $section['intro'],
        'plain_heading' => $section['plain_heading'] ?: (string) t('In plain words'),
        'plain_body' => $plain,
        'link_text' => $link_url ? ($section['link_text'] ?: (string) t('Read the full text')) : '',
        'link_url' => $link_url ?? '',
        'disclaimer' => $section['disclaimer'],
        'full_heading' => $section['full_heading'] ?: (string) t('Full text'),
        'full_body' => $full,
        'full_collapsed' => (bool) $section['full_collapsed'],
        'full_style' => $section['full_style'],
        'note' => $section['note'],
        'background' => static::backgroundKey($section['background']),
      ],
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Moves headings so the highest one in the HTML becomes $top.
   */
  public static function shiftHeadings(string $html, int $top): string {
    $dom = Html::load($html);
    $xpath = new \DOMXPath($dom);
    $nodes = iterator_to_array($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6'));
    if (!$nodes) {
      return $html;
    }
    $highest = min(array_map(fn(\DOMElement $h) => (int) substr($h->tagName, 1), $nodes));
    $shift = $top - $highest;
    if ($shift === 0) {
      return $html;
    }
    foreach ($nodes as $h) {
      $new = max(1, min(6, (int) substr($h->tagName, 1) + $shift));
      $replacement = $dom->createElement('h' . $new);
      foreach (iterator_to_array($h->attributes) as $attr) {
        $replacement->setAttribute($attr->name, $attr->value);
      }
      while ($h->firstChild) {
        $replacement->appendChild($h->firstChild);
      }
      $h->parentNode->replaceChild($replacement, $h);
    }
    return Html::serialize($dom);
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
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Plain language summary" block');
  }

}
