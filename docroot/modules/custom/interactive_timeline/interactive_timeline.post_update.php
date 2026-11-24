<?php

/**
 * @file
 * Post update functions for Interactive timeline.
 */

declare(strict_types=1);

use Drupal\interactive_timeline\TimelineData;
use Drupal\meck_component_base\Heading;
use Drupal\interactive_timeline\TimelineRenderer;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Converts plain-text entry summaries to formatted text (Full HTML).
 *
 * Updates placed blocks and Layout Builder default layouts. Layouts saved on
 * individual pages (overrides) are converted when they are shown or edited,
 * so no content revisions are created here.
 */
function interactive_timeline_post_update_summary_formatted(): string {
  $convert = static function (array &$data): bool {
    $changed = FALSE;
    foreach ($data['entries'] ?? [] as $i => $entry) {
      if (is_array($entry) && isset($entry['summary']) && is_string($entry['summary'])) {
        $data['entries'][$i]['summary'] = TimelineData::legacyPlainText($entry['summary']);
        $changed = TRUE;
      }
    }
    return $changed;
  };
  $count = 0;
  $etm = \Drupal::entityTypeManager();

  if ($etm->hasDefinition('block')) {
    foreach ($etm->getStorage('block')->loadByProperties(['plugin' => 'interactive_timeline']) as $block) {
      $plugin = $block->getPlugin();
      $settings = $plugin->getConfiguration();
      if (is_array($settings['data'] ?? NULL) && $convert($settings['data'])) {
        $plugin->setConfiguration($settings);
        $block->save();
        $count++;
      }
    }
  }

  if (\Drupal::moduleHandler()->moduleExists('layout_builder')) {
    foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
      if (!$display instanceof \Drupal\layout_builder\Entity\LayoutEntityDisplayInterface || !$display->isLayoutBuilderEnabled()) {
        continue;
      }
      $changed = FALSE;
      foreach ($display->getSections() as $section) {
        foreach ($section->getComponents() as $component) {
          $config = $component->get('configuration');
          if (($config['id'] ?? '') === 'interactive_timeline' && is_array($config['data'] ?? NULL) && $convert($config['data'])) {
            $component->setConfiguration($config);
            $changed = TRUE;
            $count++;
          }
        }
      }
      if ($changed) {
        $display->save();
      }
    }
  }

  return (string) t('Interactive timeline: converted plain-text summaries in @count block(s) to formatted text. Summaries in page-specific layouts are converted when shown or edited.', ['@count' => $count]);
}

/**
 * Moves saved headings onto the shared heading settings; keeps backgrounds.
 *
 * "Show the heading on the page" off becomes Display heading style "Hidden
 * (screen readers only)". An empty heading printed a hidden "Timeline"
 * heading; it is saved as that Title, hidden, so screen readers hear the
 * same. Blocks saved without a background used the old default (Faded
 * purple); it is saved, because new blocks now default to None. Covers the
 * block layout, Layout Builder defaults and overrides.
 */
function interactive_timeline_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'interactive_timeline', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $data = $configuration['data'];
    if (array_key_exists('show_heading', $data)) {
      $shown = (bool) $data['show_heading'];
      unset($data['show_heading']);
      if (!$shown) {
        $data['heading_display'] = Heading::HIDDEN;
      }
    }
    if (trim((string) ($data['heading'] ?? '')) === '') {
      $data['heading'] = 'Timeline';
      $data['heading_display'] = Heading::HIDDEN;
    }
    $data['heading_none'] = FALSE;
    if (!isset($data['background']) || $data['background'] === '') {
      $data['background'] = 'faded-purple';
    }
    $configuration['data'] = Heading::migrate($data);
    return $configuration;
  });
}

/**
 * Sets each entry's new image "Alternative text" choice.
 *
 * 1.0.15: "Use the image's own alt text", the alt text used before.
 */
function interactive_timeline_post_update_alt_text(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'interactive_timeline', static function (array $configuration): ?array {
    $entries = $configuration['data']['entries'] ?? NULL;
    if (!is_array($entries)) {
      return NULL;
    }
    $changed = FALSE;
    foreach ($entries as $i => $entry) {
      if (is_array($entry) && !array_key_exists('image_alt', $entry)) {
        $configuration['data']['entries'][$i]['image_alt'] = 'media';
        $configuration['data']['entries'][$i]['image_alt_text'] = '';
        $changed = TRUE;
      }
    }
    return $changed ? $configuration : NULL;
  });
}

/**
 * Saves Background with the MeckNC Colors theme names (1.0.18).
 *
 * Saved none, white and faded-purple become '' (none), color-white and
 * color-faded-purple: the same backgrounds, now from the palette. The
 * block markup is unchanged. Values it does not recognize are left as
 * they are.
 */
function interactive_timeline_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'interactive_timeline', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = ComponentColors::migrateValues($configuration['data'], [
      'background' => ['background', TimelineRenderer::BACKGROUNDS_OFFERED],
    ]);
    return $configuration;
  });
}
