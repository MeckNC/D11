<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

/**
 * Applies one DAM asset event to this site's collection copies.
 *
 * Every collection whose copy holds the asset is read again from the DAM
 * (a metadata change, a new version or a deletion changes its listing).
 * A new asset (asset_created) is in no copy yet; whether it joins a
 * collection shows on the collection's next scheduled check, because the
 * DAM sends no event for collection membership.
 */
class AssetEventHandler {

  /**
   * Events that change an asset some listing may show.
   */
  const EVENTS = [
    'asset_deleted',
    'asset_metadata_value_updated',
    'asset_version_added',
    'asset_expiration_date_updated',
    'asset_release_date_updated',
  ];

  public function __construct(
    protected SnapshotStore $store,
    protected CollectionSync $sync,
  ) {}

  /**
   * Handles a webhook payload; returns the collections that were synced.
   *
   * @return string[]
   *   Collection IDs.
   */
  public function handle(array $payload): array {
    $event = (string) ($payload['event_type'] ?? '');
    $asset = (string) ($payload['asset_id'] ?? '');
    if ($asset === '' || !in_array($event, self::EVENTS, TRUE)) {
      return [];
    }
    $done = [];
    foreach ($this->store->collectionsWithAsset($asset) as $id) {
      if (in_array($id, $this->store->used(), TRUE)) {
        $this->sync->sync($id);
        $done[] = $id;
      }
    }
    return $done;
  }

}
