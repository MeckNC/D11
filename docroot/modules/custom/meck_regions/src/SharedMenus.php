<?php

namespace Drupal\meck_regions;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;

/**
 * Builds menus used on-site and by the county JSON endpoint.
 */
final class SharedMenus {

  public const BANNER_REGION = 'banner_links';
  public const BANNER_MENU = 'banner-links';
  public const BANNER_TAGS = [
    CountySource::TAG,
    'config:config_split.config_split.site_county',
    'config:system.menu.banner-links',
  ];

  /**
   * Builds the banner for the current site and menu mode.
   */
  public static function buildBanner(): array {
    $source = \Drupal::service('meck_regions.county_source');
    $build = NULL;
    if ($source->role() === 'department' && $source->elementMode('menu') === 'inherit') {
      $data = $source->fetch('/meck_regions/get-region/' . self::BANNER_REGION, MainNavigation::TTL);
      $build = self::importBanner($data);
    }

    $build ??= self::banner();
    CacheableMetadata::createFromRenderArray($build)
      ->addCacheTags(self::BANNER_TAGS)
      ->addCacheContexts(['url.site', 'theme', 'languages:language_interface'])
      ->applyTo($build);
    return $build;
  }

  /**
   * Validates a depth-one county menu and prepares it for the menu template.
   */
  private static function importBanner(?array $data): ?array {
    if (($data['region'] ?? NULL) !== self::BANNER_REGION
      || ($data['menu'] ?? NULL) !== self::BANNER_MENU
      || !is_array($data['items'] ?? NULL) || !array_is_list($data['items'])) {
      return NULL;
    }

    $items = [];
    foreach ($data['items'] as $item) {
      if (!is_array($item)
        || !is_string($item['title'] ?? NULL)
        || MainNavigation::safeUrl($item['url'] ?? NULL) === ''
        || !is_bool($item['in_active_trail'] ?? NULL)
        || ($item['children'] ?? NULL) !== []) {
        return NULL;
      }
      $items[] = [
        'title' => $item['title'],
        'url' => Url::fromUri($item['url']),
        'in_active_trail' => $item['in_active_trail'],
        'below' => [],
      ];
    }

    return [
      '#theme' => 'menu__banner_links',
      '#menu_name' => self::BANNER_MENU,
      '#items' => $items,
      '#cache' => ['max-age' => MainNavigation::TTL],
    ];
  }

  public static function banner(): array {
    $build = [];
    if (!\Drupal::config('system.menu.banner-links')->isNew()) {
      $menu_links = \Drupal::menuTree();
      $parameters = (new \Drupal\Core\Menu\MenuTreeParameters())->onlyEnabledLinks()->setMaxDepth(1);
      $tree = $menu_links->load(self::BANNER_MENU, $parameters);
      $tree = $menu_links->transform($tree, [
        ['callable' => 'menu.default_tree_manipulators:checkAccess'],
        ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
      ]);
      $build = $menu_links->build($tree);
    }
    $build['#cache']['tags'][] = 'config:system.menu.banner-links';
    return $build;
  }

}
