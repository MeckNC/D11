<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;

/**
 * Card palettes: meck theme classes plus contrast-checked fallback colors.
 *
 * The meck theme classes (bg-meckco-*) are added for the real site; the
 * module's CSS uses the fallback colors as custom properties so the card
 * also looks right in other themes. Every palette is checked when it is
 * used: text and links need 4.5:1 against the background and the focus
 * ring 3:1; a palette that fails is not offered.
 */
final class StreamStyles {

  /**
   * Palette keys saved by 1.0.x, mapped to the meck values (same colors).
   */
  public const LEGACY = [
    'none' => '',
    'meck_faded_purple' => 'color-faded-purple',
    'meck_overlay_gray' => 'color-overlay-gray',
    'meck_purple' => 'primary-color-purple',
    'meck_logo_blue' => 'secondary-color-logo-blue',
    'meck_teal' => 'primary-color-teal',
  ];

  /**
   * Minimum text contrast (WCAG 1.4.3).
   */
  public const MIN_TEXT = 4.5;

  /**
   * Minimum non-text contrast for the focus ring (WCAG 1.4.11).
   */
  public const MIN_UI = 3.0;

  /**
   * Palettes keyed by machine name.
   *
   * Keys are the meck theme bgColor / color values ('' is no background);
   * labels match the meck theme. The '' palette is checked against a white
   * page.
   */
  public const STYLES = [
    '' => [
      'label' => 'None (page colors)',
      'classes' => '',
      'background' => '#ffffff',
      'text' => '#1b1b1b',
      'heading' => '#211746',
      'link' => '#1a4480',
      'focus' => '#2491ff',
      'accent' => '#00768a',
      'dark' => FALSE,
    ],
    'color-faded-purple' => [
      'label' => 'Faded purple',
      'classes' => 'bg-meckco-color-faded-purple',
      'background' => '#f5f5fa',
      'text' => '#1b1b1b',
      'heading' => '#211746',
      'link' => '#1a4480',
      'focus' => '#1a4480',
      'accent' => '#00768a',
      'dark' => FALSE,
    ],
    'color-overlay-gray' => [
      'label' => 'Overlay gray',
      'classes' => 'bg-meckco-color-overlay-gray',
      'background' => '#f5f5f6',
      'text' => '#1b1b1b',
      'heading' => '#211746',
      'link' => '#1a4480',
      'focus' => '#1a4480',
      'accent' => '#00768a',
      'dark' => FALSE,
    ],
    'primary-color-purple' => [
      'label' => 'Purple',
      'classes' => 'bg-meckco-primary-color-purple',
      'background' => '#211746',
      'text' => '#ffffff',
      'heading' => '#ffffff',
      'link' => '#ffffff',
      'focus' => '#ffffff',
      'accent' => '#5aa3d2',
      'dark' => TRUE,
    ],
    'secondary-color-logo-blue' => [
      'label' => 'Logo blue',
      'classes' => 'bg-meckco-secondary-color-logo-blue',
      'background' => '#001e62',
      'text' => '#ffffff',
      'heading' => '#ffffff',
      'link' => '#ffffff',
      'focus' => '#ffffff',
      'accent' => '#5aa3d2',
      'dark' => TRUE,
    ],
    'primary-color-teal' => [
      'label' => 'Teal',
      'classes' => 'bg-meckco-primary-color-teal',
      'background' => '#00768a',
      'text' => '#ffffff',
      'heading' => '#ffffff',
      'link' => '#ffffff',
      'focus' => '#ffffff',
      'accent' => '#ffffff',
      'dark' => TRUE,
    ],
  ];

  /**
   * Badge colors (text is always shown; color is not the only cue).
   */
  public const BADGES = [
    'live' => ['background' => '#d93838', 'text' => '#ffffff'],
    'custom' => ['background' => '#00768a', 'text' => '#ffffff'],
  ];

