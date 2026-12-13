<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Psr\Log\LoggerInterface;

/**
 * Fetches a collection's full membership and publishes it when complete.
 *
 * Membership is read the way Widen links it from the collection itself:
 * GET /v2/assets/search?query=acn:({title}) (100 a page). The new copy is
 * published only when every page was read and the number of assets matches
 * the DAM's total; a failed or partial read keeps the last good copy. A
 * collection that the DAM no longer lists (deleted) and one that is
 * confirmed empty are published as empty. Assets themselves are never
 * deleted here, and no media entities are created.
 */
class CollectionSync {

  /**
   * Search page size (the Widen maximum).
   */
  const PAGE = 100;

  /**
   * The cache tag of one collection's listings.
   */
  public static function tag(string $id): string {
    return 'meck-dam-collection:' . $id;
  }

  public function __construct(
    protected CollectionDirectory $directory,
    protected SnapshotStore $store,
    protected AcquiaDamClientFactory $clientFactory,
    protected LockBackendInterface $lock,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected TimeInterface $time,
    protected LoggerInterface $logger,
  ) {}

  /**
   * Syncs one collection.
   *
   * @return array{result: string, count: int|null, changed: bool, error: string}
   *   result: "ok", "unchanged", "missing" (collection deleted in the DAM),
   *   "locked" (another run is busy with it) or "failed".
   */
  public function sync(string $id): array {
    $lock = 'meck_dam_collections:sync:' . $id;
    if (!$this->lock->acquire($lock, 300)) {
      return ['result' => 'locked', 'count' => NULL, 'changed' => FALSE, 'error' => ''];
    }
    $now = $this->time->getCurrentTime();
    $this->store->setStatus($id, ['last_attempt' => $now]);
    try {
      // The list of collections is cached for 15 minutes (10 API calls to
      // read 991 collections); get() reads it again when the ID is missing.
      $collection = $this->directory->get($id);
      $items = $collection !== NULL ? $this->fetch($collection['title']) : [];
      // No files under the cached title, but the copy has some: the
      // collection may have been renamed. Read the list again and retry.
      if ($collection !== NULL && !$items && !empty($this->store->snapshot($id)['items'])) {
        $collection = $this->directory->get($id, TRUE);
        $items = $collection !== NULL ? $this->fetch($collection['title']) : [];
      }
      if ($collection === NULL) {
        // The full list was read and the collection is not in it: deleted
        // (or no longer shared with the site's DAM user). Confirmed empty.
        $changed = $this->publish($id, '', [], TRUE);
        $this->store->setStatus($id, ['last_success' => $now, 'count' => 0, 'error' => 'The collection is no longer in the DAM.', 'failures' => 0]);
        return ['result' => 'missing', 'count' => 0, 'changed' => $changed, 'error' => ''];
      }
      $changed = $this->publish($id, $collection['title'], $items, FALSE);
      $this->store->setStatus($id, ['last_success' => $now, 'count' => count($items), 'error' => '', 'title' => $collection['title'], 'failures' => 0]);
      return ['result' => $changed ? 'ok' : 'unchanged', 'count' => count($items), 'changed' => $changed, 'error' => ''];
    }
    catch (\Throwable $e) {
      $message = static::safeMessage($e);
      $failures = (int) ($this->store->status($id)['failures'] ?? 0) + 1;
      $this->store->setStatus($id, ['error' => $message, 'failures' => $failures]);
      $this->logger->warning('DAM collection @id was not synced (the last good copy stays): @msg', ['@id' => $id, '@msg' => $message]);
      return ['result' => 'failed', 'count' => NULL, 'changed' => FALSE, 'error' => $message];
    }
    finally {
      $this->lock->release($lock);
    }
  }

  /**
   * Every asset in the collection, keyed by asset ID.
   *
   * @throws \RuntimeException
   *   When the pages do not add up to the DAM's total.
   */
  public function fetch(string $title): array {
    $client = $this->clientFactory->getSiteClient();
    $query = 'acn:({' . str_replace(['{', '}'], '', $title) . '})';
    $items = [];
    $offset = 0;
    $total = NULL;
    do {
      $page = $client->search($query, 'created_date', self::PAGE, $offset, ['embeds', 'file_properties', 'metadata', 'security']);
      if (!is_array($page) || !isset($page['items']) || !is_array($page['items'])) {
        throw new \RuntimeException('The DAM answered a collection page without items.');
      }
      $page_total = (int) ($page['total_count'] ?? -1);
      if ($total !== NULL && $page_total !== $total) {
        throw new \RuntimeException('The collection changed while it was being read; trying again next run.');
      }
      $total = $page_total;
      foreach ($page['items'] as $raw) {
        $item = static::item($raw);
        if ($item !== NULL) {
          $items[$item['asset_id']] = $item;
        }
      }
      $offset += self::PAGE;
    } while ($page['items'] && $offset < $total);
    if ($total < 0 || count($items) !== $total) {
      throw new \RuntimeException(sprintf('Read %d of %d assets; the last good copy stays.', count($items), max(0, (int) $total)));
    }
    return $items;
  }

