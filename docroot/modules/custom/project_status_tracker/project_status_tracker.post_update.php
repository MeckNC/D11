<?php

/**
 * @file
 * Post update hooks for project_status_tracker.
 */

declare(strict_types=1);

use Drupal\project_status_tracker\ProjectTrackerRenderer;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Saves the old default background on blocks saved without one.
 *
 * New blocks now default to "None (use the section background)", the
 * standard. A block saved without a background used faded-purple, so that is
 * saved and the page looks the same. Covers the block layout, Layout Builder
 * defaults and overrides.
 */
function project_status_tracker_post_update_background_default(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'project_status_tracker', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    if (array_key_exists('background', $configuration['data'])) {
      return NULL;
    }
    $configuration['data']['background'] = 'faded-purple';
    return $configuration;
  });
}

/**
 * Sets the image's new "Alternative text" choice to the image's own alt.
 *
 * 1.2.3: same alt text as before.
 */
function project_status_tracker_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'project_status_tracker', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data']) || isset($configuration['data']['image_alt'])) {
      return NULL;
    }
    $configuration['data']['image_alt'] = 'media';
    $configuration['data']['image_alt_text'] = '';
    return $configuration;
  });
}

/**
 * Saves Background with the MeckNC Colors theme names (1.2.6).
 *
 * Saved none, white and faded-purple become '' (none), color-white and
 * color-faded-purple: the same backgrounds, now from the palette. The
 * block markup is unchanged. Values it does not recognize are left as
 * they are.
 */
function project_status_tracker_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'project_status_tracker', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = ComponentColors::migrateValues($configuration['data'], [
      'background' => ['background', ProjectTrackerRenderer::BACKGROUNDS_OFFERED],
    ]);
    return $configuration;
  });
}
