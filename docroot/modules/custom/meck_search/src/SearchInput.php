<?php

declare(strict_types=1);

namespace Drupal\meck_search;

use Drupal\search_api\Plugin\views\query\SearchApiQuery;
use Drupal\views\ViewExecutable;

/**
 * The search page runs a query only when there are search words (1.9.0).
 *
 * Opening /search, or submitting the box empty (?keyword=), ran a match-all
 * query against SearchStax, so bots could run up the query count without
 * typing anything. The view's own "input required" option cannot catch the
 * empty box: it counts ?keyword= as input.
 */
final class SearchInput {

  /**
   * The search view's keyword parameter.
   */
  public const PARAM = 'keyword';

  /**
   * Whether a keyword value holds no search words.
   */
  public static function isBlank(mixed $value): bool {
    if (!is_string($value)) {
      return TRUE;
    }
    return trim((string) preg_replace('/[\s\p{Z}]+/u', ' ', $value)) === '';
  }

  /**
   * Whether this run of the search view has no search words.
   */
  public static function viewHasNoKeyword(ViewExecutable $view): bool {
    return $view->id() === 'search' && self::isBlank($view->getExposedInput()[self::PARAM] ?? NULL);
  }

  /**
   * Stops a search view run with no search words before it reaches Solr.
   */
  public static function abortIfBlank(ViewExecutable $view): void {
    if (self::viewHasNoKeyword($view) && $view->getQuery() instanceof SearchApiQuery) {
      // No message: an empty box is not an error.
      $view->getQuery()->abort();
    }
  }

}
