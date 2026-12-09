<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Unit;

use Drupal\meck_listing_filter\LiveHosts;
use Drupal\Tests\UnitTestCase;

/**
 * Stage addresses and their live sites (1.6.0).
 *
 * @group meck_listing_filter
 */
final class LiveHostsTest extends UnitTestCase {

  /**
   * Stage sites map to <site>.mecknc.gov, with the listed exceptions.
   */
  public function testLive(): void {
    $this->assertSame('parkandrec.mecknc.gov', LiveHosts::live('parkandrec-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('hl.mecknc.gov', LiveHosts::live('HLC-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('www.mecknc.gov', LiveHosts::live('county-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('tax.mecknc.gov', LiveHosts::live('tao-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertNull(LiveHosts::live('hub-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertSame('parkandrec.mecknc.gov', LiveHosts::live('parkandrec.mecknc.gov'));
  }

}
