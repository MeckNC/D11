<?php

declare(strict_types=1);

namespace Drupal\meck_typography;

/**
 * WCAG 2.2 typography guards.
 *
 * Checks warn rather than block. No Drupal dependencies, so this is unit
 * tested directly.
 */
final class Accessibility {

  /**
   * Body text minimum, in CSS pixels (WCAG 1.4.4 / 2.2 best practice).
   */
  public const BODY_MIN_PX = 16.0;

  /**
   * Preferred body size for long reading, in CSS pixels.
   */
  public const BODY_PREFERRED_PX = 18.0;

  /**
   * Body and other long-reading line-height minimum (unitless).
   */
  public const BODY_MIN_LINE = 1.5;

  /**
   * Heading line-height "about 1.2 to 1.3" — lower bound for a warning.
   */
  public const HEADING_LINE_MIN = 1.2;

  /**
   * Heading line-height "about 1.2 to 1.3" — upper bound for a warning.
   */
  public const HEADING_LINE_MAX = 1.3;

  /**
   * Paragraph spacing minimum, as a multiple of the font size (1.4.12).
   */
  public const PARAGRAPH_SPACING_EM = 2.0;

  /**
   * Preferred maximum line length, in ch.
   */
  public const MAX_LINE_CH = 80.0;

  /**
   * Contrast minimum for normal text (1.4.3).
   */
  public const CONTRAST_NORMAL = 4.5;

  /**
   * Contrast minimum for large text (24px or 18.66px bold).
   */
  public const CONTRAST_LARGE = 3.0;

  /**
   * Focus outline minimum thickness, in CSS pixels (2.4.13 best practice).
   */
  public const FOCUS_MIN_PX = 2.0;

  /**
   * Focus indicator contrast minimum (2.4.11 / 2.4.13).
   */
  public const FOCUS_CONTRAST = 3.0;

  /**
   * Root font size used when converting rem to px.
   */
  public const ROOT_PX = 16.0;

  /**
   * Body-like catalog ids that must meet body size and line-height floors.
   */
  public const BODY_ELEMENTS = [
    'paragraph',
    'paragraph_semibold',
    'lead',
    'small',
    'ul',
    'ol',
    'dl',
    'table_cell',
    'form_input',
    'form_help',
    'blockquote',
    'figcaption',
    'caption',
  ];

  /**
   * Parses a CSS length into ['num' => float, 'unit' => string] or NULL.
   *
   * Unit is lower case, with '' for a unitless number (line-height).
   */
  public static function parseLength(string $value): ?array {
    $value = trim($value);
    if ($value === '') {
      return NULL;
    }
    if (!preg_match('/^([+-]?(?:\d+\.?\d*|\.\d+))\s*(rem|em|px|ch|ex|%|)$/i', $value, $m)) {
      return NULL;
    }
    return ['num' => (float) $m[1], 'unit' => strtolower($m[2])];
  }

  /**
   * TRUE when the value is in rem (the only length unit we store for sizes).
   */
  public static function isRem(string $value): bool {
    $p = self::parseLength($value);
    return $p !== NULL && $p['unit'] === 'rem' && $p['num'] > 0;
  }

  /**
   * Converts a length to CSS pixels, or NULL if it cannot be converted.
   *
   * @param string $value
   *   CSS length.
   * @param float $font_px
   *   The element's font size, used for em and unitless line-height.
   * @param float $root_px
   *   The root font size, used for rem.
   */
  public static function toPx(string $value, float $font_px = self::ROOT_PX, float $root_px = self::ROOT_PX): ?float {
    $p = self::parseLength($value);
    if ($p === NULL) {
      return NULL;
    }
    return match ($p['unit']) {
      'px' => $p['num'],
      'rem' => $p['num'] * $root_px,
      'em' => $p['num'] * $font_px,
      '%' => $p['num'] / 100 * $font_px,
      '' => $p['num'] * $font_px,
      default => NULL,
    };
  }

  /**
   * Unitless line-height ratio, or NULL when it cannot be computed.
   */
  public static function lineHeightRatio(string $line_height, string $size): ?float {
    $lh = self::parseLength($line_height);
    if ($lh === NULL) {
      return NULL;
    }
    if ($lh['unit'] === '') {
      return $lh['num'];
    }
    $size_px = self::toPx($size);
    $lh_px = self::toPx($line_height, $size_px ?? self::ROOT_PX);
    if ($size_px && $size_px > 0 && $lh_px !== NULL) {
      return $lh_px / $size_px;
    }
    return NULL;
  }

  /**
   * Relative luminance of a #RRGGBB (or #RGB) color, or NULL.
   */
  public static function luminance(string $hex): ?float {
    $hex = self::normalizeHex($hex);
    if ($hex === NULL) {
      return NULL;
    }
    $ch = [];
    foreach ([1, 3, 5] as $i) {
      $c = hexdec(substr($hex, $i, 2)) / 255;
      $ch[] = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    }
    return 0.2126 * $ch[0] + 0.7152 * $ch[1] + 0.0722 * $ch[2];
  }

