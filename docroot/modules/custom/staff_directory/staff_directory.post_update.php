<?php

/**
 * @file
 * Post update hooks for staff_directory.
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
function staff_directory_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'staff_directory', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    // Before 1.3.2 a level saved as "h3" was not recognized and printed as
    // the default H2 (and the form showed H2). Keep H2 so pages look the
    // same; the shared settings would now read "h3" as H3.
    $level = (string) ($configuration['data']['heading_level'] ?? '');
    if (preg_match('/^h[1-6]$/', $level)) {
      $configuration['data']['heading_level'] = '2';
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Adds the empty "Alt text for this block" to each person.
 *
 * 1.4.0: photo alternative text uses the shared radios; the saved choices
 * (Decorative, Use the image's own alt text) keep their meaning.
 */
function staff_directory_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'staff_directory', static function (array $configuration): ?array {
    $people = $configuration['data']['people'] ?? NULL;
    if (!is_array($people)) {
      return NULL;
    }
    $changed = FALSE;
    foreach ($people as $i => $person) {
      if (is_array($person) && !array_key_exists('photo_alt_text', $person)) {
        $configuration['data']['people'][$i]['photo_alt_text'] = '';
        $changed = TRUE;
      }
    }
    return $changed ? $configuration : NULL;
  });
}

/**
 * Moves the paste settings onto the shared "Import from Excel or CSV" group.
 *
 * 1.4.0: "Replace the current people" (bulk_replace) becomes "When
 * importing: Add to / Replace the current list" (bulk_mode); "First row is
 * headings" (bulk_headings) is on, as a header row was skipped before.
 */
function staff_directory_post_update_import_group(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'staff_directory', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data']) || array_key_exists('bulk_mode', $configuration['data'])) {
      return NULL;
    }
    $configuration['data']['bulk_mode'] = !empty($configuration['data']['bulk_replace']) ? 'replace' : 'add';
    $configuration['data']['bulk_headings'] = TRUE;
    unset($configuration['data']['bulk_replace']);
    return $configuration;
  });
}
