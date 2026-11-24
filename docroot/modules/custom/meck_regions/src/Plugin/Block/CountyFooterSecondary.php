<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyFooterSecondary' block.
 *
 * @Block(
 *  id = "remote_county_footer_secondary",
 *  admin_label = @Translation("County: Footer secondary"),
 * )
 */
class CountyFooterSecondary extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'footer_secondary';
  }

}
