<?php

/**
 * @file
 * Post update hooks for responsive_google_map.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * The nested heading (title, level, display, highlight, align_center) and
 * heading_none become the six shared keys: same text, level, highlight and
 * alignment. The meckco-heading-N class the old heading always printed is
 * kept by saving "Same as heading level" as that level. A saved title with
 * "No heading" checked kept printing before, so "No heading" is turned off
 * for it. Covers the block layout, Layout Builder defaults and
 * overrides, and field formatter settings (view displays and Layout Builder field blocks).
 */
function responsive_google_map_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'responsive_google_map', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    $new = Heading::migrateNested($configuration);
    return $new;
  }, ['responsive_google_map'], static function (array $settings): ?array {
    if (!is_array($settings['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($settings);
  });
}