  /**
   * Saves the copy and invalidates its listings when anything changed.
   *
   * @return bool
   *   TRUE when the copy changed.
   */
  protected function publish(string $id, string $title, array $items, bool $missing): bool {
    ksort($items);
    $hash = hash('sha256', serialize([$title, $items, $missing]));
    $old = $this->store->snapshot($id);
    if ($old !== NULL && ($old['hash'] ?? '') === $hash) {
      return FALSE;
    }
    $this->store->saveSnapshot([
      'id' => $id,
      'title' => $title,
      'items' => $items,
      'fetched' => $this->time->getCurrentTime(),
      'hash' => $hash,
      'missing' => $missing,
    ]);
    // Listings carry this tag (and their assets' tags); a purge module that
    // follows core cache tags passes it on to Varnish or the CDN.
    $tags = [static::tag($id)];
    foreach (array_unique(array_merge(array_keys($old['items'] ?? []), array_keys($items))) as $asset) {
      $tags[] = 'acquia-dam-asset:' . $asset;
    }
    $this->invalidator->invalidateTags($tags);
    return TRUE;
  }

  /**
   * One asset of a search answer, reduced to what listings need.
   *
   * @return array|null
   *   NULL for an answer without an ID.
   */
  public static function item(array $raw): ?array {
    $id = (string) ($raw['id'] ?? '');
    if ($id === '') {
      return NULL;
    }
    $filename = (string) ($raw['filename'] ?? '');
    $fields = (array) ($raw['metadata']['fields'] ?? []);
    $meta = [];
    foreach ($fields as $key => $values) {
      $values = array_values(array_filter(array_map(static fn($v): string => is_scalar($v) ? trim((string) $v) : '', (array) $values), 'strlen'));
      if ($values) {
        $meta[$key] = $values;
      }
    }
    $fp = (array) ($raw['file_properties'] ?? []);
    $img = (array) ($fp['image_properties'] ?? []);
    [$host, $code] = static::embedCode((array) ($raw['embeds'] ?? []));
    $version = (string) ($raw['version_id'] ?? '');
    return [
      'asset_id' => $id,
      'version_id' => $version,
      'filename' => $filename,
      'title' => static::titleFromFilename($filename),
      'format' => (string) ($fp['format'] ?? ''),
      'format_type' => (string) ($fp['format_type'] ?? ''),
      'bytes' => (int) ($fp['size_in_bytes'] ?? 0),
      'width' => (int) ($img['width'] ?? 0),
      'height' => (int) ($img['height'] ?? 0),
      'uploaded' => (string) ($raw['file_upload_date'] ?? ''),
      'updated' => (string) ($raw['last_update_date'] ?? ''),
      'released' => !empty($raw['released_and_not_expired']),
      'host' => $host,
      'code' => $code,
      // The original file, current version (the same address Acquia DAM's
      // acquia-dam:// stream gives).
      'url' => $host !== '' && $code !== '' ? 'https://' . $host . '/content/' . $code . '/original/' . rawurlencode($filename) . ($version !== '' ? '?v=' . rawurlencode($version) : '') : '',
      'meta' => $meta,
    ];
  }

  /**
   * The Widen host and embed code from an asset's embeds, or ['', ''].
   */
  public static function embedCode(array $embeds): array {
    foreach ($embeds as $embed) {
      $url = (string) ($embed['url'] ?? '');
      if (preg_match('#^https://([a-z0-9.-]+\.widen\.net)/(?:content|view/[a-z0-9_]+)/([a-z0-9]+)/#i', $url, $m)) {
        return [strtolower($m[1]), $m[2]];
      }
    }
    return ['', ''];
  }

  /**
   * A readable title from a file name: no extension, no underscores.
   */
  public static function titleFromFilename(string $filename): string {
    $name = preg_replace('/\.[A-Za-z0-9]{1,5}$/', '', $filename) ?? $filename;
    $name = trim(preg_replace('/\s+/u', ' ', str_replace('_', ' ', $name)) ?? $name);
    return $name !== '' ? $name : $filename;
  }

  /**
   * An error message for admins, without addresses, tokens or signatures.
   */
  public static function safeMessage(\Throwable $e): string {
    $short = (new \ReflectionClass($e))->getShortName();
    $msg = preg_replace('#https?://\S+#', '[address]', $e->getMessage()) ?? '';
    $msg = preg_replace('/(token|signature|authorization|key)=\S+/i', '$1=[hidden]', $msg) ?? $msg;
    return $short . ': ' . mb_substr(trim($msg), 0, 240);
  }

}
