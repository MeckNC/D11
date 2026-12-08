<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

/**
 * Keyword search, facets with counts, sorting and paging over a snapshot.
 *
 * Pure PHP on the items a source saved in its snapshot, so a visitor's
 * search, Clear, sort or page never queries SearchStax.
 *
 * Facets work the usual way: options ticked in one group widen the results
 * (OR), groups narrow each other (AND). A group's counts are worked out with
 * the keywords and every OTHER group applied, so ticking an option never
 * hides the other options of its own group.
 */
final class Searcher {

  /**
   * Sort choices: key => label.
   */
  public const SORTS = [
    'relevance' => 'Relevance',
    'az' => 'Title (A to Z)',
    'za' => 'Title (Z to A)',
    // 1.5.0: Google Analytics page views (PopularItems::rank()); items not
    // ranked follow, A to Z. Offered only when the listing has a ranking.
    'popular' => 'Most visited',
  ];

  /**
   * Runs a query.
   *
   * @param array[] $items
   *   Snapshot items (see ListingSourceInterface::items()).
   * @param array<string, array{label: string, order?: string[]}> $facets
   *   The source's facet groups, in display order.
   * @param \Drupal\meck_listing_filter\Query $query
   *   The visitor's query.
   * @param int $per_page
   *   Results per page.
   * @param array<string, string[]> $synonyms
   *   Word => other words that should also match ("trash" => ["solid
   *   waste"]), all lower case.
   *
   * @return array{items: array[], total: int, page: int, pages: int, from: int, to: int, sort: string, facets: array}
   *   The page of items and the facet groups with their options and counts.
   */
  public static function run(array $items, array $facets, Query $query, int $per_page = 10, array $synonyms = [], array $rank = []): array {
    $per_page = max(1, $per_page);
    $terms = static::terms($query->keys, $synonyms);

    // Keyword matches, each with its score.
    $matched = [];
    foreach ($items as $i => $item) {
      $score = $terms ? static::score($item, $terms) : 0;
      if ($terms && $score <= 0) {
        continue;
      }
      $matched[$i] = $score;
    }

    // Only ticked options of groups the source has count.
    $selected = array_intersect_key($query->facets, $facets);

    $groups = [];
    foreach ($facets as $key => $facet) {
      $others = $selected;
      unset($others[$key]);
      $counts = [];
      $labels = [];
      foreach ($matched as $i => $score) {
        if (!static::passes($items[$i], $others)) {
          continue;
        }
        foreach ((array) ($items[$i]['facets'][$key] ?? []) as $option => $label) {
          $option = (string) $option;
          $counts[$option] = ($counts[$option] ?? 0) + 1;
          $labels[$option] ??= (string) $label;
        }
      }
      // A ticked option stays listed (with 0) so it can be unticked.
      foreach ($selected[$key] ?? [] as $option) {
        if (!isset($counts[$option])) {
          $label = static::labelFor($items, $key, $option);
          if ($label !== NULL) {
            $counts[$option] = 0;
            $labels[$option] = $label;
          }
        }
      }
      $options = [];
      foreach ($counts as $option => $count) {
        $options[] = [
          'key' => $option,
          'label' => $labels[$option],
          'count' => $count,
          'selected' => in_array($option, $selected[$key] ?? [], TRUE),
        ];
      }
      $order = array_flip(array_map('strval', $facet['order'] ?? []));
      usort($options, static function (array $a, array $b) use ($order): int {
        if ($order) {
          $pa = $order[$a['key']] ?? PHP_INT_MAX;
          $pb = $order[$b['key']] ?? PHP_INT_MAX;
          if ($pa !== $pb) {
            return $pa <=> $pb;
          }
        }
        return strnatcasecmp($a['label'], $b['label']);
      });
      $groups[$key] = [
        'key' => $key,
        'label' => (string) $facet['label'],
        'options' => $options,
        'selected' => count($selected[$key] ?? []),
      ];
    }

    $hits = [];
    foreach ($matched as $i => $score) {
      if (static::passes($items[$i], $selected)) {
        $hits[$i] = $score;
      }
    }

    $sort = $query->sort;
    if (!isset(self::SORTS[$sort]) || ($sort === 'relevance' && !$terms)) {
      $sort = $terms ? 'relevance' : 'az';
    }
    $keys = array_keys($hits);
    $place = static function (array $item) use ($rank): int {
      return $rank[PopularItems::key((string) ($item['url'] ?? ''))] ?? PHP_INT_MAX;
    };
    usort($keys, static function (int|string $a, int|string $b) use ($items, $hits, $sort, $place): int {
      $ta = (string) ($items[$a]['title'] ?? '');
      $tb = (string) ($items[$b]['title'] ?? '');
      return match ($sort) {
        'relevance' => ($hits[$b] <=> $hits[$a]) ?: strnatcasecmp($ta, $tb),
        'popular' => ($place($items[$a]) <=> $place($items[$b])) ?: strnatcasecmp($ta, $tb),
        'za' => strnatcasecmp($tb, $ta),
        default => strnatcasecmp($ta, $tb),
      };
    });

    $total = count($keys);
    $pages = max(1, (int) ceil($total / $per_page));
    $page = min(max(0, $query->page), $pages - 1);
    $slice = array_slice($keys, $page * $per_page, $per_page);

    return [
      'items' => array_map(static fn($i): array => $items[$i], $slice),
      'total' => $total,
      'page' => $page,
      'pages' => $pages,
      'from' => $total ? $page * $per_page + 1 : 0,
      'to' => $page * $per_page + count($slice),
      'sort' => $sort,
      'facets' => $groups,
    ];
  }

