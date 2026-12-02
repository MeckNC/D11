<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_aq_data_widgets\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Symfony\Component\HttpFoundation\Request;

/**
 * The AQ widgets are offered only on the Air Quality site.
 *
 * @group meck_aq_data_widgets
 */
class AqWidgetsSiteTest extends KernelTestBase {

  /**
   * Whether a chooser on this host offers the AQ widgets.
   */
  protected function offered(string $host): bool {
    $request = Request::create("https://$host/");
    \Drupal::requestStack()->push($request);
    $definitions = [
      'meck_aq_current' => ['provider' => 'meck_aq_data_widgets'],
      'other' => ['provider' => 'system'],
    ];
    meck_aq_data_widgets_hide_blocks($definitions);
    \Drupal::requestStack()->pop();
    $this->assertArrayHasKey('other', $definitions);
    return isset($definitions['meck_aq_current']);
  }

  /**
   * Hosts of the AQ site and of others.
   */
  public function testSites(): void {
    require_once __DIR__ . '/../../../meck_aq_data_widgets.module';
    $this->assertTrue($this->offered('airquality.mecknc.gov'));
    $this->assertTrue($this->offered('aq.mecknc.gov'));
    $this->assertTrue($this->offered('airquality-mecklenburgmeostage.prod.acquia-sites.com'));
    $this->assertFalse($this->offered('www.mecknc.gov'));
    $this->assertFalse($this->offered('parks-mecklenburgmeostage.prod.acquia-sites.com'));
  }

}
