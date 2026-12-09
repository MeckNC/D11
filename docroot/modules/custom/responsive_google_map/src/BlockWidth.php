<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The block's "Width" menu: full width (default), 75%, 67%, 50% or the
 * width of the text.
 *
 * A narrower block is centered in its Layout Builder column; "Same width as
 * the text" (1.3.0) stays at the column's left edge and is as wide as a
 * paragraph of running text (the theme's --meck-measure, 46rem). Phones (up
 * to 640 px wide) always get the full width. Blocks saved before this
 * setting existed have no value and stay full width.
 */
final class BlockWidth {

  /**
   * CSS class prefix and library.
   */
  public const PREFIX = 'rgm-width';
  public const LIBRARY = 'responsive_google_map/width';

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
      'text' => new TranslatableMarkup('Same width as the text, at the left edge'),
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
      '#description' => new TranslatableMarkup('How wide the map is on larger screens. A narrower map is centered in its column; "Same width as the text" lines up with the paragraphs above it. On phones it always uses the full width.'),
    ];
  }

  /**
   * Wraps a block's render array in a narrower container.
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
