<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests AssetUpdater::queueSpecificMedia().
 *
 * @coversDefaultClass \Drupal\acquia_dam\AssetUpdater
 *
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetUpdaterQueueSpecificMediaTest extends AcquiaDamKernelTestBase {

  /**
   * The asset updater.
   *
   * @var \Drupal\acquia_dam\AssetUpdater
   */
  protected $assetUpdater;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->assetUpdater = $this->container->get('acquia_dam.asset_updater');
  }

  /**
   * @covers ::queueSpecificMedia
   */
  public function testQueueSpecificMedia(): void {
    $image_type = $this->createImageMediaType();
    $asset_id = '56ff14de-02cd-41b5-9a73-c917eab19abf';
    $finalized_version = '4f656c07-6a08-47b3-9403-16082d2fcda5';

    // A media item already on the finalized version — should stay in sync.
    $in_sync = Media::create([
      'bundle' => $image_type->id(),
      'name' => 'In sync',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => $finalized_version,
      ],
    ]);
    $in_sync->save();

    // A media item on a different (older) version — should be queued.
    $outdated = Media::create([
      'bundle' => $image_type->id(),
      'name' => 'Outdated',
      'acquia_dam_asset_id' => [
        'asset_id' => $asset_id,
        'version_id' => '11111111-1111-1111-1111-111111111111',
      ],
    ]);
    $outdated->save();

    $stats = $this->assetUpdater->queueSpecificMedia([
      (int) $in_sync->id(),
      (int) $outdated->id(),
    ]);

    $this->assertSame(2, $stats['total']);
    $this->assertSame(1, $stats['queued']);
    $this->assertSame(1, $stats['in_sync']);

    // Exactly one item should have been added to the update queue.
    $queue = $this->container->get('queue')->get('acquia_dam_media_item_update');
    $this->assertSame(1, $queue->numberOfItems());
  }

  /**
   * Empty input is a no-op.
   *
   * @covers ::queueSpecificMedia
   */
  public function testQueueSpecificMediaEmpty(): void {
    $stats = $this->assetUpdater->queueSpecificMedia([]);
    $this->assertSame(['total' => 0, 'queued' => 0, 'in_sync' => 0], $stats);
  }

}
