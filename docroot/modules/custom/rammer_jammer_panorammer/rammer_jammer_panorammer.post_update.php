<?php

/**
 * @file
 * Post update hooks for rammer_jammer_panorammer.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * The nested heading (title, level, display, highlight, align_center) and
 * heading_none become the six shared keys: same text, level, highlight and
 * alignment. The meckco-heading-N class the old heading always printed is
 * kept by saving "Same as heading level" as that level. A saved title with
 * "No heading" checked kept printing before, so "No heading" is turned off
 * for it. Covers the block layout, Layout Builder defaults and
 * overrides, and field formatter settings (view displays and Layout Builder field blocks).
 */
function rammer_jammer_panorammer_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'rammer_jammer_panorammer', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    $new = Heading::migrateNested($configuration);
    return $new;
  }, ['rammer_jammer_panorammer', 'rammer_jammer_panorammer_media'], static function (array $settings): ?array {
    if (!is_array($settings['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($settings);
  });
}

/**
 * Sets the block's new "Alternative text" choice.
 *
 * 1.2.10: a written accessible label becomes "Write alt text for this block
 * only" (same text); an empty one "Use the image's own alt text". Field
 * formatters are not changed (they have no alt setting).
 */
function rammer_jammer_panorammer_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'rammer_jammer_panorammer', static function (array $configuration): ?array {
    if (isset($configuration['alt_mode']) || !array_key_exists('media_uuid', $configuration)) {
      return NULL;
    }
    $configuration['alt_mode'] = trim((string) ($configuration['alt_override'] ?? '')) !== '' ? 'custom' : 'media';
    return $configuration;
  });
}
