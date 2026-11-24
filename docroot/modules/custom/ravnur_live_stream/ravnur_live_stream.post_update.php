<?php

/**
 * @file
 * Post update hooks for ravnur_live_stream.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\meck_component_base\Heading;
use Drupal\ravnur_live_stream\StreamStyles;

/**
 * Moves saved headings onto the shared meck_component_base heading settings.
 *
 * The nested heading (title, level, display, highlight, align_center) and
 * heading_none become the six shared keys: same text, level, highlight and
 * alignment. The meckco-heading-N class the old heading always printed is
 * kept by saving "Same as heading level" as that level. A saved title with
 * "No heading" checked kept printing before, so "No heading" is turned off
 * for it. Covers the block layout, Layout Builder defaults and
 * overrides, and field formatter settings (view displays and Layout Builder field blocks).
 */
function ravnur_live_stream_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'ravnur_live_stream', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    $new = Heading::migrateNested($configuration);
    return $new;
  }, ['ravnur_live_stream'], static function (array $settings): ?array {
    if (!is_array($settings['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($settings);
  });
}

/**
 * Maps saved card styles onto the 1.3.12 color pickers (same look).
 *
 * The card style becomes three MeckNC Colors pickers: background, text and
 * accent bar. Every saved block keeps its look: its style is saved as the
 * background's theme name (1.0.x keys such as meck_teal and unknown values
 * are mapped the way the renderer already read them), and it gets
 * text_color and accent_color set to '' ("the card style's colors"), which
 * render exactly as before (no inline color is printed). Covers the block
 * layout and Layout Builder defaults and overrides. Field items keep their
 * stored options: a missing key reads as '' (same look). Running it again
 * changes nothing.
 */
function ravnur_live_stream_post_update_card_color_pickers(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'ravnur_live_stream', '_ravnur_live_stream_card_color_pickers');
}

/**
 * Rewrites one block configuration for the card color pickers (1.3.12).
 *
 * @param array<string, mixed> $configuration
 *   The block plugin configuration.
 *
 * @return array<string, mixed>|null
 *   The configuration, or NULL when nothing changed.
 */
function _ravnur_live_stream_card_color_pickers(array $configuration): ?array {
  if (!is_array($configuration['stream'] ?? NULL)) {
    return NULL;
  }
  $stream = $configuration['stream'];
  $key = StreamStyles::key((string) ($stream['style'] ?? ''));
  $new = $stream;
  $new['style'] = $key;
  $new['text_color'] = StreamStyles::textColor($stream['text_color'] ?? '', $key);
  $new['accent_color'] = StreamStyles::accentColor($stream['accent_color'] ?? '', $key);
  if ($new === $stream) {
    return NULL;
  }
  $configuration['stream'] = $new;
  return $configuration;
}

/**
 * Click to play with sound (1.4.1): removes the two muted-start settings.
 *
 * "Start playing automatically, muted" (autostart_muted) and "Try to start
 * with sound" (try_sound) are gone: nothing plays before Play, and Play
 * always starts the player with sound (autostart=1, no mute=1). Both keys
 * are removed from every saved card: the block layout, Layout Builder
 * defaults and overrides, and the default value of Ravnur live stream
 * fields. Nothing else in a card changes. Field items on content keep their
 * stored options until they are next saved; the removed keys are ignored
 * when they render. Running it again changes nothing.
 */
function ravnur_live_stream_post_update_click_play_with_sound(array &$sandbox): string {
  if (!isset($sandbox['queue'])) {
    // Field default values (config) once, before the batched block pass.
    $sandbox['fields'] = 0;
    $etm = \Drupal::entityTypeManager();
    if ($etm->hasDefinition('field_config')) {
      foreach ($etm->getStorage('field_config')->loadByProperties(['field_type' => 'ravnur_live_stream']) as $field) {
        $default = $field->getDefaultValueLiteral();
        $new = array_map(static function ($item) {
          if (is_array($item) && is_array($item['options'] ?? NULL)) {
            unset($item['options']['autostart_muted'], $item['options']['try_sound']);
          }
          return $item;
        }, $default);
        if ($new !== $default) {
          $field->setDefaultValue($new)->save();
          $sandbox['fields']++;
        }
      }
    }
  }
  $fields = $sandbox['fields'];
  $message = ComponentConfigUpdater::run($sandbox, 'ravnur_live_stream', '_ravnur_live_stream_click_play_with_sound');
  return ($sandbox['#finished'] ?? 1) >= 1 ? $message . ' ' . \Drupal::translation()->formatPlural($fields, 'Updated 1 Ravnur live stream field default value.', 'Updated @count Ravnur live stream field default values.') : $message;
}

/**
 * Rewrites one block configuration for click to play with sound (1.4.1).
 *
 * @param array<string, mixed> $configuration
 *   The block plugin configuration.
 *
 * @return array<string, mixed>|null
 *   The configuration, or NULL when nothing changed.
 */
function _ravnur_live_stream_click_play_with_sound(array $configuration): ?array {
  if (!is_array($configuration['stream'] ?? NULL)) {
    return NULL;
  }
  if (!array_key_exists('autostart_muted', $configuration['stream']) && !array_key_exists('try_sound', $configuration['stream'])) {
    return NULL;
  }
  unset($configuration['stream']['autostart_muted'], $configuration['stream']['try_sound']);
  return $configuration;
}
