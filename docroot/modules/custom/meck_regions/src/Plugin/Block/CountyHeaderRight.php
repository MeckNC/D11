<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyHeaderRight' block.
 *
 * @Block(
 *  id = "remote_county_header_right",
 *  admin_label = @Translation("County: Header right"),
 * )
 */
class CountyHeaderRight extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'header_right';
  }

}
