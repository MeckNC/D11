<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;

/**
 * Site-wide list of SUGGESTED pills, kept apart from every block's pills.
 *
 * A suggestion is "pending" until an editor approves it in a Hero search
 * block (it is then copied into that block's pills) or dismisses it here.
 * Re-importing a term never changes a saved pill and never brings back a
 * dismissed term.
 *
 * Since 1.2.0 a block MAY read counts from here, but only when its editor
 * chose so: "Most popular first" (sorts the block's own pills by count) or
 * "Top N automatic" (shows the N most searched non-dismissed terms). Blocks
 * on "My order" with hand-picked pills (the default, and every block saved
 * before 1.2.0) never read this store. Every write invalidates CACHE_TAG.
 */
final class SuggestionStore {

  /**
   * Key-value collection.
   */
  public const COLLECTION = 'meck_hero_search.suggestions';

  /**
   * Most suggestions kept.
   */
  public const MAX = 50;

  /**
   * Cache tag of pages that show counts or automatic pills.
   */
  public const CACHE_TAG = 'meck_hero_search_suggestions';

  public function __construct(
    protected KeyValueFactoryInterface $keyValue,
    protected TimeInterface $time,
    protected ?CacheTagsInvalidatorInterface $invalidator = NULL,
  ) {}

  /**
   * Tells caches that counts or statuses changed.
   */
  protected function changed(): void {
    $this->invalidator?->invalidateTags([self::CACHE_TAG]);
  }

  /**
   * The count of a suggestion for a range of $days.
   *
   * The count for exactly that range when a re-rank for it ran (1.2.0
   * keeps one count per range); otherwise the latest count.
   */
  public static function countFor(array $row, int $days): int {
    $counts = $row['counts'] ?? [];
    if (is_array($counts) && isset($counts[$days])) {
      return max(0, (int) $counts[$days]);
    }
    return max(0, (int) ($row['count'] ?? 0));
  }

  /**
   * TRUE for terms that may be personal data (never shown automatically).
   *
   * E-mail addresses, and terms with 6 or more digits (phone, account,
   * case or parcel numbers someone typed into search).
   */
  public static function looksPrivate(string $term): bool {
    return str_contains($term, '@') || preg_match_all('/\d/', $term) >= 6;
  }

  /**
   * Counts for a range: key => count (only keys with a count above 0).
   */
  public function counts(int $days): array {
    $out = [];
    foreach ($this->all() as $key => $row) {
      $n = static::countFor($row, $days);
      if ($n > 0) {
        $out[$key] = $n;
      }
    }
    return $out;
  }

  /**
   * The N most searched terms for a range, for "Top N automatic".
   *
   * Dismissed terms are never returned, nor terms with no searches in the
   * range, nor terms that look like personal data (looksPrivate()).
   *
   * @return array<int, array{term: string, count: int}>
   *   Most searched first (ties: alphabetical).
   */
  public function top(int $days, int $n): array {
    $rows = [];
    foreach ($this->all() as $row) {
      $term = trim((string) ($row['term'] ?? ''));
      $count = static::countFor($row, $days);
      if (($row['status'] ?? '') === 'dismissed' || $term === '' || $count < 1 || static::looksPrivate($term)) {
        continue;
      }
      $rows[] = ['term' => $term, 'count' => $count];
    }
    usort($rows, static fn(array $a, array $b): int => [$b['count'], mb_strtolower($a['term'])] <=> [
      $a['count'],
      mb_strtolower($b['term']),
    ]);
    return array_slice($rows, 0, max(0, $n));
  }

