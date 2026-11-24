<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyHeaderLogo' block.
 *
 * @Block(
 *  id = "remote_county_header_logo",
 *  admin_label = @Translation("County: Header logo"),
 * )
 */
class CountyHeaderLogo extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'header_logo';
  }

}
