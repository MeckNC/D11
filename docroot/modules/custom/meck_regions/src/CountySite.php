<?php

namespace Drupal\meck_regions;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;

/**
 * Identifies the source site for county regions.
 */
final class CountySite {

  public static function isCounty(): bool {
    return \Drupal::service('meck_regions.county_source')->role() === 'county';
  }

  public static function access(): AccessResultInterface {
    return AccessResult::allowedIf(self::isCounty())
      ->addCacheTags(CountySource::ROLE_TAGS);
  }

}
