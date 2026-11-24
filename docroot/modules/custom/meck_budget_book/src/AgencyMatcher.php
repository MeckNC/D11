<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Fuzzy matching of agency names between budget years (1.3.0).
 *
 * Agencies are the department records in each year's JSON list (slug,
 * name, kind). The slug is what ties an agency to itself across years: its
 * page address, its data sets (agency:SLUG) and the year compare. When a
 * new year lists an agency under a different name, this class finds the
 * likely existing agencies so a person can confirm one. It never decides on
 * its own: only an exact match (same slug, or a name already recorded for
 * that agency) is linked without asking.
 *
 * Pure PHP with no Drupal services, so it is unit tested directly.
 */
final class AgencyMatcher {

  /**
   * Scores at or above this are offered as suggestions (0-100).
   */
  public const THRESHOLD = 70;

  /**
   * Scores at or above this are labeled "Strong match".
   */
  public const STRONG = 85;

  /**
   * Most suggestions offered per name.
   */
  public const LIMIT = 3;

  /**
   * Words ignored when comparing names.
   */
  public const STOPWORDS = ['of', 'the', 'and', 'for', 'a', 'an', 'department', 'dept', 'office', 'county', 'mecklenburg'];

  /**
   * The exact key of a name: the same rule as page addresses (Spec::slug).
   */
  public static function key(string $name): string {
    return Spec::slug($name);
  }

  /**
   * Comparison words: lower case, "&" as "and", no punctuation or
   * apostrophes, no stopwords, simple plurals folded ("parks" = "park").
   * Falls back to every word when a name is only stopwords.
   */
  public static function tokens(string $name): array {
    $s = mb_strtolower(str_replace(['&', "'", '’', '‘'], [' and ', '', '', ''], $name));
    $s = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
    $all = array_values(array_filter(explode(' ', $s), 'strlen'));
    $all = array_map([self::class, 'stem'], $all);
    $core = array_values(array_diff($all, self::STOPWORDS));
    $core = $core ?: $all;
    $core = array_values(array_unique($core));
    sort($core);
    return $core;
  }

  /**
   * Folds a simple English plural.
   */
  private static function stem(string $w): string {
    if (mb_strlen($w) > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss')) {
      return mb_substr($w, 0, -1);
    }
    return $w;
  }

  /**
   * Similarity of two words, 0-1 (Levenshtein, for small misspellings).
   */
  private static function wordSim(string $a, string $b): float {
    if ($a === $b) {
      return 1.0;
    }
    // A shortened word ("admin" for "administration", 4+ letters).
    if (min(strlen($a), strlen($b)) >= 4 && (str_starts_with($a, $b) || str_starts_with($b, $a))) {
      return 0.85;
    }
    $max = max(strlen($a), strlen($b));
    return $max ? 1 - levenshtein($a, $b) / $max : 0.0;
  }

  /**
   * Similarity of two whole strings, 0-1: Levenshtein and similar_text.
   */
  private static function stringSim(string $a, string $b): float {
    if ($a === $b) {
      return 1.0;
    }
    $max = max(strlen($a), strlen($b));
    if (!$max) {
      return 0.0;
    }
    similar_text($a, $b, $pct);
    return ((1 - levenshtein($a, $b) / $max) + $pct / 100) / 2;
  }

  /**
   * Confidence that two names are the same agency, 0-100.
   *
   * 70% word-set score (word order ignored; each word pairs with its most
   * similar word in the other name, counting only pairs at least 80%
   * alike) plus 30% whole-string similarity of the sorted words.
   */
  public static function score(string $a, string $b): int {
    if (self::key($a) === self::key($b)) {
      return 100;
    }
    $ta = self::tokens($a);
    $tb = self::tokens($b);
    if (!$ta || !$tb) {
      return 0;
    }
    if ($ta === $tb) {
      return 100;
    }
    $sum = 0.0;
    $used = [];
    foreach ($ta as $x) {
      $best = 0.0;
      $bi = NULL;
      foreach ($tb as $i => $y) {
        if (isset($used[$i])) {
          continue;
        }
        $s = self::wordSim($x, $y);
        if ($s > $best) {
          $best = $s;
          $bi = $i;
        }
      }
      if ($bi !== NULL && $best >= 0.8) {
        $used[$bi] = TRUE;
        $sum += $best;
      }
    }
    $set = 2 * $sum / (count($ta) + count($tb));
    $str = self::stringSim(implode(' ', $ta), implode(' ', $tb));
    return (int) round(100 * (0.7 * $set + 0.3 * $str));
  }

  /**
   * Plans how each imported name is linked.
   *
   * @param string[] $names
   *   Imported agency names.
   * @param array $index
   *   Existing agencies keyed by slug: ['slug', 'name', 'names' => every
   *   name and alias recorded for it, 'years' => int[]].
   *
   * @return array
   *   One row per name: ['name', 'status' => 'exact'|'fuzzy'|'none',
   *   'slug' => linked slug for exact rows, 'suggestions' => [['slug',
   *   'name', 'years', 'score', 'via' => the recorded name that scored]]].
   */
  public static function plan(array $names, array $index): array {
    $exact = [];
    foreach ($index as $slug => $a) {
      $exact[$slug] = $slug;
    }
    foreach ($index as $slug => $a) {
      foreach ($a['names'] ?? [] as $n) {
        $exact += [self::key((string) $n) => $slug];
      }
    }
    $out = [];
    foreach ($names as $name) {
      $name = trim((string) $name);
      $k = self::key($name);
      if (isset($exact[$k])) {
        $out[] = ['name' => $name, 'status' => 'exact', 'slug' => $exact[$k], 'suggestions' => []];
        continue;
      }
      $out[] = ['name' => $name, 'status' => 'none', 'slug' => NULL, 'suggestions' => self::suggest($name, $index)];
      $last = array_key_last($out);
      if ($out[$last]['suggestions']) {
        $out[$last]['status'] = 'fuzzy';
      }
    }
    return $out;
  }

  /**
   * Existing agencies that score at least THRESHOLD, best first.
   */
  public static function suggest(string $name, array $index, int $limit = self::LIMIT): array {
    $hits = [];
    foreach ($index as $slug => $a) {
      $best = 0;
      $via = $a['name'];
      foreach (array_unique(array_merge([$a['name']], $a['names'] ?? [])) as $n) {
        $s = self::score($name, (string) $n);
        if ($s > $best) {
          $best = $s;
          $via = (string) $n;
        }
      }
      if ($best >= self::THRESHOLD) {
        $hits[] = ['slug' => (string) $slug, 'name' => $a['name'], 'years' => $a['years'] ?? [], 'score' => $best, 'via' => $via];
      }
    }
    usort($hits, fn($x, $y) => [$y['score'], $x['name']] <=> [$x['score'], $y['name']]);
    return array_slice($hits, 0, $limit);
  }

}
