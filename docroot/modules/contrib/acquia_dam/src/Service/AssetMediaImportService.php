<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Service;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\MediaTypeResolver;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\media\MediaInterface;

/**
 * Shared service for creating Drupal media entities from DAM asset data.
 *
 * Extracts the media entity creation logic that was previously duplicated
 * between acquiadam_asset_import (AssetQueueService / AssetImporter) so it can
 * be reused by both the bulk-import submodule and the acquia_dam_webhooks
 * submodule without cross-submodule coupling.
 */
class AssetMediaImportService {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly MediaTypeResolver $mediaTypeResolver,
    private readonly Connection $database,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * Prepares a queue item for media entity creation from DAM asset data.
   *
   * Checks availability, deduplicates against already-imported entities, and
   * resolves the Drupal media bundle. Returns a formatted item ready for
   * queuing or direct entity creation, or NULL when the asset should be
   * skipped.
   *
   * @param array $asset_data
   *   Asset data from the DAM API. Must contain a 'file_properties' key for
   *   bundle resolution (pass expand=file_properties to the DAM API).
   * @param array $bundles
   *   (optional) Media bundle IDs to restrict resolution to. An empty array
   *   means all configured bundles are eligible.
   *
   * @return array|null
   *   Associative array with keys 'target_bundle', 'file_name', 'asset_uuid',
   *   'version_id'; or NULL if the asset should be skipped.
   */
  public function prepareImportItem(array $asset_data, array $bundles = []): ?array {
    if (empty($asset_data['released_and_not_expired'])) {
      return NULL;
    }

    if ($this->isAlreadyImported($asset_data['id'])) {
      return NULL;
    }

    $media_type = $this->mediaTypeResolver->resolve($asset_data, $bundles);
    if ($media_type === NULL) {
      return NULL;
    }

    return [
      'target_bundle' => $media_type->id(),
      'file_name'     => $asset_data['filename'],
      'asset_uuid'    => $asset_data['id'],
      'version_id'    => $asset_data['version_id'],
    ];
  }

  /**
   * Checks whether a DAM asset is already imported as a Drupal media entity.
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   *
   * @return bool
   *   TRUE if a media entity referencing this asset already exists.
   */
  public function isAlreadyImported(string $asset_id): bool {
    try {
      $source_field = MediaSourceField::SOURCE_FIELD_NAME;
      return (bool) $this->database
        ->select("media__{$source_field}", 'm')
        ->condition("{$source_field}_asset_id", $asset_id)
        ->countQuery()
        ->execute()
        ->fetchField();
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to check import status for asset @id: @msg', [
        '@id'  => $asset_id,
        '@msg' => $e->getMessage(),
      ]);
      // Fail open: treat as not imported to avoid silently skipping new assets.
      return FALSE;
    }
  }

  /**
   * Creates and saves a new Drupal media entity for a DAM asset.
   *
   * @param array $item
   *   Formatted item returned by prepareImportItem(). Required keys:
   *   'target_bundle', 'file_name', 'asset_uuid', 'version_id'.
   * @param int $uid
   *   Author user ID. Defaults to 0 (anonymous / automated).
   *
   * @return \Drupal\media\MediaInterface
   *   The newly saved media entity.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  public function createMediaEntity(array $item, int $uid = 0): MediaInterface {
    $source_field = MediaSourceField::SOURCE_FIELD_NAME;

    /** @var \Drupal\media\MediaInterface $media_entity */
    $media_entity = $this->entityTypeManager->getStorage('media')->create([
      'bundle'      => $item['target_bundle'],
      'uid'         => $uid,
      $source_field => ['asset_id' => $item['asset_uuid']],
    ]);
    $media_entity->save();

    $this->logger->info('DAM asset @file (ID: @asset_id) imported as media entity @media_id.', [
      '@file'     => $item['file_name'],
      '@asset_id' => $item['asset_uuid'],
      '@media_id' => $media_entity->id(),
    ]);

    return $media_entity;
  }

}
