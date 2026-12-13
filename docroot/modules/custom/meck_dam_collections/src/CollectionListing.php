<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\Core\Cache\CacheableMetadata;

/**
 * What a component needs to list a collection: its items and cache data.
 */
final class CollectionListing {

  /**
   * The collection's items for visitors, and records that a block uses it.
   *
   * Only assets that are released and not expired, in the order the DAM
   * holds them. Before the first successful sync there are no items yet;
   * the collection is queued so the next cron run fetches it.
   *
   * @return array{items: array, title: string, synced: int, missing: bool, pending: bool}
   *   Items keyed by asset ID (see CollectionSync::item()).
   */
  public static function load(string $id, CacheableMetadata $cacheability): array {
    $cacheability->addCacheTags([CollectionSync::tag($id)]);
    if ($id === '' || !\Drupal::hasService('meck_dam_collections.store')) {
      return ['items' => [], 'title' => '', 'synced' => 0, 'missing' => FALSE, 'pending' => TRUE];
    }
    /** @var \Drupal\meck_dam_collections\SnapshotStore $store */
    $store = \Drupal::service('meck_dam_collections.store');
    $store->touch($id);
    $snapshot = $store->snapshot($id);
    if ($snapshot === NULL) {
      \Drupal::service('meck_dam_collections.scheduler')->queue($id);
      // Ask again soon rather than caching "nothing yet" for a long time.
      $cacheability->mergeCacheMaxAge(300);
      return ['items' => [], 'title' => '', 'synced' => 0, 'missing' => FALSE, 'pending' => TRUE];
    }
    $items = array_filter($snapshot['items'], static fn(array $i): bool => !empty($i['released']) && $i['url'] !== '');
    foreach (array_keys($items) as $asset) {
      $cacheability->addCacheTags(['acquia-dam-asset:' . $asset]);
    }
    return [
      'items' => $items,
      'title' => (string) $snapshot['title'],
      'synced' => (int) $snapshot['fetched'],
      'missing' => !empty($snapshot['missing']),
      'pending' => FALSE,
    ];
  }

  /**
   * A DAM metadata value as text (several values joined with ", ").
   */
  public static function meta(array $item, string $field): string {
    return implode(', ', (array) ($item['meta'][$field] ?? []));
  }

}
