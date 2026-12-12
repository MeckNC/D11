<?php

namespace Drupal\meck_component_base;

/**
 * Picks a card grid's column count from its number of cards.
 *
 * 1.6.11 (Mike, Dec. 12, 2026, #988): a grid whose last row would hold one
 * lone card gets one column more or one fewer, whichever leaves no orphan:
 * 7 cards in 3 columns become 4 + 3, 4 cards in 3 columns become 2 + 2,
 * 5 cards in 4 columns become 3 + 2. A short last row of 2 or more is fine
 * (the grids center it). The editor's choice is kept when no nearby count
 * helps (13 cards in 3 columns).
 */
final class GridColumns {

  /**
   * The balanced column count.
   *
   * @param int $columns
   *   The configured cards per row (2 or more; 1 is returned as is).
   * @param int $count
   *   The number of cards.
   * @param int $max
   *   The most columns the grid allows.
   *
   * @return int
   *   The column count to render.
   */
  public static function balanced(int $columns, int $count, int $max = 4): int {
    if ($columns < 2 || $count <= $columns || $count % $columns !== 1) {
      return $columns;
    }
    $fewer = $columns - 1;
    $more = $columns + 1;
    $fits = static function (int $c) use ($count): bool {
      return $count % $c !== 1;
    };
    $candidates = [];
    // One card more than a row: two even rows (4 in 3 -> 2 + 2) beat one
    // wide row of narrow cards.
    if ($count === $more && $fewer >= 2 && $count % $fewer === 0) {
      $candidates[] = $fewer;
    }
    // Wide grids (4+) step down; narrow ones step up (7 in 3 -> 4 + 3).
    if ($columns >= 4) {
      array_push($candidates, $fewer, $more);
    }
    else {
      array_push($candidates, $more, $fewer);
    }
    foreach ($candidates as $c) {
      if ($c >= 2 && $c <= max($max, $columns) && $fits($c)) {
        return $c;
      }
    }
    return $columns;
  }

}
