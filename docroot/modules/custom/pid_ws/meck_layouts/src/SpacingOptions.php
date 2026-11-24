<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Option labels built from the live spacing values.
 *
 * "Extra small (24px/16px)": the size name, then desktop/phone pixels read
 * from meck_layouts.settings, so a change on www shows in every editor form
 * without code changes. The option keys stay the 1.0.0 keys (remove, xs,
 * sm, md, lg, xl).
 */
final class SpacingOptions {

  /**
   * Option keys in order. "remove" is None (0px/0px).
   */
  public const KEYS = ['remove', 'xs', 'sm', 'md', 'lg', 'xl'];

  /**
   * "24px/16px" for a size of a scale; "0px/0px" for remove; '' if unknown.
   */
  public static function pair(array $values, string $scale, string $size): string {
    if ($size === 'remove' || $size === 'none') {
      return '0px/0px';
    }
    $pair = $values[$scale][$size] ?? NULL;
    if (!is_array($pair) || !isset($pair['desktop'], $pair['mobile'])) {
      return '';
    }
    return (int) $pair['desktop'] . 'px/' . (int) $pair['mobile'] . 'px';
  }

  /**
   * The size name: None, Extra small, Small, Medium, Large, Extra large.
   */
  public static function sizeLabel(string $size): TranslatableMarkup {
    return match ($size) {
      'xs' => new TranslatableMarkup('Extra small'),
      'sm' => new TranslatableMarkup('Small'),
      'md' => new TranslatableMarkup('Medium'),
      'lg' => new TranslatableMarkup('Large'),
      'xl' => new TranslatableMarkup('Extra large'),
      default => new TranslatableMarkup('None'),
    };
  }

  /**
   * The scale name, for previews and notes.
   */
  public static function scaleLabel(string $scale): TranslatableMarkup {
    return match ($scale) {
      'section_outer' => new TranslatableMarkup('Section outer spacing'),
      'section_inner' => new TranslatableMarkup('Section inner spacing'),
      'block_outer' => new TranslatableMarkup('Block outer spacing'),
      'block_inner' => new TranslatableMarkup('Block inner spacing'),
      default => new TranslatableMarkup('Column gap'),
    };
  }

  /**
   * Select options: key => "Extra small (24px/16px)".
   */
  public static function selectOptions(array $values, string $scale): array {
    $out = [];
    foreach (self::KEYS as $key) {
      $out[$key] = new TranslatableMarkup('@size (@pair)', [
        '@size' => self::sizeLabel($key),
        '@pair' => self::pair($values, $scale, $key),
      ]);
    }
    return $out;
  }

  /**
   * Radio options for the block tray list: name left, pixels right.
   *
   * The pixels sit in their own span so the list can align them; screen
   * readers read "Small 16px/12px".
   */
  public static function listOptions(array $values, string $scale): array {
    $out = [];
    foreach (self::KEYS as $key) {
      $out[$key] = new TranslatableMarkup('<span class="meck-lb-option__name">@size</span> <span class="meck-lb-option__px">@pair</span>', [
        '@size' => self::sizeLabel($key),
        '@pair' => self::pair($values, $scale, $key),
      ]);
    }
    return $out;
  }

}
