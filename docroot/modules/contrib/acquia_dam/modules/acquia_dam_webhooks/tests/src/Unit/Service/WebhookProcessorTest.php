<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Unit\Service;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Service\AssetMediaSyncService;
use Drupal\acquia_dam_webhooks\Service\WebhookProcessor;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Entity\Query\QueryInterface;
use Drupal\Core\Queue\QueueFactory;
use Drupal\Core\Queue\QueueInterface;
use Drupal\media\MediaInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for the WebhookProcessor service.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Service\WebhookProcessor
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
final class WebhookProcessorTest extends UnitTestCase {

  /**
   * The asset id.
   *
   * @var string
   */
  private const ASSET_ID = 'asset-uuid-001';

  /**
   * The queue factory service.
   *
   * @var \Drupal\Core\Queue\QueueFactory
   */
  protected QueueFactory $queueFactory;

  /**
   * The cache tags invalidator service.
   *
   * @var \Drupal\Core\Cache\CacheTagsInvalidatorInterface
   */
  protected CacheTagsInvalidatorInterface $cacheTagInvalidator;

  /**
   * The Acquia DAM client factory service.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected AcquiaDamClientFactory $clientFactory;

  /**
   * The Acquia DAM client service.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClient
   */
  protected AcquiaDamClient $client;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface
   */
  protected TimeInterface $time;

