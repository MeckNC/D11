<?php

declare(strict_types=1);

namespace Drupal\faq_list;

use Drupal\meck_component_base\ComponentColors;

/**
 * Title and color settings shared by the meck components.
 *
 * Matches the meck theme's subheading and highlight atoms and the colors in
 * colors.component.js. Settings (stored in the block's data, see the
 * faq_list.heading_settings schema type):
 * - heading: the title text (optional).
 * - heading_level: '1' to '6', the real heading level for the page outline.
 * - heading_display: '' or '1' to '6', the heading style to look like.
 * - heading_highlight: '' or a highlight atom color class.
 * - heading_center: TRUE to center the title.
 *
 * Rendered as:
 * <h{level} class="meckco-heading-{display} meckco-highlight {highlight}
 *   meckco-heading-text-align--center">, each class only when set.
 */
trait HeadingSettingsTrait {

  /**
   * Heading levels.
   */
  public static array $headingLevels = ['1', '2', '3', '4', '5', '6'];

  /**
   * Highlight atom colors (colors.highlight enum).
   */
  public static array $headingHighlights = [
    'primary-color-teal',
    'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted',
    'primary-color-purple',
    'text-color-black',
    'text-color-adjusted-cool-gray',
    'text-color-white',
    'secondary-color-cool-gray',
    'secondary-color-gold',
    'secondary-color-blue',
    'secondary-color-green',
    'secondary-color-logo-blue',
  ];

  /**
   * Background colors (colors.bgColor enum, plus white).
   */
  public static array $backgroundColors = [
    'color-faded-purple',
    'color-overlay-gray',
    'color-white',
  ];

  /**
   * Accent colors (colors.primaryColor enum).
   */
  public static array $accentColors = [
    'primary-color-purple',
    'primary-color-teal',
    'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted',
  ];

  /**
   * Heading render values for a component.
   *
   * @param array $section
   *   Normalized settings.
   *
   * @return array
   *   - level: 'h1' to 'h6', the title's tag.
   *   - sub_level: tag for headings inside the block: one below the title, or
   *     the title's level when there is no title; at most 'h6'.
   *   - sub2_level: one below sub_level, at most 'h6'.
   *   - classes: the subheading atom classes (may be empty).
   *   - style: '--meck-block-highlight: ...' for a palette highlight, else ''
   *     (print it on the block root).
   */
  public static function headingProps(array $section): array {
    $level = (string) ($section['heading_level'] ?? '2');
    // Older settings stored 'h2' style values.
    $level = ltrim($level, 'h');
    if (!in_array($level, static::$headingLevels, TRUE)) {
      $level = '2';
    }
    $n = (int) $level;
    $sub = trim((string) ($section['heading'] ?? '')) !== '' ? min(6, $n + 1) : $n;
    $classes = [];
    $display = (string) ($section['heading_display'] ?? '');
    if (in_array($display, static::$headingLevels, TRUE)) {
      $classes[] = 'meckco-heading-' . $display;
    }
    $highlight = (string) ($section['heading_highlight'] ?? '');
    $style = '';
    $css = in_array($highlight, static::$headingHighlights, TRUE) ? NULL : ComponentColors::cssValue($highlight);
    if ($css !== NULL && ComponentColors::isRef($highlight)) {
      // A palette highlight (theme-independent roles): the bar color is one
      // inline variable on the block root, read by the shared heading CSS.
      $classes[] = 'meckco-highlight';
      $classes[] = 'meckco-highlight--block';
      $style = '--meck-block-highlight: ' . $css;
    }
    elseif (in_array($highlight, static::$headingHighlights, TRUE)) {
      $classes[] = 'meckco-highlight';
      $classes[] = $highlight;
      // The theme styled the black bar as text-color-cool-black only (same
      // #333333), so a Black highlight also gets that class (MeckNC Colors
      // integration, as in meck_component_base 1.4.2).
      if ($highlight === 'text-color-black') {
        $classes[] = 'text-color-cool-black';
      }
    }
    if (!empty($section['heading_center'])) {
      $classes[] = 'meckco-heading-text-align--center';
    }
    return [
      'level' => 'h' . $n,
      'sub_level' => 'h' . $sub,
      'sub2_level' => 'h' . min(6, $sub + 1),
      'classes' => implode(' ', $classes),
      'style' => $style,
    ];
  }

  /**
   * The theme background class (bg-meckco-*) for a background setting.
   */
  public static function backgroundClass(string $value): string {
    if (in_array($value, static::$backgroundColors, TRUE)) {
      return 'bg-meckco-' . $value;
    }
    return static::backgroundStyle($value) !== '' ? 'meck-block-bg' : '';
  }

  /**
   * The inline --meck-block-bg for a palette background ref, or ''.
   *
   * 1.3.3: built by ComponentColors::blockStyle(), so a mid-tone tint also
   * gets the darker --meck-block-muted (#3d4551) like the other components.
   */
  public static function backgroundStyle(string $value): string {
    if (!ComponentColors::isRef($value) || ComponentColors::cssValue($value) === NULL) {
      return '';
    }
    return ComponentColors::blockStyle(['bg' => $value]);
  }

  /**
   * The accent class suffix: the theme name, or 'block' for a palette ref.
   */
  public static function accentToken(string $value, string $default = 'primary-color-purple'): string {
    return ComponentColors::isRef($value) && ComponentColors::cssValue($value) !== NULL ? 'block' : static::accentColor($value, $default);
  }

  /**
   * The block root's inline style: only non-default palette picks.
   *
   * @param array $section
   *   Normalized settings.
   * @param array $picks
   *   Role => saved value (for example ['accent' => 'county_2027/teal']).
   *   Theme names are skipped: their classes already color the block.
   */
  public static function rootStyle(array $section, array $picks = []): string {
    $parts = [
      static::headingProps($section)['style'],
      static::backgroundStyle((string) ($section['background'] ?? '')),
    ];
    foreach ($picks as $role => $value) {
      if (is_string($value) && ComponentColors::isRef($value)) {
        $parts[] = ComponentColors::blockStyle([$role => $value]);
      }
    }
    return implode('; ', array_filter($parts));
  }

  /**
   * A checked accent color (primary-color-*), or the default.
   */
  public static function accentColor(string $value, string $default = 'primary-color-purple'): string {
    return in_array($value, static::$accentColors, TRUE) ? $value : $default;
  }

  /**
   * Render array #attached for the fallback heading and color styles.
   */
  public static function headingAttached(): array {
    return ['library' => ['meck_component_base/heading']];
  }

}
