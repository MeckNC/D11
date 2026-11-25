<?php

declare(strict_types=1);

namespace Drupal\Tests\menu_item_extras\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\system\Entity\Menu;
use Drupal\Tests\user\Traits\UserCreationTrait;

/**
 * Tests that menu link content varies by the required cache contexts.
 *
 * @group menu_item_extras
 */
class MenuLinkTreeHandlerCacheContextTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'menu_item_extras',
    'menu_item_extras_user_content_test',
    'link',
    'menu_link_content',
    'system',
    'user',
  ];

  /**
   * The menu link to render.
   */
  protected MenuLinkContent $link;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installSchema('user', ['users_data']);
    $this->installEntitySchema('menu_link_content');
    $this->installEntitySchema('user');

    Menu::create([
      'id' => 'menu_test',
      'label' => 'Test menu',
    ])->save();

    $this->link = MenuLinkContent::create([
      'title' => 'Test link',
      'link' => [['uri' => 'internal:/']],
      'menu_name' => 'menu_test',
      'bundle' => 'menu_test',
    ]);
    $this->link->save();
  }

  /**
   * Returns the rendered required cache context keys for the current request.
   */
  protected function contextKeys(): string {
    $content = $this->container->get('menu_item_extras.menu_link_tree_handler')->getMenuLinkItemContent($this->link);

    return $content['required_contexts']['#markup'];
  }

  /**
   * Tests that content is not shared between users with different permissions.
   */
  public function testVariesByUserPermissions(): void {
    $this->setCurrentUser($this->createUser(['administer menu']));
    $first = $this->contextKeys();

    $this->setCurrentUser($this->createUser());
    $this->assertNotSame($first, $this->contextKeys());
  }

  /**
   * Tests that content is not shared between themes.
   */
  public function testVariesByTheme(): void {
    $this->container->get('theme_installer')->install(['olivero', 'claro']);

    $theme_initialization = $this->container->get('theme.initialization');
    $this->container->get('theme.manager')->setActiveTheme($theme_initialization->initTheme('olivero'));
    $first = $this->contextKeys();

    $this->container->get('theme.manager')->setActiveTheme($theme_initialization->initTheme('claro'));
    $this->assertNotSame($first, $this->contextKeys());
  }

}
