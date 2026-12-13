<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Serialization\Json;
use Drupal\Core\Cache\CacheBackendInterface;

/**
 * The DAM account's collections: stable ID, current title and item count.
 *
 * Widen has no "get one collection" call (GET /v2/collections/{id} answers
 * 4xx), so a collection's current title is looked up by its ID in the full
 * list (GET /v2/collections?type=global, 100 a page). A block stores the ID,
 * so renaming a collection in Widen does not break it.
 */
class CollectionDirectory {

  /**
   * Cache ID of the list.
   */
  const CID = 'meck_dam_collections:directory';

  /**
   * How long the list is kept for the picker and title look-ups (seconds).
   */
  const TTL = 900;

  /**
   * Page size of GET /v2/collections (its maximum).
   */
  const PAGE = 100;

  public function __construct(
    protected AcquiaDamClientFactory $clientFactory,
    protected CacheBackendInterface $cache,
    protected TimeInterface $time,
  ) {}

  /**
   * All collections, keyed by ID: ['id', 'title', 'total_items'].
   *
   * @param bool $fresh
   *   TRUE to ask the DAM even if a cached list exists.
   *
   * @return array<string, array{id: string, title: string, total_items: int}>
   *   The list.
   *
   * @throws \RuntimeException
   *   When the full list could not be read (a partial list is never used).
   */
  public function all(bool $fresh = FALSE): array {
    if (!$fresh && ($cached = $this->cache->get(self::CID)) && is_array($cached->data)) {
      return $cached->data;
    }
    $client = $this->clientFactory->getSiteClient();
    $list = [];
    $offset = 0;
    $total = NULL;
    do {
      $response = $client->get('/v2/collections', ['query' => ['type' => 'global', 'limit' => self::PAGE, 'offset' => $offset]]);
      $data = Json::decode((string) $response->getBody());
      if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
        throw new \RuntimeException('The DAM answered the collection list without items.');
      }
      $total ??= (int) ($data['total_count'] ?? 0);
      foreach ($data['items'] as $item) {
        $id = (string) ($item['id'] ?? '');
        if ($id === '') {
          continue;
        }
        $list[$id] = [
          'id' => $id,
          'title' => trim((string) ($item['title'] ?? '')),
          'total_items' => (int) ($item['total_items'] ?? 0),
        ];
      }
      $offset += self::PAGE;
    } while ($data['items'] && $offset < $total);
    if (count($list) < $total) {
      throw new \RuntimeException(sprintf('The DAM listed %d of %d collections.', count($list), $total));
    }
    $this->cache->set(self::CID, $list, $this->time->getRequestTime() + self::TTL, ['meck-dam-collections:directory']);
    return $list;
  }

  /**
   * One collection by ID, or NULL when the account has no such collection.
   *
   * A cached list that lacks the ID is read again from the DAM before NULL
   * is returned, so a new collection is found at once.
   */
  public function get(string $id, bool $fresh = FALSE): ?array {
    $list = $this->all($fresh);
    if (!isset($list[$id]) && !$fresh) {
      $list = $this->all(TRUE);
    }
    return $list[$id] ?? NULL;
  }

  /**
   * Collections whose title contains every word of $q, best first.
   *
   * @return array<int, array{id: string, title: string, total_items: int}>
   *   At most $limit collections.
   */
  public function search(string $q, int $limit = 20): array {
    $words = array_filter(preg_split('/\s+/u', mb_strtolower(trim($q))) ?: []);
    $hits = [];
    foreach ($this->all() as $c) {
      $title = mb_strtolower($c['title']);
      foreach ($words as $w) {
        if (!str_contains($title, $w)) {
          continue 2;
        }
      }
      $hits[] = $c;
    }
    usort($hits, static fn(array $a, array $b): int => [!str_starts_with(mb_strtolower($a['title']), $words[0] ?? ''), $a['title']] <=> [!str_starts_with(mb_strtolower($b['title']), $words[0] ?? ''), $b['title']]);
    return array_slice($hits, 0, $limit);
  }

}
