<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Width in the column and placement for a block (1.6.9, Mike, Dec. 9, 2026).
 *
 * The same two settings as the Meck Text block: "Width in the column"
 * (100%, 75%, 67%, 50% or up to 650 pixels) and "Place the block" (Left, Middle or Right).
 * Used by the Google Map, Photo Gallery and YouTube video blocks. On phones
 * (up to 640px) a block always fills its column.
 *
 * Stored values: width "full", "75", "67", "50" or "650"; place "left", "center"
 * or "right". A narrower block saved before placement existed stays
 * centered, as it was. The Google Map's "Same width as the text" (text) is
 * read as full width.
 */
final class BlockWidth {

  /**
   * CSS class prefix and library.
   */
  public const PREFIX = 'meck-block-width';
  public const LIBRARY = 'meck_component_base/block_width';

  /**
   * Width options, keyed by stored value.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options for the select element.
   */
  public static function widths(): array {
    return [
      'full' => new TranslatableMarkup('100% (fill the column)'),
      '75' => new TranslatableMarkup('75%'),
      '67' => new TranslatableMarkup('67%'),
      '50' => new TranslatableMarkup('50%'),
      '650' => new TranslatableMarkup('Up to 650 pixels'),
    ];
  }

  /**
   * Placement options, keyed by stored value.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options for the radios.
   */
  public static function places(): array {
    return [
      'left' => new TranslatableMarkup('Left'),
      'center' => new TranslatableMarkup('Middle'),
      'right' => new TranslatableMarkup('Right'),
    ];
  }

  /**
   * A stored or submitted width, or 'full' when missing or unknown.
   */
  public static function width(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return array_key_exists($value, static::widths()) ? $value : 'full';
  }

  /**
   * A stored or submitted placement.
   *
   * Missing on a block saved before placement existed: a narrower block
   * stays centered (as it was), otherwise Left.
   */
  public static function place(mixed $value, mixed $width = NULL): string {
    $value = is_scalar($value) ? (string) $value : '';
    if (array_key_exists($value, static::places())) {
      return $value;
    }
    return $width !== NULL && static::width($width) !== 'full' ? 'center' : 'left';
  }

  /**
   * The two form elements: width (select) and placement (radios).
   *
   * @param mixed $width
   *   The saved width.
   * @param mixed $place
   *   The saved placement (NULL on blocks saved before it existed).
   * @param string|\Stringable $what
   *   What the block shows, for the help text ("map", "video", "gallery").
   *
   * @return array<string, array>
   *   Keys "width" and "place".
   */
  public static function elements(mixed $width, mixed $place, string|\Stringable $what): array {
    return [
      'width' => [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Width in the column'),
        '#options' => static::widths(),
        '#default_value' => static::width($width),
        '#description' => new TranslatableMarkup('How much of the section column the @what fills. On phones it always fills the column.', ['@what' => (string) $what]),
      ],
      'place' => [
        '#type' => 'radios',
        '#title' => new TranslatableMarkup('Place the block'),
        '#options' => static::places(),
        '#default_value' => static::place($place, $width),
        '#description' => new TranslatableMarkup('Where a narrower block sits in its column.'),
        '#states' => ['invisible' => [':input[name$="[width]"]' => ['value' => 'full']]],
      ],
    ];
  }

  /**
   * Wraps a block's render array at its width and placement.
   *
   * @param array<string, mixed> $build
   *   The block content (with its heading).
   *
   * @return array<string, mixed>
   *   The content unchanged at full width or when empty, else wrapped.
   */
  public static function wrap(array $build, mixed $width, mixed $place = NULL): array {
    $w = static::width($width);
    if ($w === 'full' || !$build) {
      return $build;
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => [static::PREFIX, static::PREFIX . '--' . $w, static::PREFIX . '--place-' . static::place($place, $w)]],
      '#attached' => ['library' => [static::LIBRARY]],
      'content' => $build,
    ];
  }

}
