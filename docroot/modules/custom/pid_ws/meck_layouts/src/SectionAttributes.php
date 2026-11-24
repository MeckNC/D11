<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\meck_component_base\ComponentColors;

/**
 * Builds Meck section attributes from normalized settings.
 */
final class SectionAttributes {

  /**
   * Adds section classes and style to the existing root attributes.
   */
  public static function build(string $kind, array $s, array $attributes = []): array {
    $attributes['class'] = array_merge($attributes['class'] ?? [], SectionSettings::classes($kind, $s));
    $bg_css = $s['bg_color'] !== '' ? ComponentColors::cssValue($s['bg_color']) : NULL;
    $bg_hex = $s['bg_color'] !== '' ? ComponentColors::hex($s['bg_color']) : NULL;
    if ($s['bg_color'] !== '' && ($bg_css === NULL || $bg_hex === NULL || SectionSettings::textOn($bg_hex) === NULL)) {
      // A palette color hidden or changed after saving: no background
      // rather than unreadable text.
      $s['bg_color'] = '';
      $attributes['class'] = array_values(array_diff($attributes['class'], ['meck-section--has-bg']));
    }
    $style = SectionSettings::style($s, $bg_css, $bg_hex);
    if ($style !== '') {
      $attributes['style'] = $style;
    }
    return $attributes;
  }

}
