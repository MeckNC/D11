<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

/**
 * Padding and background of one block placement (feature 8).
 *
 * Stored on the section component as the additional property
 * "meck_layouts" (SectionExchange::BLOCK_STYLE): bg_color (a MeckNC Colors
 * ref or ''), spacing_outer and spacing_inner (remove, xs ... xl, on the
 * smaller block scale). Nothing is stored in content fields. A placement
 * with all defaults prints nothing, so blocks saved before 2.0.0 render
 * exactly as before.
 */
final class BlockStyle {

  public const KEY = 'meck_layouts';

  public const DEFAULTS = ['bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove'];

  /**
   * Saved values with every unknown value replaced by the default.
   */
  public static function normalize(mixed $values): array {
    $values = is_array($values) ? $values : [];
    $pick = static function (string $key) use ($values): string {
      $v = isset($values[$key]) && is_string($values[$key]) ? $values[$key] : '';
      return in_array($v, SpacingOptions::KEYS, TRUE) ? $v : 'remove';
    };
    return [
      'bg_color' => SectionSettings::isRef($values['bg_color'] ?? NULL) ? $values['bg_color'] : '',
      'spacing_outer' => $pick('spacing_outer'),
      'spacing_inner' => $pick('spacing_inner'),
    ];
  }

  /**
   * TRUE when nothing was chosen (nothing is printed).
   */
  public static function isDefault(array $s): bool {
    return self::normalize($s) === self::DEFAULTS;
  }

  /**
   * Classes of the block root, or [] for the defaults.
   *
   * @param array $s
   *   Normalized values; bg_color already checked against the palette.
   */
  public static function classes(array $s): array {
    if (self::isDefault($s)) {
      return [];
    }
    $c = [
      'meck-block',
      'meck-block--outer-' . $s['spacing_outer'],
      'meck-block--inner-' . $s['spacing_inner'],
    ];
    if ($s['bg_color'] !== '') {
      $c[] = 'meck-block--has-bg';
    }
    return $c;
  }

  /**
   * The inline style: background and the readable text color.
   */
  public static function style(array $s, ?string $bg_css, ?string $bg_hex): string {
    if ($s['bg_color'] === '' || $bg_css === NULL || $bg_hex === NULL) {
      return '';
    }
    $text = SectionSettings::textOn($bg_hex);
    return $text === NULL ? '' : '--meck-block-bg: ' . $bg_css . '; --meck-block-text: ' . $text;
  }

}
