<?php

/**
 * @file
 * Post update functions for Meck USWDS.
 */

/**
 * Adds the header seal color settings (1.0.2) without changing others.
 */
function meck_uswds_post_update_seal_color_settings(): string {
  $config = \Drupal::configFactory()->getEditable('meck_uswds.settings');
  $added = [];
  foreach (['meck_seal_palette' => '', 'meck_seal_hex' => '', 'meck_seal_color' => '#ffffff'] as $key => $default) {
    if ($config->get($key) === NULL) {
      $config->set($key, $default);
      $added[] = $key;
    }
  }
  if ($added) {
    $config->save();
    return 'Added ' . implode(', ', $added) . '.';
  }
  return 'Seal color settings already present.';
}
