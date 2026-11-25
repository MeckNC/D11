<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Service\AssetMediaSyncService;
use Drupal\media\Entity\Media;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for AssetMediaSyncService change-detection guard.
 *
 * Verifies that syncAsset() returns FALSE without saving a new revision when
 * the media entity is already in sync with DAM, and returns TRUE and saves a
 * new revision when a real change is detected.
 *
 * Expiry date is intentionally NOT tested here — when the guard is active it
 * is because a site has opted into the (optional) asset_expiration_date_updated
 * webhook, which applies expiry changes in real time.
 *
 * @coversDefaultClass \Drupal\acquia_dam\Service\AssetMediaSyncService
 * @group acquia_dam_kernel
 */
#[Group('acquia_dam_kernel')]
#[RunTestsInSeparateProcesses]
class AssetMediaSyncServiceTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam_test',
    'acquia_dam_webhooks',
  ];

  /**
   * Asset ID for the image fixture.
   */
  private const IMAGE_ASSET_ID = '56ff14de-02cd-41b5-9a73-c917eab19abf';

  /**
   * Version_id returned by getAsset() for IMAGE_ASSET_ID.
   */
  private const IMAGE_VERSION_ID = '4f656c07-6a08-47b3-9403-16082d2fcda5';

  /**
   * {@inheritdoc}
   *
   * Enable the three narrow webhook events so the change-detection guard is
   * active for the skip tests. The queue-path test that expects a sync when
   * coverage is absent overrides this per-test.
   */
  protected function setUp(): void {
    parent::setUp();
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', [
        'asset_expiration_date_updated',
        'asset_metadata_value_updated',
        'asset_release_date_updated',
      ])
      ->save();
  }

  /**
   * Creates a DAM image media entity with the given version_id.
   */
  private function createImageMedia(string $asset_id, string $version_id, bool $published = TRUE): Media {
    $media_type = $this->createImageMediaType();
    $media = Media::create([
      'bundle' => $media_type->id(),
      'name'   => 'Test media ' . $asset_id,
      'status' => $published ? 1 : 0,
      MediaSourceField::SOURCE_FIELD_NAME => [
        'asset_id'   => $asset_id,
        'version_id' => $version_id,
      ],
    ]);
    $media->save();
    return $media;
  }

  /**
   * Returns the revision count for a media entity.
   */
  private function revisionCount(Media $media): int {
    return (int) \Drupal::entityTypeManager()
      ->getStorage('media')
      ->getQuery()
      ->accessCheck(FALSE)
      ->allRevisions()
      ->condition('mid', $media->id())
      ->count()
      ->execute();
  }

  /**
   * Returns the sync service.
   */
  private function getSyncService(): AssetMediaSyncService {
    return $this->container->get('acquia_dam.asset_media_sync');
  }

  /**
   * @covers ::syncAsset
   */
  public function testSkipWhenNothingChanged(): void {
    // Media entity has the current version_id and is published, matching the
    // DAM asset which is released (released_and_not_expired = TRUE).
    $media = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID);

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertFalse($result, 'syncAsset() should return FALSE when nothing has changed.');
  }

  /**
   * @covers ::syncAsset
   */
  public function testSkipCreatesNoNewRevision(): void {
    $media  = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID);
    $before = $this->revisionCount($media);

    $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertSame($before, $this->revisionCount($media), 'No new revision should be created when nothing changed.');
  }

  /**
   * @covers ::syncAsset
   *
   * When the DAM asset becomes unreleased/expired, syncAsset() must unpublish
   * the media entity and save a new revision instead of silently returning
   * FALSE (which was the old early-exit behavior).
   */
  public function testUnpublishesWhenAssetBecomesUnavailable(): void {
    // Override the fixture so getAsset() returns
    // released_and_not_expired=FALSE.
    \Drupal::state()->set(
      'acquia_dam_test.asset_fixture_' . self::IMAGE_ASSET_ID,
      self::IMAGE_ASSET_ID . '-unreleased.json',
    );

    $media  = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID, TRUE);
    $before = $this->revisionCount($media);

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id(), skip_change_detection: TRUE);

    $this->assertTrue($result, 'syncAsset() should return TRUE when the asset becomes unavailable (media is updated).');
    $reloaded = \Drupal::entityTypeManager()->getStorage('media')->loadUnchanged($media->id());
    $this->assertFalse($reloaded->isPublished(), 'Media entity must be unpublished when the asset is unreleased/expired.');
    $this->assertGreaterThan($before, $this->revisionCount($media), 'A new revision must be created when the asset becomes unavailable.');
  }

  /**
   * @covers ::syncAsset
   */
  public function testUpdateWhenVersionIdDiffers(): void {
    $media = $this->createImageMedia(self::IMAGE_ASSET_ID, 'old-version-uuid-000');

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertTrue($result, 'syncAsset() should return TRUE when version_id differs.');
  }

  /**
   * @covers ::syncAsset
   */
  public function testUpdateWhenPublishedStatusDiffers(): void {
    // Media is unpublished but DAM asset is released → status mismatch.
    $media = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID, FALSE);

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertTrue($result, 'syncAsset() should return TRUE when published status differs.');
  }

  /**
   * @covers ::syncAsset
   *
   * Webhook path: even when version_id and status already match (e.g. for
   * asset_metadata_value_updated or asset_expiration_date_updated events),
   * skip_change_detection=TRUE must force a save so the metadata update is
   * not silently dropped.
   */
  public function testSkipChangeDetectionForcesUpdateEvenWhenSignalsMatch(): void {
    // Media is fully up-to-date — guard would normally skip this.
    $media  = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID);
    $before = $this->revisionCount($media);

    $result = $this->getSyncService()->syncAsset(
      self::IMAGE_ASSET_ID,
      $media->id(),
      skip_change_detection: TRUE,
    );

    $this->assertTrue($result, 'syncAsset() with skip_change_detection=TRUE must return TRUE even when signals match.');
    $this->assertGreaterThan($before, $this->revisionCount($media), 'A new revision must be saved when skip_change_detection=TRUE.');
  }

  /**
   * @covers ::syncAsset
   *
   * When the webhooks module is installed but the narrow events are not
   * enabled (e.g. the empty install default), the queue path is the only
   * processor — metadata/expiry-only DAM changes must still be synced, so the
   * change-detection guard must not skip a media item whose version_id and
   * published state are unchanged.
   */
  public function testQueuePathAlwaysSyncsWhenNoWebhookCoverage(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', [])
      ->save();

    $media  = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID);
    $before = $this->revisionCount($media);

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertTrue($result, 'syncAsset() must not skip when webhooks do not cover the narrow events.');
    $this->assertGreaterThan($before, $this->revisionCount($media), 'A new revision must be created when no webhook coverage exists.');
  }

  /**
   * @covers ::syncAsset
   *
   * Regression for: asset_expiration_date_updated and
   * asset_release_date_updated are OPTIONAL (opt-in) events, so the default
   * essential-only registration (asset_deleted, asset_metadata_value_updated,
   * asset_version_added) does NOT satisfy webhooksCoverNarrowEvents(). The
   * guard must therefore stay OFF and the queue path must always sync, so
   * release/expiration changes are still reflected on the cron cadence when a
   * site has not opted into the two date webhooks.
   */
  public function testQueuePathAlwaysSyncsWithDefaultEssentialOnlyRegistration(): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', [
        'asset_deleted',
        'asset_metadata_value_updated',
        'asset_version_added',
      ])
      ->save();

    $media  = $this->createImageMedia(self::IMAGE_ASSET_ID, self::IMAGE_VERSION_ID);
    $before = $this->revisionCount($media);

    $result = $this->getSyncService()->syncAsset(self::IMAGE_ASSET_ID, $media->id());

    $this->assertTrue($result, 'syncAsset() must not skip when only the essential events are registered (date events opt-in).');
    $this->assertGreaterThan($before, $this->revisionCount($media), 'A new revision must be created when the two date webhooks are not enabled.');
  }

}
