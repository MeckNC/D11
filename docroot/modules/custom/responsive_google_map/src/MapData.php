<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map;

/**
 * The values of one map (block configuration or field item) and helpers.
 */
final class MapData {

  /**
   * Shapes: aspect ratios, or a fixed height with a responsive width.
   */
  public const ASPECTS = ['16x9', '4x3', '1x1', '21x9', 'fixed'];

  /**
   * Fixed heights in pixels (presets, so no inline styles are needed).
   */
  public const HEIGHTS = [300, 400, 450, 500, 600];

  /**
   * Map types the keyless embed and the Maps Embed API both support.
   */
  public const MAP_TYPES = ['roadmap', 'satellite'];

  /**
   * Config name of the module settings.
   */
  public const CONFIG = 'responsive_google_map.settings';

  /**
   * Meck keys store id of the Maps Embed API key (1.2.0).
   */
  public const KEY_ID = 'responsive_google_map.api_key';

  /**
   * Map titles that do not describe the map (lowercase, no punctuation).
   */
  public const VAGUE_TITLES = [
    '', 'map', 'a map', 'the map', 'google map', 'google maps', 'iframe',
    'embed', 'embedded map', 'map embed', 'location', 'interactive map',
    'untitled',
  ];

  /**
   * Default values for a new map.
   */
  public static function defaults(): array {
    return [
      'source' => '',
      'title' => '',
      'location' => '',
      'zoom' => 0,
      'map_type' => 'roadmap',
      'aspect' => '16x9',
      'height' => 450,
      'directions' => TRUE,
      'click_to_load' => (bool) \Drupal::config(self::CONFIG)->get('click_to_load_default'),
    ];
  }

  /**
   * Normalizes submitted or stored values (flat, or nested from the form).
   */
  public static function normalize(array $values): array {
    // The form nests the display options in a "display" details element.
    if (isset($values['display']) && is_array($values['display'])) {
      $values = $values['display'] + $values;
      unset($values['display']);
    }
    $string = static fn(string $key, int $max): string => mb_substr(trim(is_scalar($values[$key] ?? NULL) ? (string) $values[$key] : ''), 0, $max);
    $zoom = (int) ($values['zoom'] ?? 0);
    $height = (int) ($values['height'] ?? 450);
    $location = str_replace(["\r\n", "\r"], "\n", $string('location', 1000));
    $location = trim((string) preg_replace("/\n{3,}/", "\n\n", (string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/', '', $location)));
    return [
      'source' => $string('source', MapInput::MAX_URL),
      'title' => trim((string) preg_replace('/\s+/u', ' ', $string('title', 255))),
      'location' => $location,
      'zoom' => $zoom >= 1 && $zoom <= 21 ? $zoom : 0,
      'map_type' => in_array($values['map_type'] ?? '', self::MAP_TYPES, TRUE) ? $values['map_type'] : 'roadmap',
      'aspect' => in_array($values['aspect'] ?? '', self::ASPECTS, TRUE) ? $values['aspect'] : '16x9',
      'height' => in_array($height, self::HEIGHTS, TRUE) ? $height : 450,
      'directions' => !empty($values['directions']),
      'click_to_load' => !empty($values['click_to_load']),
    ];
  }

  /**
   * The location text shown below the map.
   *
   * The editor's text, else the place name or address from the input. Empty
   * when neither is known (only coordinates): the form then requires text.
   */
  public static function visibleLocation(array $map, array $parsed): string {
    if ($map['location'] !== '') {
      return $map['location'];
    }
    if ($parsed['name'] !== '') {
      return $parsed['name'];
    }
    if ($parsed['kind'] === 'query' && !self::isCoordinates($parsed['query'])) {
      return $parsed['query'];
    }
    return '';
  }

  /**
   * What the "Open in Google Maps" and "Get directions" links search for.
   */
  public static function linkQuery(array $map, array $parsed): string {
    if ($parsed['kind'] === 'query') {
      return $parsed['query'];
    }
    if ($parsed['name'] !== '') {
      return $parsed['name'];
    }
    if ($map['location'] !== '') {
      // First line of the editor's location text.
      return trim(strtok($map['location'], "\n") ?: $map['location']);
    }
    return $parsed['lat'] !== '' ? $parsed['lat'] . ',' . $parsed['lng'] : '';
  }

  /**
   * Whether a string is "lat,lng".
   */
  public static function isCoordinates(string $value): bool {
    return (bool) preg_match('/^-?\d{1,2}(?:\.\d+)?,\s?-?\d{1,3}(?:\.\d+)?$/', $value);
  }

  /**
   * Titles that do not describe the map (WCAG 2.4.1/4.1.2 failures).
   */
  public static function isVagueTitle(string $title): bool {
    $t = strtolower(trim((string) preg_replace('/[^a-z0-9 ]+/i', ' ', $title)));
    $t = trim((string) preg_replace('/\s+/', ' ', $t));
    return in_array($t, self::VAGUE_TITLES, TRUE);
  }

}
