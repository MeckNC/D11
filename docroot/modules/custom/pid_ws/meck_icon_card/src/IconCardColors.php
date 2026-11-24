<?php

declare(strict_types=1);

namespace Drupal\meck_icon_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Colors and contrast rules for the Icon card component.
 *
 * Every color is a MeckNC Colors palette ref ("group/key"). The hex values
 * below are the installed palette values (meck_colors config/install) and
 * are only the literal fallback inside var(): the live color always comes
 * from the palette (the --meck-* token and the meck_colors.palette service).
 *
 * Per-card color: one palette color paints the icon circle (white glyph on
 * it), the 6px top trim and the title arrow (both on the white card). The
 * color must reach 4.5:1 against County 2020 White, so the white glyph on
 * the circle and the arrow on the card both pass 4.5:1 and the trim passes
 * 3:1. Only such colors are offered; anything else is refused on save.
 */
final class IconCardColors {

  /**
   * County 2020 White: card surface and the icon glyph.
   */
  public const WHITE = '#ffffff';
  public const WHITE_REF = 'county_2020/white';

  /**
   * Fixed parts (mockup v16 "Popular Services"), all palette colors.
   *
   * Heading and links teal, heading bar orange, card text County black,
   * card border County cool grey (decorative; the trim marks the card),
   * keyboard focus ring County dark blue (10:1 on white).
   */
  public const FIXED = [
    'heading' => 'county_2020/teal',
    'bar' => 'park_and_rec/light_orange_darker',
    'link' => 'county_2020/teal',
    'text' => 'county_2020/black',
    'border' => 'county_2020/cool_grey',
    'focus' => 'county_2027/county_dark_blue',
  ];

  /**
   * Mockup default card colors, alternating (teal, orange, teal, ...).
   */
  public const ALTERNATE = [
    'county_2020/teal',
    'park_and_rec/light_orange_darker',
  ];

  /**
   * Minimum contrast of a card color against the white card.
   */
  public const MIN_RATIO = 4.5;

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
   * The default color of card $i (0-based): teal, orange, teal, ...
   */
  public static function defaultFor(int $i): string {
    return self::ALTERNATE[$i % 2];
  }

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
   *
   * Fixed parts print the installed hex as the fallback even when the site
   * palette hides that color, so they are never unstyled.
   */
  public static function css(string $ref): ?string {
    $hex = static::hex($ref) ?? (self::PALETTE_HEX[$ref] ?? NULL);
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
   * TRUE when a hex passes as a card color (4.5:1 against white).
   */
  public static function passes(string $hex): bool {
    return static::ratio($hex, self::WHITE) >= self::MIN_RATIO;
  }

  /**
   * Palette refs the card color picker offers: every passing color.
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(): array {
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
      if ($hex !== NULL && static::passes($hex)) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * The error for a card color, or NULL when it passes.
   */
  public static function error(string $ref, int $card): ?TranslatableMarkup {
    $hex = static::hex($ref);
    if ($hex === NULL) {
      return new TranslatableMarkup('Card @n color: pick a MeckNC Colors palette color.', ['@n' => $card]);
    }
    if (!static::passes($hex)) {
      return new TranslatableMarkup('Card @n color @c is only @r:1 against the white card (needs 4.5:1 so the white icon and the arrow can be seen). Pick a darker palette color.', [
        '@n' => $card,
        '@c' => static::label($ref) . ' (' . strtoupper($hex) . ')',
        '@r' => number_format(floor(static::ratio($hex, self::WHITE) * 100) / 100, 2),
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
