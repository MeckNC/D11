<?php

/**
 * @file
 * Post update functions for Mecklenburg Budget Book.
 */

declare(strict_types=1);

use Drupal\meck_budget_book\Builder;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\ComponentConfigUpdater;

/**
 * Refreshes legacy menu links to /budget (1.4.1).
 */
function meck_budget_book_post_update_book_page_node(): string {
  \Drupal::service('router.builder')->rebuild();
  $n = 0;
  if (\Drupal::moduleHandler()->moduleExists('menu_link_content')) {
    $storage = \Drupal::entityTypeManager()->getStorage('menu_link_content');
    foreach ($storage->loadMultiple() as $link) {
      $uri = (string) $link->get('link')->uri;
      if (in_array($uri, ['internal:/budget', 'base:budget', 'base:/budget', 'route:meck_budget_book.landing'], TRUE)) {
        if ($uri === 'route:meck_budget_book.landing') {
          $link->set('link', ['uri' => 'internal:/budget'] + $link->get('link')->first()->getValue());
        }
        $link->save();
        $n++;
      }
    }
  }
  return t('Budget book 1.4.1: router rebuilt and @n menu link(s) to /budget refreshed.', ['@n' => $n])->render();
}

/**
 * Adds the shared heading settings to saved budget book blocks.
 *
 * An empty heading meant no heading, so it is saved with "No heading"
 * checked (an empty Title now falls back to the Admin label). Display
 * heading style, Highlight and Text align center are added empty, so pages
 * look the same. Covers the block layout, Layout Builder defaults and
 * overrides.
 */
function meck_budget_book_post_update_shared_heading_api(array &$sandbox): string {
  return ComponentConfigUpdater::run($sandbox, 'meck_budget_book', static function (array $configuration): ?array {
    if (array_key_exists('heading_none', $configuration)) {
      return NULL;
    }
    $configuration += [
      'heading' => '',
      'heading_display' => '',
      'heading_highlight' => '',
      'heading_center' => FALSE,
    ];
    $configuration['heading_none'] = trim((string) $configuration['heading']) === '';
    return $configuration;
  });
}

/**
 * Moves a saved gold or green stat card bar to its replacement (1.7.5).
 *
 * MeckNC Colors Addendum 19: gold (2.74:1) and green (1.73:1) are under 3:1
 * on the white card. A site-wide "Stat card top bar color" saved as either
 * (theme name, short name or palette ref) is saved as County 2027 Light
 * orange or County 2027 Green, the colors that replace them in the
 * rotation. Any other value is left alone; it can run twice.
 */
function meck_budget_book_post_update_stat_card_bar_colors(): string {
  $config = \Drupal::configFactory()->getEditable('meck_budget_book.settings');
  $old = $config->get(Builder::CARD_BAR_KEY);
  if (!is_string($old) || trim($old) === '') {
    return (string) t('Stat card top bar: rotating colors (no saved color). The rotation now uses County 2027 Light orange and Green instead of gold and green.');
  }
  $key = ComponentColors::key($old, 'accent', TRUE, Builder::CARD_BAR_NAMES);
  $new = Builder::REPLACED[$key] ?? NULL;
  if ($new === NULL) {
    return (string) t('Stat card top bar: @old kept (not gold or green).', ['@old' => $old]);
  }
  $config->set(Builder::CARD_BAR_KEY, $new)->save();
  return (string) t('Stat card top bar: @old changed to @new (3:1 or more on the white card).', [
    '@old' => $old,
    '@new' => $new,
  ]);
}
