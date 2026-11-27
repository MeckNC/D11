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
  public static function render(string $name): ?Markup {
    if (!class_exists(Icon::class) || !\Drupal::hasService('meck_fontawesome.catalog')) {
      return NULL;
    }
    $name = Icon::cleanName($name);
    if ($name === '' || !Icon::isValidName($name)) {
      return NULL;
    }
    try {
      $markup = Icon::markup($name, 'solid');
    }
    catch (\Throwable) {
      return NULL;
    }
    return $markup !== '' ? Markup::create($markup) : NULL;
  }

  /**
   * The library to attach when icons are drawn.
   */
  public static function libraries(): array {
    return class_exists(Icon::class) ? ['meck_fontawesome/webfont'] : [];
  }

}
