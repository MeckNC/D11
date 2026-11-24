<?php

/**
 * @file
 * Post update hooks for document_list.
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
function document_list_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'document_list', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}
