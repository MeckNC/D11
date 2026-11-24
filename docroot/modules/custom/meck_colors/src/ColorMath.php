<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

/**
 * Hex parsing, shade generation and WCAG contrast math.
 *
 * Pure PHP with no Drupal dependencies, so it is unit tested directly.
 */
final class ColorMath {

  /**
   * Number of darker and of lighter shades per color.
   */
  public const STEPS = 6;

  /**
   * WCAG 2.x AA minimum for normal text.
   */
  public const AA = 4.5;

  /**
   * WCAG 2.x AA minimum for large text and non-text parts (focus, borders).
   */
  public const AA_LARGE = 3.0;

  /**
   * Normalizes a typed or pasted hex code to "#RRGGBB" (upper case).
   *
   * Accepts "#337687", "337687", " #337687 ", "#376" and "376".
   *
   * @return string|null
   *   The normalized hex, or NULL when the value is not a hex color.
   */
  public static function normalizeHex(?string $value): ?string {
    $value = strtoupper(trim((string) $value));
    $value = ltrim($value, '#');
    if (preg_match('/^[0-9A-F]{3}$/', $value)) {
      $value = $value[0] . $value[0] . $value[1] . $value[1] . $value[2] . $value[2];
    }
    if (!preg_match('/^[0-9A-F]{6}$/', $value)) {
      return NULL;
    }
    return '#' . $value;
  }

  /**
   * Returns [r, g, b] (0-255) for a hex color.
   */
  public static function toRgb(string $hex): array {
    $hex = self::normalizeHex($hex);
    if ($hex === NULL) {
      throw new \InvalidArgumentException('Not a hex color.');
    }
    return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
  }

  /**
   * Returns "#RRGGBB" for 0-255 channel values.
   */
  public static function toHex(int $r, int $g, int $b): string {
    $c = static fn(int $v): string => str_pad(strtoupper(dechex(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT);
    return '#' . $c($r) . $c($g) . $c($b);
  }

  /**
   * One shade: the color mixed with black (dark) or white (light).
   *
   * Step n mixes n x 10% of black or white into each sRGB channel, rounded
   * half up. That is the Figma "Mecklenburg Color Theme" ramp; the seeded
   * County 2027 values are Figma's own numbers.
   *
   * @param string $hex
   *   The base color.
   * @param string $direction
   *   "dark" or "light".
   * @param int $step
   *   1 to 6.
   */
  public static function shade(string $hex, string $direction, int $step): string {
    if ($step < 1 || $step > self::STEPS) {
      throw new \InvalidArgumentException('Shade step must be 1 to 6.');
    }
    if ($direction !== 'dark' && $direction !== 'light') {
      throw new \InvalidArgumentException('Shade direction must be dark or light.');
    }
    $target = $direction === 'dark' ? 0 : 255;
    $amount = $step / 10;
    $out = array_map(static fn(int $v): int => (int) round($v + ($target - $v) * $amount, 0, PHP_ROUND_HALF_UP), self::toRgb($hex));
    return self::toHex(...$out);
  }

  /**
   * All shades: ['dark' => [6 hex, darkest last], 'light' => [6 hex]].
   */
  public static function shades(string $hex): array {
    $out = ['dark' => [], 'light' => []];
    for ($i = 1; $i <= self::STEPS; $i++) {
      $out['dark'][] = self::shade($hex, 'dark', $i);
      $out['light'][] = self::shade($hex, 'light', $i);
    }
    return $out;
  }

  /**
   * WCAG 2.x relative luminance (0 to 1).
   */
  public static function luminance(string $hex): float {
    $lin = static function (int $v): float {
      $c = $v / 255;
      return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    [$r, $g, $b] = self::toRgb($hex);
    return 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
  }

  /**
   * WCAG 2.x contrast ratio between two colors (1 to 21).
   */
  public static function contrast(string $a, string $b): float {
    $la = self::luminance($a);
    $lb = self::luminance($b);
    return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
  }

  /**
   * The "Aa" check: white or black text, whichever has more contrast.
   *
   * @return array
   *   ['text' => '#FFFFFF'|'#000000', 'name' => 'white'|'black',
   *   'ratio' => float, 'level' => 'AAA'|'AA', 'label' => 'white text 5.1:1'].
   */
  public static function bestText(string $background): array {
    $white = self::contrast($background, '#FFFFFF');
    $black = self::contrast($background, '#000000');
    $useWhite = $white >= $black;
    $ratio = $useWhite ? $white : $black;
    $name = $useWhite ? 'white' : 'black';
    return [
      'text' => $useWhite ? '#FFFFFF' : '#000000',
      'name' => $name,
      'ratio' => $ratio,
      'level' => self::level($ratio),
      'label' => $name . ' text ' . self::formatRatio($ratio),
    ];
  }

  /**
   * "5.1:1" (rounded to one decimal, as in the reviewed concept).
   */
  public static function formatRatio(float $ratio): string {
    return number_format(round($ratio, 1), 1) . ':1';
  }

  /**
   * WCAG level for normal text: "AAA", "AA", "AA large" or "Fail".
   *
   * Uses the unrounded ratio, so 4.47 is a fail even though it shows as 4.5.
   */
  public static function level(float $ratio): string {
    return match (TRUE) {
      $ratio >= 7.0 => 'AAA',
      $ratio >= self::AA => 'AA',
      $ratio >= self::AA_LARGE => 'AA large',
      default => 'Fail',
    };
  }

}
