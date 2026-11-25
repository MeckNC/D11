<?php

declare(strict_types=1);

namespace Drupal\Tests\depcalc\Kernel;

use Drupal\Core\Cache\Cache;
use Drupal\depcalc\Cache\DepcalcCacheBackend;
use Drupal\depcalc\DependencyCalculatorEvents;
use Drupal\depcalc\DependentEntityWrapper;
use Drupal\depcalc\Event\InvalidateDependenciesEvent;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests tag invalidation in the depcalc cache backend.
 *
 * @group depcalc
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
final class DepcalcCacheBackendTest extends KernelTestBase {

  use ContentTypeCreationTrait;
  use NodeCreationTrait;
  use UserCreationTrait;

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
    $this->createContentType(['type' => 'page']);
  }

  /**
   * Tests that invalidating a widely used tag is done in bounded chunks.
   *
   * @see https://www.drupal.org/project/depcalc/issues/3362315
   */
  public function testInvalidateTagsInChunks(): void {
    $user = $this->createUser();
    // Kernel tests default to the memory cache backend, but tag invalidation
    // is only done by depcalc itself for the database backend.
    $cache_bin = new DepcalcCacheBackend(
      $this->container->get('cache.backend.database')->get('depcalc'),
      $this->container->get('event_dispatcher'),
    );

    // Cache more dependents of the user than fit in a single chunk.
    $count = DepcalcCacheBackend::INVALIDATE_CHUNK_SIZE * 2 + 1;
    $uuids = [];
    for ($i = 0; $i < $count; $i++) {
      $node = $this->createNode(['type' => 'page', 'uid' => $user->id()]);
      $wrapper = new DependentEntityWrapper($node);
      $cache_bin->set($wrapper->getUuid(), $wrapper, Cache::PERMANENT, [$user->uuid()]);
      $uuids[] = $wrapper->getUuid();
    }

    $event_sizes = [];
    $invalidated = [];
    $this->container->get('event_dispatcher')->addListener(
      DependencyCalculatorEvents::INVALIDATE_DEPENDENCIES,
      function (InvalidateDependenciesEvent $event) use (&$event_sizes, &$invalidated): void {
        $wrappers = $event->getWrappers();
        $event_sizes[] = count($wrappers);
        foreach ($wrappers as $wrapper) {
          $invalidated[] = $wrapper->getUuid();
        }
      }
    );

    $cache_bin->invalidateTags([$user->uuid()]);

    // Every dependent is invalidated and reported exactly once.
    sort($uuids);
    sort($invalidated);
    $this->assertSame($uuids, $invalidated);
    foreach ($uuids as $uuid) {
      $this->assertFalse($cache_bin->get($uuid));
      $this->assertNotFalse($cache_bin->get($uuid, TRUE));
    }

    // No single pass loads more wrappers than the chunk size.
    $this->assertCount(3, $event_sizes);
    $this->assertLessThanOrEqual(DepcalcCacheBackend::INVALIDATE_CHUNK_SIZE, max($event_sizes));
  }

}
