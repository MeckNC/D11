<?php

declare(strict_types=1);

namespace Drupal\meck_aq_data_widgets;

/**
 * US EPA AQI categories, labels and the accessible palette.
 */
final class Aqi {

  /**
   * Category => [label, upper AQI bound].
   */
  public const CATEGORIES = [
    1 => ['Good', 50],
    2 => ['Moderate', 100],
    3 => ['Unhealthy for Sensitive Groups', 150],
    4 => ['Unhealthy', 200],
    5 => ['Very Unhealthy', 300],
    6 => ['Hazardous', 999],
  ];

  /**
   * Dots use EPA colours (supplementary: the category is always text).
   *
   * Badges use dark text on pale tints; contrast verified by tests.
   */
  public const PALETTE = [
    1 => ['dot' => '#00E400', 'dot_border' => TRUE, 'badge_bg' => '#E3F4E8', 'badge_text' => '#14532D'],
    2 => ['dot' => '#FFFF00', 'dot_border' => TRUE, 'badge_bg' => '#FEF6C7', 'badge_text' => '#5C4300'],
    3 => ['dot' => '#FF7E00', 'dot_border' => TRUE, 'badge_bg' => '#FFE8D1', 'badge_text' => '#7A3300'],
    4 => ['dot' => '#FF0000', 'dot_border' => TRUE, 'badge_bg' => '#FDE2E2', 'badge_text' => '#8A1414'],
    5 => ['dot' => '#8F3F97', 'dot_border' => FALSE, 'badge_bg' => '#F3E1EC', 'badge_text' => '#6B0036'],
    6 => ['dot' => '#7E0023', 'dot_border' => FALSE, 'badge_bg' => '#EEDDE3', 'badge_text' => '#4C0026'],
  ];

  /**
   * Parses an AQI value; NULL unless an integer 0–999.
   */
  public static function parseAqi(mixed $value): ?int {
    if (is_int($value)) {
      return ($value >= 0 && $value <= 999) ? $value : NULL;
    }
    if (is_string($value) && preg_match('/^\s*(\d{1,3})\s*$/', $value, $m)) {
      return (int) $m[1];
    }
    return NULL;
  }

  /**
   * Category number for a valid AQI.
   */
  public static function categoryForAqi(int $aqi): ?int {
    if ($aqi < 0) {
      return NULL;
    }
    foreach (self::CATEGORIES as $n => [, $max]) {
      if ($aqi <= $max) {
        return $n;
      }
    }
    return 6;
  }

  /**
   * Category label or NULL.
   */
  public static function label(int $category): ?string {
    return self::CATEGORIES[$category][0] ?? NULL;
  }

  /**
   * WCAG contrast ratio between two #RRGGBB colours.
   */
  public static function contrast(string $a, string $b): float {
    $l = static function (string $hex): float {
      $hex = ltrim($hex, '#');
      $c = [];
      foreach ([0, 2, 4] as $i) {
        $v = hexdec(substr($hex, $i, 2)) / 255;
        $c[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
      }
      return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };
    $x = $l($a);
    $y = $l($b);
    return round((max($x, $y) + 0.05) / (min($x, $y) + 0.05), 2);
  }

}
