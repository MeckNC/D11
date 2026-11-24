<?php

/**
 * @file
 * Post update hooks for due_date_reminder.
 */

declare(strict_types=1);

use Drupal\due_date_reminder\DueDateRenderer;
use Drupal\meck_component_base\ComponentColors;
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
function due_date_reminder_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'due_date_reminder', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Saves the accent color with the MeckNC Colors theme names (1.1.4).
 *
 * The saved purple, logo-blue and teal become primary-color-purple,
 * secondary-color-logo-blue and primary-color-teal (the same colors, read
 * from the palette). The block markup is unchanged. Button color and
 * Background already used theme names. Values it does not recognize are
 * left as they are (they render as before through the read-time mapping).
 */
function due_date_reminder_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'due_date_reminder', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = ComponentColors::migrateValues($configuration['data'], [
      'color' => ['accent', DueDateRenderer::ACCENTS],
    ]);
    return $configuration;
  });
}
