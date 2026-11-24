<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_tabs\Unit;

use Drupal\meck_tabs\AllowedComponents;
use Drupal\meck_tabs\Config\ShieldDevExclusion;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The allowed-components feed format and the Shield Dev exclusion (1.3.0).
 *
 * @group meck_tabs
 */
// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration
#[Group('meck_tabs')]
class AllowedComponentsTest extends UnitTestCase {

  /**
   * Only the expected format is read; anything odd is rejected whole.
   */
  public function testValidateFeed(): void {
    $good = ['format' => 'meck_tabs.allowed/1', 'updated' => 5, 'disallowed' => ['views:who_s_new', 'block_content:card', 'block:system_menu_block', 'block_content:card']];
    $this->assertSame(['disallowed' => ['block:system_menu_block', 'block_content:card', 'views:who_s_new'], 'updated' => 5], AllowedComponents::validateFeed($good));
    $this->assertSame(['disallowed' => [], 'updated' => 0], AllowedComponents::validateFeed(['format' => 'meck_tabs.allowed/1', 'disallowed' => [], 'updated' => -1]));
    foreach ([
      NULL,
      'x',
      ['format' => 'meck_fontawesome.allowed/1', 'disallowed' => []],
      ['format' => 'meck_tabs.allowed/1'],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => 'views:x'],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => ['a' => 'views:x']],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => ['views:x', 5]],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => ['node:1']],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => ['block_content:<script>']],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => ['views:Upper']],
      ['format' => 'meck_tabs.allowed/1', 'disallowed' => array_fill(0, AllowedComponents::MAX_KEYS + 1, 'views:x')],
    ] as $i => $bad) {
      $this->assertNull(AllowedComponents::validateFeed($bad), (string) $i);
    }
    $this->assertSame(['block:a', 'views:b'], AllowedComponents::clean(['views:b', 'block:a', 'bad key', 7, 'views:b']));
  }

  /**
   * On Acquia Dev both feeds are excluded from Shield; elsewhere nothing.
   */
  public function testShieldDevPaths(): void {
    $fa = '/meck-fontawesome/allowed.json';
    $tabs = ShieldDevExclusion::PATH;
    $this->assertSame($fa . "\n" . $tabs, ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => '']));
    $this->assertSame("/a\r\n" . $fa . "\r\n" . $tabs, ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/a\r\n"]));
    $this->assertSame("/a\n" . $fa . "\n" . $tabs, ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/a\n" . $fa]));
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/a\n" . $fa . "\n" . $tabs]));
    // "Include" mode: only listed paths are shielded; nothing to add.
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 1, 'paths' => '/admin']));
    $storage = $this->createMock('Drupal\Core\Config\StorageInterface');
    $storage->method('read')->willReturn(['method' => 0, 'paths' => '/a']);
    foreach (['dev' => TRUE, '01dev' => TRUE, 'test' => FALSE, '01live' => FALSE, 'prod' => FALSE, '' => FALSE, 'ide' => FALSE] as $env => $dev) {
      $o = new ShieldDevExclusion($storage, $env);
      $this->assertSame($dev, $o->isDev(), $env);
      $this->assertSame($dev ? ['shield.settings' => ['paths' => "/a\n" . $fa . "\n" . $tabs]] : [], $o->loadOverrides(['shield.settings']), $env);
      $this->assertSame([], $o->loadOverrides(['system.site']), $env);
    }
  }

}
