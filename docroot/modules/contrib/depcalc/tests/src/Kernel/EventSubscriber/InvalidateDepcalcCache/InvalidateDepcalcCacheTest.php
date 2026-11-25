<?php

namespace Drupal\Tests\depcalc\Kernel\EventSubscriber\InvalidateDepcalcCache;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\depcalc\DependentEntityWrapper;
use Drupal\depcalc\Event\InvalidateDepcalcCacheEvent;
use Drupal\depcalc\EventSubscriber\InvalidateDepcalcCache\InvalidateDepcalcCache;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\node\Traits\ContentTypeCreationTrait;
use Drupal\Tests\node\Traits\NodeCreationTrait;

/**
 * Tests for InvalidateDepcalcCache.
 *
 * @group depcalc
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
class InvalidateDepcalcCacheTest extends KernelTestBase {

  use NodeCreationTrait;
  use ContentTypeCreationTrait;

  /**
   * The entity.
   *
   * @var \Drupal\Core\Entity\EntityInterface
   */
  protected EntityInterface $entity;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'field',
    'filter',
    'depcalc',
    'node',
    'text',
    'user',
    'system',
  ];

  /**
   * {@inheritdoc}
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig('node');
    $this->installConfig('field');
    $this->installConfig('filter');
    $this->installSchema('node', 'node_access');

    $this->installEntitySchema('node');
    $this->installEntitySchema('user');

    $this->createContentType(
          [
            'type' => 'page',
            'name' => 'Page',
          ]
      )->save();

    $this->entity = $this->createNode(
          [
            'title' => 'Landing Page 1',
            'type' => 'page',
          ]
      );
    $this->entity->save();
  }

  /**
   * Tests depcalc cache invalidations.
   */
  public function testInvalidateDepcalcCache() {
    $dependency = new DependentEntityWrapper($this->entity);
    $cache_bin = $this->container->get('cache.depcalc');
    $cache_bin->set($dependency->getUuid(), $dependency, Cache::PERMANENT, array_keys($dependency->getDependencies()));
    $cache = $cache_bin->get($this->entity->uuid());
    $this->assertNotFalse($cache);

    $event = new InvalidateDepcalcCacheEvent($this->entity);
    /**
* @var \Drupal\Core\Cache\CacheTagsInvalidatorInterface $cache_tag_invalidator
*/
    $cache_tag_invalidator = $this->container->get('cache_tags.invalidator');
    $sut = new InvalidateDepcalcCache($cache_tag_invalidator, $cache_bin);

    $sut->onInvalidateDepcalcCache($event);
    $cache = $cache_bin->get($this->entity->uuid());
    $this->assertFalse($cache);
  }

  /**
   * Tests that subclasses can still use the misspelled $depcalcCahe property.
   */
  public function testDeprecatedDepcalcCaheProperty(): void {
    $cache_bin = $this->container->get('cache.depcalc');
    $subclass = new class($this->container->get('cache_tags.invalidator'), $cache_bin) extends InvalidateDepcalcCache {

      /**
       * Reads the deprecated property.
       */
      public function getDeprecatedCache(): CacheBackendInterface {
        return $this->depcalcCahe;
      }

      /**
       * Writes the deprecated property.
       */
      public function setDeprecatedCache(CacheBackendInterface $cache): void {
        $this->depcalcCahe = $cache;
      }

      /**
       * Reads the correctly spelled property.
       */
      public function getCache(): CacheBackendInterface {
        return $this->depcalcCache;
      }

    };

    $deprecations = [];
    set_error_handler(static function (int $errno, string $message) use (&$deprecations): bool {
      $deprecations[] = $message;
      return TRUE;
    }, E_USER_DEPRECATED);
    try {
      $this->assertSame($cache_bin, $subclass->getDeprecatedCache());
      $replacement = $this->createStub(CacheBackendInterface::class);
      $subclass->setDeprecatedCache($replacement);
      $this->assertSame($replacement, $subclass->getCache());
      $this->assertSame($replacement, $subclass->getDeprecatedCache());
    }
    finally {
      restore_error_handler();
    }

    $expected = 'The property $depcalcCahe is deprecated in depcalc:8.x-1.24 and is removed from depcalc:2.0.0. Use $depcalcCache instead. See https://www.drupal.org/node/3597137';
    $this->assertSame([$expected, $expected, $expected], $deprecations);
  }

}
