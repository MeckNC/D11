<?php

/**
 * @file
 * Post update hooks for office_hours_card.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * Same text, level, style, highlight and alignment. A saved title with
 * "No heading" checked used to print anyway; it is kept printing by turning
 * "No heading" off. Covers the block layout, Layout Builder defaults and
 * overrides (default and latest revisions).
 */
function office_hours_card_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'office_hours_card', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Sets each location's new map image "Alternative text" choice.
 *
 * 1.3.2: "Use the image's own alt text", the alt text used before.
 */
function office_hours_card_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'office_hours_card', static function (array $configuration): ?array {
    $locations = $configuration['data']['locations'] ?? NULL;
    if (!is_array($locations)) {
      return NULL;
    }
    $changed = FALSE;
    foreach ($locations as $i => $loc) {
      if (is_array($loc) && !array_key_exists('map_alt', $loc)) {
        $configuration['data']['locations'][$i]['map_alt'] = 'media';
        $configuration['data']['locations'][$i]['map_alt_text'] = '';
        $changed = TRUE;
      }
    }
    return $changed ? $configuration : NULL;
  });
}
