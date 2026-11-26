<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Colors and contrast rules for the Hero search component.
 *
 * Every color is a MeckNC Colors palette ref ("group/key"). The hex values
 * below are the installed palette values (meck_colors config/install) and
 * are only the literal fallback inside var(): the live color always comes
 * from the palette (the --meck-* token and the meck_colors.palette service).
 *
 * The one exception is the default hero background, the County 2020 brand
 * guide's "10% Dark Grey backdrop" (#efeeed, Visual Guidelines 2.2.4, the
 * warm neutral Mike picked at v7a). It is the only tint the brand guide
 * allows for page areas, but MeckNC Colors has no entry for it, so it is
 * the picker's "no override" choice (saved as '') instead of a palette ref.
 *
 * Text on any fill is County 2020 White (#ffffff), County 2020 Black
 * (#333333) or County 2027 Black (#000000), the first that reaches 4.5:1.
 * County 2027 Black is what lets Light Orange (#DF663D, the Figma primary
 * and the default search button) carry text: white is 3.4:1 on it, #333 is
 * 3.7:1, black is 6.1:1. A pick where none does, or where a button or pill
 * is under 3:1 against what is behind it, is refused (errors()).
 */
final class HeroColors {

  /**
   * The warm neutral default background (brand guide 10% Dark Grey backdrop).
   */
  public const WARM = '#efeeed';

  /**
   * Text colors, both palette colors: County 2020 White and Black.
   */
  public const WHITE = '#ffffff';
  public const BLACK = '#333333';

  /**
   * County 2027 Black: text on fills where neither of the above reaches 4.5:1.
   */
  public const BLACK_DEEP = '#000000';
  public const WHITE_REF = 'county_2020/white';
  public const BLACK_REF = 'county_2020/black';

  /**
   * Feature card surface (County 2020 White) and its heading color.
   */
  public const CARD = '#ffffff';
  public const CARD_HEADING_REF = 'county_2027/county_dark_blue';

  /**
   * Defaults from the mockup (v16): teal pills, orange buttons, navy tag.
   *
   * 1.5.1: the buttons are County 2027 Light Orange (#DF663D, black text),
   * the same as every header search button (meck_uswds 1.0.61).
   */
  public const DEFAULTS = [
    'bg_color' => '',
    'pill_color' => 'county_2020/teal',
    'button_color' => 'county_2027/light_orange',
    'card_tag_color' => 'county_2027/county_dark_blue',
    'card_button_color' => 'county_2027/light_orange',
  ];

  /**
   * Photo design defaults (1.6.0): navy tint fading to teal, turquoise wave.
   *
   * The tint lies over the background photo: tint_start under the text,
   * tint_end toward the right (wide screens) or the bottom (phones). The wave
   * is a turquoise band (wave_start to wave_end) above wave_base, which
   * should match the section under the hero (white by default).
   */
  public const PHOTO_DEFAULTS = [
    'tint_start' => 'county_2027/navy',
    'tint_end' => 'county_2027/teal',
    'wave_start' => 'county_2027/light_turquoise',
    'wave_end' => 'park_and_rec/light_turquoise_200',
    'wave_base' => 'county_2020/white',
    // 1.6.1: the bar under the heading (Light Orange shows on the navy).
    'accent_color' => 'county_2027/light_orange',
  ];

  /**
   * Least tint opacity under any hero text (photo design, see the CSS).
   *
   * The stylesheet's tint is never thinner than 0.85 where text sits. The
   * check assumes the photo is pure white there (the worst case), so white
   * text on tint_start must reach 4.5:1 with the tint at this opacity over
   * white.
   */
  public const TINT_TEXT_ALPHA = 0.84;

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
   *
   * The background '' is the warm neutral default.
   */
  public static function hex(string $ref, bool $background = FALSE): ?string {
    if ($background && $ref === '') {
      return self::WARM;
    }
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
  public static function css(string $ref, bool $background = FALSE): ?string {
    if ($background && $ref === '') {
      return self::WARM;
    }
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
    return match (strtolower($text_hex)) {
      self::WHITE => 'var(--meck-county-2020-white, ' . self::WHITE . ')',
      self::BLACK_DEEP => 'var(--meck-county-2027-black, ' . self::BLACK_DEEP . ')',
      default => 'var(--meck-county-2020-black, ' . self::BLACK . ')',
    };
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
   * The palette text color for a fill (white first), or NULL.
   *
   * White, then County 2020 Black, then County 2027 Black; NULL when none
   * reaches 4.5:1.
   */
  public static function textOn(string $fill_hex): ?string {
    foreach ([self::WHITE, self::BLACK, self::BLACK_DEEP] as $text) {
      if (static::ratio($text, $fill_hex) >= 4.5) {
        return $text;
      }
    }
    return NULL;
  }

  /**
   * The hero text color for a background: Black first (dark text, as v7a).
   */
  public static function heroText(string $bg_hex): ?string {
    foreach ([self::BLACK, self::WHITE] as $text) {
      if (static::ratio($text, $bg_hex) >= 4.5) {
        return $text;
      }
    }
    return NULL;
  }

  /**
   * Palette refs a picker offers: every visible color that can carry text.
   *
   * @param bool $background
   *   TRUE for the hero background (hero text must reach 4.5:1 on it);
   *   FALSE for fills with text on them (buttons, pills, tag).
   *
   * @return string[]
   *   Refs.
   */
  public static function refs(bool $background): array {
    $refs = [];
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
    foreach ($candidates as $ref) {
      $hex = static::hex($ref);
      if ($hex === NULL) {
        continue;
      }
      $ok = $background ? static::heroText($hex) !== NULL : static::textOn($hex) !== NULL;
      if ($ok) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * A fill laid over white at an opacity: "#rrggbb".
   */
  public static function overWhite(string $hex, float $alpha): string {
    $hex = ltrim($hex, '#');
    $out = '#';
    for ($i = 0; $i < 3; $i++) {
      $c = hexdec(substr($hex, $i * 2, 2));
      $out .= sprintf('%02x', (int) round($c * $alpha + 255 * (1 - $alpha)));
    }
    return $out;
  }

  /**
   * TRUE when white hero text stays readable on a tint color (photo design).
   */
  public static function tintOk(string $hex): bool {
    return static::ratio(self::WHITE, static::overWhite($hex, self::TINT_TEXT_ALPHA)) >= 4.5;
  }

  /**
   * Palette refs for the photo design pickers (1.6.0).
   *
   * @param bool $text
   *   TRUE for tint_start (white text must stay readable on it); FALSE for
   *   the decorative tint_end and wave colors (any palette color).
   *
   * @return string[]
   *   Refs.
   */
  public static function designRefs(bool $text): array {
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
      if ($hex !== NULL && (!$text || static::tintOk($hex))) {
        $refs[] = $ref;
      }
    }
    return $refs;
  }

  /**
   * CSS values of the photo design colors: key => var(), NULL when missing.
   *
   * @return array<string, ?string>
   *   Keyed tint_start, tint_end, wave_start, wave_end, wave_base.
   */
  public static function designCss(array $data): array {
    $out = [];
    foreach (array_keys(self::PHOTO_DEFAULTS) as $key) {
      $out[$key] = static::css((string) ($data[$key] ?? ''));
    }
    return $out;
  }

  /**
   * Resolved colors for a block: hex, CSS and text colors.
   *
   * @param array $data
   *   Normalized block data (HeroSearchData::normalize()).
   *
   * @return array<string, array{ref: string, hex: ?string, css: ?string, text: ?string}>
   *   Keyed bg, pill, button, tag, card_button.
   */
  public static function resolve(array $data): array {
    $bg = (string) ($data['bg_color'] ?? '');
    $bg_hex = static::hex($bg, TRUE);
    $out = [
      'bg' => [
        'ref' => $bg,
        'hex' => $bg_hex,
        'css' => static::css($bg, TRUE),
        'text' => $bg_hex ? static::heroText($bg_hex) : NULL,
      ],
    ];
    foreach ([
      'pill' => 'pill_color',
      'button' => 'button_color',
      'tag' => 'card_tag_color',
      'card_button' => 'card_button_color',
    ] as $key => $field) {
      $ref = (string) ($data[$field] ?? '');
      $hex = static::hex($ref);
      $out[$key] = [
        'ref' => $ref,
        'hex' => $hex,
        'css' => static::css($ref),
        'text' => $hex ? static::textOn($hex) : NULL,
      ];
    }
    return $out;
  }

  /**
   * Contrast problems that block saving: field => message.
   *
   * - Hero text (heading, intro, label, "Popular searches") on the
   *   background: 4.5:1 with County 2020 Black or White.
   * - Search button and pills: their text 4.5:1 on the fill; the pills 3:1
   *   against the hero background and the button 3:1 against the white
   *   search bar it sits in (WCAG 1.4.11).
   * - 1.6.0 photo design: white hero text on tint_start (at the least tint
   *   opacity, over a white photo) 4.5:1. The pills there are identified by
   *   their own text (white on the pill, 4.5:1), so they are not checked
   *   3:1 against the tint (WCAG 1.4.11 does not require a visible pill
   *   edge when the text identifies the link).
   * - Feature card (white): tag text 4.5:1 on the tag; the card button text
   *   4.5:1 and the button 3:1 against the white card.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Empty when every pick passes.
   */
  public static function errors(array $data): array {
    $c = static::resolve($data);
    $errors = [];
    $label = static fn(string $ref, ?string $hex): string => static::label($ref) . ($hex ? ' (' . strtoupper($hex) . ')' : '');
    $photo = ($data['design'] ?? 'classic') === 'photo';
    if ($photo) {
      // 1.6.0 photo design: white text on the tint; the background picker
      // is not used.
      $start = static::hex((string) ($data['tint_start'] ?? ''));
      if ($start === NULL) {
        $errors['tint_start'] = new TranslatableMarkup('Tint color: pick a MeckNC Colors palette color.');
      }
      elseif (!static::tintOk($start)) {
        $errors['tint_start'] = new TranslatableMarkup('Tint color @c is too light: white text over the photo would be under 4.5:1. Pick a darker tint.', ['@c' => $label((string) $data['tint_start'], $start)]);
      }
      $decorative = [
        'tint_end' => 'Tint fade color',
        'wave_start' => 'Wave color',
        'wave_end' => 'Wave fade color',
        'wave_base' => 'Color under the wave',
        'accent_color' => 'Accent bar',
      ];
      foreach ($decorative as $field => $name) {
        if (static::hex((string) ($data[$field] ?? '')) === NULL) {
          $errors[$field] = new TranslatableMarkup('@name: pick a MeckNC Colors palette color.', ['@name' => $name]);
        }
      }
    }
    elseif ($c['bg']['hex'] === NULL) {
      $errors['bg_color'] = new TranslatableMarkup('Background: pick a MeckNC Colors palette color.');
    }
    elseif ($c['bg']['text'] === NULL) {
      $errors['bg_color'] = new TranslatableMarkup('Background @c: neither white nor County black text reaches 4.5:1 on it. Pick another background.', ['@c' => $label($c['bg']['ref'], $c['bg']['hex'])]);
    }
    $bg_hex = $c['bg']['hex'] ?? self::WARM;
    // What each fill sits on: the pills on the hero background; the search
    // button inside the white search bar (its 2px dark edge sets the bar
    // off from the background), so 1.5.1 checks the button against white.
    foreach ([
      'button' => ['button_color', 'Search button', self::CARD, 'search bar'],
      'pill' => ['pill_color', 'Popular searches pills', NULL, NULL],
    ] as $key => [$field, $name, $behind, $behind_name]) {
      $hex = $c[$key]['hex'];
      if ($hex === NULL) {
        $errors[$field] = new TranslatableMarkup('@name: pick a MeckNC Colors palette color.', ['@name' => $name]);
        continue;
      }
      if ($c[$key]['text'] === NULL) {
        $errors[$field] = new TranslatableMarkup('@name color @c: its text would be under 4.5:1. Pick a darker or lighter color.', [
          '@name' => $name,
          '@c' => $label($c[$key]['ref'], $hex),
        ]);
      }
      elseif ($behind !== NULL && static::ratio($hex, $behind) < 3.0) {
        $errors[$field] = new TranslatableMarkup('@name color @c is only @r:1 against the white @where (needs 3:1).', [
          '@name' => $name,
          '@c' => $label($c[$key]['ref'], $hex),
          '@r' => number_format(floor(static::ratio($hex, $behind) * 100) / 100, 2),
          '@where' => $behind_name,
        ]);
      }
      elseif ($behind === NULL && !$photo && static::ratio($hex, $bg_hex) < 3.0) {
        $errors[$field] = new TranslatableMarkup('@name color @c is only @r:1 against the background @b (needs 3:1). Pick another @lname color or another background.', [
          '@name' => $name,
          '@lname' => mb_strtolower($name),
          '@c' => $label($c[$key]['ref'], $hex),
          '@r' => number_format(floor(static::ratio($hex, $bg_hex) * 100) / 100, 2),
          '@b' => $label($c['bg']['ref'], $bg_hex),
        ]);
      }
    }
    if (!empty($data['card_enabled'])) {
      $tag = $c['tag'];
      if (trim((string) ($data['card_tag'] ?? '')) !== '') {
        if ($tag['hex'] === NULL || $tag['text'] === NULL) {
          $errors['card_tag_color'] = new TranslatableMarkup('Feature card tag color: pick a palette color its text can be read on (4.5:1).');
        }
      }
      $btn = $c['card_button'];
      if (trim((string) ($data['card_button_text'] ?? '')) !== '') {
        if ($btn['hex'] === NULL || $btn['text'] === NULL) {
          $errors['card_button_color'] = new TranslatableMarkup('Feature card button color: pick a palette color its text can be read on (4.5:1).');
        }
        elseif (static::ratio($btn['hex'], self::CARD) < 3.0) {
          $errors['card_button_color'] = new TranslatableMarkup('Feature card button color @c is only @r:1 against the white card (needs 3:1).', [
            '@c' => $label($btn['ref'], $btn['hex']),
            '@r' => number_format(floor(static::ratio($btn['hex'], self::CARD) * 100) / 100, 2),
          ]);
        }
      }
    }
    return $errors;
  }

  /**
   * A label for a ref ("Teal"), or the warm neutral name for ''.
   */
  public static function label(string $ref): string {
    if ($ref === '') {
      return (string) new TranslatableMarkup('Warm neutral');
    }
    $palette = static::palette();
    if ($palette && static::isRef($ref)) {
      return (string) ($palette->resolve($ref)['label'] ?? $ref);
    }
    return $ref;
  }

}
