<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The update that turns VWO off.
 *
 * @group meck_component_base
 */
class VwoOffTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base'];

  /**
   * It goes when it is on, and running the update again is harmless.
   */
  public function testVwoOff(): void {
    $this->installConfig(['system']);
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);
    $this->container->get('module_installer')->install(['vwo']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('vwo'));
    require_once \Drupal::root() . '/' . \Drupal::service('extension.list.module')->getPath('meck_component_base') . '/meck_component_base.post_update.php';
    $this->assertSame('VWO is off.', meck_component_base_post_update_vwo_off());
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('vwo'));
    $this->assertSame('VWO was not on this site.', meck_component_base_post_update_vwo_off());
  }

}
