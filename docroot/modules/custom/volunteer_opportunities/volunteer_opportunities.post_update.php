<?php

/**
 * @file
 * Post update hooks for volunteer_opportunities.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Color settings for the Meck color picker (Dec. 1, 2026).
 *
 * Saved values are already theme names; anything older is rewritten to
 * them.
 * Covers the block layout, Layout Builder defaults and overrides (default
 * and latest revisions). Values it does not recognize are left as they are
 * (they still render through the read-time mapping).
 */
function volunteer_opportunities_post_update_meck_color_picker(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'volunteer_opportunities', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $fields = [
      'heading_highlight' => ['highlight', NULL],
      'accent' => ['accent', ['primary-color-purple', 'primary-color-teal', 'secondary-color-logo-blue', 'secondary-color-green', 'secondary-color-gold', 'primary-color-poppy-red-adjusted']],
      'button_color' => ['button', NULL],
      'background' => ['background', ['color-white', 'color-faded-purple', 'color-overlay-gray']],
    ];
    $fix = static fn(array $values): array => $values;
    $data = ComponentColors::migrateValues($fix($configuration['data']), $fields);
    if ($data === $configuration['data']) {
      return NULL;
    }
    $configuration['data'] = $data;
    return $configuration;
  });
}
