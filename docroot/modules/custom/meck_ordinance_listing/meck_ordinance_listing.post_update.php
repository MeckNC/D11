<?php

/**
 * @file
 * Post update hooks for meck_ordinance_listing.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;

/**
 * Maps the old hide-heading checkbox onto the shared heading fields.
 *
 * Heading level, display style, highlight and alignment are kept. The old
 * "Hide heading (screen readers still hear it)" checkbox becomes Display
 * heading style = Hidden (screen readers only), not No heading, so the
 * heading stays in the outline for assistive tech. The new No heading
 * checkbox starts unchecked. Covers the block layout, Layout Builder
 * defaults and overrides (default and latest revisions).
 */
function meck_ordinance_listing_post_update_shared_heading_fields(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'meck_ordinance_listing', static function (array $configuration): ?array {
    $was_hidden = !empty($configuration['heading_hidden']);
    $new = Heading::migrate($configuration, NULL, ['heading_hidden']);
    if ($was_hidden) {
      $new['heading_display'] = Heading::HIDDEN;
      $new['heading_none'] = FALSE;
    }
    return $new !== $configuration ? $new : NULL;
  });
}
