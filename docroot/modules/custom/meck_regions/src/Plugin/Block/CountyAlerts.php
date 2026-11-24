<?php

namespace Drupal\meck_regions\Plugin\Block;

/**
 * Provides a 'CountyHeaderAlerts' block.
 *
 * @Block(
 *  id = "remote_county_alerts",
 *  admin_label = @Translation("County: Alerts"),
 * )
 */
class CountyAlerts extends RemoteRegionBaseBlock {

  public function getRegionId(): string {
    return 'alerts';
  }

}
