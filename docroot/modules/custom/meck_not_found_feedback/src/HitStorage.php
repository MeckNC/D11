<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;

/**
 * Reads and writes the meck_404_hit and meck_404_url tables.
 */
class HitStorage {

  public const TABLE = 'meck_404_hit';
  public const URL_TABLE = 'meck_404_url';

  /**
   * Cache tag for report pages.
   */
  public const LIST_TAG = 'meck_not_found_feedback_list';

  /**
   * Referrer types.
   */
  public const REF_NONE = 0;
  public const REF_INTERNAL = 1;
  public const REF_EXTERNAL = 2;

  /**
   * Who saved the hit.
   */
  public const SOURCE_SERVER = 1;
  public const SOURCE_BROWSER = 2;

  /**
   * Report status filter values.
   */
  public const STATUSES = ['open', 'fixed', 'ignored', 'all'];

  public function __construct(
    protected Connection $db,
    protected TimeInterface $time,
  ) {}

  /**
   * Saves a hit and returns its ID.
   */
  public function insert(array $row): int {
    $row += [
      'url_hash' => '',
      'path' => '',
      'query' => '',
      'referrer' => '',
      'ref_host' => '',
      'ref_type' => self::REF_NONE,
      'source' => self::SOURCE_SERVER,
      'confirmed' => 0,
      'created' => $this->time->getRequestTime(),
    ];
    return (int) $this->db->insert(self::TABLE)->fields($row)->execute();
  }

  /**
   * One hit, or NULL.
   */
  public function load(int $id): ?object {
    $row = $this->db->select(self::TABLE, 'h')->fields('h')->condition('id', $id)->execute()->fetchObject();
    return $row ?: NULL;
  }

  /**
   * Marks a hit as seen by a browser. FALSE when it already was.
   */
  public function confirm(int $id): bool {
    return $this->db->update(self::TABLE)
      ->fields(['confirmed' => 1])
      ->condition('id', $id)
      ->condition('confirmed', 0)
      ->execute() > 0;
  }

