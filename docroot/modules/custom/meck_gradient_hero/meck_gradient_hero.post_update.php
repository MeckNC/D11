<?php

/**
 * @file
 * Post update hooks for meck_gradient_hero.
 */

declare(strict_types=1);

use Drupal\layout_builder\Entity\LayoutEntityDisplayInterface;

/**
 * Adds the 1.1.0 gradient settings (Dark Blue, left) to saved Gradient Heroes.
 *
 * Covers placed blocks (block.block.*) and Layout Builder default layouts
 * (entity view displays), which are config and follow the schema. Per-entity
 * layout overrides are content: a hero there without the keys renders as
 * Dark Blue, left (the block defaults) and gets the keys the next time an
 * editor saves it. Nothing else in the block settings changes, and running
 * it again changes nothing.
 */
function meck_gradient_hero_post_update_gradient_settings(): string {
  $defaults = ['gradient' => 'dark_blue', 'gradient_side' => 'left'];
  $etm = \Drupal::entityTypeManager();
  $blocks = 0;
  $displays = 0;
  if ($etm->hasDefinition('block')) {
    foreach ($etm->getStorage('block')->loadMultiple() as $block) {
      if ($block->getPluginId() !== 'meck_gradient_hero') {
        continue;
      }
      $settings = $block->get('settings');
      $missing = array_diff_key($defaults, $settings);
      if ($missing) {
        $block->set('settings', $settings + $missing)->save();
        $blocks++;
      }
    }
  }
  foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
    if (!$display instanceof LayoutEntityDisplayInterface || !$display->isLayoutBuilderEnabled()) {
      continue;
    }
    $changed = FALSE;
    foreach ($display->getSections() as $section) {
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() !== 'meck_gradient_hero') {
          continue;
        }
        $configuration = $component->get('configuration');
        $missing = array_diff_key($defaults, $configuration);
        if ($missing) {
          $component->setConfiguration($configuration + $missing);
          $changed = TRUE;
        }
      }
    }
    if ($changed) {
      $display->save();
      $displays++;
    }
  }
  return (string) t('Gradient Hero settings: @b placed blocks and @d default layouts set to Dark Blue, left. Other heroes already render as Dark Blue, left.', ['@b' => $blocks, '@d' => $displays]);
}
