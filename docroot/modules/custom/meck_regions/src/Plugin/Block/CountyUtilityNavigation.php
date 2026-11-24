<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyUtilityNavigation' block.
 *
 * @Block(
 *  id = "remote_county_header_utility_nav",
 *  admin_label = @Translation("County: Utility navigation"),
 * )
 */
class CountyUtilityNavigation extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'header_utility_nav';
  }

}