  /**
   * Synonyms from the settings text.
   *
   * One group per line, in either form:
   * - "trash: solid waste, garbage" or "trash, solid waste, garbage" (the
   *   SearchStax / Solr format): every word or phrase finds the others;
   * - "bill => invoice, statement" (Solr one-way): typing "bill" also finds
   *   invoice and statement, but not the other way round.
   *
   * @return array<string, string[]>
   *   Word or phrase => the others, all normalized.
   */
  public static function parseSynonyms(string $text): array {
    $map = [];
    $add = static function (string $from, array $to) use (&$map): void {
      $to = array_values(array_diff($to, [$from]));
      if ($from !== '' && $to) {
        $map[$from] = array_values(array_unique([...($map[$from] ?? []), ...$to]));
      }
    };
    $words = static fn(string $part): array => array_values(array_unique(array_filter(array_map(
      [static::class, 'normalize'],
      preg_split('/[:,]/u', $part) ?: [],
    ))));
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
      if (trim($line) === '' || str_starts_with(trim($line), '#')) {
        continue;
      }
      if (str_contains($line, '=>')) {
        [$left, $right] = explode('=>', $line, 2);
        $targets = $words($right);
        foreach ($words($left) as $word) {
          $add($word, $targets);
        }
        continue;
      }
      $group = $words($line);
      if (count($group) < 2) {
        continue;
      }
      foreach ($group as $word) {
        $add($word, $group);
      }
    }
    return $map;
  }

  /**
   * TRUE when an item has at least one ticked option of every group.
   */
  public static function passes(array $item, array $selected): bool {
    foreach ($selected as $key => $options) {
      if (!$options) {
        continue;
      }
      $has = array_map('strval', array_keys((array) ($item['facets'][$key] ?? [])));
      if (!array_intersect($options, $has)) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * The search terms: each word with the other words that also match it.
   *
   * @return array<int, string[]>
   *   One list per word typed; an item must match one entry of every list.
   */
  public static function terms(string $keys, array $synonyms = []): array {
    $normalized = static::normalize($keys);
    if ($normalized === '') {
      return [];
    }
    $terms = [];
    // A synonym phrase typed whole ("marriage license") counts as one term.
    foreach ($synonyms as $word => $alternatives) {
      $word = static::normalize((string) $word);
      if ($word !== '' && str_contains($word, ' ') && preg_match('/(^| )' . preg_quote($word, '/') . '( |$)/', $normalized)) {
        $terms[] = array_values(array_unique([$word, ...array_map([static::class, 'normalize'], (array) $alternatives)]));
        $normalized = trim((string) preg_replace('/(^| )' . preg_quote($word, '/') . '( |$)/', ' ', $normalized));
      }
    }
    foreach (array_filter(explode(' ', $normalized), static fn(string $w): bool => $w !== '') as $word) {
      $alternatives = array_map([static::class, 'normalize'], (array) ($synonyms[$word] ?? []));
      $terms[] = array_values(array_unique([$word, ...$alternatives]));
    }
    return $terms;
  }

  /**
   * An item's score for the terms; 0 when a term is missing.
   */
  public static function score(array $item, array $terms): int {
    $title = ' ' . static::normalize((string) ($item['title'] ?? '')) . ' ';
    $summary = ' ' . static::normalize((string) ($item['summary'] ?? '')) . ' ';
    $other = [];
    foreach ((array) ($item['facets'] ?? []) as $options) {
      foreach ((array) $options as $label) {
        $other[] = (string) $label;
      }
    }
    $other[] = (string) ($item['text'] ?? '');
    $other[] = (string) ($item['address'] ?? '');
    $rest = ' ' . static::normalize(implode(' ', $other)) . ' ';
    $score = 0;
    foreach ($terms as $alternatives) {
      $best = 0;
      foreach ($alternatives as $word) {
        if ($word === '') {
          continue;
        }
        if (str_contains($title, ' ' . $word . ' ')) {
          $best = max($best, 10);
        }
        elseif (str_contains($title, $word)) {
          $best = max($best, 6);
        }
        elseif (str_contains($summary, $word)) {
          $best = max($best, 3);
        }
        elseif (str_contains($rest, $word)) {
          $best = max($best, 1);
        }
      }
      if ($best === 0) {
        return 0;
      }
      $score += $best;
    }
    $whole = static::normalize(implode(' ', array_map(static fn(array $a): string => $a[0], $terms)));
    if ($whole !== '' && trim($title) === $whole) {
      $score += 50;
    }
    elseif ($whole !== '' && str_contains($title, ' ' . $whole . ' ')) {
      $score += 20;
    }
    return $score;
  }

  /**
   * Lower case, accents and punctuation removed, single spaces.
   */
  public static function normalize(string $text): string {
    $text = mb_strtolower(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (class_exists(\Normalizer::class)) {
      $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
      if (is_string($decomposed)) {
        $text = (string) preg_replace('/\p{Mn}+/u', '', $decomposed);
      }
    }
    $text = str_replace(['&', "'", '’'], [' and ', '', ''], $text);
    $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
    return trim($text);
  }

  /**
   * The label of an option anywhere in the items, or NULL.
   */
  protected static function labelFor(array $items, string $key, string $option): ?string {
    foreach ($items as $item) {
      if (isset($item['facets'][$key][$option])) {
        return (string) $item['facets'][$key][$option];
      }
    }
    return NULL;
  }

}
