<?php

/**
 * @file
 * Post update hooks for step_by_step_guide.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\step_by_step_guide\StepGuideData;
use Drupal\meck_component_base\Heading;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * Same text, level, style, highlight and alignment. A saved title with
 * "No heading" checked used to print anyway; it is kept printing by turning
 * "No heading" off. Covers the block layout, Layout Builder defaults and
 * overrides (default and latest revisions).
 */
function step_by_step_guide_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'step_by_step_guide', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Moves the per-step Button color to one Button color for the block.
 *
 * The block color is the color most of the steps already used, so
 * pages look the same when every step matched. If steps used more
 * than one color, they all take the most common one (ties go to the
 * earlier step). Covers the block layout, Layout Builder defaults and
 * overrides.
 */
function step_by_step_guide_post_update_button_color(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'step_by_step_guide', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $data = $configuration['data'];
    $migrated = StepGuideData::migrateButtonColor($data);
    if ($migrated === $data) {
      return NULL;
    }
    $configuration['data'] = $migrated;
    return $configuration;
  });
}
