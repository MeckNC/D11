<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * The saved copy of each source's items.
 *
 * Kept in key/value storage (not the cache), so clearing caches never
 * forces a SearchStax query. Rebuilt by cron inside the refresh window
 * (RefreshWindow), by "Refresh now" on the settings page, or by
 * drush meck-listing-filter:refresh. A failed rebuild keeps the last good copy.
 */
class Snapshot {

  public const COLLECTION = 'meck_listing_filter.snapshot';

  /**
   * Most items kept per source.
   */
  public const MAX_ITEMS = 5000;

  public function __construct(
    protected SourceManager $sources,
    protected KeyValueFactoryInterface $keyValueFactory,
    protected LockBackendInterface $lock,
    protected TimeInterface $time,
    protected ConfigFactoryInterface $configFactory,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * The cache tag of a source's listing pages.
   */
  public static function cacheTag(string $source): string {
    return 'meck_listing_filter:' . $source;
  }

  /**
   * A source's saved items and when they were built.
   *
   * With no copy yet, one is built now (once; a second visitor meanwhile
   * gets an empty list rather than a second query).
   *
   * @return array{items: array[], built: int, ok: bool, message: string}
   *   The snapshot.
   */
  public function get(string $source): array {
    $saved = $this->store()->get($source);
    if (!is_array($saved) || !isset($saved['items'])) {
      $this->refresh($source);
      $saved = $this->store()->get($source);
    }
    return (is_array($saved) ? $saved : []) + ['items' => [], 'built' => 0, 'ok' => FALSE, 'message' => ''];
  }

  /**
   * A source's saved items, never building one (for public endpoints).
   *
   * @return array[]
   *   The items; none when no copy has been built yet.
   */
  public function peek(string $source): array {
    $saved = $this->store()->get($source);
    return is_array($saved) ? array_values((array) ($saved['items'] ?? [])) : [];
  }

  /**
   * When each source was last built, and whether that worked.
   *
   * @return array<string, array{built: int, ok: bool, message: string, count: int}>
   *   Source id => status.
   */
  public function status(): array {
    $out = [];
    foreach (array_keys($this->sources->all()) as $id) {
      $saved = $this->store()->get($id);
      $out[$id] = [
        'built' => (int) ($saved['built'] ?? 0),
        'ok' => (bool) ($saved['ok'] ?? FALSE),
        'message' => (string) ($saved['message'] ?? ''),
        'count' => count((array) ($saved['items'] ?? [])),
      ];
    }
    return $out;
  }

  /**
   * The refresh schedule from the settings.
   */
  public function window(): RefreshWindow {
    return RefreshWindow::fromSettings((array) $this->configFactory->get('meck_listing_filter.settings')->get('refresh'));
  }

  /**
   * Rebuilds every source that is due (cron).
   *
   * @return string[]
   *   The sources rebuilt.
   */
  public function refreshDue(): array {
    $now = $this->time->getCurrentTime();
    $window = $this->window();
    $done = [];
    foreach (array_keys($this->sources->all()) as $id) {
      $saved = $this->store()->get($id);
      // The last attempt counts, so a failing index is not retried on
      // every cron run.
      $last = max((int) ($saved['built'] ?? 0), (int) ($saved['attempted'] ?? 0));
      if ($window->isDue($now, is_array($saved) ? $last : 0)) {
        $this->refresh($id);
        $done[] = $id;
      }
    }
    return $done;
  }

  /**
   * Rebuilds one source now.
   *
   * @return bool
   *   TRUE when a new copy was saved.
   */
  public function refresh(string $id): bool {
    $source = $this->sources->get($id);
    if (!$source) {
      return FALSE;
    }
    $lock = 'meck_listing_filter:' . $id;
    if (!$this->lock->acquire($lock, 120)) {
      return FALSE;
    }
    $store = $this->store();
    $saved = $store->get($id);
    $saved = is_array($saved) ? $saved : [];
    $now = $this->time->getCurrentTime();
    try {
      $items = array_slice(array_values(array_filter($source->items(), 'is_array')), 0, self::MAX_ITEMS);
      // The index answering with nothing is far more likely an outage than
      // every item being unpublished at once.
      if (!$items && !empty($saved['items'])) {
        throw new \RuntimeException('the index returned no items');
      }
      $changed = ($saved['items'] ?? NULL) !== $items;
      $store->set($id, [
        'items' => $items,
        'built' => $now,
        'attempted' => $now,
        'ok' => TRUE,
        'message' => count($items) . ' items',
      ]);
      if ($changed) {
        $this->invalidator->invalidateTags([static::cacheTag($id)]);
      }
      return TRUE;
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('meck_listing_filter')->warning('Could not rebuild the @s listing: @m. The last good copy is kept.', [
        '@s' => $id,
        '@m' => $e->getMessage(),
      ]);
      $store->set($id, [
        'items' => (array) ($saved['items'] ?? []),
        'built' => (int) ($saved['built'] ?? 0),
        'attempted' => $now,
        'ok' => FALSE,
        'message' => $e->getMessage(),
      ]);
      return FALSE;
    }
    finally {
      $this->lock->release($lock);
    }
  }

  /**
   * The key/value store.
   */
  protected function store(): KeyValueStoreInterface {
    return $this->keyValueFactory->get(self::COLLECTION);
  }

}
