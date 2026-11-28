<?php

declare(strict_types=1);

namespace Drupal\meck_fontawesome;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Markup;

/**
 * Drawing an icon, and cleaning icon names editors typed in 1.0.0 forms.
 *
 * Markup (decorative, the text next to it carries the meaning):
 * <span class="meck-fa meck-fa--solid" aria-hidden="true">GLYPH</span>
 * GLYPH is the icon's own code point in the self-hosted webfont, so no
 * per-icon CSS is needed. Duotone styles add a second layer.
 */
final class Icon {

  /**
   * The library with the @font-face rules.
   */
  public const LIBRARY = 'meck_fontawesome/webfont';

  /**
   * Class tokens in pasted markup that are styles or sizes, never names.
   */
  public const NOT_ICONS = [
    'fas', 'far', 'fal', 'fat', 'fad', 'fab', 'fa', 'sharp', 'fw', 'lg', 'xl', '2x', 'solid', 'regular',
    'light', 'thin', 'duotone', 'brands', 'classic',
  ];

  /**
   * Cleans a typed name: "fa-briefcase", '<i class="fa-solid fa-briefcase">'.
   */
  public static function cleanName(string $name): string {
    $name = strtolower(trim($name));
    if ($name === '') {
      return '';
    }
    if (preg_match('/class\s*=\s*["\']([^"\']*)["\']/', $name, $m)) {
      $name = trim($m[1]);
    }
    $tokens = preg_split('/\s+/', $name) ?: [];
    if (count($tokens) > 1 && str_contains($name, 'fa-')) {
      $icon = '';
      foreach ($tokens as $token) {
        if (str_starts_with($token, 'fa-') && !in_array(substr($token, 3), self::NOT_ICONS, TRUE)) {
          $icon = substr($token, 3);
        }
      }
      $name = $icon !== '' ? $icon : $name;
    }
    return preg_replace('/^fa-/', '', $name) ?? $name;
  }

  /**
   * Whether a name has the Font Awesome format (briefcase, fire-flame).
   */
  public static function isValidName(string $name): bool {
    return strlen($name) <= 60 && (bool) preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name);
  }

  /**
   * Whether a style key has the right format (solid, sharp-light).
   */
  public static function isValidStyle(string $style): bool {
    return strlen($style) <= 40 && (bool) preg_match('/^[a-z]+(-[a-z]+)*$/', $style);
  }

  /**
   * The catalog service.
   */
  protected static function catalog(): Catalog {
    return \Drupal::service('meck_fontawesome.catalog');
  }

  /**
   * The icon's inner markup, or '' when the icon is not in the shipped files.
   */
  public static function markup(string $name, string $style, array $classes = []): string {
    $catalog = static::catalog();
    $draw = $catalog->drawStyle($name, $style);
    if ($draw === NULL) {
      return '';
    }
    $icon = $catalog->icon($name);
    $char = mb_chr((int) hexdec($icon[1]), 'UTF-8');
    if ($char === FALSE) {
      return '';
    }
    $class = array_merge(['meck-fa', 'meck-fa--' . $draw], $classes);
    $inner = '<span class="meck-fa__p">' . $char . '</span>';
    $style = $catalog->styles()[$draw];
    if (!empty($style['duotone'])) {
      // Duotone: a secondary layer drawn at 40% behind the primary. Font
      // Awesome 7 draws it as the same code point in stylistic set 1 (ss01);
      // Font Awesome 6 as the code point twice (a ligature).
      $class[] = 'meck-fa--duo';
      if (($style['layer'] ?? 'liga') === 'ss01') {
        $inner .= '<span class="meck-fa__s meck-fa__s--ss01">' . $char . '</span>';
      }
      else {
        $inner .= '<span class="meck-fa__s">' . $char . $char . '</span>';
      }
    }
    return '<span class="' . Html::escape(implode(' ', $class)) . '" aria-hidden="true" data-icon="' . Html::escape($name) . '">' . $inner . '</span>';
  }

  /**
   * Render array for one icon ([] when it cannot be drawn), with the library.
   */
  public static function build(string $name, string $style, array $classes = []): array {
    $markup = static::markup($name, $style, $classes);
    if ($markup === '') {
      return [];
    }
    return [
      '#markup' => Markup::create($markup),
      '#attached' => ['library' => [self::LIBRARY]],
    ];
  }

}
