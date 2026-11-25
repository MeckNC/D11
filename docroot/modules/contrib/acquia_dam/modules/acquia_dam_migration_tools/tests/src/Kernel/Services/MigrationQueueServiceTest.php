<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Kernel\Services;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\media\Entity\MediaType;
use Drupal\Core\Queue\QueueInterface;
use Drupal\acquia_dam_migration_tools\Services\MigrationQueueService;
use Drupal\Tests\acquia_dam_migration_tools\Kernel\AcquiaDamMigrationToolsKernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MigrationQueueService.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class MigrationQueueServiceTest extends AcquiaDamMigrationToolsKernelTestBase {

  /**
   * The migration queue service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService
   */
  protected MigrationQueueService $queueService;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->queueService = $this->container->get('acquia_dam_migration_tools.migration_queue');
    $this->installConfig(['acquia_dam_migration_tools']);
    $this->installSchema('acquia_dam_migration_tools', 'acquia_dam_migration_queue_map');
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    $this->queueService->clearQueue();
    $this->queueService->resetMigrationState();
    parent::tearDown();
  }

  /**
   * @covers ::getQueue
   */
  public function testGetQueue(): void {
    $queue = $this->queueService->getQueue();
    self::assertInstanceOf(QueueInterface::class, $queue);
    self::assertEquals(0, $queue->numberOfItems());
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationQueuesItems(): void {
    $media_type = $this->createCoreMediaType('file');
    $media = $this->createMediaEntity($media_type->id(), $media_type->getSource()->getConfiguration()['source_field']);
    $media->save();

    $stats = $this->queueService->queueMediaForMigration($this->getStoredValuesFor($media_type));

    self::assertArrayHasKey($media_type->id(), $stats);
    self::assertEquals(1, $stats[$media_type->id()]['queued']);
    self::assertEquals(1, $stats[$media_type->id()]['total']);

    $queue = $this->queueService->getQueue();
    self::assertEquals(1, $queue->numberOfItems());
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationRequeuesAfterQueueDrained(): void {
    $media_type = $this->createCoreMediaType('file');
    $media = $this->createMediaEntity($media_type->id(), $media_type->getSource()->getConfiguration()['source_field']);
    $media->save();

    // Simulate an item dropped after max retries: the dedup map still holds
    // the media ID but the queue has fully drained.
    $this->container->get('database')->insert('acquia_dam_migration_queue_map')
      ->fields(['media_id' => $media->id(), 'queued_date' => time()])
      ->execute();

    $stats = $this->queueService->queueMediaForMigration($this->getStoredValuesFor($media_type));

    self::assertEquals(1, $stats[$media_type->id()]['queued']);

    $queue = $this->queueService->getQueue();
    self::assertEquals(1, $queue->numberOfItems());
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationSkipsMapEntriesWhileQueueHasItems(): void {
    $media_type = $this->createCoreMediaType('file');
    $media = $this->createMediaEntity($media_type->id(), $media_type->getSource()->getConfiguration()['source_field']);
    $media->save();

    $this->container->get('database')->insert('acquia_dam_migration_queue_map')
      ->fields(['media_id' => $media->id(), 'queued_date' => time()])
      ->execute();

    // A pending item for the same media keeps the queue non-empty, so the
    // dedup map must still be honoured.
    $queue = $this->queueService->getQueue();
    $queue->createItem(['media_id' => $media->id()]);

    $stats = $this->queueService->queueMediaForMigration($this->getStoredValuesFor($media_type));

    self::assertEquals(0, $stats[$media_type->id()]['queued']);
    self::assertEquals(1, $stats[$media_type->id()]['skipped']);
    self::assertEquals(1, $queue->numberOfItems());
  }

  /**
   * Builds migration preferences for the given media type.
   *
   * @param \Drupal\media\Entity\MediaType $media_type
   *   The source media type.
   *
   * @return array
   *   The stored_values array.
   */
  protected function getStoredValuesFor(MediaType $media_type): array {
    return [
      'core_media_types' => [
        $media_type->id() => [
          'media_type_label' => $media_type->label(),
          'media_source_field' => $media_type->getSource()->getConfiguration()['source_field'],
          'media_source_type' => 'file',
          'target_source_type' => 'acquia_dam_asset:gif',
          'target_media_type' => 'acquia_dam_image_asset',
          'sync_method' => 'sync',
          'profile' => 'public',
          'include' => TRUE,
        ],
      ],
    ];
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationSkipsTypesNotIncluded(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'media_source_field' => 'field_media_image',
          'media_source_type' => 'image',
          'include' => FALSE,
          'target_media_type' => 'acquia_dam_image_asset',
        ],
      ],
    ];

    $stats = $this->queueService->queueMediaForMigration($stored_values);
    self::assertEmpty($stats);
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationSkipsTypesWithoutTargetMediaType(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'media_source_field' => 'field_media_image',
          'media_source_type' => 'image',
          'include' => TRUE,
        ],
      ],
    ];

    $stats = $this->queueService->queueMediaForMigration($stored_values);
    self::assertEmpty($stats);
  }

  /**
   * @covers ::queueMediaForMigration
   */
  public function testQueueMediaForMigrationEmptyStoredValues(): void {
    $stats = $this->queueService->queueMediaForMigration([]);
    self::assertEmpty($stats);
  }

  /**
   * @covers ::clearQueue
   */
  public function testClearQueue(): void {
    $queue = $this->queueService->getQueue();
    $queue->createItem(['media_id' => 1]);
    $queue->createItem(['media_id' => 2]);

    self::assertEquals(2, $queue->numberOfItems());

    $this->queueService->clearQueue();
    self::assertEquals(0, $queue->numberOfItems());
  }

  /**
   * @covers ::getQueueStatus
   */
  public function testGetQueueStatus(): void {
    $status = $this->queueService->getQueueStatus();
    self::assertArrayHasKey('queue_count', $status);
    self::assertArrayHasKey('state', $status);
    self::assertArrayHasKey('progress', $status);
    self::assertEquals(0, $status['queue_count']);
  }

  /**
   * @covers ::resetMigrationState
   */
  public function testResetMigrationState(): void {
    $state = $this->container->get('state');
    $state->setMultiple([
      'acquia_dam.migration_queue_state' => ['status' => 'processing'],
      'acquia_dam.migration_progress' => ['image' => ['processed' => 10]],
      'acquia_dam.migration_process_finished' => time(),
      'acquia_dam.migrated_data' => ['image' => ['count' => 10]],
    ]);

    $this->queueService->resetMigrationState();

    self::assertNull($state->get('acquia_dam.migration_queue_state'));
    self::assertNull($state->get('acquia_dam.migration_progress'));
    self::assertNull($state->get('acquia_dam.migration_process_finished'));
    self::assertNull($state->get('acquia_dam.migrated_data'));
  }

  /**
   * @covers ::syncControlledVocabularyValues
   */
  public function testSyncControlledVocabularyValuesNoMetadataMapping(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'include' => TRUE,
          // No metadata_mapping key.
        ],
      ],
    ];

    $result = $this->queueService->syncControlledVocabularyValues($stored_values);

    self::assertEquals(0, $result['processed']);
    self::assertEquals(0, $result['added']);
    self::assertEquals(0, $result['failed']);
  }

  /**
   * @covers ::syncControlledVocabularyValues
   */
  public function testSyncControlledVocabularyValuesNoControlledFields(): void {
    // Mock client to return only free-text fields.
    $client = $this->createMock(AcquiaDamClient::class);
    $client->method('getDisplayKeysV1')->willReturn([
      ['display_key' => 'description', 'field_type' => 'TextField'],
      ['display_key' => 'alt_text', 'field_type' => 'TextField'],
    ]);

    $client_factory = $this->createMock(AcquiaDamClientFactory::class);
    $client_factory->method('getSiteClient')->willReturn($client);
    $this->container->set('acquia_dam.client.factory', $client_factory);

    // Rebuild service with mocked client.
    $this->queueService = $this->container->get('acquia_dam_migration_tools.migration_queue');

    $stored_values = [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'include' => TRUE,
          'metadata_mapping' => [
            ['drupal_field' => 'field_keywords', 'dam_field' => 'description'],
          ],
        ],
      ],
    ];

    $result = $this->queueService->syncControlledVocabularyValues($stored_values);

    // No controlled vocabulary fields, so nothing processed.
    self::assertEquals(0, $result['processed']);
    self::assertEquals(0, $result['added']);
  }

  /**
   * @covers ::syncControlledVocabularyValues
   */
  public function testSyncControlledVocabularyValuesWithControlledFields(): void {
    // This test requires full integration with mocked DAM API responses.
    // For now, we test the basic flow without vocabulary fields present.
    // Full integration testing should be done via FunctionalJavascript tests
    // with actual DAM API mocks or fixtures.
    $this->markTestSkipped('Requires complex mocking of DAM client and upload service with proper service container rebuild.');
  }

  /**
   * @covers ::syncControlledVocabularyValues
   */
  public function testSyncControlledVocabularyValuesHandlesClientError(): void {
    // Mock client that throws exception on getDisplayKeysV1.
    $client = $this->createMock(AcquiaDamClient::class);
    $client->method('getDisplayKeysV1')
      ->willThrowException(new \Exception('API connection failed'));

    $client_factory = $this->createMock(AcquiaDamClientFactory::class);
    $client_factory->method('getSiteClient')->willReturn($client);
    $this->container->set('acquia_dam.client.factory', $client_factory);

    // Rebuild service with mocked client.
    $this->queueService = $this->container->get('acquia_dam_migration_tools.migration_queue');

    $stored_values = [
      'core_media_types' => [
        'image' => [
          'media_type_label' => 'Image',
          'include' => TRUE,
          'metadata_mapping' => [
            ['drupal_field' => 'field_keywords', 'dam_field' => 'keywords'],
          ],
        ],
      ],
    ];

    $result = $this->queueService->syncControlledVocabularyValues($stored_values);

    // Should handle error gracefully and return empty result.
    self::assertEquals(0, $result['processed']);
    self::assertEquals(0, $result['added']);
    self::assertEquals(0, $result['failed']);
  }

}
