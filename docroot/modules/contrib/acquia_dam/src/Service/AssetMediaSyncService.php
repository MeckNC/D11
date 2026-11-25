<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Service;

use Drupal\acquia_dam\AssetFileEntityHelper;
use Drupal\acquia_dam\AssetVersionResolver;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Entity\MediaExpiryDateField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Event\NewAssetVersionEvent;
use Drupal\acquia_dam\MetadataRefreshTrait;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\media\MediaInterface;
use Drupal\media\MediaStorage;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Synchronises a single Drupal media entity with its DAM asset.
 *
 * This service extracts the core update logic that was previously embedded
 * inside MediaItemUpdater::processItem() so that it can be called from any
 * context — queue worker, webhook controller, Drush command, etc. — without
 * coupling callers to the queue layer.
 */
class AssetMediaSyncService {

  use StringTranslationTrait;
  use MetadataRefreshTrait;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly CacheTagsInvalidatorInterface $cacheTagInvalidator,
    private readonly TimeInterface $time,
    private readonly EventDispatcherInterface $eventDispatcher,
    private readonly AssetVersionResolver $assetVersionResolver,
    private readonly AssetFileEntityHelper $assetFileHelper,
    private readonly LoggerChannelInterface $logger,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  protected function getEventDispatcher(): EventDispatcherInterface {
    return $this->eventDispatcher;
  }

  /**
   * Syncs a single media entity with the latest data from Acquia DAM.
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   * @param int|string $media_id
   *   The Drupal media entity ID.
   * @param int $user_id
   *   The revision author UID (0 = anonymous / automated).
   * @param bool $skip_change_detection
   *   When TRUE the fast-path change-detection guard is bypassed and the
   *   media entity is always synced. Pass TRUE from webhook handlers where
   *   DAM has explicitly notified us that a specific field changed (e.g.
   *   asset_metadata_value_updated, asset_expiration_date_updated) — for
   *   those events version_id and published status may not change, so the
   *   guard would incorrectly skip the update. Pass FALSE (default) from
   *   queue workers / cron where the guard prevents duplicate revisions.
   *
   * @return bool
   *   TRUE if the media entity was saved with a new revision; FALSE if it was
   *   skipped because no changes were detected or the asset no longer exists
   *   in DAM. When the asset is expired or unreleased the media entity is
   *   unpublished and a new revision is saved (returns TRUE).
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   */
  public function syncAsset(string $asset_id, int|string $media_id, int $user_id = 0, bool $skip_change_detection = FALSE): bool {
    // Ensure fresh data from DAM by busting the cache first.
    $this->cacheTagInvalidator->invalidateTags(["acquia-dam-asset:{$asset_id}"]);

    $asset_data = $this->clientFactory->getSiteClient()->getAsset($asset_id);

    // Asset no longer available in DAM — do not update with stale data.
    if (!$asset_data) {
      $this->logger->warning($this->t('Asset with asset ID %asset_id no longer available in Acquia DAM.', [
        '%asset_id' => $asset_id,
      ]));
      return FALSE;
    }

    $media_storage = $this->entityTypeManager->getStorage('media');
    assert($media_storage instanceof MediaStorage);

    /** @var \Drupal\media\MediaInterface $media_item */
    $media_item = $media_storage->load($media_id);

    if (!$media_item) {
      $this->logger->warning($this->t('Unable to load media item of ID %media_id associated with DAM asset of ID %asset_id.', [
        '%asset_id' => $asset_id,
        '%media_id' => $media_id,
      ]));
      return FALSE;
    }

    assert($media_item instanceof MediaInterface);

    // @todo remove this exit point once this issue has been solved.
    // @see https://www.drupal.org/i/3479183
    $asset_field = $media_item->get(MediaSourceField::SOURCE_FIELD_NAME)->first();
    if (!$asset_field) {
      $this->logger->error($this->t('Media item with ID %media_item_id has no asset ID set, which normally should not happen.', [
        '%media_item_id' => $media_item->id(),
      ]), ['link' => $media_item->toLink($this->t('View'))->toString()]);
      return FALSE;
    }

    $asset_ids = $asset_field->getValue();

    // Set the external ID if not available.
    if (empty($asset_ids['external_id'])) {
      $asset_ids['external_id'] = $asset_data['external_id'];
    }

    // Fast-path change detection: skip saving a new revision when the media
    // entity is already in sync with DAM. This prevents duplicate revisions
    // when, e.g., a webhook has already processed the same change that cron
    // is now re-queuing.
    //
    // Bypassed when $skip_change_detection = TRUE (webhook path) because
    // events like asset_metadata_value_updated and
    // asset_expiration_date_updated change only metadata/expiry —
    // version_id and published status stay the same, so the guard
    // would incorrectly skip a real update.
    //
    // The narrow guard below only detects version_id and published-state
    // changes. It can only be applied when the real-time webhook path covers
    // the changes it cannot detect (metadata / expiry-date / release-date);
    // otherwise the queue path is the only processor and must always sync so
    // those updates are reflected in Drupal.
    //
    // Compares directly against the already-fetched $asset_data — no extra
    // API call. getFinalizedVersion() is still called further down only when
    // an actual update is needed.
    //
    // Signals:
    // 1. version_id — local stored vs $asset_data['version_id'].
    // 2. Published state — $asset_data['released_and_not_expired'] vs entity.
    //
    // Filename is intentionally excluded: editors may rename entities manually
    // and that override must be preserved.
    if (!$skip_change_detection && $this->webhooksCoverNarrowEvents()) {
      $changes_detected = FALSE;

      if ($asset_ids['version_id'] !== $asset_data['version_id']) {
        $changes_detected = TRUE;
      }
      elseif ((bool) $asset_data['released_and_not_expired'] !== $media_item->isPublished()) {
        $changes_detected = TRUE;
      }

      if (!$changes_detected) {
        $this->logger->info($this->t('Skipping update for media @mid (asset @asset_id): no changes detected.', [
          '@mid'      => $media_item->id(),
          '@asset_id' => $asset_id,
        ]));
        return FALSE;
      }
    }

    // Download the asset file if the "download and sync" option is enabled.
    $media_type = $media_item->get('bundle')->entity;
    $bundle_source_config = $media_type->get('source_configuration');
    if (isset($bundle_source_config['download_assets']) && $bundle_source_config['download_assets'] === TRUE) {
      $this->assetFileHelper->downloadFile(
        $media_item,
        $media_item->getSource(),
        $asset_data,
        $asset_ids['asset_id']
      );
    }

    // Set version ID from finalized version.
    $asset_ids['version_id'] = $this->assetVersionResolver->getFinalizedVersion($asset_ids['asset_id']);

    $old_revision_id = $media_item->getRevisionId();
    $media_item->setNewRevision();
    $media_item->set(MediaSourceField::SOURCE_FIELD_NAME, $asset_ids);

    // Reflect asset availability status.
    if ($asset_data['released_and_not_expired']) {
      $media_item->setPublished();
    }
    else {
      $media_item->setUnpublished();
    }

    // Store the expiry date when present.
    if ($asset_data['security']['expiration_date']) {
      $date = \DateTime::createFromFormat(\DateTimeInterface::ISO8601, $asset_data['security']['expiration_date']);
      $media_item->set(MediaExpiryDateField::EXPIRY_DATE_FIELD_NAME, $date->getTimestamp());
    }

    $media_item->updateQueuedThumbnail();

    // Force mapped metadata fields to be refreshed.
    $this->forceMappedFieldRefresh($media_item);

    $media_item->setRevisionCreationTime($this->time->getCurrentTime())
      ->setRevisionLogMessage($this->t('Automatically updated due to various changes detected on the associated remote DAM asset.'))
      ->setRevisionUserId($user_id)
      ->save();

    // Dispatch event after saving so subscribers see the new revision.
    if ($old_revision_id !== $media_item->getRevisionId()) {
      try {
        $this->eventDispatcher->dispatch(new NewAssetVersionEvent(
          $media_item,
          $media_storage->loadRevision($old_revision_id)
        ));
      }
      catch (\Throwable $exception) {
        // Do not let subscriber exceptions bubble up — the media save
        // succeeded.
      }
    }

    return TRUE;
  }

