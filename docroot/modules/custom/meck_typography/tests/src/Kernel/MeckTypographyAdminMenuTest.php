<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Controller\MeckncRedirectController;

/**
 * The admin page sits under Admin > Appearance, on install and on update.
 *
 * @group meck_typography
 */
class MeckTypographyAdminMenuTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    $this->container->get('router.builder')->rebuild();
    $this->container->get('plugin.manager.menu.link')->rebuild();
  }

  /**
   * Fresh install: the link is under Appearance; the old MeckNC link is gone.
   */
  public function testInstall(): void {
    $links = $this->container->get('plugin.manager.menu.link');
    $this->assertSame('system.themes_page', $links->getDefinition('meck_typography.overview')['parent']);
    $this->assertFalse($links->hasDefinition('meck_typography.admin_mecknc'));
    // The paths do not change.
    $this->assertSame('/admin/config/mecknc', $this->container->get('router.route_provider')->getRouteByName('meck_typography.admin_mecknc')->getPath());
    // The old MeckNC page redirects to Appearance (an empty admin block page
    // would be a 403).
    $controller = $this->container->get('router.route_provider')->getRouteByName('meck_typography.admin_mecknc')->getDefault('_controller');
    $this->assertStringContainsString('MeckncRedirectController::appearance', $controller);
    $response = (new MeckncRedirectController())->appearance();
    $this->assertSame(302, $response->getStatusCode());
    $this->assertStringEndsWith('/admin/appearance', $response->getTargetUrl());
    $this->assertStringStartsWith('/admin/config/mecknc/', $this->container->get('router.route_provider')->getRouteByName('meck_typography.overview')->getPath());
  }

  /**
   * Update: an old tree row, a saved override and a custom link are fixed.
   */
  public function testUpdate(): void {
    $links = $this->container->get('plugin.manager.menu.link');
    // The 1.0.x state: a menu UI override hung the link under MeckNC, and
    // the MeckNC row is still in the menu tree.
    $this->container->get('menu_link.static.overrides')->saveOverride('meck_typography.overview', [
      'parent' => 'meck_typography.admin_mecknc',
      'menu_name' => 'admin',
      'weight' => 3,
      'expanded' => FALSE,
      'enabled' => TRUE,
    ]);
    $links->rebuild();
    $links->addDefinition('meck_typography.admin_mecknc', [
      'id' => 'meck_typography.admin_mecknc',
      'route_name' => 'system.admin_config',
      'parent' => 'system.admin_config',
      'menu_name' => 'admin',
      'title' => 'MeckNC',
      'provider' => 'meck_typography',
      'class' => 'Drupal\\Core\\Menu\\MenuLinkDefault',
      'form_class' => 'Drupal\\Core\\Menu\\Form\\MenuLinkDefaultForm',
      'options' => [],
      'metadata' => [],
      'route_parameters' => [],
      'url' => '',
      'weight' => 0,
      'expanded' => FALSE,
      'enabled' => TRUE,
      'discovered' => TRUE,
      'description' => '',
    ]);
    $links->updateDefinition('meck_typography.overview', ['parent' => 'meck_typography.admin_mecknc'], FALSE);
    $this->assertSame('meck_typography.admin_mecknc', $links->getDefinition('meck_typography.overview')['parent']);
    $this->assertNotEmpty($this->container->get('menu_link.static.overrides')->loadOverride('meck_typography.overview'));
    $this->container->get('module_handler')->loadInclude('meck_typography', 'install');
    $message = (string) meck_typography_update_10003();
    $this->assertStringContainsString('system.themes_page', $message);
    $this->assertSame('system.themes_page', $links->getDefinition('meck_typography.overview')['parent']);
    $this->assertFalse($links->hasDefinition('meck_typography.admin_mecknc'));
    $this->assertEmpty($this->container->get('menu_link.static.overrides')->loadOverride('meck_typography.overview'));
    // Running it again changes nothing.
    meck_typography_update_10003();
    $this->assertSame('system.themes_page', $links->getDefinition('meck_typography.overview')['parent']);
  }

}