  /**
   * Returns the palettes that pass the contrast checks.
   *
   * @return array<string, array<string, mixed>>
   *   Palettes keyed by machine name.
   */
  public static function valid(): array {
    $out = [];
    foreach (self::STYLES as $key => $style) {
      if (self::check($style) === []) {
        $out[$key] = $style;
      }
    }
    return $out;
  }

  /**
   * Options for a select list.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Labels keyed by machine name.
   */
  public static function options(): array {
    $options = [];
    foreach (self::valid() as $key => $style) {
      // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
      $options[$key] = new TranslatableMarkup($style['label']);
    }
    return $options;
  }

  /**
   * Returns a valid palette, falling back to "none".
   *
   * @return array<string, mixed>
   *   The palette.
   */
  public static function get(string $key): array {
    $valid = self::valid();
    $key = self::key($key);
    return $valid[$key] ?? self::paletteStyle($key) ?? self::STYLES[''];
  }

  /**
   * A card style for any visible palette color (1.4.0), or NULL.
   *
   * Light backgrounds keep the page colors (dark text, purple heading, blue
   * links, blue focus); dark ones use white, as the theme-name styles do.
   * Every part still has to pass check() (4.5:1 text, 3:1 focus), so a
   * color that fits neither is not offered.
   *
   * @param string $ref
   *   A palette ref ("county_2027/teal").
   */
  public static function paletteStyle(string $ref): ?array {
    if (!ComponentColors::isRef($ref) || ComponentColors::cssValue($ref) === NULL) {
      return NULL;
    }
    $hex = self::refHex($ref);
    if ($hex === '') {
      return NULL;
    }
    $light = [
      'text' => '#1b1b1b',
      'heading' => '#211746',
      'link' => '#1a4480',
      'focus' => '#1a4480',
      'accent' => '#00768a',
      'dark' => FALSE,
    ];
    $dark = [
      'text' => '#ffffff',
      'heading' => '#ffffff',
      'link' => '#ffffff',
      'focus' => '#ffffff',
      'accent' => '#ffffff',
      'dark' => TRUE,
    ];
    foreach ([$light, $dark] as $colors) {
      // No classes: the color is the inline --rls-bg (colorStyle()).
      $style = ['label' => ComponentColors::label($ref), 'classes' => '', 'background' => $hex] + $colors;
      if (self::check($style) === []) {
        if (self::ratio($style['accent'], $hex) < self::MIN_UI) {
          $style['accent'] = $style['text'];
        }
        return $style;
      }
    }
    return NULL;
  }

  /**
   * Lists contrast failures for a palette (empty when it passes).
   *
   * @param array<string, mixed> $style
   *   The palette.
   *
   * @return string[]
   *   Failure descriptions.
   */
  public static function check(array $style): array {
    $fail = [];
    foreach (['text' => self::MIN_TEXT, 'heading' => self::MIN_TEXT, 'link' => self::MIN_TEXT, 'focus' => self::MIN_UI] as $key => $min) {
      $ratio = self::ratio((string) ($style[$key] ?? ''), (string) ($style['background'] ?? ''));
      if ($ratio < $min) {
        $fail[] = sprintf('%s %.2f:1 < %.1f:1', $key, $ratio, $min);
      }
    }
    return $fail;
  }

  /**
   * WCAG contrast ratio of two #rrggbb colors (0 if either is invalid).
   */
  public static function ratio(string $a, string $b): float {
    $la = self::luminance($a);
    $lb = self::luminance($b);
    if ($la === NULL || $lb === NULL) {
      return 0.0;
    }
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * Relative luminance of a #rrggbb color.
   */
  public static function luminance(string $hex): ?float {
    if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m)) {
      return NULL;
    }
    $channel = static function (string $h): float {
      $c = hexdec($h) / 255;
      return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * $channel($m[1]) + 0.7152 * $channel($m[2]) + 0.0722 * $channel($m[3]);
  }