  /**
   * The key for a term (case and space insensitive).
   */
  public static function key(string $term): string {
    return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $term)));
  }

  /**
   * Every stored suggestion, keyed by key().
   *
   * @return array<string, array{term: string, count: int, source: string, status: string, added: int}>
   *   Suggestions, most searched first.
   */
  public function all(): array {
    $rows = $this->keyValue->get(self::COLLECTION)->getAll();
    $rows = array_filter($rows, 'is_array');
    uasort($rows, static function (array $a, array $b): int {
      return [$b['count'] ?? 0, $a['term'] ?? ''] <=> [$a['count'] ?? 0, $b['term'] ?? ''];
    });
    return $rows;
  }

  /**
   * Pending suggestions only (never shown on the page).
   */
  public function pending(): array {
    return array_filter($this->all(), static fn(array $r): bool => ($r['status'] ?? '') === 'pending');
  }

  /**
   * Adds or refreshes terms. Dismissed terms stay dismissed.
   *
   * @param array<int, array{term: string, count?: int}> $terms
   *   Terms from a source or an import.
   * @param string $source
   *   Source id ("import", "ga4", "searchstax").
   *
   * @return int
   *   How many new pending suggestions were added.
   */
  public function add(array $terms, string $source): int {
    $store = $this->keyValue->get(self::COLLECTION);
    $added = 0;
    foreach (static::merge($terms) as $row) {
      $term = trim((string) preg_replace('/\s+/u', ' ', (string) ($row['term'] ?? '')));
      if ($term === '' || mb_strlen($term) > 100) {
        continue;
      }
      $key = static::key($term);
      $old = $store->get($key);
      $count = max(0, (int) ($row['count'] ?? 0));
      if (is_array($old)) {
        $old['count'] = max((int) ($old['count'] ?? 0), $count);
        $store->set($key, $old);
        continue;
      }
      if (count($store->getAll()) >= self::MAX) {
        break;
      }
      $store->set($key, [
        'term' => $term,
        'count' => $count,
        'source' => $source,
        'status' => 'pending',
        'added' => $this->time->getRequestTime(),
      ]);
      $added++;
    }
    $this->changed();
    return $added;
  }

  /**
   * Re-ranks one source's suggestions for a new time range.
   *
   * Counts from $source are replaced by the new counts (terms that no
   * longer appear drop to 0); new terms are added as pending. Status
   * (pending or dismissed) never changes, and no block's live pills are
   * read or written: approving is still the editor's step.
   *
   * @param array<int, array{term: string, count?: int}> $terms
   *   Terms for the range (merged here again, so callers may pass raw rows).
   * @param string $source
   *   Source id, for example "ga4".
   * @param int $days
   *   The range the counts are for.
   *
   * @return int
   *   How many new pending suggestions were added.
   */
  public function rerank(array $terms, string $source, int $days): int {
    $store = $this->keyValue->get(self::COLLECTION);
    $seen = [];
    $added = 0;
    foreach (static::merge($terms) as $row) {
      $term = $row['term'];
      if (mb_strlen($term) > 100) {
        continue;
      }
      $key = static::key($term);
      $seen[$key] = TRUE;
      $old = $store->get($key);
      if (is_array($old)) {
        $old['count'] = $row['count'];
        $old['counts'] = [$days => $row['count']] + (is_array($old['counts'] ?? NULL) ? $old['counts'] : []);
        $old['source'] = $source;
        $old['range_days'] = $days;
        $store->set($key, $old);
        continue;
      }
      if (count($store->getAll()) >= self::MAX) {
        continue;
      }
      $store->set($key, [
        'term' => $term,
        'count' => $row['count'],
        'source' => $source,
        'status' => 'pending',
        'added' => $this->time->getRequestTime(),
        'range_days' => $days,
        'counts' => [$days => $row['count']],
      ]);
      $added++;
    }
    foreach ($store->getAll() as $key => $old) {
      if (is_array($old) && ($old['source'] ?? '') === $source && !isset($seen[$key])) {
        $old['count'] = 0;
        $old['counts'] = [$days => 0] + (is_array($old['counts'] ?? NULL) ? $old['counts'] : []);
        $old['range_days'] = $days;
        $store->set($key, $old);
      }
    }
    $this->changed();
    return $added;
  }

  /**
   * Merges duplicate terms: trimmed, case-insensitive, counts added up.
   *
   * "Jobs", "jobs" and " jobs " are one term. The spelling shown is the
   * one searched most often (the first one seen on a tie).
   *
   * @param array<int, array{term: string, count?: int}> $rows
   *   Raw terms.
   *
   * @return array<int, array{term: string, count: int}>
   *   Merged terms, most searched first.
   */
  public static function merge(array $rows): array {
    $groups = [];
    foreach ($rows as $row) {
      $term = trim((string) preg_replace('/\s+/u', ' ', (string) ($row['term'] ?? '')));
      if ($term === '') {
        continue;
      }
      $count = max(0, (int) ($row['count'] ?? 0));
      $key = static::key($term);
      $groups[$key] ??= ['total' => 0, 'spellings' => [], 'order' => count($groups)];
      $groups[$key]['total'] += $count;
      $groups[$key]['spellings'][$term] = ($groups[$key]['spellings'][$term] ?? 0) + $count;
    }
    $out = [];
    foreach ($groups as $group) {
      $best = NULL;
      foreach ($group['spellings'] as $spelling => $n) {
        if ($best === NULL || $n > $group['spellings'][$best]) {
          $best = (string) $spelling;
        }
      }
      $out[] = ['term' => $best, 'count' => $group['total'], 'order' => $group['order']];
    }
    usort($out, static fn(array $a, array $b): int => [$b['count'], $a['order']] <=> [$a['count'], $b['order']]);
    return array_map(static fn(array $r): array => ['term' => $r['term'], 'count' => $r['count']], $out);
  }

  /**
   * Dismisses suggestions (they stay out of every block form).
   *
   * @param string[] $keys
   *   Keys from key().
   */
  public function dismiss(array $keys): void {
    $store = $this->keyValue->get(self::COLLECTION);
    foreach ($keys as $key) {
      $row = $store->get((string) $key);
      if (is_array($row)) {
        $row['status'] = 'dismissed';
        $store->set((string) $key, $row);
      }
    }
    $this->changed();
  }

  /**
   * Puts dismissed suggestions back to pending.
   */
  public function restore(array $keys): void {
    $store = $this->keyValue->get(self::COLLECTION);
    foreach ($keys as $key) {
      $row = $store->get((string) $key);
      if (is_array($row)) {
        $row['status'] = 'pending';
        $store->set((string) $key, $row);
      }
    }
    $this->changed();
  }

  /**
   * Parses pasted text or CSV: one term per line, optional count column.
   *
   * Reads GA4 "Search term" and SearchStax "Popular searches" exports:
   * comment lines (#), a header row and quoted values are skipped or
   * handled; the first column is the term, the first whole number after it
   * is the count.
   *
   * @return array<int, array{term: string, count: int}>
   *   Terms in file order.
   */
  public static function parse(string $text): array {
    $out = [];
    $lines = preg_split('/\R/u', $text) ?: [];
    foreach ($lines as $line) {
      if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
        continue;
      }
      $cells = str_getcsv($line, str_contains($line, "\t") ? "\t" : ',', '"', '');
      $term = trim((string) ($cells[0] ?? ''));
      if ($term === '' || preg_match('/^(search term|search terms|searchterm|query|keyword|term|popular search(es)?)$/i', $term)) {
        continue;
      }
      $count = 0;
      foreach (array_slice($cells, 1) as $cell) {
        $cell = str_replace([',', ' '], '', trim((string) $cell));
        if (preg_match('/^\d+$/', $cell)) {
          $count = (int) $cell;
          break;
        }
      }
      $out[] = ['term' => $term, 'count' => $count];
    }
    return $out;
  }

}
