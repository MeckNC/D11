<?php

declare(strict_types=1);

namespace Drupal\Tests\menu_item_extras\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\system\Entity\Menu;

/**
 * Tests building menu link content that is not serializable.
 *
 * @group menu_item_extras
 */
class MenuLinkTreeHandlerCacheTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'menu_item_extras',
    'menu_item_extras_unserializable_test',
    'link',
    'menu_link_content',
    'system',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('menu_link_content');
    $this->installEntitySchema('user');

    Menu::create([
      'id' => 'menu_test',
      'label' => 'Test menu',
    ])->save();
  }

  /**
   * Tests that a menu link whose view is not serializable can still be built.
   */
  public function testBuildingUnserializableLinkContent(): void {
    $link = MenuLinkContent::create([
      'title' => 'Test link',
      'link' => [['uri' => 'internal:/']],
      'menu_name' => 'menu_test',
      'bundle' => 'menu_test',
    ]);
    $link->save();

    $content = $this->container->get('menu_item_extras.menu_link_tree_handler')
      ->getMenuLinkItemContent($link);

    $this->assertArrayHasKey('unserializable', $content);
  }

}
