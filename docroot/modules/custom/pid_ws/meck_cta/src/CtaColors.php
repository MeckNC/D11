<?php

declare(strict_types=1);

namespace Drupal\meck_cta;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Colors and contrast rules for the CTA cards.
 *
 * Every color is a MeckNC Colors palette ref ("group/key"). The hex values
 * below are the installed palette values (meck_colors config/install) and
 * are only the literal fallback inside var(): the live color always comes
 * from the palette (the --meck-* token and the meck_colors.palette service).
 *
 * Each card has three swatches: background, trim (the bar down the left
 * edge) and button. Text is never picked: the heading, text and button text
 * are County 2020 White (#ffffff) or County 2020 Black (#333333), whichever
 * has the higher contrast on the fill, and a fill where neither reaches
 * 4.5:1 is not offered and cannot be saved. Derived colors keep the rest
 * passing without blocking the editor:
 * - button edge: when the button is under 3:1 against the card background
 *   (WCAG 1.4.11), it gets a 2px border in the card text color (4.5:1+);
 * - icon badge: the trim color when it is 3:1 against the background, else
 *   the card text color, with the glyph in the best text color on it;
 * - card edge: a light card (under 1.5:1 against white) gets a 1px County
 *   2020 Cool Grey outline so it does not melt into a white page.
 */
final class CtaColors {

  /**
   * Text colors, both palette colors: County 2020 White and Black.
   */
  public const WHITE = '#ffffff';
  public const BLACK = '#333333';

  /**
   * The light-card outline (County 2020 Cool Grey).
   */
  public const EDGE_REF = 'county_2020/cool_grey';

  /**
   * The focus ring (County 2027 County Dark Blue, 10:1 on white).
   */
  public const FOCUS_REF = 'county_2027/county_dark_blue';

  /**
   * Swatch fields of a card.
   */
  public const FIELDS = ['bg_color', 'trim_color', 'button_color'];

  /**
   * Defaults (homepage mockup v16, "We're Hiring" card).
   */
  public const DEFAULTS = [
    'bg_color' => 'county_2020/white',
    'trim_color' => 'park_and_rec/light_orange_darker',
    'button_color' => 'park_and_rec/light_orange_darker',
  ];

  /**
   * County 2020 White and Black: always available.
   *
   * Some sites' palettes hide them (seen on the Drupal 10 sandbox), but they
   * are the brand's text colors and every rule here depends on them, so they
   * resolve to their brand hex even when the palette service hides them.
   */
  public const ALWAYS = [
    'county_2020/white' => self::WHITE,
    'county_2020/black' => self::BLACK,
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
        return self::ALWAYS[$ref] ?? NULL;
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
    $white = strtolower($text_hex) === self::WHITE;
    return $white ? 'var(--meck-county-2020-white, ' . self::WHITE . ')' : 'var(--meck-county-2020-black, ' . self::BLACK . ')';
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
   * The text color for a fill: County White or Black, the higher contrast.
   *
   * NULL when neither reaches 4.5:1 (the fill cannot carry text).
   */
  public static function textOn(string $fill_hex): ?string {
    $white = static::ratio(self::WHITE, $fill_hex);
    $black = static::ratio(self::BLACK, $fill_hex);
    $best = $white >= $black ? self::WHITE : self::BLACK;
    return max($white, $black) >= 4.5 ? $best : NULL;
  }

  /**
   * Every visible palette ref (palette service order, or the fallback list).
   *
   * @return string[]
   *   Refs.
   */
  public static function allRefs(): array {
    $palette = static::palette();
    if (!$palette) {
      return array_keys(self::PALETTE_HEX);
    }
    $refs = [];
    foreach ($palette->groups() as $gid => $group) {
      foreach ($palette->colors($gid) as $key => $color) {
        $refs[] = $gid . '/' . $key;
      }
    }
    foreach (array_keys(self::ALWAYS) as $ref) {
      if (!in_array($ref, $refs, TRUE)) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * Palette refs a picker offers.
   *
   * @param string $field
   *   The swatch field. For bg_color or button_color, only fills that can
   *   carry 4.5:1 text; for trim_color, every palette color (decorative).
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(string $field): array {
    $refs = [];
    foreach (static::allRefs() as $ref) {
      $hex = static::hex($ref);
      if ($hex === NULL) {
        continue;
      }
      if ($field === 'trim_color' || static::textOn($hex) !== NULL) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * Resolved colors for one card.
   *
   * @param array $card
   *   A normalized card (CtaData::normalizeCard()).
   *
   * @return array
   *   Keys bg, trim, button (ref, hex, css, text), and the derived
   *   button_edge, badge, badge_glyph, edge (CSS or NULL).
   */
  public static function resolve(array $card): array {
    $out = [];
    foreach (['bg' => 'bg_color', 'trim' => 'trim_color', 'button' => 'button_color'] as $key => $field) {
      $ref = (string) ($card[$field] ?? '');
      $hex = static::hex($ref);
      $out[$key] = [
        'ref' => $ref,
        'hex' => $hex,
        'css' => static::css($ref),
        'text' => $hex ? static::textOn($hex) : NULL,
      ];
    }
    $bg = $out['bg']['hex'];
    $text = $out['bg']['text'];
    $out['button_edge'] = NULL;
    $out['badge'] = NULL;
    $out['badge_glyph'] = NULL;
    $out['edge'] = NULL;
    if ($bg === NULL || $text === NULL) {
      return $out;
    }
    $btn = $out['button']['hex'];
    if ($btn !== NULL && static::ratio($btn, $bg) < 3.0) {
      $out['button_edge'] = static::textCss($text);
    }
    $trim = $out['trim']['hex'];
    if ($trim !== NULL && $out['trim']['text'] !== NULL && static::ratio($trim, $bg) >= 3.0) {
      $out['badge'] = $out['trim']['css'];
      $out['badge_glyph'] = static::textCss($out['trim']['text']);
    }
    else {
      $out['badge'] = static::textCss($text);
      $out['badge_glyph'] = $out['bg']['css'];
    }
    if (static::ratio($bg, self::WHITE) < 1.5) {
      $out['edge'] = static::css(self::EDGE_REF) ?? 'var(--meck-county-2020-cool-grey, #a1a1a4)';
    }
    return $out;
  }

  /**
   * Contrast problems that block saving one card: field => message.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when every pick passes.
   */
  public static function errors(array $card, int $n): array {
    $c = static::resolve($card);
    $errors = [];
    foreach ([
      'bg' => ['bg_color', 'background'],
      'button' => ['button_color', 'button'],
    ] as $key => [$field, $name]) {
      if ($c[$key]['hex'] === NULL) {
        $errors[$field] = new TranslatableMarkup('Card @n @name: pick a MeckNC Colors palette color.', [
          '@n' => $n,
          '@name' => $name,
        ]);
      }
      elseif ($c[$key]['text'] === NULL) {
        $errors[$field] = new TranslatableMarkup('Card @n @name @c: neither white nor County black text reaches 4.5:1 on it. Pick a darker or lighter color.', [
          '@n' => $n,
          '@name' => $name,
          '@c' => static::label($c[$key]['ref']) . ' (' . strtoupper((string) $c[$key]['hex']) . ')',
        ]);
      }
    }
    if ($c['trim']['hex'] === NULL) {
      $errors['trim_color'] = new TranslatableMarkup('Card @n trim: pick a MeckNC Colors palette color.', ['@n' => $n]);
    }
    return $errors;
  }

  /**
   * A label for a ref ("Teal").
   */
  public static function label(string $ref): string {
    $palette = static::palette();
    if ($palette && static::isRef($ref) && is_array($resolved = $palette->resolve($ref))) {
      return (string) ($resolved['label'] ?? $ref);
    }
    return ['county_2020/white' => 'White', 'county_2020/black' => 'Black'][$ref] ?? $ref;
  }

  /**
   * The card with any swatch that no longer resolves set to its default.
   *
   * Used when rendering: a palette color hidden after the block was saved
   * must not drop the card from the page.
   */
  public static function withFallbacks(array $card): array {
    foreach (self::FIELDS as $field) {
      $hex = static::hex((string) ($card[$field] ?? ''));
      $ok = $hex !== NULL && ($field === 'trim_color' || static::textOn($hex) !== NULL);
      if (!$ok) {
        $card[$field] = self::DEFAULTS[$field];
      }
    }
    return $card;
  }

}
