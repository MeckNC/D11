<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

/**
 * A visitor's search, read from the page address.
 *
 * Address parameters: keys (the Keyword box), f[group][] (ticked options),
 * sort and page (0-based, as Drupal's pager). Anything unexpected is
 * dropped, so a hand-made address can only ask for what the form offers.
 */
final class Query {

  public const MAX_KEYS = 100;
  public const MAX_OPTIONS = 50;
  public const KEY_PATTERN = '/^[a-z0-9][a-z0-9_-]{0,99}$/';

  /**
   * Creates a query.
   *
   * @param string $keys
   *   The keywords.
   * @param array<string, string[]> $facets
   *   Group key => ticked option keys.
   * @param string $sort
   *   A Searcher::SORTS key, or '' for the default.
   * @param int $page
   *   The page, from 0.
   */
  public function __construct(
    public readonly string $keys = '',
    public readonly array $facets = [],
    public readonly string $sort = '',
    public readonly int $page = 0,
  ) {}

  /**
   * A query from address parameters ($request->query->all()).
   */
  public static function fromParameters(array $params): self {
    $keys = is_string($params['keys'] ?? NULL) ? trim((string) preg_replace('/\s+/u', ' ', $params['keys'])) : '';
    $keys = mb_substr($keys, 0, self::MAX_KEYS);
    $facets = [];
    $count = 0;
    foreach (is_array($params['f'] ?? NULL) ? $params['f'] : [] as $group => $options) {
      if (!is_string($group) || !preg_match(self::KEY_PATTERN, $group)) {
        continue;
      }
      foreach (is_array($options) ? $options : [$options] as $option) {
        if (!is_scalar($option) || !preg_match(self::KEY_PATTERN, (string) $option) || $count >= self::MAX_OPTIONS) {
          continue;
        }
        $facets[$group][(string) $option] = (string) $option;
        $count++;
      }
      if (isset($facets[$group])) {
        $facets[$group] = array_values($facets[$group]);
      }
    }
    $sort = is_string($params['sort'] ?? NULL) && isset(Searcher::SORTS[$params['sort']]) ? $params['sort'] : '';
    $page = is_scalar($params['page'] ?? NULL) && ctype_digit((string) $params['page']) ? min((int) $params['page'], 10000) : 0;
    return new self($keys, $facets, $sort, $page);
  }

  /**
   * Address parameters for this query; empty parts are left out.
   *
   * @param array $changes
   *   Parts to change first: keys, facets, sort or page.
   */
  public function parameters(array $changes = []): array {
    $keys = $changes['keys'] ?? $this->keys;
    $facets = $changes['facets'] ?? $this->facets;
    $sort = $changes['sort'] ?? $this->sort;
    $page = $changes['page'] ?? $this->page;
    $out = [];
    if ($keys !== '') {
      $out['keys'] = $keys;
    }
    foreach ($facets as $group => $options) {
      if ($options) {
        $out['f'][$group] = array_values($options);
      }
    }
    if ($sort !== '') {
      $out['sort'] = $sort;
    }
    if ($page > 0) {
      $out['page'] = $page;
    }
    return $out;
  }

  /**
   * TRUE when nothing is searched or ticked.
   */
  public function isEmpty(): bool {
    return $this->keys === '' && !array_filter($this->facets);
  }

  /**
   * An option key made from a label.
   *
   * "Board of Elections" => board-of-elections.
   */
  public static function optionKey(string $label): string {
    $key = Searcher::normalize($label);
    $key = trim((string) preg_replace('/[^a-z0-9]+/', '-', $key), '-');
    if ($key === '') {
      $key = 'x' . substr(md5($label), 0, 8);
    }
    return substr($key, 0, 100);
  }

}
