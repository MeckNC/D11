<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyFooterRight' block.
 *
 * @Block(
 *  id = "remote_county_footer_right",
 *  admin_label = @Translation("County: Footer right"),
 * )
 */
class CountyFooterRight extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'footer_right';
  }

}
