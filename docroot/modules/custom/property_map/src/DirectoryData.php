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
    ];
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
    $total = count($items);
    $size = max(1, min(100, $size));
    $pages = (int) ceil($total / $size);
    $page = max(0, min(max(0, $pages - 1), $page));
    return [
      'items' => array_slice($items, $page * $size, $size),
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

}
