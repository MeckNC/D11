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
