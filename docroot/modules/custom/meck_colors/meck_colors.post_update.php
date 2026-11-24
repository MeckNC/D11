<?php

/**
 * @file
 * Post update hooks for MeckNC Colors.
 */

declare(strict_types=1);

use Drupal\Core\Config\FileStorage;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_colors\Entity\MeckGradient;
use Drupal\meck_colors\Palette;

/**
 * Adds the six current meck theme colors to County 2020 (1.0.2).
 *
 * Poppy Red (adjusted), Logo Blue, Black, White, Faded Purple and Overlay
 * Gray are the theme colors components save today. With them in the palette
 * every saved component color has a palette ref with the same hex. Colors
 * that already exist (same id) are left as they are; nothing is removed.
 */
function meck_colors_post_update_county_2020_theme_colors(): string {
  $storage = new FileStorage(\Drupal::service('extension.list.module')->getPath('meck_colors') . '/config/install');
  $added = [];
  foreach (Palette::THEME_COLORS as $key) {
    $id = 'county_2020__' . $key;
    if (MeckColor::load($id) || !\Drupal::entityTypeManager()->getStorage('meck_color_group')->load('county_2020')) {
      continue;
    }
    $data = $storage->read('meck_colors.color.' . $id);
    if (is_array($data)) {
      MeckColor::create($data)->save();
      $added[] = $data['label'];
    }
  }
  \Drupal::service('meck_colors.palette')->invalidate();
  return $added ? (string) t('Added to County 2020: @list.', ['@list' => implode(', ', $added)]) : (string) t('County 2020 already had the theme colors.');
}

/**
 * Adds the six Gradient Hero gradient tokens (1.1.4).
 *
 * Dark Blue, Dark Gold, Dark Green, Dark Teal, Dark Purple and Dark Orange,
 * from config/install. A gradient that already exists (same id) is left as
 * it is. Colors, groups and settings are not touched.
 */
function meck_colors_post_update_gradients_1_1_4(): string {
  $storage = new FileStorage(\Drupal::service('extension.list.module')->getPath('meck_colors') . '/config/install');
  $added = [];
  foreach ($storage->listAll('meck_colors.gradient.') as $name) {
    $id = substr($name, strlen('meck_colors.gradient.'));
    if (MeckGradient::load($id)) {
      continue;
    }
    $data = $storage->read($name);
    if (is_array($data)) {
      MeckGradient::create($data)->save();
      $added[] = $data['label'];
    }
  }
  \Drupal::service('meck_colors.palette')->invalidate();
  return $added ? (string) t('Added gradients: @list.', ['@list' => implode(', ', $added)]) : (string) t('The gradients were already there.');
}
