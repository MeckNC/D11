<?php

/**
 * @file
 * Post update hooks for language_access_notice.
 */

declare(strict_types=1);

use Drupal\language_access_notice\LanguageNoticeRenderer;
use Drupal\meck_component_base\ComponentColors;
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
function language_access_notice_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'language_access_notice', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $configuration['data'] = Heading::migrate($configuration['data']);
    return $configuration;
  });
}

/**
 * Saves the accent color with the MeckNC Colors theme names (1.0.6).
 *
 * The saved purple, teal and logo-blue become primary-color-purple,
 * primary-color-teal and secondary-color-logo-blue (the same colors, read
 * from the palette). The two edge styles (light-gold, faded-purple) keep
 * their names. The block markup is unchanged.
 */
function language_access_notice_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'language_access_notice', static function (array $configuration): ?array {
    if (!isset($configuration['data']) || !is_array($configuration['data'])) {
      return NULL;
    }
    $color = $configuration['data']['color'] ?? NULL;
    if (!is_string($color) || isset(LanguageNoticeRenderer::STYLES[$color])) {
      return NULL;
    }
    $configuration['data'] = ComponentColors::migrateValues($configuration['data'], [
      'color' => ['accent', LanguageNoticeRenderer::ACCENTS],
    ]);
    return $configuration;
  });
}
