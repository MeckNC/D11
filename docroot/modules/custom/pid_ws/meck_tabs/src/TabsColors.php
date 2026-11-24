<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_colors\ColorMath;

/**
 * Colors and contrast rules for Meck Tabbed.
 *
 * Every color is a MeckNC Colors palette ref ("group/key"). The hex values
 * below are the installed palette values (meck_colors config/install) and
 * are only the literal fallback inside var(): the live color always comes
 * from the palette (the --meck-* token and the meck_colors.palette service).
 *
 * 1.2.0 (modern style): plain text tabs; contrast is checked against
 * white (County 2020 White). Fixed palette colors: selected tab text
 * County 2020 Logo Blue (navy #001e62, 15.41:1), other tabs County 2020
 * Dark Grey (#5d594d, 6.99:1), the thin rule under the tab row County
 * 2020 Cool Grey (decorative). Panel content is not styled by this module.
 * Editors pick:
 * - accent (item 36): the selected tab's underline, the View all link, the
 *   focus ring (as in 1.1.0). Offered only when, by the MeckNC Colors
 *   module's own math and thresholds (meck_colors ColorMath::contrast(),
 *   ColorMath::AA 4.5 for text, ColorMath::AA_LARGE 3.0 for non-text), the
 *   View all text reaches 4.5:1 on white and the underline 3:1 on white.
 *   Default Teal.
 * - section heading color (the 1.0.0 "selected tab" field): 4.5:1 on white.
 * The 1.0.0 underline color is kept as saved but no longer drawn (the row
 * rule is gray, the selected underline is the accent).
 */
final class TabsColors {

  /**
   * Fixed palette colors.
   */
  public const WHITE = '#ffffff';
  public const BLACK = '#333333';
  public const TAB = '#f5f5f6';
  public const TAB_REF = 'county_2020/overlay_gray';

  /**
   * The accent that 1.0.0/1.1.0 saved by default (update 10102 moves it).
   */
  public const OLD_ACCENT_DEFAULT = 'park_and_rec/light_orange_darker';

  /**
   * Defaults (1.2.0 modern reference): teal heading and teal accent.
   */
  public const DEFAULTS = [
    'selected_color' => 'county_2020/teal',
    'underline_color' => 'county_2020/teal',
    'accent_color' => 'county_2020/teal',
  ];

  /**
   * Installed palette hex per ref (fallback only; see class comment).
   */
  public const PALETTE_HEX = [
    'county_2020/black' => '#333333',
    'county_2020/blue' => '#5aa3d2',
    'county_2020/cool_grey' => '#a1a1a4',
    'county_2020/dark_grey' => '#5d594d',
    'county_2020/faded_purple' => '#f5f5fa',
    'county_2020/gold' => '#c1962e',
    'county_2020/green' => '#b0d239',
    'county_2020/logo_blue' => '#001e62',
    'county_2020/overlay_gray' => '#f5f5f6',
    'county_2020/poppy_red' => '#ef3e3d',
    'county_2020/poppy_red_adjusted' => '#d93838',
    'county_2020/purple' => '#211746',
    'county_2020/teal' => '#00768a',
    'county_2020/white' => '#ffffff',
    'county_2027/amber' => '#ecab3b',
    'county_2027/black' => '#000000',
    'county_2027/blush' => '#f1c0b4',
    'county_2027/bright_blue' => '#2058ca',
    'county_2027/burgundy' => '#602138',
    'county_2027/county_blue' => '#283e79',
    'county_2027/county_dark_blue' => '#213f7d',
    'county_2027/dark_teal' => '#1b3b3b',
    'county_2027/gold' => '#b69542',
    'county_2027/green' => '#357320',
    'county_2027/light_orange' => '#df663d',
    'county_2027/light_turquoise' => '#4da7b4',
    'county_2027/lime_green' => '#b5cf55',
    'county_2027/midnight_navy' => '#0f1b33',
    'county_2027/navy' => '#001e62',
    'county_2027/periwinkle' => '#c0cfe9',
    'county_2027/purple' => '#3b1d6c',
    'county_2027/teal' => '#337687',
    'county_2027/white' => '#ffffff',
    'park_and_rec/blue_50' => '#337687',
    'park_and_rec/bright_blue_300' => '#2058ca',
    'park_and_rec/county_blue_50' => '#283e79',
    'park_and_rec/county_blue_600' => '#a9b2c9',
    'park_and_rec/county_dark_blue_200' => '#172c58',
    'park_and_rec/county_dark_blue_400' => '#182549',
    'park_and_rec/dark' => '#0a142f',
    'park_and_rec/dark_gray_400' => '#333333',
    'park_and_rec/light_orange_darker' => '#bf472d',
    'park_and_rec/light_turquoise_200' => '#94cad2',
    'park_and_rec/light_turquoise_50' => '#b8dce1',
    'park_and_rec/park_green' => '#1b3a10',
    'park_and_rec/white' => '#ffffff',
  ];

