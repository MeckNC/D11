<?php

/**
 * @file
 * Post update hooks for plain_language.
 */

declare(strict_types=1);

use Drupal\plain_language\PlainLanguageRenderer;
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
function plain_language_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'plain_language_summary', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Saves Background with the MeckNC Colors theme names (1.1.3).
 *
 * Saved none, white and faded-purple become '' (none), color-white and
 * color-faded-purple: the same backgrounds, now from the palette. The
 * block markup is unchanged. Values it does not recognize are left as
 * they are.
 */
function plain_language_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'plain_language_summary', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = ComponentColors::migrateValues($configuration['data'], [
      'background' => ['background', PlainLanguageRenderer::BACKGROUNDS_OFFERED],
    ]);
    return $configuration;
  });
}
