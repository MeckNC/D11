<?php

/**
 * @file
 * Post update hooks for responsive_photo_gallery.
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
 * for it. Blocks with no Title printed no heading before; they get "No heading", because an empty Title now uses the Admin label. Covers the block layout, Layout Builder defaults and
 * overrides, and field formatter settings (view displays and Layout Builder field blocks).
 */
function responsive_photo_gallery_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'responsive_photo_gallery', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    // Before this version an empty Title meant no heading. Now it uses the
    // Admin label, so keep these blocks without a heading.
    $title = is_array($configuration['heading'] ?? NULL) ? trim((string) ($configuration['heading']['title'] ?? $configuration['heading']['heading'] ?? '')) : trim((string) ($configuration['heading'] ?? ''));
    $empty = $title === '';
    $new = Heading::migrateNested($configuration);
    if ($empty) {
      $new['heading_none'] = TRUE;
    }
    return $new;
  }, ['responsive_photo_gallery_image', 'responsive_photo_gallery_media'], static function (array $settings): ?array {
    if (!is_array($settings['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($settings);
  });
}
