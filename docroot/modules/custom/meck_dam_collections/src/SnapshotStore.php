<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreInterface;

/**
 * The site's copies of DAM collections, their sync status and usage.
 *
 * Three key-value collections, all keyed by DAM collection ID:
 * - snapshots: the last complete membership (title, items, when, hash).
 * - status: last attempt, last success, item count, last error (for admins).
 * - usage: when a block last used the collection (only used ones are synced).
 * Plus an index from asset ID to the collections that hold it, so a webhook
 * for one asset finds the listings it changes.
 */
class SnapshotStore {

  /**
   * Days a collection no block uses any more is still kept and synced.
   */
  const UNUSED_DAYS = 30;

  public function __construct(
    protected KeyValueFactoryInterface $keyValue,
    protected TimeInterface $time,
  ) {}

  /**
   * A key-value collection of this module.
   */
  protected function kv(string $name): KeyValueStoreInterface {
    return $this->keyValue->get('meck_dam_collections.' . $name);
  }

  /**
   * The last complete snapshot, or NULL before the first successful sync.
   *
   * @return array{id: string, title: string, items: array, fetched: int, hash: string, missing?: bool}|null
   *   The snapshot.
   */
  public function snapshot(string $id): ?array {
    $s = $this->kv('snapshots')->get($id);
    return is_array($s) ? $s : NULL;
  }

  /**
   * Saves a complete snapshot and updates the asset index.
   */
  public function saveSnapshot(array $snapshot): void {
    $id = $snapshot['id'];
    $old = $this->snapshot($id);
    $this->kv('snapshots')->set($id, $snapshot);
    $index = $this->kv('asset_index');
    $before = array_keys($old['items'] ?? []);
    $after = array_keys($snapshot['items']);
    foreach (array_diff($before, $after) as $asset) {
      $list = array_values(array_diff((array) $index->get($asset, []), [$id]));
      $list ? $index->set($asset, $list) : $index->delete($asset);
    }
    foreach (array_diff($after, $before) as $asset) {
      $index->set($asset, array_values(array_unique(array_merge((array) $index->get($asset, []), [$id]))));
    }
  }

  /**
   * Collections whose snapshot holds an asset.
   *
   * @return string[]
   *   Collection IDs.
   */
  public function collectionsWithAsset(string $asset_id): array {
    return array_values((array) $this->kv('asset_index')->get($asset_id, []));
  }

  /**
   * Sync status of a collection (admins only).
   */
  public function status(string $id): array {
    return (array) $this->kv('status')->get($id, []) + [
      'last_attempt' => 0,
      'last_success' => 0,
      'count' => NULL,
      'error' => '',
      'title' => '',
    ];
  }

  /**
   * Merges values into a collection's status.
   */
  public function setStatus(string $id, array $values): void {
    $this->kv('status')->set($id, $values + $this->status($id));
  }

  /**
   * Records that a block uses a collection (written at most once an hour).
   */
  public function touch(string $id): void {
    $now = $this->time->getRequestTime();
    $usage = $this->kv('usage');
    if ((int) $usage->get($id, 0) < $now - 3600) {
      $usage->set($id, $now);
    }
  }

  /**
   * Collections used by a block in the last UNUSED_DAYS days.
   *
   * @return string[]
   *   Collection IDs.
   */
  public function used(): array {
    $cutoff = $this->time->getRequestTime() - self::UNUSED_DAYS * 86400;
    return array_keys(array_filter($this->kv('usage')->getAll(), static fn($t): bool => (int) $t >= $cutoff));
  }

  /**
   * Forgets collections no block has used for UNUSED_DAYS days.
   *
   * The snapshot stays until then, so a page that is restored from a
   * revision still shows its documents.
   */
  public function prune(): void {
    $cutoff = $this->time->getRequestTime() - self::UNUSED_DAYS * 86400;
    foreach ($this->kv('usage')->getAll() as $id => $t) {
      if ((int) $t < $cutoff) {
        $this->kv('usage')->delete($id);
      }
    }
  }

}
