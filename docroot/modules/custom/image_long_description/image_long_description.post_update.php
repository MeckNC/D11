<?php

/**
 * @file
 * Post update hooks for image_long_description.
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
function image_long_description_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'image_long_description', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Saves the old default background on blocks saved without one.
 *
 * New blocks now default to "None (use the section background)", the
 * standard. A block saved without a background used color-faded-purple, so that is
 * saved and the page looks the same. Covers the block layout, Layout Builder
 * defaults and overrides.
 */
function image_long_description_post_update_background_default(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'image_long_description', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    if (array_key_exists('background', $configuration['data'])) {
      return NULL;
    }
    $configuration['data']['background'] = 'color-faded-purple';
    return $configuration;
  });
}

/**
 * Sets the new "Alternative text" choice from the saved short alt text.
 *
 * 1.1.6: a written short alt text becomes "Write alt text for this block
 * only" (same text); an empty one "Use the image's own alt text".
 */
function image_long_description_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'image_long_description', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data']) || isset($configuration['data']['alt_mode'])) {
      return NULL;
    }
    $configuration['data']['alt_mode'] = trim((string) ($configuration['data']['alt'] ?? '')) !== '' ? 'custom' : 'media';
    return $configuration;
  });
}
