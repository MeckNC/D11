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
 *
 * One source for every site: Meck Colors, Typography, Tabs and (1.0.10)
 * meck_layouts section spacing, all from the parent site.
 */
final class SettingsFeedController {

  public function get(string $component): CacheableJsonResponse {
    // Section spacing belongs to meck_layouts; the others to meck_<name>.
    $module = $component === 'spacing' ? 'meck_layouts' : 'meck_' . $component;
    if (!CountySite::isCounty() || !\Drupal::moduleHandler()->moduleExists($module)) {
      throw new NotFoundHttpException();
    }

    if ($component === 'spacing') {
      $data = \Drupal::service('meck_layouts.spacing')->values();
      if (!$data) {
        throw new NotFoundHttpException();
      }
      $tags = ['config:meck_layouts.settings'];
    }
    elseif ($component === 'tabs') {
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
