<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\meck_hero_search\Suggestion\SuggestionStore;

/**
 * The pills a block shows, per its "Sort pills" and "Top N" settings (1.2.0).
 *
 * - Pick pills by hand + My order (default; every block saved before
 *   1.2.0): the saved pills in the saved order. The store is NOT read.
 * - Pick pills by hand + Most popular first: the saved pills, most searched
 *   first for the block's range (ties and terms with no count keep the saved
 *   order). The saved order itself is never changed.
 * - Top N automatic: the N most searched terms for the block's range, as
 *   search pills. Dismissed terms are never shown (SuggestionStore::top()).
 *   The saved pills are kept for when the editor switches back.
 */
final class HeroPills {

  /**
   * TRUE when the block's pills depend on the suggestion store.
   */
  public static function readsStore(array $data): bool {
    return $data['pills_source'] === 'auto' || $data['pills_sort'] === 'popular';
  }

  /**
   * The range of a block: its own, or the site default.
   */
  public static function days(array $data, int $default): int {
    return $data['range_days'] !== '' ? (int) $data['range_days'] : $default;
  }

  /**
   * The pills to show (HeroSearchData::cleanPills() shape).
   */
  public static function shown(array $data, SuggestionStore $store, int $days): array {
    if (!static::readsStore($data)) {
      return $data['pills'];
    }
    if ($data['pills_source'] === 'auto') {
      $out = [];
      foreach ($store->top($days, (int) $data['auto_count']) as $row) {
        $out[] = static::termPill($row['term']);
      }
      return $out;
    }
    return static::sortByCount($data['pills'], $store->counts($days));
  }

  /**
   * Pills sorted by count, most first; stable for ties.
   *
   * @param array $pills
   *   Clean pills.
   * @param array $counts
   *   SuggestionStore key => count.
   */
  public static function sortByCount(array $pills, array $counts): array {
    $rows = [];
    foreach (array_values($pills) as $i => $pill) {
      $key = SuggestionStore::key($pill['type'] === 'term' && $pill['term'] !== '' ? $pill['term'] : $pill['label']);
      $rows[] = [$counts[$key] ?? 0, $i, $pill];
    }
    usort($rows, static fn(array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
    return array_column($rows, 2);
  }

  /**
   * A search pill for a term ("pay taxes" => "Pay taxes").
   */
  public static function termPill(string $term): array {
    return [
      'label' => mb_strtoupper(mb_substr($term, 0, 1)) . mb_substr($term, 1),
      'type' => 'term',
      'term' => $term,
      'link' => '',
    ];
  }

}