  /**
   * A palette ref: "group/key" (no shades in this component).
   */
  public const REF_PATTERN = '/^[a-z0-9_]+\/[a-z0-9_]+$/';

  /**
   * TRUE for a string shaped like a palette ref.
   */
  public static function isRef(mixed $value): bool {
    return is_string($value) && preg_match(self::REF_PATTERN, $value) === 1;
  }

  /**
   * The palette service, or NULL when meck_colors is not available.
   */
  public static function palette(): ?object {
    if (!\Drupal::hasContainer() || !\Drupal::hasService('meck_colors.palette')) {
      return NULL;
    }
    return \Drupal::service('meck_colors.palette');
  }

  /**
   * The hex (#rrggbb, lower case) of a ref, or NULL when it does not exist.
   */
  public static function hex(string $ref): ?string {
    if (!static::isRef($ref)) {
      return NULL;
    }
    $palette = static::palette();
    if ($palette) {
      $resolved = $palette->resolve($ref);
      if (!is_array($resolved)) {
        return NULL;
      }
      $hex = (string) ($resolved['hex'] ?? '');
      return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtolower($hex) : NULL;
    }
    return self::PALETTE_HEX[$ref] ?? NULL;
  }

  /**
   * The CSS value of a ref: "var(--meck-county-2020-teal, #00768a)".
   */
  public static function css(string $ref): ?string {
    $hex = static::hex($ref);
    if ($hex === NULL) {
      return NULL;
    }
    [$group, $key] = explode('/', $ref, 2);
    $slug = static fn(string $id): string => trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($id)), '-');
    return 'var(--meck-' . $slug($group) . '-' . $slug($key) . ', ' . $hex . ')';
  }

  /**
   * CSS for a fixed text color (County 2020 White or Black).
   *
   * Always prints the literal hex as the var() fallback, so the text color
   * is right even on a site whose palette hides White or Black.
   */
  public static function textCss(string $text_hex): string {
    $white = strtolower($text_hex) === strtolower(self::WHITE);
    return $white ? 'var(--meck-county-2020-white, ' . self::WHITE . ')' : 'var(--meck-county-2020-black, ' . self::BLACK . ')';
  }

  /**
   * WCAG 2.x contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
    // MeckNC Colors' own contrast math when available (same WCAG formula).
    if (class_exists('Drupal\meck_colors\ColorMath')) {
      return ColorMath::contrast($a, $b);
    }
    $la = static::luminance($a);
    $lb = static::luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * Relative luminance of a #rrggbb color.
   */
  public static function luminance(string $hex): float {
    $hex = ltrim($hex, '#');
    $out = 0.0;
    foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
      $c = hexdec(substr($hex, $i * 2, 2)) / 255;
      $c = $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
      $out += $weight * $c;
    }
    return $out;
  }

  /**
   * The palette text color for a fill (white first), or NULL.
   *
   * NULL when neither County white nor County black reaches 4.5:1.
   */
  public static function textOn(string $fill_hex): ?string {
    foreach ([self::WHITE, self::BLACK] as $text) {
      if (static::ratio($text, $fill_hex) >= 4.5) {
        return $text;
      }
    }
    return NULL;
  }

  /**
   * Palette refs a picker offers.
   *
   * @param string $field
   *   The field: selected_color (heading text), accent_color (link text,
   *   underline) or underline_color (kept from 1.0.0).
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(string $field): array {
    $palette = static::palette();
    $candidates = [];
    if ($palette) {
      foreach ($palette->groups() as $gid => $group) {
        foreach ($palette->colors($gid) as $key => $color) {
          $candidates[] = $gid . '/' . $key;
        }
      }
    }
    else {
      $candidates = array_keys(self::PALETTE_HEX);
    }
    $refs = [];
    foreach ($candidates as $ref) {
      $hex = static::hex($ref);
      if ($hex !== NULL && static::problem($field, $hex) === NULL) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * Why a color fails for a field (plain words), or NULL when it passes.
   *
   * - selected_color: the section heading text, 4.5:1 on white.
   * - accent_color (and each tab color): View all link text 4.5:1 on white
   *   (ColorMath::AA), selected underline and focus ring 3:1 on white
   *   (ColorMath::AA_LARGE).
   * - underline_color (kept, not drawn since 1.2.0): 3:1 on white.
   */
  public static function problem(string $field, string $hex): ?string {
    $r = static fn(string $a, string $b): string => number_format(floor(static::ratio($a, $b) * 100) / 100, 2);
    if ($field === 'selected_color') {
      if (static::ratio($hex, self::WHITE) < 4.5) {
        return 'the heading text would be only ' . $r($hex, self::WHITE) . ':1 on white (needs 4.5:1)';
      }
      return NULL;
    }
    if ($field === 'accent_color') {
      if (static::ratio($hex, self::WHITE) < static::textAa()) {
        return 'the View all link text would be only ' . $r($hex, self::WHITE) . ':1 on white (needs 4.5:1)';
      }
      if (static::ratio($hex, self::WHITE) < static::nonTextAa()) {
        return 'the selected underline would be only ' . $r($hex, self::WHITE) . ':1 on white (needs 3:1)';
      }
      return NULL;
    }
    if (static::ratio($hex, self::WHITE) < 3.0) {
      return 'it is only ' . $r($hex, self::WHITE) . ':1 against the white page (needs 3:1)';
    }
    return NULL;
  }

  /**
   * The accent ratios where it is used (View all text, underline).
   *
   * @return array{link: float, underline: float}
   *   Contrast ratios on white.
   */
  public static function accentRatios(string $hex): array {
    return [
      'link' => static::ratio($hex, self::WHITE),
      'underline' => static::ratio($hex, self::WHITE),
    ];
  }

  /**
   * MeckNC Colors' AA minimum for normal text (4.5).
   */
  public static function textAa(): float {
    return class_exists('Drupal\meck_colors\ColorMath') ? (float) ColorMath::AA : 4.5;
  }

  /**
   * MeckNC Colors' AA minimum for non-text parts: focus, borders (3.0).
   */
  public static function nonTextAa(): float {
    return class_exists('Drupal\meck_colors\ColorMath') ? (float) ColorMath::AA_LARGE : 3.0;
  }

  /**
   * Resolved colors: hex and CSS for each pick, plus derived colors.
   *
   * A saved accent that does not pass (only possible for values saved
   * before 1.2.0 and not yet updated) falls back to the default Teal; a
   * heading color under 4.5:1 falls back to County 2020 Black, as before.
   *
   * @return array{selected: array, underline: array, accent: array, head: array}
   *   Each: ref, hex, css; selected also has text (hex) and text_css.
   */
  public static function resolve(array $data): array {
    $out = [];
    foreach (['selected' => 'selected_color', 'underline' => 'underline_color', 'accent' => 'accent_color'] as $key => $field) {
      $ref = (string) ($data[$field] ?? self::DEFAULTS[$field]);
      $hex = static::hex($ref);
      if ($field === 'accent_color' && ($hex === NULL || static::problem($field, $hex) !== NULL)) {
        $ref = self::DEFAULTS[$field];
        $hex = static::hex($ref);
      }
      $out[$key] = ['ref' => $ref, 'hex' => $hex, 'css' => static::css($ref)];
    }
    $sel = $out['selected']['hex'];
    $text = $sel ? static::textOn($sel) : NULL;
    $out['selected']['text'] = $text;
    $out['selected']['text_css'] = $text ? static::textCss($text) : NULL;
    $head_ok = $sel !== NULL && static::ratio($sel, self::WHITE) >= 4.5;
    $out['head'] = [
      'hex' => $head_ok ? $sel : self::BLACK,
      'css' => $head_ok ? $out['selected']['css'] : static::textCss(self::BLACK),
    ];
    return $out;
  }

  /**
   * The CSS of a per-tab color, or NULL to use the component accent.
   *
   * 1.2.0: a tab's own color replaces the component accent for that tab
   * only (its underline and focus ring when selected, and its View all
   * link). Same rule as the accent; a value
   * that does not pass (or is not in the palette) is ignored, so the tab
   * falls back to the component accent, then to Teal.
   */
  public static function tabCss(string $ref): ?string {
    if ($ref === '') {
      return NULL;
    }
    $hex = static::hex($ref);
    if ($hex === NULL || static::problem('accent_color', $hex) !== NULL) {
      return NULL;
    }
    return static::css($ref);
  }

  /**
   * Contrast problems that block saving: field => message.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when every pick passes.
   */
  public static function errors(array $data): array {
    // 1.2.0: the form shows the heading color and the accent only.
    $names = [
      'selected_color' => 'Section heading color',
      'accent_color' => 'Accent color',
    ];
    $errors = [];
    foreach ($names as $field => $name) {
      $ref = (string) ($data[$field] ?? '');
      $hex = static::hex($ref);
      if ($hex === NULL) {
        $errors[$field] = new TranslatableMarkup('@name: pick a MeckNC Colors palette color.', ['@name' => $name]);
        continue;
      }
      $problem = static::problem($field, $hex);
      if ($problem !== NULL) {
        $errors[$field] = new TranslatableMarkup('@name @c: @p. Pick another color.', [
          '@name' => $name,
          '@c' => static::label($ref) . ' (' . strtoupper($hex) . ')',
          '@p' => $problem,
        ]);
      }
    }
    return $errors;
  }

  /**
   * A label for a ref ("Teal"), or the warm neutral name for ''.
   */
  public static function label(string $ref): string {
    $palette = static::palette();
    if ($palette && static::isRef($ref)) {
      return (string) ($palette->resolve($ref)['label'] ?? $ref);
    }
    return $ref;
  }

}
