<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Turns map values into a render array for the google-map SDC component.
 *
 * Shared by the Layout Builder block and the field formatter. The embed URL
 * is always rebuilt here from validated parts; nothing the editor pasted is
 * printed as-is.
 */
final class MapRenderer {

  /**
   * Builds the render array for one map, or [] when the input is invalid.
   *
   * @param array $data
   *   Map values (normalized again here).
   * @param string $seed
   *   A string unique to where the map lives, for a stable HTML ID.
   */
  public static function build(array $data, string $seed): array {
    $map = MapData::normalize($data);
    $cache = ['tags' => ['config:' . MapData::CONFIG], 'contexts' => ['languages:language_interface']];
    $parsed = $map['source'] === '' ? ['error' => TRUE] : MapInput::parse($map['source']);
    if (isset($parsed['error'])) {
      return ['#cache' => $cache];
    }
    $langcode = \Drupal::languageManager()->getCurrentLanguage()->getId();
    $location = MapData::visibleLocation($map, $parsed);
    $link_query = MapData::linkQuery($map, $parsed);
    $title = $map['title'] !== '' ? $map['title'] : (string) new TranslatableMarkup('Map of @place', ['@place' => $location ?: $link_query]);
    $id = Html::getUniqueId('rgm-' . substr(hash('sha256', $seed . $map['source']), 0, 10));

    return [
      '#type' => 'component',
      '#component' => 'responsive_google_map:google-map',
      '#cache' => $cache,
      '#props' => [
        'id' => $id,
        'title' => $title,
        'src' => self::embedUrl($map, $parsed, self::apiKey(), $langcode),
        'location' => $location,
        'open_url' => self::searchUrl($link_query),
        'directions_url' => $map['directions'] && $link_query !== '' ? self::directionsUrl($link_query) : '',
        'aspect' => $map['aspect'],
        'height' => $map['height'],
        'click_to_load' => $map['click_to_load'],
      ],
    ];
  }

  /**
   * The Maps Embed API key, if one is configured.
   */
  public static function apiKey(): string {
    $key = trim((string) \Drupal::config(MapData::CONFIG)->get('api_key'));
    return preg_match('/^[A-Za-z0-9_\-]{20,100}$/', $key) ? $key : '';
  }

  /**
   * Builds the iframe src.
   *
   * - Embed code ("pb"): https://www.google.com/maps/embed?pb=... (zoom and
   *   map type are part of Google's pb data and cannot be changed here).
   * - Query with an API key: the Maps Embed API place mode.
   * - Query without a key: the keyless https://www.google.com/maps?...
   *   &output=embed URL (widely used but not an official, documented API).
   */
  public static function embedUrl(array $map, array $parsed, string $key, string $langcode = 'en'): string {
    if ($parsed['kind'] === 'pb') {
      return 'https://www.google.com/maps/embed?pb=' . $parsed['pb'];
    }
    $zoom = $map['zoom'] ?: (int) $parsed['zoom'];
    $language = preg_match('/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/', $langcode) ? $langcode : 'en';
    if ($key !== '') {
      $query = ['key' => $key, 'q' => $parsed['query']];
      if ($parsed['lat'] !== '' && !MapData::isCoordinates($parsed['query'])) {
        $query['center'] = $parsed['lat'] . ',' . $parsed['lng'];
      }
      if ($zoom) {
        $query['zoom'] = $zoom;
      }
      $query['maptype'] = $map['map_type'];
      $query['language'] = $language;
      return 'https://www.google.com/maps/embed/v1/place?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    $query = ['q' => $parsed['query']];
    if ($parsed['lat'] !== '' && !MapData::isCoordinates($parsed['query'])) {
      $query['ll'] = $parsed['lat'] . ',' . $parsed['lng'];
    }
    if ($zoom) {
      $query['z'] = $zoom;
    }
    if ($map['map_type'] === 'satellite') {
      $query['t'] = 'k';
    }
    $query['hl'] = $language;
    $query['output'] = 'embed';
    return 'https://www.google.com/maps?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Builds the "Open in Google Maps" link (Google Maps URLs, api=1).
   */
  public static function searchUrl(string $query): string {
    return $query === '' ? 'https://www.google.com/maps' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
  }

  /**
   * Builds the "Get directions" link (Google Maps URLs, api=1).
   */
  public static function directionsUrl(string $query): string {
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($query);
  }

}