  /**
   * Newest server hit for an address not yet seen by a browser.
   */
  public function findUnconfirmed(string $hash, int $since): ?int {
    $id = $this->db->select(self::TABLE, 'h')
      ->fields('h', ['id'])
      ->condition('url_hash', $hash)
      ->condition('confirmed', 0)
      ->condition('source', self::SOURCE_SERVER)
      ->condition('created', $since, '>=')
      ->orderBy('id', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchField();
    return $id ? (int) $id : NULL;
  }

  /**
   * Adds the visitor's comment to a hit, once. FALSE when it has one.
   */
  public function addComment(int $id, string $comment): bool {
    $done = $this->db->update(self::TABLE)
      ->fields(['comment' => $comment, 'commented' => $this->time->getRequestTime()])
      ->condition('id', $id)
      ->condition('commented', 0)
      ->execute() > 0;
    if ($done) {
      Cache::invalidateTags([self::LIST_TAG]);
    }
    return $done;
  }

  /**
   * Broken addresses matching the filters, most hits first.
   *
   * @param array $f
   *   Filters: from, to (timestamps), q, internal (bool), comments (bool),
   *   status (open, fixed, ignored, all).
   *
   * @return array<string, array>
   *   Keyed by url_hash: hash, path, query, hits, internal, comments, first,
   *   last, fixed, ignored, status.
   */
  public function groups(array $f): array {
    $args = [':from' => (int) $f['from'], ':to' => (int) $f['to']];
    $where = 'h.created BETWEEN :from AND :to';
    if (($f['q'] ?? '') !== '') {
      $args[':q'] = '%' . $this->db->escapeLike((string) $f['q']) . '%';
      $where .= ' AND h.url_hash IN (SELECT q.url_hash FROM {' . self::TABLE . '} q WHERE q.created BETWEEN :from AND :to AND (q.path LIKE :q OR q.query LIKE :q OR q.comment LIKE :q))';
    }
    $having = [];
    if (!empty($f['internal'])) {
      $having[] = 'SUM(CASE WHEN h.ref_type = 1 THEN 1 ELSE 0 END) > 0';
    }
    if (!empty($f['comments'])) {
      $having[] = 'SUM(CASE WHEN h.commented > 0 THEN 1 ELSE 0 END) > 0';
    }
    $sql = 'SELECT h.url_hash, MAX(h.path) AS path, MAX(h.query) AS query, COUNT(*) AS hits, '
      . 'SUM(CASE WHEN h.ref_type = 1 THEN 1 ELSE 0 END) AS internal, '
      . 'SUM(CASE WHEN h.commented > 0 THEN 1 ELSE 0 END) AS comments, '
      . 'MIN(h.created) AS first_seen, MAX(h.created) AS last_seen '
      . 'FROM {' . self::TABLE . '} h WHERE ' . $where . ' GROUP BY h.url_hash'
      . ($having ? ' HAVING ' . implode(' AND ', $having) : '');
    $rows = [];
    foreach ($this->db->query($sql, $args) as $r) {
      $rows[$r->url_hash] = [
        'hash' => (string) $r->url_hash,
        'path' => (string) $r->path,
        'query' => (string) $r->query,
        'hits' => (int) $r->hits,
        'internal' => (int) $r->internal,
        'comments' => (int) $r->comments,
        'first' => (int) $r->first_seen,
        'last' => (int) $r->last_seen,
        'fixed' => 0,
        'ignored' => 0,
        'status' => 'open',
      ];
    }
    if ($rows) {
      foreach (array_chunk(array_keys($rows), 500) as $chunk) {
        foreach ($this->db->select(self::URL_TABLE, 'u')->fields('u')->condition('url_hash', $chunk, 'IN')->execute() as $u) {
          $r = &$rows[$u->url_hash];
          $r['fixed'] = (int) $u->fixed;
          $r['ignored'] = (int) $u->ignored;
          $r['status'] = self::status($r['ignored'], $r['fixed'], $this->lastHit($u->url_hash));
          unset($r);
        }
      }
    }
    $status = (string) ($f['status'] ?? 'open');
    if ($status !== 'all') {
      $rows = array_filter($rows, static fn ($r) => $r['status'] === $status);
    }
    uasort($rows, static fn ($a, $b) => [$b['hits'], $b['last']] <=> [$a['hits'], $a['last']]);
    return $rows;
  }

  /**
   * open, fixed or ignored. Fixed lasts until a newer hit arrives.
   */
  public static function status(int $ignored, int $fixed, int $last): string {
    if ($ignored) {
      return 'ignored';
    }
    return $fixed && $last <= $fixed ? 'fixed' : 'open';
  }

  /**
   * Time of the newest hit for an address (any date), or 0.
   */
  public function lastHit(string $hash): int {
    return (int) $this->db->query('SELECT MAX(created) FROM {' . self::TABLE . '} WHERE url_hash = :h', [':h' => $hash])->fetchField();
  }

  /**
   * Linking pages per address, most hits first.
   *
   * External referrers are grouped by host; internal ones by page.
   *
   * @param string[] $hashes
   *   Addresses.
   * @param int|null $from
   *   Only hits from this time (NULL: all).
   * @param int|null $to
   *   Only hits up to this time (NULL: all).
   * @param int $limit
   *   Most referrers per address (0: all).
   *
   * @return array<string, array>
   *   Keyed by url_hash: lists of referrer, host, type, hits, comments.
   */
  public function referrers(array $hashes, ?int $from = NULL, ?int $to = NULL, int $limit = 3): array {
    $out = [];
    foreach (array_chunk(array_values($hashes), 200) as $chunk) {
      $q = $this->db->select(self::TABLE, 'h');
      $q->addField('h', 'url_hash');
      $q->addField('h', 'ref_type');
      $q->addExpression("CASE WHEN h.ref_type = 2 THEN '' ELSE h.referrer END", 'ref');
      $q->addField('h', 'ref_host');
      $q->addExpression('COUNT(*)', 'hits');
      $q->addExpression('SUM(CASE WHEN h.commented > 0 THEN 1 ELSE 0 END)', 'comments');
      $q->condition('h.url_hash', $chunk, 'IN');
      if ($from !== NULL) {
        $q->condition('h.created', [$from, $to ?? PHP_INT_MAX], 'BETWEEN');
      }
      $q->groupBy('h.url_hash')->groupBy('h.ref_type')->groupBy('ref')->groupBy('h.ref_host');
      $q->orderBy('hits', 'DESC');
      foreach ($q->execute() as $r) {
        $list = &$out[$r->url_hash];
        $list[] = [
          'referrer' => (string) $r->ref,
          'host' => (string) $r->ref_host,
          'type' => (int) $r->ref_type,
          'hits' => (int) $r->hits,
          'comments' => (int) $r->comments,
        ];
        unset($list);
      }
    }
    foreach ($out as $hash => $list) {
      usort($list, static fn ($a, $b) => $b['hits'] <=> $a['hits']);
      $out[$hash] = $limit ? array_slice($list, 0, $limit) : $list;
    }
    return $out;
  }

  /**
   * Totals for one address (all saved hits).
   *
   * @return array{hits: int, internal: int, comments: int, first: int, last: int, path: string, query: string}|null
   *   Totals, or NULL when there are no hits.
   */
  public function urlTotals(string $hash): ?array {
    $r = $this->db->query('SELECT MAX(path) AS path, MAX(query) AS query, COUNT(*) AS hits, SUM(CASE WHEN ref_type = 1 THEN 1 ELSE 0 END) AS internal, SUM(CASE WHEN commented > 0 THEN 1 ELSE 0 END) AS comments, MIN(created) AS first_seen, MAX(created) AS last_seen FROM {' . self::TABLE . '} WHERE url_hash = :h', [':h' => $hash])->fetchObject();
    if (!$r || !(int) $r->hits) {
      return NULL;
    }
    return [
      'hits' => (int) $r->hits,
      'internal' => (int) $r->internal,
      'comments' => (int) $r->comments,
      'first' => (int) $r->first_seen,
      'last' => (int) $r->last_seen,
      'path' => (string) $r->path,
      'query' => (string) $r->query,
    ];
  }

  /**
   * Comments for one address, newest first.
   */
  public function comments(string $hash, int $limit = 0): array {
    $q = $this->db->select(self::TABLE, 'h')
      ->fields('h', ['id', 'comment', 'commented', 'referrer', 'ref_type', 'ref_host', 'created'])
      ->condition('url_hash', $hash)
      ->condition('commented', 0, '>')
      ->orderBy('commented', 'DESC')
      ->orderBy('id', 'DESC');
    if ($limit) {
      $q->range(0, $limit);
    }
    return $q->execute()->fetchAll();
  }

  /**
   * Hits for the CSV export, oldest first, in batches.
   *
   * @param string[]|null $hashes
   *   Only these addresses (NULL: all).
   */
  public function iterate(?array $hashes, ?int $from = NULL, ?int $to = NULL): \Generator {
    if ($hashes === []) {
      return;
    }
    $last = 0;
    while (TRUE) {
      $q = $this->db->select(self::TABLE, 'h')
        ->fields('h', ['id', 'path', 'query', 'referrer', 'ref_type', 'comment', 'created'])
        ->condition('id', $last, '>')
        ->orderBy('id')
        ->range(0, 1000);
      if ($from !== NULL) {
        $q->condition('created', [$from, $to ?? PHP_INT_MAX], 'BETWEEN');
      }
      if ($hashes !== NULL && count($hashes) <= 1000) {
        $q->condition('url_hash', $hashes, 'IN');
      }
      $rows = $q->execute()->fetchAll();
      if (!$rows) {
        return;
      }
      $keep = $hashes !== NULL && count($hashes) > 1000 ? array_flip($hashes) : NULL;
      foreach ($rows as $r) {
        $last = (int) $r->id;
        if ($keep !== NULL && !isset($keep[HitRecorder::hash((string) $r->path, (string) $r->query)])) {
          continue;
        }
        yield $r;
      }
    }
  }

  /**
   * Fixed / ignored record for an address, or NULL.
   */
  public function urlState(string $hash): ?object {
    $r = $this->db->select(self::URL_TABLE, 'u')->fields('u')->condition('url_hash', $hash)->execute()->fetchObject();
    return $r ?: NULL;
  }

  /**
   * Marks an address as fixed (TRUE) or open again (FALSE).
   */
  public function setFixed(string $hash, string $path, string $query, bool $fixed): void {
    // key() last: insertFields() replaces the insert values, key included.
    $this->db->merge(self::URL_TABLE)
      ->insertFields(['url_hash' => $hash, 'path' => $path, 'query' => $query, 'fixed' => $fixed ? $this->time->getRequestTime() : 0, 'ignored' => 0])
      ->updateFields(['fixed' => $fixed ? $this->time->getRequestTime() : 0])
      ->key('url_hash', $hash)
      ->execute();
    $this->cleanUrlRows();
    Cache::invalidateTags([self::LIST_TAG]);
  }

  /**
   * Sets the ignored flag of an address.
   */
  public function setIgnored(string $hash, string $path, string $query, bool $ignored): void {
    // key() last: insertFields() replaces the insert values, key included.
    $this->db->merge(self::URL_TABLE)
      ->insertFields(['url_hash' => $hash, 'path' => $path, 'query' => $query, 'fixed' => 0, 'ignored' => $ignored ? $this->time->getRequestTime() : 0])
      ->updateFields(['ignored' => $ignored ? $this->time->getRequestTime() : 0])
      ->key('url_hash', $hash)
      ->execute();
    $this->cleanUrlRows();
    Cache::invalidateTags([self::LIST_TAG]);
  }

  /**
   * Re-applies the ignore list to the ignored flags (after settings change).
   *
   * @param callable $is_ignored
   *   fn(string $path): bool.
   */
  public function syncIgnored(callable $is_ignored): void {
    // Addresses with saved hits or a record.
    $paths = $this->db->query('SELECT url_hash, MAX(path) AS path, MAX(query) AS query FROM {' . self::TABLE . '} GROUP BY url_hash')->fetchAllAssoc('url_hash');
    foreach ($this->db->select(self::URL_TABLE, 'u')->fields('u')->execute() as $u) {
      $paths[$u->url_hash] = $u;
    }
    $now = $this->time->getRequestTime();
    foreach ($paths as $hash => $p) {
      $want = $is_ignored((string) $p->path);
      $state = $this->urlState((string) $hash);
      $has = $state && $state->ignored;
      if ($want && !$has) {
        $this->db->merge(self::URL_TABLE)
          ->insertFields(['url_hash' => $hash, 'path' => $p->path, 'query' => $p->query, 'fixed' => 0, 'ignored' => $now])
          ->updateFields(['ignored' => $now])->key('url_hash', $hash)->execute();
      }
      elseif (!$want && $has) {
        $this->db->update(self::URL_TABLE)->fields(['ignored' => 0])->condition('url_hash', $hash)->execute();
      }
    }
    $this->cleanUrlRows();
    Cache::invalidateTags([self::LIST_TAG]);
  }

  /**
   * Deletes records that are neither fixed nor ignored.
   */
  protected function cleanUrlRows(): void {
    $this->db->delete(self::URL_TABLE)->condition('fixed', 0)->condition('ignored', 0)->execute();
  }

  /**
   * Deletes hits older than a time. Returns the number deleted.
   */
  public function purge(int $before): int {
    $n = (int) $this->db->delete(self::TABLE)->condition('created', $before, '<')->execute();
    // Fixed records whose hits are all gone are no longer needed. Ignored
    // ones are kept as long as the path is on the ignore list.
    $this->db->query('DELETE FROM {' . self::URL_TABLE . '} WHERE ignored = 0 AND url_hash NOT IN (SELECT url_hash FROM {' . self::TABLE . '})');
    if ($n) {
      Cache::invalidateTags([self::LIST_TAG]);
    }
    return $n;
  }

  /**
   * Count of hits older than a time.
   */
  public function countBefore(int $before): int {
    return (int) $this->db->query('SELECT COUNT(*) FROM {' . self::TABLE . '} WHERE created < :t', [':t' => $before])->fetchField();
  }

  /**
   * Totals since a time, for Drush and the weekly email.
   *
   * @return array{hits: int, urls: int, internal: int, comments: int}
   *   Totals.
   */
  public function totalsSince(int $since): array {
    $r = $this->db->query('SELECT COUNT(*) AS hits, COUNT(DISTINCT url_hash) AS urls, SUM(CASE WHEN ref_type = 1 THEN 1 ELSE 0 END) AS internal, SUM(CASE WHEN commented > 0 THEN 1 ELSE 0 END) AS comments FROM {' . self::TABLE . '} WHERE created >= :t', [':t' => $since])->fetchObject();
    return [
      'hits' => (int) ($r->hits ?? 0),
      'urls' => (int) ($r->urls ?? 0),
      'internal' => (int) ($r->internal ?? 0),
      'comments' => (int) ($r->comments ?? 0),
    ];
  }

}
