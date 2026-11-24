<?php

/**
 * @file
 * Post update hooks for contact_router.
 */

declare(strict_types=1);

use Drupal\contact_router\ContactRouterData;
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
function contact_router_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'contact_router', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Turns the old five-part interpreter and relay line into [phone] sentences.
 *
 * Saved "text before / number / text after" wording is kept, with [phone]
 * where the number went, so the visitor sentence stays the same. Covers
 * the block layout, Layout Builder defaults and overrides.
 */
function contact_router_post_update_phone_token(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'contact_router', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $data = $configuration['data'];
    $migrated = ContactRouterData::migrateAccessLines($data);
    if ($migrated === $data) {
      return NULL;
    }
    $configuration['data'] = $migrated;
    return $configuration;
  });
}
