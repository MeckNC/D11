<?php

/**
 * @file
 * Post update hooks for board_vacancies.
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
function board_vacancies_post_update_meck_color_picker(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'board_vacancies', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $fields = [
      'heading_highlight' => ['highlight', NULL],
      'background' => ['background', ['color-faded-purple', 'color-overlay-gray', 'color-white']],
      'accent' => ['accent', ['primary-color-purple', 'primary-color-teal', 'primary-color-poppy-red', 'primary-color-poppy-red-adjusted']],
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
