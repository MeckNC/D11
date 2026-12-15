<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

/**
 * Reads stored Datum settings and updates the fields exposed by the form.
 */
final class DatumSectionSettings {

  public const ALIASES = [
    'datum_section:full-width' => 'full_width',
    'datum_section:one_column' => 'one_column',
    'datum_section:two_column' => 'two_column',
    'datum_section:three_column' => 'three_column',
    'datum_section:four_column' => 'four_column',
    'datum_section:card_container' => 'card_container',
    'datum_section:grid' => 'one_column',
  ];

  private const EDITABLE_KEYS = [
    'bg_color' => 'bgColor',
    'spacing_outer' => 'outerSpacing',
    'spacing_inner' => 'innerSpacing',
  ];

  /**
   * Decodes an object while preserving nested JSON objects and arrays.
   */
  private static function decode(mixed $values): array|\stdClass|null {
    if (is_string($values)) {
      $values = json_decode($values);
    }
    return is_array($values) || $values instanceof \stdClass ? $values : NULL;
  }

  /**
   * Maps stored settings to the Meck section controls and render tokens.
   *
   * The optional color resolver maps legacy palette names to palette refs.
   */
  public static function normalize(string $kind, mixed $stored, ?callable $resolveColor = NULL): array {
    $values = (array) self::decode($stored);
    $values = (array) self::decode($values['__json__'] ?? $values);
    $background = $values['bgColor'] ?? NULL;
    if (is_string($background) && $background !== '' && $background !== 'none' && $resolveColor !== NULL) {
      $background = $resolveColor($background);
    }
    $main = (array) ($values['mainContainer'] ?? []);
    $desktop = (array) ($values['desktopDisplay'] ?? []);
    $gutter = $values['gutter'] ?? $values['columnGutter'] ?? NULL;

    return SectionSettings::normalize($kind, [
      'bg_color' => $background,
      // A stored Datum section without a spacing value keeps None.
      'spacing_outer' => $values['outerSpacing'] ?? 'remove',
      'spacing_inner' => $values['innerSpacing'] ?? NULL,
      'columns' => $values['columnSplit'] ?? $values['columns'] ?? $values['columnWidths'] ?? NULL,
      'gap' => match ($gutter) {
        '' => 'none',
        'grid-gap-sm' => 'sm',
        'grid-gap' => 'md',
        'grid-gap-lg' => 'lg',
        default => NULL,
      },
      'header_align' => $values['header'] ?? NULL,
      'width' => $main['width'] ?? NULL,
      'cards_per_row' => $desktop['numberOfColumns'] ?? NULL,
    ]);
  }

  /**
   * Writes only changed controls using the existing Datum representation.
   */
  public static function update(array $configuration, array $submitted, array $displayed): array {
    $changes = [];
    foreach (self::EDITABLE_KEYS as $control => $key) {
      if (isset($submitted[$control]) && $submitted[$control] !== $displayed[$control]) {
        $changes[$key] = $control === 'bg_color' && $submitted[$control] === '' ? 'none' : $submitted[$control];
      }
    }
    if ($changes === []) {
      return $configuration;
    }

    $stored = $configuration['values'] ?? NULL;
    $outer = (array) self::decode($stored);
    if (array_key_exists('__json__', $outer)) {
      $wrapped = $outer['__json__'];
      $outer['__json__'] = self::encodeLike(array_replace((array) self::decode($wrapped), $changes), $wrapped);
    }
    else {
      $outer = array_replace($outer, $changes);
    }
    $configuration['values'] = self::encodeLike($outer, $stored);
    return $configuration;
  }

  /**
   * Preserves the container type when writing edited settings.
   */
  private static function encodeLike(array $values, mixed $original): array|\stdClass|string {
    return match (TRUE) {
      is_string($original) => json_encode((object) $values, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
      $original instanceof \stdClass => (object) $values,
      default => $values,
    };
  }

}
