<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Service;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Service\AssetMediaSyncService;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Queue\QueueFactory;
use Drupal\media\MediaInterface;
use Psr\Log\LoggerInterface;

/**
 * Processes inbound Acquia DAM webhook payloads.
 *
 * The webhook controller is intentionally just the receiving end: it validates
 * the request and delegates all processing here so the domain logic is
 * decoupled from HTTP concerns and can be reused and unit-tested on its own.
 */
final class WebhookProcessor {

  /**
   * Queue name for asynchronous webhook events (currently asset_created).
   */
  const QUEUE_NAME = 'acquia_dam_webhook_asset_create';

  /**
   * Event types applied synchronously (inline) on receipt.
   *
   * @var string[]
   */
  private const SYNC_EVENT_TYPES = [
    'asset_expiration_date_updated',
    'asset_metadata_value_updated',
    'asset_release_date_updated',
    'asset_version_added',
  ];

  /**
   * Constructs a WebhookProcessor.
   *
   * @param \Drupal\Core\Queue\QueueFactory $queueFactory
   *   The queue factory.
   * @param \Drupal\Core\Cache\CacheTagsInvalidatorInterface $cacheTagInvalidator
   *   The cache tag invalidator.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $clientFactory
   *   The Acquia DAM client factory.
   * @param \Drupal\Component\Datetime\TimeInterface $time
   *   The time service.
   * @param \Drupal\acquia_dam\Service\AssetMediaSyncService $assetMediaSyncService
   *   The asset media sync service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger channel.
   */
  public function __construct(
    private readonly QueueFactory $queueFactory,
    private readonly CacheTagsInvalidatorInterface $cacheTagInvalidator,
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly TimeInterface $time,
    private readonly AssetMediaSyncService $assetMediaSyncService,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Processes an actionable webhook payload.
   *
   * @param array $payload
   *   The decoded webhook payload. Must contain 'event_type' and 'asset_id'.
   *
   * @return bool
   *   TRUE when the event was recognised and processed.
   */
  public function processWebhook(array $payload): bool {
    $event_type = $payload['event_type'];
    $asset_id   = $payload['asset_id'];

    // asset_deleted is applied synchronously so media is unpublished
    // immediately, regardless of cron frequency.
    if ($event_type === 'asset_deleted') {
      $this->handleAssetDeleted($asset_id);
      return TRUE;
    }

    // The sync event types are also applied synchronously so metadata, expiry
    // and release-date changes are reflected in real time.
    if (in_array($event_type, self::SYNC_EVENT_TYPES, TRUE)) {
      $this->handleAssetSync($asset_id);
      return TRUE;
    }

    // All other actionable events are deferred to cron for a fast 200 ACK.
    $this->enqueue($payload);
    return TRUE;
  }

  /**
   * Handles the synchronous asset sync event types.
   *
   * Synchronously applies asset_expiration_date_updated,
   * asset_metadata_value_updated, asset_release_date_updated and
   * asset_version_added events.
   *
   * Finds all media entities referencing the asset and calls
   * AssetMediaSyncService::syncAsset() directly for each one so the update
   * is reflected in real time without waiting for cron.
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   */
  private function handleAssetSync(string $asset_id): void {
    try {
      $this->clientFactory->getSiteClient()->deleteCachedAssets([$asset_id]);
    }
    catch (\Exception $e) {
      $this->logger->warning(
        'Asset sync: failed to delete cached asset @id: @msg',
        ['@id' => $asset_id, '@msg' => $e->getMessage()],
      );
    }

    $media_ids = $this->getMediaIdsForAsset($asset_id);

    if (empty($media_ids)) {
      $this->logger->info(
        'Asset sync event: no media found for @id.',
        ['@id' => $asset_id],
      );
      return;
    }

    foreach ($media_ids as $media_id) {
      try {
        // syncAsset() handles its own cache tag invalidation per media entity.
        // Pass skip_change_detection=TRUE so metadata-only and expiry-only
        // events (asset_metadata_value_updated, asset_expiration_date_updated,
        // asset_release_date_updated)
        // are always applied — those events don't change version_id or
        // published status, so the change-detection guard must be bypassed.
        $this->assetMediaSyncService->syncAsset($asset_id, $media_id, 0, TRUE);
      }
      catch (\Exception $e) {
        $this->logger->error(
          'Asset sync: failed to update media @media_id for asset @asset_id: @msg',
          ['@media_id' => $media_id, '@asset_id' => $asset_id, '@msg' => $e->getMessage()],
        );
      }
    }
  }

  /**
   * Unpublishes all Drupal media entities referencing a deleted DAM asset.
   *
   * Runs synchronously during the HTTP request so that media is unpublished
   * immediately, regardless of how frequently cron runs.
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   */
  private function handleAssetDeleted(string $asset_id): void {
    $this->cacheTagInvalidator->invalidateTags(['acquia-dam-asset:' . $asset_id]);
    try {
      $this->clientFactory->getSiteClient()->deleteCachedAssets([$asset_id]);
    }
    catch (\Exception $e) {
      $this->logger->warning(
        'Asset deleted: failed to delete cached asset @id: @msg',
        ['@id' => $asset_id, '@msg' => $e->getMessage()],
      );
    }

    $media_ids = $this->getMediaIdsForAsset($asset_id);
    if (empty($media_ids)) {
      $this->logger->info(
        'asset_deleted: no media found for @id.',
        ['@id' => $asset_id],
      );
      return;
    }

    foreach ($this->entityTypeManager->getStorage('media')->loadMultiple($media_ids) as $media_item) {
      assert($media_item instanceof MediaInterface);
      if (!$media_item->isPublished()) {
        continue;
      }
      $media_item->setNewRevision();
      $media_item->setUnpublished()
        ->setRevisionCreationTime($this->time->getCurrentTime())
        ->setRevisionLogMessage('Automatically unpublished via webhook: the associated DAM asset was deleted.')
        ->setRevisionUserId(0)
        ->save();
    }
  }

  /**
   * Queues a webhook event for asynchronous processing by cron.
   *
   * @param array $payload
   *   The decoded webhook payload.
   */
  private function enqueue(array $payload): void {
    $this->queueFactory->get(self::QUEUE_NAME)->createItem([
      'event_type'               => $payload['event_type'],
      'asset_id'                 => $payload['asset_id'],
      'webhook_configuration_id' => $payload['webhook_configuration_id'] ?? NULL,
      'webhook_delivery_id'      => $payload['webhook_delivery_id'] ?? NULL,
      'event_context'            => $payload['event_context'] ?? [],
      'date_created'             => $payload['date_created'] ?? NULL,
    ]);

    $this->logger->info(
      'Queued webhook event "@type" for asset @id (delivery: @delivery).',
      [
        '@type'     => $payload['event_type'],
        '@id'       => $payload['asset_id'],
        '@delivery' => $payload['webhook_delivery_id'] ?? 'unknown',
      ],
    );
  }

  /**
   * Returns media entity IDs that reference the given DAM asset ID.
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   *
   * @return int[]|string[]
   *   The referencing media entity IDs.
   */
  private function getMediaIdsForAsset(string $asset_id): array {
    return (array) $this->entityTypeManager->getStorage('media')
      ->getQuery()
      ->accessCheck(FALSE)
      ->condition(MediaSourceField::SOURCE_FIELD_NAME . '.asset_id', $asset_id)
      ->execute();
  }

}
