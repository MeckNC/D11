<?php

namespace Drupal\meck_regions\Controller;

use Drupal\Core\Cache\CacheableJsonResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_regions\CountySource;
use Drupal\meck_regions\CountySite;
use Drupal\meck_regions\SiteDepartment;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publishes the public settings used by department sites.
 *
 * One source for every site: Meck Colors (with gradients, 1.0.11), Meck
 * Typography and meck_layouts section spacing (1.0.10), all from the parent
 * site. Meck Buttons, Font Awesome icons and Meck Tabs' allowed components
 * have their own feeds from the same parent. (1.0.11: the old 'tabs' entry
 * is gone; it called a method that does not exist.)
 */
final class SettingsFeedController {

  public function get(string $component): CacheableJsonResponse {
    // 1.0.13: the Department list, so department sites use the parent's
    // terms instead of keeping their own copy.
    if ($component === 'departments') {
      if (!CountySite::isCounty()) {
        throw new NotFoundHttpException();
      }
      $response = new CacheableJsonResponse(['departments' => \Drupal::service('meck_regions.site_department')->export()]);
      $response->addCacheableDependency((new CacheableMetadata())
        ->setCacheTags([SiteDepartment::LIST_TAG])
        ->addCacheTags(CountySource::ROLE_TAGS)
        ->setCacheMaxAge(600));
      return $response;
    }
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
    else {
      $exchange = \Drupal::service($module . '.exchange');
      $data = $exchange->export();
      $tags = $component === 'colors'
        ? \Drupal\meck_colors\Palette::TAGS
        : \Drupal\meck_typography\Typography::TAGS;
      if ($component === 'colors') {
        // 1.0.11: gradients ride with the colors (Gradient Hero).
        $data['gradients'] = \Drupal::service('meck_regions.design_sync')->exportGradients();
        $tags[] = 'config:meck_gradient_list';
      }
    }

    $response = new CacheableJsonResponse($data);
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheTags($tags)
      ->addCacheTags(CountySource::ROLE_TAGS)
      ->setCacheMaxAge(600));
    return $response;
  }

}
