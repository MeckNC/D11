<?php

/**
 * @file
 * Post update functions for Location and Map Card.
 */

declare(strict_types=1);

use Drupal\location_map_card\LayoutUpdater;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\location_map_card\LocationMapCardData;

/**
 * Moves the old second button link to "More hours information" and sets Map type.
 *
 * 1.1.0: the second button (hours_text, hours_url) is replaced by inline
 * Hours and Contact sections. Its link becomes the More hours information
 * link (hours_more_url) and both old keys are removed. Map type is set to
 * "Map image" for blocks with a map image and "None" for the rest, so no
 * existing page starts loading a Google map. Covers block layout blocks,
 * Layout Builder defaults and Layout Builder overrides (default and latest
 * revisions, in batches). LocationMapCardData::upgrade() does the same at
 * render time for anything this does not reach (for example unsaved Layout
 * Builder changes in the tempstore).
 */
function location_map_card_post_update_hours_more_link(array &$sandbox): string {
  return LayoutUpdater::run($sandbox, 'location_map_card', 'location_map_card_upgrade_configuration');
}

/**
 * Upgrades one 1.0.x block configuration; NULL when nothing changes.
 *
 * @internal
 */
function location_map_card_upgrade_configuration(array $configuration): ?array {
  if (!isset($configuration['data']) || !is_array($configuration['data'])) {
    return NULL;
  }
  $data = $configuration['data'];
  $type = (string) ($data['map_type'] ?? '');
  if (!array_key_exists('hours_url', $data) && !array_key_exists('hours_text', $data) && in_array($type, ['none', 'image', 'google'], TRUE)) {
    return NULL;
  }
  $data = LocationMapCardData::upgrade($data);
  // A saved 1.0.x block always has an address, so upgrade() picks "Map
  // image" or "None"; never switch an existing block to a Google map.
  if ($type === '' && $data['map_type'] === 'google') {
    $data['map_type'] = 'none';
  }
  unset($data['hours_url'], $data['hours_text']);
  $configuration['data'] = $data;
  return $configuration;
}

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * Same text, level, style, highlight and alignment. A saved title with
 * "No heading" checked used to print anyway; it is kept printing by turning
 * "No heading" off. Covers the block layout, Layout Builder defaults and
 * overrides (default and latest revisions).
 */
function location_map_card_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'location_map_card', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Moves the map image alt choice onto the shared "Alternative text" radios.
 *
 * 1.1.5: "Map of NAME" (the old default) becomes "Write alt text for this
 * block only" with the same words; "Use the alternative text from the media
 * item" stays "Use the image's own alt text". Pages print the same alt text.
 */
function location_map_card_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'location_map_card', static function (array $configuration): ?array {
    if (($configuration['data']['map_alt'] ?? NULL) !== 'name') {
      return NULL;
    }
    $configuration['data'] = LocationMapCardData::upgrade($configuration['data']);
    return $configuration;
  });
}
