<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_regions\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\system\Entity\Menu;

/**
 * The department menu is placed in the meck_uswds header once.
 *
 * @group meck_regions
 */
final class DeptNavBlockKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'text', 'filter', 'taxonomy', 'block', 'meck_colors', 'meck_regions', 'components', 'config_split', 'meck_component_base', 'meck_typography', 'meck_buttons', 'meck_fontawesome'];

  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['meck_regions']);
    Menu::create(['id' => 'site-navigation', 'label' => 'Site navigation'])->save();
    \Drupal::moduleHandler()->loadInclude('meck_regions', 'install');
  }

  public function testPlacedOnceWithTheTheme(): void {
    // No theme: nothing placed.
    $this->assertFalse(meck_regions_place_dept_nav_block());
    $this->container->get('theme_installer')->install(['meck_uswds']);
    // Installing the theme places it (hook_themes_installed).
    $block = Block::load('meck_uswds_site_navigation');
    $this->assertNotNull($block);
    $this->assertSame('header_dept_nav', $block->getRegion());
    $this->assertSame('system_menu_block:site-navigation', $block->getPluginId());
    $this->assertTrue((bool) $block->get('settings')['expand_all_items']);
    // Running the update again changes nothing.
    $this->assertStringContainsString('already', meck_regions_update_10007());
    $this->assertCount(1, \Drupal::entityTypeManager()->getStorage('block')->loadByProperties(['plugin' => 'system_menu_block:site-navigation']));
  }

}
