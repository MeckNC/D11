<?php

/**
 * @file
 * Post update hooks for holiday_schedule.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Color settings for the Meck color picker (Dec. 1, 2026).
 *
 * The background's short names (faded-purple, white, none) become the
 * theme names color-faded-purple, color-white and none ('').
 * Covers the block layout, Layout Builder defaults and overrides (default
 * and latest revisions). Values it does not recognize are left as they are
 * (they still render through the read-time mapping).
 */
function holiday_schedule_post_update_meck_color_picker(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'holiday_schedule', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $fields = [
      'heading_highlight' => ['highlight', NULL],
      'background' => ['background', ['color-faded-purple', 'color-white']],
    ];
    // Short background names: "none" is no background.
    $fix = static function (array $values): array {
      if (($values['background'] ?? NULL) === 'none') {
        $values['background'] = '';
      }
      return $values;
    };
    $data = ComponentColors::migrateValues($fix($configuration['data']), $fields);
    if ($data === $configuration['data']) {
      return NULL;
    }
    $configuration['data'] = $data;
    return $configuration;
  });
}
