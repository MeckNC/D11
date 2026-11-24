<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Suggestion;

/**
 * A suggestion source that can rank terms for a chosen time range.
 */
interface RangedSuggestionSourceInterface extends SuggestionSourceInterface {

  /**
   * The top search terms for the last $days days, most searched first.
   *
   * @return array<int, array{term: string, count: int}>
   *   Merged terms.
   *
   * @throws \Drupal\meck_hero_search\Ga4\Ga4Exception
   *   Plain-words problem (the caller shows or logs it).
   */
  public function fetchRange(int $days, int $limit = 25): array;

}
