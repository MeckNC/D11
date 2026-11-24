<?php

/**
 * @file
 * Post update hooks for tournament_bracket.
 */

declare(strict_types=1);

use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;
use Drupal\tournament_bracket\BracketRenderer;
use Drupal\meck_component_base\Heading;

/**
 * Moves saved tournament bracket headings onto the shared heading settings.
 *
 * The nested heading (title, level, display, highlight, align_center)
 * becomes the six shared keys: same text, level, highlight and alignment.
 * An empty Title still shows the tournament name. Covers the block layout,
 * Layout Builder defaults and overrides.
 */
function tournament_bracket_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'tournament_bracket', static function (array $configuration): ?array {
    if (!is_array($configuration['heading'] ?? NULL)) {
      return NULL;
    }
    return Heading::migrateNested($configuration);
  });
}

/**
 * Saves the accent with the MeckNC Colors theme names (1.2.3).
 *
 * Saved poppy, teal, gold, purple and logo-blue become
 * primary-color-poppy-red, primary-color-teal, secondary-color-gold,
 * primary-color-purple and secondary-color-logo-blue: the same colors, now
 * from the palette. The bracket markup (tb--accent-*) is unchanged.
 */
function tournament_bracket_post_update_palette_colors(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'tournament_bracket', static function (array $configuration): ?array {
    if (!isset($configuration['accent']) || !is_string($configuration['accent'])) {
      return NULL;
    }
    return ComponentColors::migrateValues($configuration, [
      'accent' => ['accent', BracketRenderer::ACCENT_NAMES],
    ]);
  });
}
