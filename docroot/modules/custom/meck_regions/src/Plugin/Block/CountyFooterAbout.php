<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyFooterAbout' block.
 *
 * @Block(
 *  id = "remote_county_footer_about",
 *  admin_label = @Translation("County: Footer about"),
 * )
 */
class CountyFooterAbout extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'footer_about';
  }

}
