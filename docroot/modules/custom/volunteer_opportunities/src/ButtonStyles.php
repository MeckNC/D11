<?php

declare(strict_types=1);

namespace Drupal\volunteer_opportunities;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Meck (USWDS) button styles and county colors for this module's buttons.
 *
 * Buttons use the theme's own classes: "Primary" is usa-button--secondary
 * (the site's filled red button), "Secondary" is usa-button--outline and
 * "Primary on dark background" is usa-button--secondary_dark_bg. With the
 * theme color nothing is overridden. A county color adds a modifier class
 * and CSS custom properties; text is white or dark, whichever reaches 4.5:1,
 * and colors where neither does are not offered.
 */
final class ButtonStyles {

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
    'primary-color-poppy-red' => ['label' => 'Poppy red', 'hex' => '#ef3e3d'],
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
    foreach (self::validColors() as $key => $color) {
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
    return array_filter(self::COLORS, static fn (array $c): bool => self::textOn($c['hex']) !== NULL);
  }

  /**
   * Cleans a style key.
   */
  public static function style(mixed $value, string $default = 'primary'): string {
    return is_string($value) && isset(self::STYLES[$value]) ? $value : $default;
  }

  /**
   * Cleans a color key ('' is the theme color).
   */
  public static function color(mixed $value): string {
    return is_string($value) && isset(self::validColors()[$value]) ? $value : '';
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
    // 1.x: Meck Buttons when meck_buttons is installed (shared mapping).
    if (\Drupal\meck_component_base\ButtonStyles::useMeckButtons()) {
      return \Drupal\meck_component_base\ButtonStyles::meck($style, $color);
    }
    $style = self::style($style);
    $color = self::color($color);
    $classes = ['usa-button', self::STYLES[$style]];
    $hex = $color === '' ? self::THEME_COLOR : self::COLORS[$color]['hex'];
    // With the theme color the theme styles the button, unless its outline
    // text would fall below 4.5:1 on this background.
    if ($color === '' && ($style !== 'secondary' || self::ratio(self::THEME_COLOR, $background) >= self::MIN_TEXT)) {
      return ['classes' => $classes, 'style' => ''];
    }
    $vars = self::vars($style, $hex, $background);
    $classes[] = $prefix . '__button--custom';
    if ($color !== '') {
      $classes[] = $prefix . '__button--' . $color;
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
    $on_color = self::textOn($hex) ?? self::DARK_TEXT;
    $on_white = self::ratio($hex, '#ffffff') >= self::MIN_TEXT ? $hex : self::DARK_TEXT;
    $filled = ['hover-bg' => $hex, 'hover-fg' => $on_color, 'hover-border' => $hex];
    return match (self::style($style)) {
      'secondary' => [
        'bg' => 'transparent',
        'fg' => self::ratio($hex, $background) >= self::MIN_TEXT ? $hex : (self::textOn($background) ?? self::DARK_TEXT),
        'border' => self::ratio($hex, $background) >= 3 ? $hex : (self::textOn($background) ?? self::DARK_TEXT),
      ] + $filled,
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
   * White or dark text on a color, whichever passes (white first), or NULL.
   */
  public static function textOn(string $hex): ?string {
    foreach ([self::LIGHT_TEXT, self::DARK_TEXT] as $text) {
      if (self::ratio($text, $hex) >= self::MIN_TEXT) {
        return $text;
      }
    }
    return NULL;
  }

  /**
   * WCAG contrast ratio of two #rrggbb colors.
   */
  public static function ratio(string $a, string $b): float {
    $la = self::luminance($a);
    $lb = self::luminance($b);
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
