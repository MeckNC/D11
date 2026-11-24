<?php

/**
 * @file
 * Post update hooks for fee_schedule.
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
function fee_schedule_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'fee_schedule', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Moves the paste settings onto the shared "Import from Excel or CSV" group.
 *
 * 1.3.0: "Replace the current fees" (bulk_replace) becomes "When importing:
 * Add to / Replace the current list" (bulk_mode); "First row is headings"
 * (bulk_headings) is on, as a header row was skipped before.
 */
function fee_schedule_post_update_import_group(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'fee_schedule', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data']) || array_key_exists('bulk_mode', $configuration['data'])) {
      return NULL;
    }
    $configuration['data']['bulk_mode'] = !empty($configuration['data']['bulk_replace']) ? 'replace' : 'add';
    $configuration['data']['bulk_headings'] = TRUE;
    unset($configuration['data']['bulk_replace']);
    return $configuration;
  });
}
