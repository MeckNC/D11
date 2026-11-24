<?php

/**
 * @file
 * Post update hooks for meck_aq_data_widgets.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Adds the shared heading settings to saved AQ widget blocks.
 *
 * The level is saved as text ("2"), and Display heading style, Highlight
 * and Text align center are added empty, so pages look the same. Covers
 * all six AQ widget blocks in the block layout, Layout Builder defaults and
 * overrides.
 */
function meck_aq_data_widgets_post_update_shared_heading_api(array &$sandbox): string {
  $ids = ['maq_camera', 'maq_current', 'maq_recent', 'maq_map', 'maq_stations', 'maq_weather'];
  return ComponentConfigUpdater::run($sandbox, $ids, static function (array $configuration): ?array {
    if (array_key_exists('heading_display', $configuration)) {
      return NULL;
    }
    $configuration['heading_level'] = (string) max(2, min(6, (int) ($configuration['heading_level'] ?? 2)));
    $configuration += [
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
    ];
    return $configuration;
  });
}
