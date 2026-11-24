<?php

/**
 * @file
 * Post update hooks for meck_air_quality.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Adds the shared heading settings to saved air quality blocks.
 *
 * The level is saved as text ("2"), and Display heading style, Highlight
 * and Text align center are added empty, so pages look the same. Covers
 * the block layout, Layout Builder defaults and overrides.
 */
function meck_air_quality_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'meck_air_quality', static function (array $configuration): ?array {
    if (array_key_exists('heading_display', $configuration)) {
      return NULL;
    }
    $configuration['heading_level'] = (string) max(2, min(5, (int) ($configuration['heading_level'] ?? 2)));
    $configuration += [
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
    ];
    return $configuration;
  });
}