  /**
   * Maps a saved palette key (including 1.0.x keys) to a valid key.
   *
   * 1.3.12: also reads the MeckNC Colors ref the background picker submits
   * (county_2020/purple is saved as primary-color-purple, as before).
   */
  public static function key(string $key): string {
    $key = self::LEGACY[$key] ?? $key;
    if (ComponentColors::isRef($key)) {
      foreach (array_keys(self::STYLES) as $name) {
        if ($name !== '' && (ComponentColors::COLORS[$name]['ref'] ?? NULL) === $key) {
          $key = $name;
          break;
        }
      }
    }
    if (isset(self::valid()[$key])) {
      return $key;
    }
    // 1.4.0: any other visible palette color is kept as its ref.
    return self::paletteStyle($key) !== NULL ? $key : '';
  }

  /**
   * Text colors the card text picker offers (1.3.12), as palette refs.
   *
   * The chosen color is used for the text, the heading and the links; each
   * needs 4.5:1 on the card background.
   */
  public const TEXT_REFS = [
    'county_2020/white',
    'county_2020/black',
    'county_2020/purple',
    'county_2020/logo_blue',
  ];

  /**
   * Accent bar colors the accent picker offers (1.3.12), as theme names.
   *
   * The shared accent role plus white (the Teal card's accent). The bar
   * needs 3:1 on the card background (WCAG 1.4.11).
   */
  public const ACCENT_NAMES = [
    'primary-color-purple',
    'primary-color-teal',
    'primary-color-poppy-red',
    'primary-color-poppy-red-adjusted',
    'secondary-color-logo-blue',
    'secondary-color-blue',
    'secondary-color-gold',
    'secondary-color-green',
    'secondary-color-cool-gray',
    'text-color-black',
    'text-color-adjusted-cool-gray',
    'text-color-white',
  ];

  /**
   * The background refs the card background picker offers (1.3.12).
   *
   * @return array<string, string>
   *   Palette ref => card style key (the theme class name).
   */
  public static function backgroundRefs(): array {
    $out = [];
    foreach (array_keys(self::valid()) as $key) {
      $ref = ComponentColors::COLORS[$key]['ref'] ?? NULL;
      if ($key !== '' && $ref !== NULL) {
        $out[$ref] = $key;
      }
    }
    // 1.4.0: every visible palette group, kept to colors with a passing
    // light or dark card style; saved as the ref itself.
    $palette = ComponentColors::palette();
    if ($palette) {
      foreach ($palette->groups() as $gid => $group) {
        foreach ($palette->colors($gid) as $color_key => $color) {
          $ref = $gid . '/' . $color_key;
          if (!isset($out[$ref]) && self::paletteStyle($ref) !== NULL) {
            $out[$ref] = $ref;
          }
        }
      }
    }
    return $out;
  }

  /**
   * Accent refs the accent picker offers.
   *
   * @return string[]
   *   Palette refs.
   */
  public static function accentRefs(): array {
    $out = [];
    foreach (self::ACCENT_NAMES as $name) {
      $out[] = ComponentColors::COLORS[$name]['ref'];
    }
    // 1.4.0: every visible palette color; the 3:1 check against the card
    // background runs when the block is saved (accentFailure()).
    $palette = ComponentColors::palette();
    if ($palette) {
      foreach ($palette->groups() as $gid => $group) {
        foreach (array_keys($palette->colors($gid)) as $color_key) {
          $out[] = $gid . '/' . $color_key;
        }
      }
    }
    return array_values(array_unique($out));
  }

  /**
   * The #rrggbb of a palette ref (palette first, theme hex fallback).
   */
  public static function refHex(string $ref): string {
    if (!ComponentColors::isRef($ref)) {
      return '';
    }
    $hex = ComponentColors::hex($ref);
    if ($hex === NULL) {
      foreach (ComponentColors::COLORS as $color) {
        if ($color['ref'] === $ref) {
          $hex = $color['hex'];
        }
      }
    }
    return is_string($hex) ? strtolower($hex) : '';
  }

  /**
   * The ref of a palette color with exactly this hex among $refs, or ''.
   *
   * @param string $hex
   *   A #rrggbb color.
   * @param string[] $refs
   *   Candidate refs.
   */
  protected static function refFor(string $hex, array $refs): string {
    foreach ($refs as $ref) {
      if (self::refHex($ref) === strtolower($hex)) {
        return $ref;
      }
    }
    return '';
  }

