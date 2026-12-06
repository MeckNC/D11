<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_footer_blocks\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Saved offices replace the default offices.
 *
 * @group meck_footer_blocks
 */
#[RunTestsInSeparateProcesses]
final class OfficeLocationConfigTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'block', 'meck_footer_blocks'];

  /**
   * One saved office is the only office, in place of the defaults.
   */
  public function testSavedOfficesReplaceDefaults(): void {
    $empty = array_fill_keys(['label', 'address1', 'address2', 'city', 'state', 'zipcode', 'url'], '');
    $saved = [
      ['label' => 'Human Resources', 'address1' => 'Charlotte-Mecklenburg Government Center'] + $empty,
      $empty,
      $empty,
    ];
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_office_location', ['locations' => $saved]);
    $locations = $block->getConfiguration()['locations'];
    $this->assertCount(3, $locations);
    $this->assertSame('Human Resources', $locations[0]['label']);
    $this->assertSame('', $locations[1]['address1']);
    $this->assertSame(['Human Resources'], array_column($block->build()['#locations'], 'label'));
  }

  /**
   * A block saved without offices still gets the default offices.
   */
  public function testDefaultsWithoutSavedOffices(): void {
    $block = $this->container->get('plugin.manager.block')->createInstance('meck_office_location', []);
    $locations = $block->getConfiguration()['locations'];
    $this->assertSame('Charlotte-Mecklenburg Government Center', $locations[0]['label']);
    $this->assertSame('Human Resources', $locations[1]['label']);
    $this->assertSame('700 E. Fourth St., Suite 220', $locations[1]['address2'], '#361: two different offices.');
  }

}
