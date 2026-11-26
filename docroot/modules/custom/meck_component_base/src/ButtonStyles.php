<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Button styles and county colors for component buttons.
 *
 * 1.6.0: with meck_buttons installed, build() returns Meck Button classes
 * (see meck()); the USWDS classes below are the fallback without it.
 *
 * Shared copy (meck_component_base 1.3.0) of the class each component used to
 * carry. Components keep a small subclass with their old class name.
 *
 * Buttons use the theme's own classes: "Primary" is usa-button--secondary
 * (the site's filled red button), "Secondary" is usa-button--outline and
 * "Primary on dark background" is usa-button--secondary_dark_bg. With the
 * theme color nothing is overridden. A county color adds a modifier class
 * and CSS custom properties; text is white or dark, whichever reaches 4.5:1,
 * and colors where neither does are not offered. Plain poppy red (#ef3e3d)
 * is never offered: use Poppy red (adjusted).
 *
 * 1.4.2: colors come from the MeckNC Colors palette (see ComponentColors).
 * A theme color name keeps being saved as that name and its hex is read
 * from the palette (same hex). Any other palette color with readable text
 * may be saved as its palette ref, for example "county_2027/teal".
 */
class ButtonStyles {

  /**
   * WCAG 2.1 AA ratio for button text.
   */
  public const MIN_TEXT = 4.5;

  /**
   * Text colors tried on a colored button, in order.
   */
  public const LIGHT_TEXT = '#ffffff';
  public const DARK_TEXT = '#1b1b1b';

  /**
   * The theme's button color (poppy red adjusted), used for checks only.
   */
  public const THEME_COLOR = '#d93838';

  /**
   * Poppy red (dark): the theme red's outline color on a tinted background.
   *
   * Same hue as #d93838, darker (HSL lightness 30%). It keeps 4.5:1 or
   * better on every background the picker offers (worst: 4.765:1 on
   * park_and_rec/county_blue_600) and white text on it is 10.1:1. Used for
   * the text, border and hover fill of an outline button whose theme red
   * would fall below 4.5:1 on the background (1.5.3).
   */
  public const THEME_COLOR_ON_TINT = '#811818';

  /**
   * Style key => theme modifier class.
   */
  public const STYLES = [
    'primary' => 'usa-button--secondary',
    'secondary' => 'usa-button--outline',
    'secondary_dark_bg' => 'usa-button--secondary_dark_bg',
  ];

  /**
   * County colors (meck colors, the same names as the bg-meckco-* classes).
   */
  public const COLORS = [
    'primary-color-purple' => ['label' => 'Purple', 'hex' => '#211746'],
    'primary-color-teal' => ['label' => 'Teal', 'hex' => '#00768a'],
    'primary-color-poppy-red-adjusted' => ['label' => 'Poppy red (adjusted)', 'hex' => '#d93838'],
    'secondary-color-logo-blue' => ['label' => 'Logo blue', 'hex' => '#001e62'],
    'secondary-color-blue' => ['label' => 'Blue', 'hex' => '#5aa3d2'],
    'secondary-color-gold' => ['label' => 'Gold', 'hex' => '#c1962e'],
    'secondary-color-green' => ['label' => 'Green', 'hex' => '#b0d239'],
    'secondary-color-cool-gray' => ['label' => 'Cool gray', 'hex' => '#a1a1a4'],
    'text-color-black' => ['label' => 'Black', 'hex' => '#333333'],
    'text-color-adjusted-cool-gray' => ['label' => 'Adjusted cool gray', 'hex' => '#5d594d'],
  ];

  /**
   * Whether the active theme is (or is based on) the meck theme.
   *
   * The buttons use the meck theme's USWDS button classes. Other themes get
   * a small fallback library with the same look so the buttons stay readable.
   */
  public static function themeHasMeckButtons(): bool {
    if (!\Drupal::hasContainer()) {
      return FALSE;
    }
    $theme = \Drupal::theme()->getActiveTheme();
    $names = array_merge([$theme->getName()], array_keys($theme->getBaseThemeExtensions()));
    return in_array('meck', $names, TRUE);
  }

  /**
   * Button style options.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options.
   */
  public static function styleOptions(): array {
    return [
      'primary' => new TranslatableMarkup('Primary (filled)'),
      'secondary' => new TranslatableMarkup('Secondary (outline)'),
      'secondary_dark_bg' => new TranslatableMarkup('Primary on dark background (white)'),
    ];
  }

  /**
   * Button color options: the theme color, then every color that passes.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup|string>
   *   Options.
   */
  public static function colorOptions(): array {
    $options = ['' => new TranslatableMarkup('Theme color (no override)')];
    foreach (static::validColors() as $key => $color) {
      // Labels are the fixed county color names defined in this class.
      // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
      $options[$key] = new TranslatableMarkup($color['label']);
    }
    return $options;
  }

  /**
   * Colors where white or dark text reaches 4.5:1 on the color.
   *
   * @return array<string, array{label: string, hex: string}>
   *   Colors keyed by name.
   */
  public static function validColors(): array {
    return array_filter(static::COLORS, static fn (array $c): bool => static::textOn($c['hex']) !== NULL);
  }

  /**
   * Cleans a style key.
   */
  public static function style(mixed $value, string $default = 'primary'): string {
    return is_string($value) && isset(static::STYLES[$value]) ? $value : $default;
  }

  /**
   * Cleans a color key ('' is the theme color).
   */
  public static function color(mixed $value): string {
    // Saved before plain poppy red was dropped (it fails 4.5:1 with white
    // text): show the adjusted poppy red instead of the theme color.
    if ($value === 'primary-color-poppy-red' || $value === 'county_2020/poppy_red') {
      $value = 'primary-color-poppy-red-adjusted';
    }
    if (is_string($value) && isset(static::validColors()[$value])) {
      return $value;
    }
    // 1.4.2: aliases and palette refs (only with readable button text).
    $key = ComponentColors::key($value, 'button');
    if ($key === '') {
      return '';
    }
    if (isset(static::validColors()[$key])) {
      return $key;
    }
    $hex = ComponentColors::hex($key);
    return $hex !== NULL && ComponentColors::buttonColorOk($hex) ? $key : '';
  }

  /**
   * The hex of a cleaned color key (palette first, then COLORS).
   */
  public static function hex(string $color): string {
    if ($color === '') {
      return static::THEME_COLOR;
    }
    return ComponentColors::hex($color) ?? (static::COLORS[$color]['hex'] ?? static::THEME_COLOR);
  }

  /**
   * Whether component buttons use Meck Buttons (1.6.0).
   *
   * TRUE when meck_buttons is installed. Its stylesheet then loads on every
   * page (meck_buttons 1.3.0), and build() returns Meck Button classes:
   * meck-button, a style (solid or white) and a tone. Without it (or with
   * no Drupal container, as in unit tests) the old USWDS classes are used.
   */
  public static function useMeckButtons(): bool {
    try {
      return \Drupal::hasContainer() && \Drupal::moduleHandler()->moduleExists('meck_buttons');
    }
    catch (\Throwable) {
      return FALSE;
    }
  }

  /**
   * Meck Button classes for a saved style and color (1.6.0).
   *
   * Primary is Solid; Secondary and Primary on dark background are White
   * (white fill, outline and label in the tone). The theme color is Orange,
   * the Meck primary; a County color becomes the nearest Meck tone. Tone
   * colors and their contrast are set on Appearance > Meck Buttons.
   *
   * @return array{classes: list<string>, style: string}
   *   Classes for the button; style is always ''.
   */
  public static function meck(string $style, string $color): array {
    $style = static::style($style);
    return [
      'classes' => [
        'meck-button',
        $style === 'primary' ? 'meck-button--solid' : 'meck-button--white',
        'meck-button--' . static::tone(static::color($color)),
      ],
      'style' => '',
    ];
  }

  /**
   * The Meck Button tone for a cleaned color key ('' is the theme color).
   */
  public static function tone(string $color): string {
    $fixed = [
      '' => 'orange',
      'primary-color-purple' => 'purple',
      'primary-color-teal' => 'teal',
      'primary-color-poppy-red-adjusted' => 'red',
      'secondary-color-logo-blue' => 'navy',
      'secondary-color-blue' => 'blue',
      'secondary-color-gold' => 'gold',
      'secondary-color-green' => 'green',
      'secondary-color-cool-gray' => 'grey',
      'text-color-black' => 'grey',
      'text-color-adjusted-cool-gray' => 'grey',
    ];
    if (isset($fixed[$color])) {
      return $fixed[$color];
    }
    // A palette ref such as "county_2027/teal": the tone its name names.
    $name = strtolower((string) substr($color, (int) strrpos($color, '/')));
    foreach ([
      'turquoise' => 'teal',
      'teal' => 'teal',
      'purple' => 'purple',
      'orange' => 'orange',
      'gold' => 'gold',
      'yellow' => 'gold',
      'green' => 'green',
      'lime' => 'green',
      'poppy' => 'red',
      'red' => 'red',
      'navy' => 'navy',
      'logo_blue' => 'navy',
      'dark_blue' => 'navy',
      'blue' => 'blue',
      'gray' => 'grey',
      'grey' => 'grey',
      'black' => 'grey',
    ] as $word => $tone) {
      if (str_contains($name, $word)) {
        return $tone;
      }
    }
    return 'orange';
  }

  /**
   * Classes and inline custom properties for one button.
   *
   * @param string $style
   *   A STYLES key.
   * @param string $color
   *   A COLORS key, or '' for the theme color.
   * @param string $prefix
   *   The module's class prefix, for example "rls".
   * @param string $background
   *   The color behind the button (#rrggbb).
   *
   * @return array{classes: list<string>, style: string}
   *   Classes for the button and its style attribute ('' for none).
   */
  public static function build(string $style, string $color, string $prefix, string $background = '#ffffff'): array {
    if (static::useMeckButtons()) {
      return static::meck($style, $color);
    }
    $style = static::style($style);
    $color = static::color($color);
    $classes = ['usa-button', static::STYLES[$style]];
    $hex = static::hex($color);
    // With the theme color the theme styles the button, unless its outline
    // text would fall below 4.5:1 on this background.
    if ($color === '' && ($style !== 'secondary' || static::ratio(static::THEME_COLOR, $background) >= static::MIN_TEXT)) {
      return ['classes' => $classes, 'style' => ''];
    }
    $vars = static::vars($style, $hex, $background);
    $classes[] = $prefix . '__button--custom';
    if ($color !== '') {
      $classes[] = $prefix . '__button--' . Html::getClass($color);
    }
    $css = '';
    foreach ($vars as $name => $value) {
      $css .= '--' . $prefix . '-btn-' . $name . ':' . $value . ';';
    }
    return ['classes' => $classes, 'style' => $css];
  }

  /**
   * Custom property values for a style and color on a background.
   *
   * Hover matches the theme: Primary turns white with colored text and
   * border; Secondary and Primary on dark background fill with the color.
   *
   * @return array<string, string>
   *   Values keyed by property name (without the prefix).
   */
  public static function vars(string $style, string $hex, string $background = '#ffffff'): array {
    $on_color = static::textOn($hex) ?? static::DARK_TEXT;
    $on_white = static::ratio($hex, '#ffffff') >= static::MIN_TEXT ? $hex : static::DARK_TEXT;
    $filled = ['hover-bg' => $hex, 'hover-fg' => $on_color, 'hover-border' => $hex];
    // 1.5.3: an outline button whose color misses 4.5:1 on the background
    // uses a darker shade of the same color for its text, border and hover
    // fill, so text keeps 4.5:1 and the border and the filled hover state
    // keep 3:1 (in fact 4.5:1) against the tint.
    $outline = static::ratio($hex, $background) >= static::MIN_TEXT ? strtolower($hex) : static::shadeOn($hex, $background);
    if ($outline === NULL && static::style($style) === 'secondary') {
      // No darker shade reaches 4.5:1 (a dark background, for example a
      // live-stream card): text and border in white or dark, as before 1.5.3.
      return [
        'bg' => 'transparent',
        'fg' => static::textOn($background) ?? static::DARK_TEXT,
        'border' => static::ratio($hex, $background) >= 3 ? $hex : (static::textOn($background) ?? static::DARK_TEXT),
      ] + $filled;
    }
    return match (static::style($style)) {
      'secondary' => [
        'bg' => 'transparent',
        'fg' => $outline,
        'border' => $outline,
        'hover-bg' => $outline,
        'hover-fg' => static::textOn($outline) ?? static::DARK_TEXT,
        'hover-border' => $outline,
      ],
      'secondary_dark_bg' => [
        'bg' => '#ffffff',
        'fg' => $on_white,
        'border' => 'transparent',
      ] + $filled,
      default => [
        'bg' => $hex,
        'fg' => $on_color,
        'border' => $hex,
        'hover-bg' => '#ffffff',
        'hover-fg' => $on_white,
        'hover-border' => $hex,
      ],
    };
  }

  /**
   * The outline (text and border) color of a button on a background.
   *
   * The color itself when it reaches 4.5:1 on the background. Otherwise
   * THEME_COLOR_ON_TINT for the theme red, or a darker shade of the color
   * (same hue and saturation, lower HSL lightness) that reaches 4.5:1 on
   * the background and keeps 4.5:1 with white text. DARK_TEXT when no
   * shade does.
   *
   * @param string $hex
   *   The button color (#rrggbb).
   * @param string $background
   *   The color behind the button (#rrggbb).
   */
  public static function outlineColor(string $hex, string $background = '#ffffff'): string {
    $hex = strtolower($hex);
    $background = strtolower($background);
    if (static::ratio($hex, $background) >= static::MIN_TEXT) {
      return $hex;
    }
    return static::shadeOn($hex, $background) ?? static::textOn($background) ?? static::DARK_TEXT;
  }

  /**
   * A darker shade of a color that reaches 4.5:1 on a background, or NULL.
   *
   * THEME_COLOR_ON_TINT for the theme red; otherwise the first shade, in
   * HSL lightness steps of 0.01, that reaches 4.5:1 on the background and
   * keeps 4.5:1 with white text. NULL on a dark background (white text
   * reads better there): the button keeps its pre-1.5.3 white or dark text.
   */
  public static function shadeOn(string $hex, string $background): ?string {
    $hex = strtolower($hex);
    $background = strtolower($background);
    // Only on a light background (dark text reads better than white).
    if (static::ratio(static::DARK_TEXT, $background) <= static::ratio(static::LIGHT_TEXT, $background)) {
      return NULL;
    }
    if ($hex === static::THEME_COLOR && static::ratio(static::THEME_COLOR_ON_TINT, $background) >= static::MIN_TEXT) {
      return static::THEME_COLOR_ON_TINT;
    }
    if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/', $hex, $m)) {
      return NULL;
    }
    [$h, $s, $l] = static::toHsl(hexdec($m[1]) / 255, hexdec($m[2]) / 255, hexdec($m[3]) / 255);
    for ($l = round($l - 0.01, 2); $l >= 0.05; $l = round($l - 0.01, 2)) {
      $shade = static::fromHsl($h, $s, $l);
      if (static::ratio($shade, $background) >= static::MIN_TEXT && static::ratio(static::LIGHT_TEXT, $shade) >= static::MIN_TEXT) {
        return $shade;
      }
    }
    return NULL;
  }

  /**
   * RGB (0-1) to HSL (0-1).
   *
   * @return float[]
   *   Hue, saturation, lightness.
   */
  protected static function toHsl(float $r, float $g, float $b): array {
    $max = max($r, $g, $b);
    $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max === $min) {
      return [0.0, 0.0, $l];
    }
    $d = $max - $min;
    $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
    $h = match ($max) {
      $r => ($g - $b) / $d + ($g < $b ? 6 : 0),
      $g => ($b - $r) / $d + 2,
      default => ($r - $g) / $d + 4,
    };
    return [$h / 6, $s, $l];
  }

  /**
   * HSL (0-1) to #rrggbb.
   */
  protected static function fromHsl(float $h, float $s, float $l): string {
    $q = $l < 0.5 ? $l * (1 + $s) : $l + $s - $l * $s;
    $p = 2 * $l - $q;
    $channel = static function (float $t) use ($p, $q): int {
      $t = $t < 0 ? $t + 1 : ($t > 1 ? $t - 1 : $t);
      $v = match (TRUE) {
        $t < 1 / 6 => $p + ($q - $p) * 6 * $t,
        $t < 1 / 2 => $q,
        $t < 2 / 3 => $p + ($q - $p) * (2 / 3 - $t) * 6,
        default => $p,
      };
      return (int) round($v * 255);
    };
    return sprintf('#%02x%02x%02x', $channel($h + 1 / 3), $channel($h), $channel($h - 1 / 3));
  }

  /**
   * White or dark text on a color, whichever passes (white first), or NULL.
   */
  public static function textOn(string $hex): ?string {
    foreach ([static::LIGHT_TEXT, static::DARK_TEXT] as $text) {
      if (static::ratio($text, $hex) >= static::MIN_TEXT) {
        return $text;
      }
    }
    return NULL;
  }

  /**
   * WCAG contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
    $la = static::luminance($a);
    $lb = static::luminance($b);
    if ($la === NULL || $lb === NULL) {
      return 1.0;
    }
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * Relative luminance of a #rrggbb color, or NULL.
   */
  public static function luminance(string $hex): ?float {
    if (!preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m)) {
      return NULL;
    }
    $channel = static function (string $h): float {
      $c = hexdec($h) / 255;
      return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    return 0.2126 * $channel($m[1]) + 0.7152 * $channel($m[2]) + 0.0722 * $channel($m[3]);
  }

}
