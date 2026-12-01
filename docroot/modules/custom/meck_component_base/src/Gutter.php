<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

/**
 * Side gutter for Mecklenburg component blocks on phones and tablets (1.5.4).
 *
 * In the meck theme a "One column full width" Layout Builder section has no
 * side padding: the theme's own blocks print div.grid-container, which adds
 * the 1rem side gutter below 64em. Most Mecklenburg components printed only
 * their own root (section.sbs, section.fee ...), so on a phone they ran to
 * the screen edge (node 533). This module adds the class "meck-gutter" and
 * the meck_component_base/gutter library to the block wrapper of every
 * component block, so each one gets the same 1rem gutter below 64em, on any
 * theme, without a change to the components. From 64em up nothing changes.
 *
 * Not added when the block already prints the theme container or its own
 * gutter (SELF_CONTAINED), or when a block's render array sets
 * '#meck_full_bleed' => TRUE (a block meant to run to the screen edge).
 * Inside a .grid-container (a theme column section) the CSS drops the
 * padding, so there is never a second gutter.
 */
final class Gutter {

  /**
   * The class on the block wrapper.
   */
  public const CSS_CLASS = 'meck-gutter';

  /**
   * The library that styles it.
   */
  public const LIBRARY = 'meck_component_base/gutter';

  /**
   * Block plugin IDs that already print the theme container or a gutter.
   *
   * - property_map, meck_ordinance_listing: div.grid-container.
   * - meck_budget_book_department: div.mbb-container.grid-container.
   * - meck_not_found_feedback: max-width calc(100% - 2rem), centered.
   * - meck_gradient_hero (1.6.1): runs to the screen edge by design
   *   (width 100vw, margin-inline calc(50% - 50vw)), its text inset.
   */
  public const SELF_CONTAINED = [
    'property_map',
    'meck_ordinance_listing',
    'meck_budget_book_department',
    'meck_not_found_feedback',
    'meck_gradient_hero',
  ];

  /**
   * Whether a block gets the gutter.
   *
   * @param string $plugin_id
   *   The block plugin ID (base ID for derivatives).
   * @param string $provider
   *   The module that provides the block plugin.
   * @param array $requires
   *   The provider's dependencies (module names), from its .info.yml.
   * @param bool $full_bleed
   *   TRUE when the block's render array asks to run to the screen edge.
   */
  public static function applies(string $plugin_id, string $provider, array $requires, bool $full_bleed = FALSE): bool {
    if ($full_bleed || in_array($plugin_id, self::SELF_CONTAINED, TRUE)) {
      return FALSE;
    }
    // Every Mecklenburg component block comes from a module that depends on
    // this one; blocks from core, contrib and the theme are left alone.
    return $provider !== '' && $provider !== 'meck_component_base' && in_array('meck_component_base', $requires, TRUE);
  }

  /**
   * Adds the class and the library to a block's variables.
   *
   * @param array $variables
   *   The block template variables (hook_preprocess_block()).
   */
  public static function decorate(array &$variables): void {
    $plugin_id = (string) ($variables['plugin_id'] ?? '');
    $base_plugin_id = (string) ($variables['base_plugin_id'] ?? $plugin_id);
    $provider = self::provider($plugin_id, (string) ($variables['configuration']['provider'] ?? ''));
    $full_bleed = !empty($variables['elements']['#meck_full_bleed']) || !empty($variables['elements']['content']['#meck_full_bleed']);
    if (!self::applies($base_plugin_id, $provider, self::requires($provider), $full_bleed)) {
      return;
    }
    $variables['attributes']['class'][] = self::CSS_CLASS;
    $variables['#attached']['library'][] = self::LIBRARY;
  }

  /**
   * The module that provides a block plugin.
   *
   * The plugin definition is used first: a block's saved configuration can
   * carry an old or wrong "provider".
   */
  public static function provider(string $plugin_id, string $fallback = ''): string {
    try {
      $definition = \Drupal::service('plugin.manager.block')->getDefinition($plugin_id, FALSE);
      if (is_array($definition) && !empty($definition['provider'])) {
        return (string) $definition['provider'];
      }
    }
    catch (\Throwable) {
      // Fall back to the configuration below.
    }
    return $fallback;
  }

  /**
   * The dependencies of a module, by machine name ("module:module" too).
   */
  public static function requires(string $module): array {
    static $cache = [];
    if ($module === '') {
      return [];
    }
    if (!isset($cache[$module])) {
      $cache[$module] = [];
      try {
        $list = \Drupal::service('extension.list.module');
        if ($list->exists($module)) {
          foreach ((array) ($list->getExtensionInfo($module)['dependencies'] ?? []) as $dependency) {
            $name = explode(' ', (string) $dependency)[0];
            $cache[$module][] = str_contains($name, ':') ? substr($name, strrpos($name, ':') + 1) : $name;
          }
        }
      }
      catch (\Throwable) {
        $cache[$module] = [];
      }
    }
    return $cache[$module];
  }

}
