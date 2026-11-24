<?php

/**
 * @file
 * Post update hooks for responsive_youtube_gallery.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\responsive_youtube_gallery\ButtonStyles;
use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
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
function responsive_youtube_gallery_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'responsive_youtube_gallery', static function (array $configuration): ?array {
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
  }, ['responsive_youtube_gallery_link'], static function (array $settings): ?array {
    if (isset($settings['heading_settings'])) {
      return NULL;
    }
    $settings['heading_settings'] = array_intersect_key(Heading::migrateNested(['heading' => (array) ($settings['heading'] ?? [])]), array_flip(Heading::KEYS));
    unset($settings['heading']);
    return $settings;
  });
}

/**
 * Maps a saved plain Poppy red button color to Poppy red (adjusted).
 *
 * Plain poppy red (#ef3e3d) is no longer offered: it fails 4.5:1 with both
 * white and dark text. The shared ButtonStyles class already maps it when
 * the form or the page is built, so galleries look the same before this
 * update. Covers the block and the link formatter.
 */
function responsive_youtube_gallery_post_update_button_color(array &$sandbox): string {
  $migrate = static function (array $settings): ?array {
    $changed = FALSE;
    foreach (['button_color_carousel', 'button_color_stop', 'button_color_player', 'button_color_play'] as $key) {
      if (!array_key_exists($key, $settings)) {
        continue;
      }
      $new = ButtonStyles::color($settings[$key]);
      if ($new !== $settings[$key]) {
        $settings[$key] = $new;
        $changed = TRUE;
      }
    }
    return $changed ? $settings : NULL;
  };
  return ComponentConfigUpdater::run($sandbox, 'responsive_youtube_gallery', static function (array $configuration) use ($migrate): ?array {
    $gallery = (array) ($configuration['gallery'] ?? []);
    $new = $migrate($gallery);
    if ($new === NULL) {
      return NULL;
    }
    $configuration['gallery'] = $new;
    return $configuration;
  }, ['responsive_youtube_gallery_link'], $migrate);
}

/**
 * Moves per-group button style and color onto one pair for the block.
 *
 * Color is the majority of the old per-group colors (first-wins on a tie).
 * Style is the majority of the carousel and Stop styles; dialog player
 * buttons stay Primary on dark background. VideoGalleryBuilder::migrateButtons()
 * also runs when the form or the page is built, so galleries look the same
 * before this update. Covers the block and the link formatter.
 */
function responsive_youtube_gallery_post_update_button_pair(array &$sandbox): string {
  $migrate = static function (array $settings): ?array {
    $new = VideoGalleryBuilder::migrateButtons($settings);
    return $new === $settings ? NULL : $new;
  };
  return ComponentConfigUpdater::run($sandbox, 'responsive_youtube_gallery', static function (array $configuration) use ($migrate): ?array {
    $gallery = (array) ($configuration['gallery'] ?? []);
    $new = $migrate($gallery);
    if ($new === NULL) {
      return NULL;
    }
    $configuration['gallery'] = $new;
    return $configuration;
  }, ['responsive_youtube_gallery_link'], $migrate);
}
