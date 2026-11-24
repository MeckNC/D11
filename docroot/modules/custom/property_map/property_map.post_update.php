<?php

/**
 * @file
 * Post update hooks for property_map.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\property_map\CategoryColors;
use Drupal\property_map\DirectoryData;

/**
 * Adds the shared Highlight setting to saved property map blocks.
 *
 * Saved empty, so pages look the same. Covers the block layout, Layout
 * Builder defaults and overrides.
 */
function property_map_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'property_map', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data']) || array_key_exists('heading_highlight', $configuration['data'])) {
      return NULL;
    }
    $configuration['data']['heading_highlight'] = '';
    return $configuration;
  });
}

/**
 * Sets each location's new "Alternative text" choice (1.1.0).
 *
 * Written alt text becomes "Write alt text for this block only" (same
 * text); no alt text becomes "Use the image's own alt text". Weights are
 * renumbered in their saved order, which the editor now shows.
 */
function property_map_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'property_map', static function (array $configuration): ?array {
    $locations = $configuration['data']['locations'] ?? NULL;
    if (!is_array($locations) || !$locations) {
      return NULL;
    }
    $locations = array_values($locations);
    $changed = FALSE;
    foreach ($locations as $i => $location) {
      if (!is_array($location)) {
        continue;
      }
      if (!array_key_exists('alt_mode', $location)) {
        $location['alt_mode'] = trim((string) ($location['alt'] ?? '')) !== '' ? 'custom' : 'media';
        $changed = TRUE;
      }
      if (($location['weight'] ?? NULL) !== $i) {
        $location['weight'] = $i;
        $changed = TRUE;
      }
      $locations[$i] = $location;
    }
    if (!$changed) {
      return NULL;
    }
    $configuration['data']['locations'] = array_values($locations);
    return $configuration;
  });
}

/**
 * Saves each map's category colors (1.1.4, MeckNC Colors Addendum 18).
 *
 * Before 1.1.4 a category's color came from its place in the A-Z list (six
 * fixed colors, CategoryColors::LEGACY). Each category now keeps the color
 * it shows: the palette entry with the same hex when there is one, else
 * "legacy:#hex" (kept as is, read only). Maps look the same. The message
 * lists every color with no palette match and where it is used. Covers the
 * block layout, Layout Builder defaults and overrides; maps that already
 * have category colors are left alone, so it can run twice.
 */
function property_map_post_update_category_colors(array &$sandbox): string {
  $sandbox['pm_report'] ??= ['matched' => [], 'legacy' => []];
  $message = ComponentConfigUpdater::run($sandbox, 'property_map', static function (array $configuration) use (&$sandbox): ?array {
    $data = $configuration['data'] ?? NULL;
    if (!is_array($data) || CategoryColors::saved($data)) {
      return NULL;
    }
    $where = trim((string) ($data['heading'] ?? '')) ?: trim((string) ($configuration['label'] ?? '')) ?: (string) ($configuration['instance'] ?? 'property map');
    $colors = [];
    $i = 0;
    foreach (DirectoryData::categories((string) ($data['categories'] ?? '')) as $key => $label) {
      $hex = CategoryColors::legacyAt($i++);
      $ref = CategoryColors::match($hex);
      $colors[$key] = $ref ?? CategoryColors::LEGACY_PREFIX . $hex;
      $sandbox['pm_report'][$ref ? 'matched' : 'legacy'][] = sprintf('%s: "%s" %s%s', $where, $label, $hex, $ref ? ' = ' . $ref : '');
    }
    $configuration['data'][CategoryColors::KEY] = $colors;
    return $configuration;
  });
  if (($sandbox['#finished'] ?? 1) < 1) {
    return $message;
  }
  $report = $sandbox['pm_report'];
  return $message . sprintf(' Category colors: %d mapped to a same-hex palette color%s; %d kept as legacy colors (no palette match)%s.',
    count($report['matched']),
    $report['matched'] ? ' (' . implode('; ', $report['matched']) . ')' : '',
    count($report['legacy']),
    $report['legacy'] ? ' (' . implode('; ', $report['legacy']) . ')' : '');
}

/**
 * Moves the six legacy category colors to the palette (1.1.5, Addendum 19).
 *
 * Mike approved this visible change (Nov 14, 2026). Every "legacy:#hex"
 * category color, and every category of a map saved before 1.1.4, gets the
 * nearest palette color (CategoryColors::REMAP: CIEDE2000, at least 3:1
 * against white and 4.5:1 for the white number, all six distinct). Palette
 * colors editors picked are left alone. Afterwards no legacy value is left.
 * Covers the block layout, Layout Builder defaults and overrides; it can
 * run twice.
 */
function property_map_post_update_category_colors_palette(array &$sandbox): string {
  $sandbox['pm_remap'] ??= ['moved' => [], 'kept' => []];
  $message = ComponentConfigUpdater::run($sandbox, 'property_map', static function (array $configuration) use (&$sandbox): ?array {
    $data = $configuration['data'] ?? NULL;
    if (!is_array($data)) {
      return NULL;
    }
    $where = trim((string) ($data['heading'] ?? '')) ?: trim((string) ($configuration['label'] ?? '')) ?: (string) ($configuration['instance'] ?? 'property map');
    $saved = CategoryColors::saved($data) ? $data[CategoryColors::KEY] : NULL;
    $colors = $saved ?? [];
    $changed = FALSE;
    $i = 0;
    foreach (DirectoryData::categories((string) ($data['categories'] ?? '')) as $key => $label) {
      $position = $i++;
      $value = $saved !== NULL ? ($saved[$key] ?? NULL) : NULL;
      if (CategoryColors::paletteHex($value) !== NULL) {
        continue;
      }
      $hex = CategoryColors::legacyHex($value) ?? CategoryColors::legacyAt($position);
      $ref = CategoryColors::remap($hex);
      if ($ref === NULL) {
        $sandbox['pm_remap']['kept'][] = sprintf('%s: "%s" %s', $where, $label, $hex);
        continue;
      }
      $colors[$key] = $ref;
      $changed = TRUE;
      $sandbox['pm_remap']['moved'][] = sprintf('%s: "%s" %s -> %s', $where, $label, $hex, $ref);
    }
    if (!$changed) {
      return NULL;
    }
    $configuration['data'][CategoryColors::KEY] = $colors;
    return $configuration;
  });
  if (($sandbox['#finished'] ?? 1) < 1) {
    return $message;
  }
  $report = $sandbox['pm_remap'];
  return $message . sprintf(' Category colors: %d legacy color(s) moved to the palette%s; %d left as legacy%s.',
    count($report['moved']),
    $report['moved'] ? ' (' . implode('; ', $report['moved']) . ')' : '',
    count($report['kept']),
    $report['kept'] ? ' (' . implode('; ', $report['kept']) . ', palette not available)' : '');
}
