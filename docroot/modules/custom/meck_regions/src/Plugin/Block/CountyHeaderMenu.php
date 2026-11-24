<?php

namespace Drupal\meck_regions\Plugin\Block;

use Drupal\Core\Cache\Cache;
use Drupal\meck_regions\MainNavigation;

/**
 * Provides a 'CountyHeaderMenu' block.
 *
 * @Block(
 *  id = "remote_county_header_main_nav",
 *  admin_label = @Translation("County: Header main nav"),
 * )
 */
class CountyHeaderMenu extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return MainNavigation::REGION;
  }

  public function getMarkup(): string {
    return '';
  }

  public function build(): array {
    $source = \Drupal::service('meck_regions.county_source');
    if ($source->role() !== 'department') {
      return [];
    }
    // Preserve the live theme's always-assign build() path. Inherit renders
    // structured county items; local (or a failed inherit payload) uses this
    // site's Main navigation.
    if ($source->elementMode('menu') === 'inherit') {
      $payload = $this->getPayload();
      if (is_array($payload['items'] ?? NULL)
        && ($payload['region'] ?? NULL) === MainNavigation::REGION
        && ($payload['menu'] ?? NULL) === 'main') {
        return [
          '#theme' => 'menu__main',
          '#menu_name' => 'main',
          '#items' => MainNavigation::import($payload['items']),
          '#cache' => [
            'max-age' => MainNavigation::TTL,
            'tags' => $this->getCacheTags(),
            'contexts' => ['url.site', 'theme', 'languages:language_interface'],
          ],
        ];
      }
    }
    $build = MainNavigation::local();
    $build['#cache']['tags'] = array_values(array_unique(array_merge(
      $build['#cache']['tags'] ?? [],
      $this->getCacheTags(),
    )));
    $build['#cache']['contexts'] = array_values(array_unique(array_merge(
      $build['#cache']['contexts'] ?? [],
      ['url.site', 'theme', 'languages:language_interface'],
    )));
    return $build;
  }

  public function getCacheTags(): array {
    return Cache::mergeTags(parent::getCacheTags(), [MainNavigation::MENU_TAG]);
  }

}