  /**
   * The asset media sync service.
   *
   * @var \Drupal\acquia_dam\Service\AssetMediaSyncService
   */
  protected AssetMediaSyncService $assetMediaSyncService;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The logger interface.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected LoggerInterface $logger;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->queueFactory = $this->createMock(QueueFactory::class);
    $this->cacheTagInvalidator = $this->createMock(CacheTagsInvalidatorInterface::class);
    $this->clientFactory = $this->createMock(AcquiaDamClientFactory::class);
    $this->client = $this->createMock(AcquiaDamClient::class);
    $this->clientFactory->method('getSiteClient')->willReturn($this->client);
    $this->time = $this->createMock(TimeInterface::class);
    $this->time->method('getCurrentTime')->willReturn(1_754_000_000);
    $this->assetMediaSyncService = $this->createMock(AssetMediaSyncService::class);
    $this->entityTypeManager = $this->createMock(EntityTypeManagerInterface::class);
    $this->logger = $this->createMock(LoggerInterface::class);
  }

  /**
   * Builds a processor wired to the mocked collaborators.
   */
  private function buildProcessor(): WebhookProcessor {
    return new WebhookProcessor(
      $this->queueFactory,
      $this->cacheTagInvalidator,
      $this->clientFactory,
      $this->time,
      $this->assetMediaSyncService,
      $this->entityTypeManager,
      $this->logger,
    );
  }

  /**
   * Builds a webhook payload with optional field overrides.
   */
  private function buildPayload(array $overrides = []): array {
    return $overrides + [
      'event_type'               => 'asset_deleted',
      'asset_id'                 => self::ASSET_ID,
      'webhook_configuration_id' => 'config-uuid-001',
      'webhook_delivery_id'      => 'delivery-uuid-001',
      'date_created'             => '2026-06-03T10:00:00Z',
      'event_context'            => [],
    ];
  }

  /**
   * Configures the media storage query and loadMultiple in a single mock.
   *
   * @param array<int, int|string> $media_ids
   *   Media IDs returned by the entity query.
   * @param array<string, \Drupal\media\MediaInterface> $media_entities
   *   Media entities returned by loadMultiple(), keyed by media ID.
   */
  private function stubMediaStorage(array $media_ids, array $media_entities = []): void {
    $query = $this->createMock(QueryInterface::class);
    $query->method('accessCheck')->willReturnSelf();
    $query->method('condition')->willReturnSelf();
    $query->method('execute')->willReturn($media_ids);

    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('getQuery')->willReturn($query);
    $storage->method('loadMultiple')->with(array_keys($media_entities))->willReturn($media_entities);

    $this->entityTypeManager->method('getStorage')->with('media')->willReturn($storage);
  }

  /**
   * Builds a mock media entity with a configurable published state.
   */
  private function buildMedia(bool $published): MediaInterface {
    $media = $this->createMock(MediaInterface::class);
    $media->method('isPublished')->willReturn($published);
    $media->method('setNewRevision')->willReturnSelf();
    $media->method('setUnpublished')->willReturnSelf();
    $media->method('setRevisionCreationTime')->willReturnSelf();
    $media->method('setRevisionLogMessage')->willReturnSelf();
    $media->method('setRevisionUserId')->willReturnSelf();
    $media->method('save')->willReturn(1);
    return $media;
  }

  /**
   * Tests that asset_deleted unpublishes published media entities.
   */
  public function testAssetDeletedUnpublishesPublishedMedia(): void {
    $published = $this->buildMedia(TRUE);
    $unpublished = $this->buildMedia(FALSE);
    $this->stubMediaStorage([1, 2], [1 => $published, 2 => $unpublished]);

    $this->cacheTagInvalidator->expects($this->once())
      ->method('invalidateTags')
      ->with(['acquia-dam-asset:' . self::ASSET_ID]);
    $this->client->expects($this->once())
      ->method('deleteCachedAssets')
      ->with([self::ASSET_ID]);

    $published->expects($this->once())
      ->method('setUnpublished')
      ->willReturnSelf();
    $published->expects($this->once())
      ->method('setRevisionLogMessage')
      ->with('Automatically unpublished via webhook: the associated DAM asset was deleted.')
      ->willReturnSelf();
    $published->expects($this->once())
      ->method('setRevisionUserId')
      ->with(0)
      ->willReturnSelf();
    $published->expects($this->once())->method('save');
    $unpublished->expects($this->never())->method('save');

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload()));
  }

  /**
   * Tests that asset_deleted does nothing when no media references the asset.
   */
  public function testAssetDeletedWithNoMediaDoesNothing(): void {
    $this->stubMediaStorage([]);

    $this->client->expects($this->once())->method('deleteCachedAssets');
    $this->entityTypeManager->expects($this->once())->method('getStorage');

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload()));
  }

  /**
   * Tests that asset_deleted tolerates a deleteCachedAssets failure.
   */
  public function testAssetDeletedToleratesCacheDeleteFailure(): void {
    $media = $this->buildMedia(TRUE);
    $this->stubMediaStorage([1], [1 => $media]);

    $this->client->method('deleteCachedAssets')->willThrowException(new \RuntimeException('boom'));
    $media->expects($this->once())->method('save');

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload()));
  }

  /**
   * Tests that sync event types sync every referencing media entity.
   */
  public function testSyncEventSyncsEachReferencingMedia(): void {
    $this->stubMediaStorage([1, 2]);

    $calls = [];
    $this->assetMediaSyncService->method('syncAsset')->willReturnCallback(
      function (...$args) use (&$calls) {
        $calls[] = $args;
        return TRUE;
      }
    );

    $this->client->expects($this->once())
      ->method('deleteCachedAssets')
      ->with([self::ASSET_ID]);

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload([
      'event_type' => 'asset_metadata_value_updated',
    ])));

    $this->assertSame([
      [self::ASSET_ID, 1, 0, TRUE],
      [self::ASSET_ID, 2, 0, TRUE],
    ], $calls);
  }

  /**
   * Tests that a sync event does nothing when no media references the asset.
   */
  public function testSyncEventWithNoMediaSkipsSync(): void {
    $this->stubMediaStorage([]);

    $this->assetMediaSyncService->expects($this->never())->method('syncAsset');

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload([
      'event_type' => 'asset_version_added',
    ])));
  }

  /**
   * Tests that a sync event tolerates a deleteCachedAssets failure.
   */
  public function testSyncEventToleratesCacheDeleteFailure(): void {
    $this->stubMediaStorage([1]);

    $this->client->method('deleteCachedAssets')->willThrowException(new \RuntimeException('boom'));
    $this->assetMediaSyncService->expects($this->once())
      ->method('syncAsset')
      ->with(self::ASSET_ID, 1, 0, TRUE);

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload([
      'event_type' => 'asset_expiration_date_updated',
    ])));
  }

  /**
   * Tests that a sync event tolerates a syncAsset failure and continues.
   */
  public function testSyncEventToleratesSyncAssetFailure(): void {
    $this->stubMediaStorage([1, 2]);

    $calls = 0;
    $this->assetMediaSyncService->method('syncAsset')->willReturnCallback(
      static function () use (&$calls): bool {
        $calls++;
        if ($calls === 1) {
          throw new \RuntimeException('boom');
        }
        return TRUE;
      }
    );

    $this->logger->expects($this->once())
      ->method('error')
      ->with($this->stringContains('failed to update media @media_id for asset @asset_id'));

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload([
      'event_type' => 'asset_release_date_updated',
    ])));
    $this->assertSame(2, $calls);
  }

  /**
   * Tests that asset_created events are enqueued for async processing.
   */
  public function testAssetCreatedEventIsEnqueued(): void {
    $queue = $this->createMock(QueueInterface::class);
    $this->queueFactory->method('get')->with(WebhookProcessor::QUEUE_NAME)->willReturn($queue);

    $payload = $this->buildPayload(['event_type' => 'asset_created']);

    $queue->expects($this->once())
      ->method('createItem')
      ->with([
        'event_type'               => 'asset_created',
        'asset_id'                 => self::ASSET_ID,
        'webhook_configuration_id' => 'config-uuid-001',
        'webhook_delivery_id'      => 'delivery-uuid-001',
        'event_context'            => [],
        'date_created'             => '2026-06-03T10:00:00Z',
      ]);

    $this->assertTrue($this->buildProcessor()->processWebhook($payload));
  }

  /**
   * Tests that unknown event types are enqueued with defaults filled in.
   */
  public function testUnknownEventTypeIsEnqueued(): void {
    $queue = $this->createMock(QueueInterface::class);
    $this->queueFactory->method('get')->with(WebhookProcessor::QUEUE_NAME)->willReturn($queue);

    $queue->expects($this->once())
      ->method('createItem')
      ->with($this->callback(
        static fn (array $item): bool => $item['event_type'] === 'asset_unknown'
          && $item['asset_id'] === self::ASSET_ID
          && $item['event_context'] === []
      ));

    $this->assertTrue($this->buildProcessor()->processWebhook($this->buildPayload([
      'event_type' => 'asset_unknown',
    ])));
  }

}
