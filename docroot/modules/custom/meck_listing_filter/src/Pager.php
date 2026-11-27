<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search;

/**
 * The numbered pager from the Figma: First, Back, 1 2 3 … 25, Next, Last.
 */
final class Pager {

  /**
   * Pager links.
   *
   * @param int $page
   *   The current page, from 0.
   * @param int $pages
   *   How many pages.
   * @param int $around
   *   Page numbers shown each side of the current one.
   *
   * @return array[]
   *   Each: type (first, back, page, gap, next, last), page (0-based target;
   *   NULL for a gap), label, current (bool), disabled (bool).
   */
  public static function links(int $page, int $pages, int $around = 2): array {
    if ($pages <= 1) {
      return [];
    }
    $page = min(max(0, $page), $pages - 1);
    $last = $pages - 1;
    $out = [
      static::link('first', 0, 'First', FALSE, $page === 0),
      static::link('back', max(0, $page - 1), 'Back', FALSE, $page === 0),
    ];
    $numbers = [0, $last];
    for ($p = $page - $around; $p <= $page + $around; $p++) {
      if ($p >= 0 && $p <= $last) {
        $numbers[] = $p;
      }
    }
    $numbers = array_values(array_unique($numbers));
    sort($numbers);
    $previous = NULL;
    foreach ($numbers as $p) {
      if ($previous !== NULL && $p - $previous > 1) {
        // One missing page is shown as its number; more as a gap.
        if ($p - $previous === 2) {
          $out[] = static::link('page', $p - 1, (string) $p);
        }
        else {
          $out[] = static::link('gap', NULL, '…', FALSE, TRUE);
        }
      }
      $out[] = static::link('page', $p, (string) ($p + 1), $p === $page);
      $previous = $p;
    }
    $out[] = static::link('next', min($last, $page + 1), 'Next', FALSE, $page === $last);
    $out[] = static::link('last', $last, 'Last', FALSE, $page === $last);
    return $out;
  }

  /**
   * One pager link.
   */
  protected static function link(string $type, ?int $page, string $label, bool $current = FALSE, bool $disabled = FALSE): array {
    return [
      'type' => $type,
      'page' => $page,
      'label' => $label,
      'current' => $current,
      'disabled' => $disabled,
    ];
  }

}
