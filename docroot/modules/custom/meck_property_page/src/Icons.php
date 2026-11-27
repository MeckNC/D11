<?php

declare(strict_types=1);

namespace Drupal\meck_property_page;

use Drupal\Core\Render\Markup;
use Drupal\meck_fontawesome\Icon;

/**
 * Font Awesome markup for amenity icons, when Meck Font Awesome is on.
 */
final class Icons {

  /**
   * Adds 'markup' (safe icon markup or NULL) to each [label, icon].
   */
  public static function withMarkup(array $amenities): array {
    $available = class_exists(Icon::class) && \Drupal::hasService('meck_fontawesome.catalog');
    foreach ($amenities as &$amenity) {
      $markup = '';
      $name = $available ? Icon::cleanName((string) ($amenity['icon'] ?? '')) : '';
      if ($name !== '' && Icon::isValidName($name)) {
        try {
          $markup = Icon::markup($name, 'solid');
        }
        catch (\Throwable) {
          $markup = '';
        }
      }
      $amenity['markup'] = $markup !== '' ? Markup::create($markup) : NULL;
    }
    return $amenities;
  }

  /**
   * The library to attach when icons are drawn.
   */
  public static function library(): array {
    return class_exists(Icon::class) ? ['meck_fontawesome/webfont'] : [];
  }

}
