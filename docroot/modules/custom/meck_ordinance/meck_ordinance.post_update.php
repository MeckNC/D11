<?php

/**
 * @file
 * Post update hooks for meck_ordinance.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;

/**
 * Moves ordinance list blocks onto the shared heading settings.
 *
 * "Heading style" becomes the "Banner" toggle plus Display heading style:
 * Title banner is Banner on; Plain heading is Banner off; Visually hidden is
 * Banner off with "Hidden (screen readers only)". An empty heading meant no
 * heading, so it is saved with "No heading" checked (an empty Title now
 * falls back to the Admin label). Pages look the same. Covers the block
 * layout, Layout Builder defaults and overrides.
 */
function meck_ordinance_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'meck_ordinance_list', static function (array $configuration): ?array {
    if (!array_key_exists('heading_style', $configuration)) {
      return NULL;
    }
    $style = (string) $configuration['heading_style'];
    unset($configuration['heading_style']);
    $configuration['banner'] = !in_array($style, ['plain', 'hidden'], TRUE);
    $configuration['heading_display'] = $style === 'hidden' ? Heading::HIDDEN : '';
    $configuration['heading_highlight'] = '';
    $configuration['heading_center'] = FALSE;
    $configuration['heading_none'] = trim((string) ($configuration['heading'] ?? '')) === '';
    $configuration['heading_level'] = ltrim((string) ($configuration['heading_level'] ?? '2'), 'h') ?: '2';
    return $configuration;
  });
}
