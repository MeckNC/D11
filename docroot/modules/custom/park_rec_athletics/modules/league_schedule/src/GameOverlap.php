<?php

declare(strict_types=1);

namespace Drupal\league_schedule;

/**
 * Plain PHP time-overlap helpers for the court conflict check.
 *
 * A game occupies its court for the half-open interval
 * [start, start + length). Two games clash when they are on the same date,
 * their intervals overlap, and they use the same court, or one of them books
 * the whole facility the other court belongs to. Games that end exactly when
 * the next one starts (6:00 to 7:00 and 7:00 to 8:00) do not clash.
 *
 * No Drupal services are used, so this class can be unit tested with plain
 * PHP.
 */
final class GameOverlap {

  /**
   * Game length (minutes) used when nothing else is set.
   */
  public const DEFAULT_LENGTH = 60;

  /**
   * Shortest and longest game length accepted (minutes).
   */
  public const MIN_LENGTH = 5;
  public const MAX_LENGTH = 720;

  /**
   * Minutes after midnight for an "H:i" time, or NULL when not a time.
   */
  public static function minutes(string $time): ?int {
    if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)/', $time, $m)) {
      return NULL;
    }
    return ((int) $m[1]) * 60 + (int) $m[2];
  }

  /**
   * "H:i" end time of a game (may pass midnight, shown as the clock time).
   */
  public static function endTime(string $start, int $length): string {
    $min = self::minutes($start);
    if ($min === NULL) {
      return '';
    }
    $end = ($min + self::length($length)) % 1440;
    return sprintf('%02d:%02d', intdiv($end, 60), $end % 60);
  }

  /**
   * A usable length: the given minutes, or the default when out of range.
   */
  public static function length(int $length): int {
    return ($length >= self::MIN_LENGTH && $length <= self::MAX_LENGTH) ? $length : self::DEFAULT_LENGTH;
  }

  /**
   * First usable length in the list (league, then sport, then site), or 60.
   *
   * Zero, empty or out-of-range values mean "not set" and are skipped.
   */
  public static function resolve(?int ...$lengths): int {
    foreach ($lengths as $length) {
      if ($length !== NULL && $length >= self::MIN_LENGTH && $length <= self::MAX_LENGTH) {
        return $length;
      }
    }
    return self::DEFAULT_LENGTH;
  }

  /**
   * Whether [startA, startA + lenA) and [startB, startB + lenB) overlap.
   *
   * Times are "H:i" on the same date.
   */
  public static function timesOverlap(string $startA, int $lenA, string $startB, int $lenB): bool {
    $a = self::minutes($startA);
    $b = self::minutes($startB);
    if ($a === NULL || $b === NULL) {
      return FALSE;
    }
    return $a < $b + self::length($lenB) && $b < $a + self::length($lenA);
  }

  /**
   * Whether two bookings use the same playing space.
   *
   * @param int $courtA
   *   Court term ID of booking A (or a facility ID for a whole-facility
   *   booking). 0 means no court yet: never a clash.
   * @param int $facilityA
   *   Facility term ID of booking A (the court's parent, or the court itself
   *   when it is a top-level facility).
   * @param int $courtB
   *   Court term ID of booking B.
   * @param int $facilityB
   *   Facility term ID of booking B.
   */
  public static function sameSpace(int $courtA, int $facilityA, int $courtB, int $facilityB): bool {
    if (!$courtA || !$courtB) {
      return FALSE;
    }
    if ($courtA === $courtB) {
      return TRUE;
    }
    // A whole-facility booking (court = facility) blocks every court in it.
    return ($courtA === $facilityA && $facilityA === $facilityB)
      || ($courtB === $facilityB && $facilityA === $facilityB);
  }

  /**
   * Whether two bookings clash (same date, same space, overlapping times).
   *
   * @param array $a
   *   Keys: game_date (Y-m-d), game_time (H:i), length (minutes), court_tid,
   *   facility_tid (optional, defaults to court_tid).
   * @param array $b
   *   Same keys as $a.
   */
  public static function clash(array $a, array $b): bool {
    if (($a['game_date'] ?? '') === '' || ($a['game_date'] ?? '') !== ($b['game_date'] ?? '')) {
      return FALSE;
    }
    $courtA = (int) ($a['court_tid'] ?? 0);
    $courtB = (int) ($b['court_tid'] ?? 0);
    if (!self::sameSpace($courtA, (int) ($a['facility_tid'] ?? $courtA), $courtB, (int) ($b['facility_tid'] ?? $courtB))) {
      return FALSE;
    }
    return self::timesOverlap((string) $a['game_time'], (int) ($a['length'] ?? 0), (string) $b['game_time'], (int) ($b['length'] ?? 0));
  }

  /**
   * Pairs of bookings in one list that clash with each other.
   *
   * @param array $bookings
   *   Bookings (see clash()), keyed by any ID.
   *
   * @return array<int, array{0: int|string, 1: int|string}>
   *   Pairs of keys, each pair once, in list order.
   */
  public static function clashingPairs(array $bookings): array {
    $byDate = [];
    foreach ($bookings as $key => $b) {
      if (($b['game_date'] ?? '') !== '' && ($b['game_time'] ?? '') !== '' && !empty($b['court_tid'])) {
        $byDate[$b['game_date']][$key] = $b;
      }
    }
    $pairs = [];
    foreach ($byDate as $list) {
      $keys = array_keys($list);
      for ($i = 0, $n = count($keys); $i < $n; $i++) {
        for ($j = $i + 1; $j < $n; $j++) {
          if (self::clash($list[$keys[$i]], $list[$keys[$j]])) {
            $pairs[] = [$keys[$i], $keys[$j]];
          }
        }
      }
    }
    return $pairs;
  }

}
