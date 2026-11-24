<?php

namespace Drupal\meck_regions\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Session\AnonymousUserSession;
use Drupal\meck_regions\CountySite;
use Drupal\meck_regions\CountySource;
use Drupal\meck_regions\EventCategoryColors;
use Drupal\meck_regions\FooterRegions;
use Drupal\meck_regions\MainNavigation;
use Drupal\meck_regions\SharedMenus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publishes county regions as public JSON for department chrome.
 */
class RegionController extends ControllerBase {

  public function getRegion(string $region, Request $request): CacheableJsonResponse {
    if (!CountySite::isCounty()) {
      throw new NotFoundHttpException();
    }
    $switcher = \Drupal::service('account_switcher');
    $switcher->switchTo(new AnonymousUserSession());
    try {
      return $this->buildResponse($region, $request);
    }
    finally {
      $switcher->switchBack();
    }
  }

  private function buildResponse(string $region, Request $request): CacheableJsonResponse {
    $domain = $request->getSchemeAndHttpHost();
    if ($region === EventCategoryColors::REGION) {
      $data = ['categories' => EventCategoryColors::export()];
      $cache = CacheableMetadata::createFromRenderArray(EventCategoryColors::cache());
    }
    elseif ($region === MainNavigation::REGION) {
      $metadata = [];
      $blocks = \Drupal::service('block.repository')->getVisibleBlocksPerRegion($metadata);
      $cache = $metadata[$region] ?? new CacheableMetadata();
      $cache->addCacheTags([MainNavigation::MENU_TAG, 'config:block_list']);
      $menu = [];
      foreach ($blocks[$region] ?? [] as $block) {
        if ($block->getPluginId() === 'system_menu_block:main') {
          $cache->addCacheableDependency($block);
          $menu = $block->getPlugin()->build();
          break;
        }
      }
      $cache = $cache->merge(CacheableMetadata::createFromRenderArray($menu));
      $data = [
        'region' => MainNavigation::REGION,
        'menu' => 'main',
        'items' => MainNavigation::export($menu['#items'] ?? [], $domain, $cache),
      ];
    }
    elseif ($region === SharedMenus::BANNER_REGION) {
      $content = SharedMenus::banner();
      $cache = CacheableMetadata::createFromRenderArray($content);
      $cache->addCacheTags(SharedMenus::BANNER_TAGS);
      $data = [
        'region' => SharedMenus::BANNER_REGION,
        'menu' => SharedMenus::BANNER_MENU,
        'items' => MainNavigation::export($content['#items'] ?? [], $domain, $cache),
      ] + $this->renderMarkup($content, $domain);
    }
    else {
      $content = match ($region) {
        'footer_menu', 'footer_social' => FooterRegions::build($region),
        'header_logo', 'header_right', 'header_utility_nav',
        'alerts', 'footer_about', 'footer_right', 'footer_secondary' => $this->buildPlacement($region),
        default => throw new NotFoundHttpException(),
      };
      $data = $this->renderMarkup($content, $domain);
      $cache = CacheableMetadata::createFromRenderArray($content);
    }

    $cache->addCacheTags(CountySource::ROLE_TAGS);
    $cache->setCacheContexts(['url.site', 'theme', 'languages:language_interface']);
    $cache->setCacheMaxAge(\Drupal\Core\Cache\Cache::mergeMaxAges($cache->getCacheMaxAge(), 1800));
    $response = new CacheableJsonResponse($data);
    $response->addCacheableDependency($cache);
    return $response;
  }

  private function renderMarkup(array $content, string $domain): array {
    $render = (string) \Drupal::service('renderer')->renderInIsolation($content);
    // Resolve site-relative links and assets before sending markup off-site.
    $render = preg_replace_callback('~\b(href|src|srcset|action)="/(?!/)~', static fn(array $match) => $match[1] . '="' . $domain . '/', $render);
    return ['markup' => $render, 'method' => 'GET', 'status' => 200];
  }

  private function buildPlacement(string $region): array {
    $metadata = [];
    $blocks = \Drupal::service('block.repository')->getVisibleBlocksPerRegion($metadata);
    $storage = $this->entityTypeManager()->getViewBuilder('block');
    $build = [];
    foreach ($blocks[$region] ?? [] as $id => $block) {
      if (!str_starts_with($block->getPluginId(), 'remote_county_')) {
        $build[$id] = $storage->view($block);
      }
    }
    $cache = $metadata[$region] ?? new CacheableMetadata();
    $cache->addCacheTags(['config:block_list'])->applyTo($build);
    return $build;
  }

}
