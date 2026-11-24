<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search\Ga4;

/**
 * The suggestion time range: 7, 30 (default), 90, 365 or a custom 1-730 days.
 */
final class Ga4Range {

  /**
   * Default range in days.
   */
  public const DEFAULT = 30;

  /**
   * Preset choices.
   */
  public const PRESETS = [7, 30, 90, 365];

  /**
   * Smallest and largest custom range.
   */
  public const MIN = 1;
  public const MAX = 730;

  /**
   * TRUE for a whole number of days from 1 to 730.
   */
  public static function valid(mixed $days): bool {
    if (is_int($days)) {
      return $days >= self::MIN && $days <= self::MAX;
    }
    $days = trim((string) $days);
    return preg_match('/^\d{1,3}$/', $days) === 1 && (int) $days >= self::MIN && (int) $days <= self::MAX;
  }

  /**
   * The days for a picker choice ("7", "30", ... or "custom" + number).
   *
   * @return int|null
   *   Days, or NULL when the custom number is not 1-730.
   */
  public static function fromChoice(string $choice, mixed $custom): ?int {
    if ($choice !== 'custom') {
      return in_array((int) $choice, self::PRESETS, TRUE) ? (int) $choice : NULL;
    }
    return self::valid($custom) ? (int) trim((string) $custom) : NULL;
  }

  /**
   * The picker choice for stored days.
   */
  public static function choice(int $days): string {
    return in_array($days, self::PRESETS, TRUE) ? (string) $days : 'custom';
  }

  /**
   * GA4 Data API dateRange for the last N full days (up to yesterday).
   *
   * @return array{startDate: string, endDate: string}
   *   The dateRange.
   */
  public static function dateRange(int $days): array {
    $days = max(self::MIN, min(self::MAX, $days));
    return ['startDate' => $days . 'daysAgo', 'endDate' => 'yesterday'];
  }

  /**
   * The calendar days a dateRange covers (GA4 uses the property time zone).
   *
   * @param int $days
   *   Days back, 1 to 730.
   * @param int $now
   *   Unix time of the request.
   * @param string $zone
   *   Time zone (site default; set the GA4 property to the same zone).
   *
   * @return array{from: string, to: string}
   *   ISO dates: $days days ago through yesterday.
   */
  public static function span(int $days, int $now, string $zone): array {
    $days = max(self::MIN, min(self::MAX, $days));
    $today = (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone($zone))->setTime(0, 0);
    return [
      'from' => $today->modify('-' . $days . ' days')->format('Y-m-d'),
      'to' => $today->modify('-1 day')->format('Y-m-d'),
    ];
  }

  /**
   * Plain label for an ISO date ("Nov 15, 2026").
   */
  public static function label(string $iso): string {
    $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso);
    return $d ? $d->format('M j, Y') : $iso;
  }

  /**
   * Plain time with its zone ("Nov 16, 2026 1:12 PM EST").
   */
  public static function when(int $time, string $zone): string {
    try {
      $tz = new \DateTimeZone($zone !== '' ? $zone : 'UTC');
    }
    catch (\Exception) {
      $tz = new \DateTimeZone('UTC');
    }
    return (new \DateTimeImmutable('@' . $time))->setTimezone($tz)->format('M j, Y g:i A T');
  }

}
