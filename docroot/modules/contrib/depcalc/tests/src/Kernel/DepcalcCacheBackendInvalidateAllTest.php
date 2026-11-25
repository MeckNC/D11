<?php

declare(strict_types=1);

namespace Drupal\Tests\depcalc\Kernel;

use Drupal\depcalc\Cache\DepcalcCacheBackend;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests bin-wide clearing in the depcalc cache backend.
 *
 * @group depcalc
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
final class DepcalcCacheBackendInvalidateAllTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'depcalc',
    'system',
  ];

  /**
   * Tests invalidateAll() and deleteAll() against a database cache bin.
   *
   * CacheBackendInterface::invalidateAll() is deprecated in Drupal 11.2 and
   * removed in Drupal 12, so the wrapped backend must not be asked for it.
   */
  public function testInvalidateAll(): void {
    // Kernel tests use the memory backend for every bin, so build the
    // database-backed depcalc cache by hand.
    $backend = new DepcalcCacheBackend(
      $this->container->get('cache.backend.database')->get('depcalc'),
      $this->container->get('event_dispatcher'),
    );
    $backend->set('test_cid', 'value');

    // deleteAll() runs on every cache rebuild and must keep the depcalc cache.
    $backend->deleteAll();
    $this->assertNotFalse($backend->get('test_cid'));

    $backend->invalidateAll();
    $this->assertFalse($backend->get('test_cid'));
  }

}