  /**
   * Contrast ratio of two hex colors, or 0 when a hex is invalid.
   */
  public static function contrast(string $fg, string $bg): float {
    $l1 = self::luminance($fg);
    $l2 = self::luminance($bg);
    if ($l1 === NULL || $l2 === NULL) {
      return 0.0;
    }
    $light = max($l1, $l2);
    $dark = min($l1, $l2);
    return ($light + 0.05) / ($dark + 0.05);
  }

  /**
   * "#RRGGBB" or NULL.
   */
  public static function normalizeHex(string $hex): ?string {
    $hex = trim($hex);
    if (preg_match('/^#([0-9a-f]{3})$/i', $hex, $m)) {
      $s = $m[1];
      $hex = '#' . $s[0] . $s[0] . $s[1] . $s[1] . $s[2] . $s[2];
    }
    if (!preg_match('/^#([0-9a-f]{6})$/i', $hex)) {
      return NULL;
    }
    return strtoupper($hex);
  }

  /**
   * TRUE when the size counts as "large text" for 1.4.3 (24px, or 18.66px bold).
   */
  public static function isLargeText(string $size, int $weight = 400): bool {
    $px = self::toPx($size);
    if ($px === NULL) {
      return FALSE;
    }
    return $px >= 24.0 || ($weight >= 700 && $px >= 18.66);
  }

  /**
   * Required contrast for a style (4.5:1, or 3:1 for large text).
   */
  public static function requiredContrast(string $size, int $weight = 400): float {
    return self::isLargeText($size, $weight) ? self::CONTRAST_LARGE : self::CONTRAST_NORMAL;
  }

  /**
   * CSS that applies WCAG 1.4.12 text spacing, for tests and a preview toggle.
   */
  public static function textSpacingCss(): string {
    return '* { line-height: 1.5 !important; letter-spacing: 0.12em !important; word-spacing: 0.16em !important; } p { margin-bottom: 2em !important; }';
  }

