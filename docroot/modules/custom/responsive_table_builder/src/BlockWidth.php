<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The block's "Width" menu: full width (default), 75%, 67% or 50%.
 *
 * A narrower block is centered in its Layout Builder column. Phones (up to
 * 640 px wide) always get the full width. Blocks saved before this setting
 * existed have no value and stay full width.
 */
final class BlockWidth {

  /**
   * CSS class prefix and library.
   */
  public const PREFIX = 'rtb-width';
  public const LIBRARY = 'responsive_table_builder/width';

  /**
   * The width options, keyed by stored value.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options for the select element.
   */
  public static function options(): array {
    return [
      'full' => new TranslatableMarkup('Full width (default)'),
      '75' => new TranslatableMarkup('75% of the column, centered'),
      '67' => new TranslatableMarkup('Two-thirds (67%) of the column, centered'),
      '50' => new TranslatableMarkup('Half (50%) of the column, centered'),
    ];
  }

  /**
   * A stored or submitted value, or 'full' when it is missing or unknown.
   */
  public static function normalize(mixed $value): string {
    $value = is_scalar($value) ? (string) $value : '';
    return array_key_exists($value, static::options()) ? $value : 'full';
  }

  /**
   * The "Width" select for the block form.
   *
   * @return array<string, mixed>
   *   The form element.
   */
  public static function element(mixed $value): array {
    return [
      '#type' => 'select',
      '#title' => new TranslatableMarkup('Width'),
      '#options' => static::options(),
      '#default_value' => static::normalize($value),
      '#description' => new TranslatableMarkup('How wide the table is on larger screens. A narrower table is centered in its column. On phones it always uses the full width.'),
    ];
  }

  /**
   * Wraps a block's render array in a centered, narrower container.
   *
   * @param array<string, mixed> $build
   *   The block content (with its heading).
   *
   * @return array<string, mixed>
   *   The content unchanged for full width or when empty, else wrapped.
   */
  public static function wrap(array $build, mixed $width): array {
    $width = static::normalize($width);
    if ($width === 'full' || !$build) {
      return $build;
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => [static::PREFIX, static::PREFIX . '--' . $width]],
      '#attached' => ['library' => [static::LIBRARY]],
      'content' => $build,
    ];
  }

}