  /**
   * Checks whether webhooks cover the guard-undetectable DAM changes.
   *
   * When coverage exists the narrow change-detection guard may safely skip
   * items whose version_id and published state are unchanged, because the
   * asset_expiration_date_updated, asset_metadata_value_updated and
   * asset_release_date_updated events are applied synchronously by the
   * webhook receiver. Without coverage the queue path is the only processor,
   * so syncAsset() must always sync.
   *
   * Since asset_expiration_date_updated and asset_release_date_updated are
   * OPTIONAL (opt-in) event types — off by default — this returns FALSE for a
   * default install, so the guard stays OFF and cron always syncs. That is the
   * intended safety net: release/expiration changes are reflected on the cron
   * cadence unless a site explicitly opts into both date webhooks (which, with
   * the always-essential asset_metadata_value_updated, then satisfies all three
   * conditions and turns the guard ON). This method therefore needs no change
   * for the reclassification — the AND across all three events already gates it
   * correctly.
   *
   * @return bool
   *   TRUE when acquia_dam_webhooks is installed and the three narrow events
   *   are enabled.
   */
  private function webhooksCoverNarrowEvents(): bool {
    if (!$this->moduleHandler->moduleExists('acquia_dam_webhooks')) {
      return FALSE;
    }

    $enabled = (array) $this->configFactory
      ->get('acquia_dam_webhooks.settings')
      ->get('webhook_event_types');

    return in_array('asset_expiration_date_updated', $enabled, TRUE)
      && in_array('asset_metadata_value_updated', $enabled, TRUE)
      && in_array('asset_release_date_updated', $enabled, TRUE);
  }

}