  /**
   * Warnings for one style array (does not block a save).
   *
   * @param array $style
   *   Keys used: id, element, size_desktop, size_mobile, line_height_desktop,
   *   line_height_mobile, font_weight, font_style, text_transform,
   *   text_decoration, letter_spacing, spacing_before, spacing_after,
   *   max_width, color, background, focus_outline, is_body, heading_level.
   * @param array $all
   *   Other styles, keyed by id, used for heading-order checks.
   *
   * @return list<string>
   */
  public static function warnings(array $style, array $all = []): array {
    $warnings = [];
    $id = (string) ($style['id'] ?? $style['element'] ?? '');
    $element = (string) ($style['element'] ?? $id);
    $is_body = (bool) ($style['is_body'] ?? in_array($element, self::BODY_ELEMENTS, TRUE));
    $heading = $style['heading_level'] ?? NULL;
    $weight = (int) ($style['font_weight'] ?? 400);
    $bg = (string) ($style['background'] ?? '#FFFFFF');
    if ($bg === '') {
      $bg = '#FFFFFF';
    }

    foreach (['desktop' => 'size_desktop', 'mobile' => 'size_mobile'] as $vp => $sk) {
      $size = trim((string) ($style[$sk] ?? ''));
      if ($size === '') {
        continue;
      }
      if (!self::isRem($size)) {
        $warnings[] = sprintf('%s size must be in rem (got "%s").', ucfirst($vp), $size);
        continue;
      }
      $px = self::toPx($size);
      if ($is_body && $px !== NULL && $px < self::BODY_MIN_PX) {
        $warnings[] = sprintf('%s body text is %spx, below the 16px (1rem) minimum.', ucfirst($vp), self::fmt($px));
      }
    }

    foreach (['desktop' => ['size_desktop', 'line_height_desktop'], 'mobile' => ['size_mobile', 'line_height_mobile']] as $vp => [$sk, $lk]) {
      $size = trim((string) ($style[$sk] ?? ''));
      $lh = trim((string) ($style[$lk] ?? ''));
      if ($lh === '') {
        continue;
      }
      $ratio = self::lineHeightRatio($lh, $size !== '' ? $size : '1rem');
      if ($ratio === NULL) {
        $warnings[] = sprintf('%s line height "%s" could not be read.', ucfirst($vp), $lh);
        continue;
      }
      if ($is_body && $ratio < self::BODY_MIN_LINE) {
        $warnings[] = sprintf('%s body line height is %s, below the 1.5 minimum.', ucfirst($vp), self::fmt($ratio));
      }
      if ($heading && ($ratio < self::HEADING_LINE_MIN - 0.001 || $ratio > self::HEADING_LINE_MAX + 0.05)) {
        // "About 1.2 to 1.3": allow a little room above 1.3 before warning.
        if ($ratio < self::HEADING_LINE_MIN - 0.001) {
          $warnings[] = sprintf('%s heading line height is %s, below the 1.2–1.3 range.', ucfirst($vp), self::fmt($ratio));
        }
      }
    }

    if ($element === 'paragraph' || $element === 'lead') {
      $after = trim((string) ($style['spacing_after'] ?? ''));
      $size = trim((string) ($style['size_desktop'] ?? '1.125rem'));
      if ($after !== '') {
        $size_px = self::toPx($size) ?? self::ROOT_PX;
        $after_px = self::toPx($after, $size_px);
        if ($after_px !== NULL && $size_px > 0 && ($after_px / $size_px) < self::PARAGRAPH_SPACING_EM - 0.001) {
          $warnings[] = sprintf('Paragraph spacing after is %s times the font size, below the 2× minimum.', self::fmt($after_px / $size_px));
        }
      }
    }

    $transform = strtolower((string) ($style['text_transform'] ?? 'none'));
    if ($is_body && $transform === 'uppercase') {
      $warnings[] = 'Body text should not be set in all caps.';
    }
    $align = strtolower((string) ($style['text_align'] ?? 'start'));
    if ($align === 'justify') {
      $warnings[] = 'Justified text is not used: it creates uneven gaps that are harder to read.';
    }
    $font_style = strtolower((string) ($style['font_style'] ?? 'normal'));
    if ($is_body && $font_style === 'italic' && in_array($element, ['paragraph', 'lead'], TRUE)) {
      $warnings[] = 'Italic is only for short runs, not whole paragraphs.';
    }

    $color = trim((string) ($style['color'] ?? ''));
    if ($color !== '' && self::normalizeHex($color) && self::normalizeHex($bg)) {
      $size = (string) ($style['size_desktop'] ?? '1rem');
      $ratio = self::contrast($color, $bg);
      $min = self::requiredContrast($size, $weight);
      if ($ratio + 0.005 < $min) {
        $warnings[] = sprintf('Text contrast is %s:1 against the background, below the %s:1 minimum.', self::fmt($ratio), self::fmt($min));
      }
    }

    $decoration = strtolower((string) ($style['text_decoration'] ?? 'none'));
    if (str_starts_with($element, 'link') && $element !== 'link_focus' && $decoration !== 'underline' && $element === 'link') {
      $warnings[] = 'Links should be underlined, not shown by color alone.';
    }

    if ($element === 'link_focus') {
      $outline = trim((string) ($style['focus_outline'] ?? $style['letter_spacing'] ?? ''));
      $px = $outline !== '' ? self::toPx($outline) : NULL;
      if ($px !== NULL && $px < self::FOCUS_MIN_PX) {
        $warnings[] = sprintf('Focus outline is %spx, below the 2px minimum.', self::fmt($px));
      }
    }

    $max = trim((string) ($style['max_width'] ?? ''));
    if ($max !== '') {
      $p = self::parseLength($max);
      if ($p && $p['unit'] === 'ch' && $p['num'] > self::MAX_LINE_CH + 0.001) {
        $warnings[] = sprintf('Line length is capped at %sch, above the ~80 character recommendation.', self::fmt($p['num']));
      }
    }

    // Heading-order checks are run once across all styles by
    // headingOrderWarnings(), not per card, so they are not added here.
    return array_values(array_unique($warnings));
  }

  /**
   * Warnings when heading sizes do not strictly step down from H1 to H6.
   *
   * @param array $styles
   *   Styles keyed by id, each with heading_level and size_{viewport}.
   * @param string $viewport
   *   "desktop" or "mobile".
   *
   * @return list<string>
   */
  public static function headingOrderWarnings(array $styles, string $viewport = 'desktop'): array {
    $levels = [];
    foreach ($styles as $style) {
      $level = $style['heading_level'] ?? NULL;
      if (!$level) {
        continue;
      }
      $size = trim((string) ($style['size_' . $viewport] ?? ''));
      $px = $size !== '' ? self::toPx($size) : NULL;
      if ($px !== NULL) {
        $levels[(int) $level] = $px;
      }
    }
    ksort($levels);
    $warnings = [];
    $prev_level = NULL;
    $prev_px = NULL;
    foreach ($levels as $level => $px) {
      // Strictly descending (1.0.8): a heading the same size as the one
      // above it also warns, so H1 > H2 > ... > H6.
      if ($prev_px !== NULL && $px > $prev_px - 0.05) {
        $warnings[] = sprintf(
          '%s heading sizes do not step down: H%d (%spx) is %s H%d (%spx).',
          ucfirst($viewport),
          $level,
          self::fmt($px),
          $px > $prev_px + 0.05 ? 'larger than' : 'the same size as',
          $prev_level,
          self::fmt($prev_px)
        );
      }
      $prev_level = $level;
      $prev_px = $px;
    }
    return $warnings;
  }

  /**
   * One decimal place, trimmed.
   */
  public static function fmt(float $n): string {
    $s = number_format($n, 2, '.', '');
    return rtrim(rtrim($s, '0'), '.') ?: '0';
  }

}
