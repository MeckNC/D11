<?php

declare(strict_types=1);

namespace Drupal\meck_admin_nav\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderAfter;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Gin sidebar: Blocks, Files, Media and Global alerts under Content.
 */
final class MenuHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_menu_links_discovered_alter().
   *
   * Content becomes a group: Overview (the content list), then Blocks, Files
   * and Media, which were separate items. Runs after Navigation, which adds
   * those items in its own alter hook.
   */
  #[Hook('menu_links_discovered_alter', order: new OrderAfter(['navigation']))]
  public function menuLinksDiscoveredAlter(array &$links): void {
    if (!isset($links['navigation.content'])) {
      return;
    }
    $links['meck_admin_nav.content_overview'] = array_merge($links['navigation.content'], [
      'id' => 'meck_admin_nav.content_overview',
      'title' => $this->t('Overview'),
      'route_name' => 'system.admin_content',
      'route_parameters' => [],
      'parent' => 'navigation.content',
      'weight' => -50,
      'provider' => 'meck_admin_nav',
    ]);
    // 1.1.0: Create lists only the Meck content types: the D10 types
    // (Facility, Global, News, Page, Service) are left out of the menu.
    foreach (['facility', 'global', 'news', 'page', 'service'] as $bundle) {
      unset($links["navigation.content.node_type.$bundle"]);
    }
    foreach (['navigation.blocks' => 10, 'navigation.files' => 20, 'navigation.media' => 30] as $id => $weight) {
      if (isset($links[$id])) {
        $links[$id]['parent'] = 'navigation.content';
        $links[$id]['weight'] = $weight;
      }
    }
    // 1.2.0: Global alerts (Meck Global Alerts, on www only) under Content
    // too. Drupal hides the link from anyone without "Post global alerts".
    if (isset($links['entity.meck_global_alert.collection'])) {
      $links['meck_admin_nav.global_alerts'] = array_merge($links['navigation.content'], [
        'id' => 'meck_admin_nav.global_alerts',
        'title' => $this->t('Global alerts'),
        'description' => $this->t('Alerts across the top of every page on every county site.'),
        'route_name' => 'entity.meck_global_alert.collection',
        'route_parameters' => [],
        'parent' => 'navigation.content',
        'weight' => 40,
        'provider' => 'meck_admin_nav',
      ]);
    }
  }

}
