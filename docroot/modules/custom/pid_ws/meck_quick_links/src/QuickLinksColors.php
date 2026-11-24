<?php

declare(strict_types=1);

namespace Drupal\meck_quick_links;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Colors and contrast rules for the Quick links component.
 *
 * Only one color is editable: the trim (the 6px left edge of every tile).
 * The arrow always uses the same color. It is a MeckNC Colors palette ref
 * ("group/key"); the hex values below are the installed palette values
 * (meck_colors config/install) and are only the literal fallback inside
 * var(): the live color always comes from the palette.
 *
 * Fixed (not editable), from the v16 mockup:
 * - Tile background: warm gray #efeeed, the County 2020 brand guide's
 *   "10% Dark Grey backdrop" (MeckNC Colors has no entry for it; the same
 *   value Hero search uses as its default).
 * - Tile text: County 2020 Black #333333 (10.9:1 on the tile).
 * - Browse all outline button: County 2020 Teal #00768a on white.
 *
 * The trim and arrow are graphics, so they must reach 3:1 against the tile
 * background (WCAG 1.4.11 non-text contrast). Colors under 3:1 are not
 * offered in the picker, and a saved pick under 3:1 is refused (errors()).
 */
final class QuickLinksColors {

  /**
   * Tile background (fixed): brand guide 10% Dark Grey backdrop.
   */
  public const TILE = '#efeeed';

  /**
   * Tile text (fixed): County 2020 Black.
   */
  public const TEXT = '#333333';
  public const TEXT_REF = 'county_2020/black';

  /**
   * Browse all outline button (fixed): County 2020 Teal on white.
   */
  public const BUTTON_REF = 'county_2020/teal';
  public const PAGE = '#ffffff';

  /**
   * Minimum trim/arrow contrast against the tile (WCAG 1.4.11).
   */
  public const MIN_RATIO = 3.0;

  /**
   * Default trim: County 2020 Teal (v16 mockup).
   */
  public const DEFAULT_TRIM = 'county_2020/teal';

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
   * WCAG 2.x contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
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
   * TRUE when a trim hex reaches 3:1 against the tile background.
   */
  public static function trimPasses(string $hex): bool {
    return static::ratio($hex, self::TILE) >= self::MIN_RATIO;
  }

  /**
   * Palette refs the trim picker offers: every visible color that passes.
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(): array {
    $candidates = [];
    $palette = static::palette();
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
      if ($hex !== NULL && static::trimPasses($hex)) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * The resolved trim: ref, hex and CSS (default teal when unusable).
   *
   * @return array{ref: string, hex: string, css: string}
   *   The trim color used on the page.
   */
  public static function trim(string $ref): array {
    $hex = static::hex($ref);
    if ($hex === NULL || !static::trimPasses($hex)) {
      $ref = self::DEFAULT_TRIM;
      $hex = static::hex($ref) ?? self::PALETTE_HEX[self::DEFAULT_TRIM];
    }
    return ['ref' => $ref, 'hex' => $hex, 'css' => static::css($ref) ?? $hex];
  }

  /**
   * The contrast problem that blocks saving, or NULL when the pick passes.
   */
  public static function error(string $ref): ?TranslatableMarkup {
    $hex = static::hex($ref);
    if ($hex === NULL) {
      return new TranslatableMarkup('Trim color: pick a MeckNC Colors palette color.');
    }
    if (!static::trimPasses($hex)) {
      return new TranslatableMarkup('Trim color @c is only @r:1 against the warm gray tile #EFEEED (the trim and arrow need 3:1). Pick a darker color.', [
        '@c' => static::label($ref) . ' (' . strtoupper($hex) . ')',
        '@r' => number_format(floor(static::ratio($hex, self::TILE) * 100) / 100, 2),
      ]);
    }
    return NULL;
  }

  /**
   * A label for a ref ("Teal").
   */
  public static function label(string $ref): string {
    $palette = static::palette();
    if ($palette && static::isRef($ref)) {
      return (string) ($palette->resolve($ref)['label'] ?? $ref);
    }
    return $ref;
  }

}
