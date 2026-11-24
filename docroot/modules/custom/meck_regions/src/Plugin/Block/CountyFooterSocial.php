<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides the county footer social links block.
 *
 * @Block(
 *   id = "remote_county_footer_social",
 *   admin_label = @Translation("County: Footer social links"),
 * )
 */
class CountyFooterSocial extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'footer_social';
  }

}
