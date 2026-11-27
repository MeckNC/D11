<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

use Drupal\Core\Render\Markup;
use Drupal\meck_fontawesome\Icon;

/**
 * Font Awesome markup for amenity icons, when Meck Font Awesome is on.
 */
final class IconMarkup {

  /**
   * Safe icon markup, or NULL when the icon cannot be drawn.
   */
  public static function render(string $value): ?Markup {
    if (!class_exists(Icon::class) || !\Drupal::hasService('meck_fontawesome.catalog')) {
      return NULL;
    }
    [$style, $name] = static::split($value);
    if ($name === '' || !Icon::isValidName($name)) {
      return NULL;
    }
    try {
      $markup = Icon::markup($name, $style);
    }
    catch (\Throwable) {
      return NULL;
    }
    return $markup !== '' ? Markup::create($markup) : NULL;
  }

  /**
   * A saved icon as [style, name].
   *
   * The Font Awesome picker saves "style:name" (for example
   * "solid:dog"); a bare name is Solid.
   */
  public static function split(string $value): array {
    $value = strtolower(trim($value));
    [$style, $name] = str_contains($value, ':') ? explode(':', $value, 2) : ['solid', $value];
    $style = class_exists(Icon::class) && Icon::isValidStyle($style) ? $style : 'solid';
    $name = class_exists(Icon::class) ? Icon::cleanName($name) : $name;
    return [$style, $name];
  }

  /**
   * The library to attach when icons are drawn.
   */
  public static function libraries(): array {
    return class_exists(Icon::class) ? ['meck_fontawesome/webfont'] : [];
  }

}
