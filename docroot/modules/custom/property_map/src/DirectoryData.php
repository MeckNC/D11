<?php

declare (strict_types=1);

namespace Drupal\property_map;

use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\Heading;

/**
 * Pure directory normalization and full-dataset filtering.
 */
final class DirectoryData {

  /**
   * Listings beside the map; the page scrolls (the only layout before 1.4.0).
   */
  public const LAYOUT_COLUMNS = 'columns';

  /**
   * Map first, listings below it in two columns (1.4.0).
   */
  public const LAYOUT_BELOW = 'below';

  /**
   * Listings beside the map in their own scrolling box (1.4.0).
   */
  public const LAYOUT_SCROLL = 'scroll';

  /**
   * Where the locations come from (1.4.0): the block, or a CSV file.
   */
  public const SOURCE_BLOCK = 'block';

  public const SOURCE_FILE = 'file';

  public const LAYOUTS = [self::LAYOUT_COLUMNS, self::LAYOUT_BELOW, self::LAYOUT_SCROLL];

  /**
   * Normalizes directory defaults and bounds.
   */
  public static function normalize(array $data): array {
    $data += [
      'heading' => '',
      'map_title' => '',
      'heading_level' => '2',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_none' => FALSE,
      'heading_center' => FALSE,
      'batch_size' => 10,
      'categories' => '',
      'locations' => [],
      'source' => self::SOURCE_BLOCK,
      'data_file' => '',
      'layout' => self::LAYOUT_COLUMNS,
      'show_print' => FALSE,
      'print_title' => '',
      'map_heading' => '',
      'map_heading_level' => '3',
      'show_directions' => FALSE,
    ];
    // 1.4.0: blocks saved before it keep their layout and get no new buttons.
    $data['layout'] = in_array($data['layout'], self::LAYOUTS, TRUE) ? $data['layout'] : self::LAYOUT_COLUMNS;
    $data['source'] = $data['source'] === self::SOURCE_FILE ? self::SOURCE_FILE : self::SOURCE_BLOCK;
    $data['data_file'] = is_string($data['data_file']) ? $data['data_file'] : '';
    $data['show_print'] = (bool) $data['show_print'];
    foreach (['print_title', 'map_heading'] as $key) {
      $data[$key] = is_scalar($data[$key]) ? mb_substr(trim((string) $data[$key]), 0, 200) : '';
    }
    $data['map_heading_level'] = in_array((string) $data['map_heading_level'], ['2', '3', '4', '5', '6'], TRUE) ? (string) $data['map_heading_level'] : '3';
    $data['show_directions'] = (bool) $data['show_directions'];
    $data['heading_level'] = in_array((string) $data['heading_level'], [
      '1',
      '2',
      '3',
      '4',
      '5',
      '6',
    ], TRUE) ? (string) $data['heading_level'] : '2';
    $data['heading_display'] = in_array((string) $data['heading_display'], [
      '1',
      '2',
      '3',
      '4',
      '5',
      '6',
      Heading::HIDDEN,
    ], TRUE) ? (string) $data['heading_display'] : '';
    // 1.1.7: the Highlight picker also saves palette refs (as Heading).
    $data['heading_highlight'] = Heading::normalize(['heading_highlight' => $data['heading_highlight']])['heading_highlight'];
    $map_title = is_scalar($data['map_title']) ? (string) $data['map_title'] : '';
    $data['map_title'] = mb_substr(trim($map_title), 0, 200);
    $data['batch_size'] = max(1, min(100, (int) $data['batch_size']));
    $data['heading_none'] = (bool) $data['heading_none'];
    $data['heading_center'] = (bool) $data['heading_center'];
    $data['locations'] = array_values(array_filter((array) $data['locations'], 'is_array'));
    return $data;
  }

  /**
   * Builds stable category identifiers from editor-defined labels.
   */
  public static function categories(string $text): array {
    $labels = array_unique(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: [])));
    natcasesort($labels);
    $out = [];
    foreach ($labels as $label) {
      $out[substr(hash('sha256', $label), 0, 16)] = $label;
    }
    return $out;
  }

  /**
   * Filters the complete authorized set and returns a stable result page.
   */
  public static function page(array $items, string $keyword, string $category, int $page, int $size): array {
    $keyword = mb_strtolower(trim(mb_substr($keyword, 0, 200)));
    $items = array_values(array_filter($items, static function (array $item) use ($keyword, $category): bool {
      return ($category === '' || ($item['category'] ?? '') === $category) && ($keyword === '' || str_contains(mb_strtolower(implode(' ', [
        $item['name'] ?? '',
        $item['address'] ?? '',
        $item['description'] ?? '',
      ])), $keyword));
    }));
    usort($items, static fn(array $a, array $b): int => strnatcasecmp($a['name'] ?? '', $b['name'] ?? '') ?: strcmp($a['id'], $b['id']));
    $all = $items;
    $total = count($items);
    $size = max(1, min(100, $size));
    $pages = (int) ceil($total / $size);
    $page = max(0, min(max(0, $pages - 1), $page));
    return [
      'items' => array_slice($items, $page * $size, $size),
      // Every match, not only this page (1.4.0: the printable list).
      'all' => $all,
      'total' => $total,
      'page' => $page,
      'pages' => $pages,
      'start' => $total ? $page * $size + 1 : 0,
      'end' => min($total, ($page + 1) * $size),
    ];
  }

  /**
   * Checks finite geographic coordinates, including valid zero values.
   */
  public static function coordinatesValid(mixed $lat, mixed $lng): bool {
    return is_numeric($lat) && is_numeric($lng) && is_finite((float) $lat) && is_finite((float) $lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;
  }

  /**
   * Allows HTTP(S) links and single-slash local paths only.
   */
  public static function safeUrl(string $url): bool {
    if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
      return FALSE;
    }
    return str_starts_with($url, '/') && !str_starts_with($url, '//') || (bool) preg_match('#^https?://[^/]+#i', $url);
  }

  /**
   * A location's "Alternative text" choice (1.1.0).
   *
   * Locations saved before 1.1.0, or imported as JSON without alt_mode, use
   * "Write alt text for this block only" when they have alt text, otherwise
   * the image's own alt text.
   */
  public static function altMode(array $location): string {
    $mode = (string) ($location['alt_mode'] ?? '');
    if (in_array($mode, AltText::MODES, TRUE)) {
      return $mode;
    }
    return trim((string) ($location['alt'] ?? '')) !== '' ? AltText::CUSTOM : AltText::MEDIA;
  }

  /**
   * A Google Maps directions link for an address (1.4.0).
   *
   * @see https://developers.google.com/maps/documentation/urls/get-started
   */
  public static function directionsUrl(string $address): string {
    $address = trim((string) preg_replace('/\s+/u', ' ', $address));
    return $address === '' ? '' : 'https://www.google.com/maps/dir/?' . http_build_query([
      'api' => '1',
      'destination' => $address,
    ], '', '&', PHP_QUERY_RFC3986);
  }

}