  /**
   * The text ref a card style shows today, or '' (1.3.12).
   *
   * Dark cards use white for text, heading and links: county_2020/white.
   * Light cards mix three colors (#1b1b1b text, purple heading, #1a4480
   * links), so they have no single palette text color: '' ("Card style
   * colors").
   */
  public static function defaultText(string $key): string {
    $style = self::get($key);
    if ($style['text'] !== $style['heading'] || $style['text'] !== $style['link']) {
      return '';
    }
    return self::refFor((string) $style['text'], self::TEXT_REFS);
  }

  /**
   * The accent ref a card style shows today (1.3.12).
   */
  public static function defaultAccent(string $key): string {
    return self::refFor((string) self::get($key)['accent'], self::accentRefs());
  }

  /**
   * A saved or submitted text color for a card style, cleaned (1.3.12).
   *
   * @return string
   *   A ref from TEXT_REFS with 4.5:1 on the card background, or '' (the
   *   card style colors). The style's own color is saved as ''.
   */
  public static function textColor(mixed $value, string $key): string {
    if (!is_string($value) || !in_array($value, self::TEXT_REFS, TRUE) || $value === self::defaultText($key)) {
      return '';
    }
    return self::textFailure($value, $key) === NULL ? $value : '';
  }

  /**
   * A saved or submitted accent color for a card style, cleaned (1.3.12).
   *
   * @return string
   *   A ref from accentRefs() with 3:1 on the card background, or '' (the
   *   card style accent). The style's own accent is saved as ''.
   */
  public static function accentColor(mixed $value, string $key): string {
    if (!is_string($value) || !in_array($value, self::accentRefs(), TRUE) || $value === self::defaultAccent($key)) {
      return '';
    }
    return self::accentFailure($value, $key) === NULL ? $value : '';
  }

  /**
   * The text contrast on a card style when under 4.5:1, else NULL.
   */
  public static function textFailure(string $ref, string $key): ?float {
    $ratio = self::ratio(self::refHex($ref), (string) self::get($key)['background']);
    return $ratio < self::MIN_TEXT ? $ratio : NULL;
  }

  /**
   * The accent bar contrast on a card style when under 3:1, else NULL.
   */
  public static function accentFailure(string $ref, string $key): ?float {
    $ratio = self::ratio(self::refHex($ref), (string) self::get($key)['background']);
    return $ratio < self::MIN_UI ? $ratio : NULL;
  }

  /**
   * Inline custom properties for a card's chosen colors (1.3.12).
   *
   * Empty when the card uses its style's colors, so cards saved before
   * 1.3.12 render the same markup. A chosen color is written as its MeckNC
   * Colors token with the hex fallback, for example
   * "--rls-accent: var(--meck-county-2020-gold, #c1962e)".
   */
  public static function colorStyle(string $key, string $text, string $accent): string {
    $out = [];
    // 1.4.0: a palette background is one inline --rls-bg.
    if (ComponentColors::isRef($key) && self::paletteStyle($key) !== NULL) {
      $out[] = '--rls-bg: ' . self::cssVar($key);
    }
    $text = self::textColor($text, $key);
    if ($text !== '') {
      foreach (['--rls-text', '--rls-heading', '--rls-link'] as $property) {
        $out[] = $property . ': ' . self::cssVar($text);
      }
    }
    $accent = self::accentColor($accent, $key);
    if ($accent !== '') {
      $out[] = '--rls-accent: ' . self::cssVar($accent);
    }
    return implode('; ', $out);
  }

  /**
   * The CSS of a palette ref: var(--meck-GROUP-KEY, #hex).
   */
  protected static function cssVar(string $ref): string {
    [$group, $key] = explode('/', $ref, 2);
    $name = '--meck-' . str_replace('_', '-', $group) . '-' . str_replace('_', '-', $key);
    return 'var(' . $name . ', ' . self::refHex($ref) . ')';
  }

}
