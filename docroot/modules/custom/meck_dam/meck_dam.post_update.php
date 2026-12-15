<?php

/**
 * @file
 * Post update functions for Mecklenburg DAM.
 */

declare(strict_types=1);

use Drupal\image\Entity\ImageStyle;

/**
 * Phone image styles: the right shape, at twice the size for sharp screens.
 *
 * "376x500" (Hero with textbox on phones) really made 1000x400 images. The
 * three phone styles are only used on screens up to 376px wide, which all
 * have 2x or 3x screens, so 376px wide images looked soft. A style whose size
 * was changed on the site is left alone. Saving flushes the old images.
 */
function meck_dam_post_update_phone_image_styles(): string {
  $sizes = [
    '376x500' => [[1000, 400], [752, 1000]],
    '376x620' => [[376, 620], [752, 1240]],
    'mobile_banner' => [[376, 555], [752, 1110]],
  ];
  $done = [];
  foreach ($sizes as $name => [$old, $new]) {
    $style = ImageStyle::load($name);
    if (!$style) {
      continue;
    }
    foreach ($style->getEffects() as $effect) {
      $configuration = $effect->getConfiguration();
      $size = [(int) ($configuration['data']['width'] ?? 0), (int) ($configuration['data']['height'] ?? 0)];
      if ($size !== $old) {
        continue;
      }
      $configuration['data']['width'] = $new[0];
      $configuration['data']['height'] = $new[1];
      $effect->setConfiguration($configuration);
      $style->save();
      $done[] = $name;
    }
  }
  return $done ? 'Phone image styles updated: ' . implode(', ', $done) . '.' : 'No phone image styles to update.';
}

/**
 * Focal Point crops for the photo gallery and 400x400 image styles.
 *
 * These styles cropped from the center and ignored the image's focal point.
 * Sizes stay the same; an image with no focal point still crops from the
 * center. A style whose crop was changed on the site is left alone.
 */
function meck_dam_post_update_focal_point_image_styles(): string {
  if (!\Drupal::service('plugin.manager.image.effect')->hasDefinition('focal_point_scale_and_crop')) {
    return 'Focal Point is off: image styles were left as they are.';
  }
  $type = (string) \Drupal::config('focal_point.settings')->get('crop_type') ?: 'focal_point';
  $done = [];
  foreach (['400x400', 'rpg_square_400', 'rpg_square_800', 'rpg_landscape_480', 'rpg_landscape_960'] as $name) {
    $style = ImageStyle::load($name);
    if (!$style) {
      continue;
    }
    $changed = FALSE;
    foreach ($style->getEffects()->getConfiguration() as $configuration) {
      if ($configuration['id'] !== 'image_scale_and_crop' || ($configuration['data']['anchor'] ?? 'center-center') !== 'center-center') {
        continue;
      }
      $style->deleteImageEffect($style->getEffect($configuration['uuid']));
      $style->addImageEffect([
        'id' => 'focal_point_scale_and_crop',
        'weight' => $configuration['weight'],
        'data' => [
          'width' => $configuration['data']['width'],
          'height' => $configuration['data']['height'],
          'crop_type' => $type,
        ],
      ]);
      $changed = TRUE;
    }
    if ($changed) {
      $style->save();
      $done[] = $name;
    }
  }
  return $done ? 'Image styles now crop around the focal point: ' . implode(', ', $done) . '.' : 'No image styles to update.';
}

/**
 * The focal point picker on uploaded images, where a form still lacks it.
 */
function meck_dam_post_update_focal_point_widget(): string {
  if (!\Drupal::service('plugin.manager.field.widget')->hasDefinition('image_focal_point')) {
    return 'Focal Point is off: media forms were left as they are.';
  }
  $done = [];
  foreach (\Drupal::entityTypeManager()->getStorage('entity_form_display')->loadByProperties(['targetEntityType' => 'media', 'bundle' => 'image']) as $display) {
    $component = $display->getComponent('field_media_image');
    if (($component['type'] ?? '') !== 'image_image') {
      continue;
    }
    $component['type'] = 'image_focal_point';
    $component['settings'] = [
      'preview_image_style' => 'media_library',
      'preview_link' => TRUE,
      'offsets' => '50,50',
    ] + ($component['settings'] ?? []);
    $display->setComponent('field_media_image', $component)->save();
    $done[] = $display->id();
  }
  return $done ? 'Focal point picker added to: ' . implode(', ', $done) . '.' : 'Media forms already have the focal point picker.';
}
