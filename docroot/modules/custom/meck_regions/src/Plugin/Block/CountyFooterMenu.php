<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyFooterMenu' block.
 *
 * @Block(
 *  id = "remote_county_footer_menu",
 *  admin_label = @Translation("County: Footer menu"),
 * )
 */
class CountyFooterMenu extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'footer_menu';
  }

}
