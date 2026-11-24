<?php

namespace Drupal\meck_regions\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_regions\CountySource;
use Drupal\meck_regions\CountySite;
use Drupal\meck_tabs\TabsData;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publishes the public settings used by department sites.
 */
final class SettingsFeedController {

  public function get(string $component): CacheableJsonResponse {
    $module = 'meck_' . $component;
    if (!CountySite::isCounty() || !\Drupal::moduleHandler()->moduleExists($module)) {
      throw new NotFoundHttpException();
    }

    if ($component === 'tabs') {
      $data = TabsData::localDefaults();
      $tags = ['config:meck_tabs.settings'];
    }
    else {
      $exchange = \Drupal::service($module . '.exchange');
      $data = $exchange->export();
      $tags = $component === 'colors'
        ? \Drupal\meck_colors\Palette::TAGS
        : \Drupal\meck_typography\Typography::TAGS;
    }

    $response = new CacheableJsonResponse($data);
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheTags($tags)
      ->addCacheTags(CountySource::ROLE_TAGS)
      ->setCacheMaxAge(600));
    return $response;
  }

}
