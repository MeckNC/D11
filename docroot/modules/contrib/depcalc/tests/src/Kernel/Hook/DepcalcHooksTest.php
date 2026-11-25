<?php

declare(strict_types=1);

namespace Drupal\Tests\depcalc\Kernel\Hook;

use Drupal\Core\Cache\Cache;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the depcalc hook implementations.
 *
 * @group depcalc
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
final class DepcalcHooksTest extends KernelTestBase {

  use ContentTypeCreationTrait;
  use NodeCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'depcalc',
    'field',
    'filter',
    'node',
    'system',
    'text',
    'user',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['field', 'filter', 'node']);
    $this->installSchema('node', 'node_access');
    $this->installEntitySchema('node');
    $this->installEntitySchema('user');
    $this->createContentType(['type' => 'page', 'name' => 'Page']);
  }

  /**
   * Tests that saving an entity invalidates its depcalc cache entry.
   */
  public function testEntityPresaveInvalidatesCache(): void {
    $node = $this->createNode(['type' => 'page', 'title' => 'Page']);
    $cache = $this->container->get('cache.depcalc');
    $cache->set($node->uuid(), 'cached', Cache::PERMANENT);

    $node->setTitle('Updated page')->save();

    $this->assertFalse($cache->get($node->uuid()));
    // Presave invalidates rather than deletes the entry.
    $this->assertNotFalse($cache->get($node->uuid(), TRUE));
  }

  /**
   * Tests that deleting an entity removes its depcalc cache entry.
   */
  public function testEntityDeleteRemovesCache(): void {
    $node = $this->createNode(['type' => 'page', 'title' => 'Page']);
    $uuid = $node->uuid();
    $cache = $this->container->get('cache.depcalc');
    $cache->set($uuid, 'cached', Cache::PERMANENT);

    $node->delete();

    $this->assertFalse($cache->get($uuid, TRUE));
  }

  /**
   * Tests the runtime requirements on both hook mechanisms.
   */
  public function testRuntimeRequirements(): void {
    $module_handler = $this->container->get('module_handler');

    // Drupal 11.1 and earlier only invoke the procedural hook_requirements().
    $module_handler->loadInclude('depcalc', 'install');
    $this->assertArrayHasKey('depcalc_cache_config', depcalc_requirements('runtime'));
    $this->assertSame([], depcalc_requirements('install'));

    if (version_compare(\Drupal::VERSION, '11.2', '>=')) {
      $this->assertTrue($module_handler->hasImplementations('runtime_requirements', 'depcalc'));
      $requirements = $module_handler->invoke('depcalc', 'runtime_requirements');
      $this->assertArrayHasKey('depcalc_cache_config', $requirements);
    }
  }

}
