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
      [$style, $name] = $available ? static::split((string) ($amenity['icon'] ?? '')) : ['solid', ''];
      if ($name !== '' && Icon::isValidName($name)) {
        try {
          $markup = Icon::markup($name, $style);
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
   * A saved icon as [style, name]: "style:name", or a bare name (Solid).
   */
  public static function split(string $value): array {
    $value = strtolower(trim($value));
    [$style, $name] = str_contains($value, ':') ? explode(':', $value, 2) : ['solid', $value];
    return [Icon::isValidStyle($style) ? $style : 'solid', Icon::cleanName($name)];
  }

  /**
   * The library to attach when icons are drawn.
   */
  public static function library(): array {
    return class_exists(Icon::class) ? ['meck_fontawesome/webfont'] : [];
  }

}
