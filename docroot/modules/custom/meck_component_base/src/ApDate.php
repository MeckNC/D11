<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

/**
 * AP Style dates and times (Mecklenburg County house style).
 *
 * A small helper copied into each component so no module depends on another.
 *
 * - Months with a day: Jan., Feb., Aug., Sept., Oct., Nov., Dec.; March,
 *   April, May, June and July are always spelled out.
 * - A month alone or with only a year is spelled out: "October 2026".
 * - No ordinals: "Oct. 29", never "Oct. 29th".
 * - County decision: the year is always shown on a full date, even in the
 *   current year, because these pages are public records.
 * - Days of the week are spelled out: "Thursday, Oct. 29, 2026".
 * - Times: "9 a.m.", "4:30 p.m.", "noon", "midnight"; ranges use "to":
 *   "9 a.m. to 5 p.m.". Date and time: "4:30 p.m. Oct. 29, 2026".
 *
 * Keep machine-readable values (<time datetime="2026-10-29">) separate; this
 * class only builds the visible text.
 */
class ApDate {

  /**
   * Month names used with a specific day.
   */
  public const MONTHS_WITH_DAY = [
    1 => 'Jan.', 2 => 'Feb.', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
    7 => 'July', 8 => 'Aug.', 9 => 'Sept.', 10 => 'Oct.', 11 => 'Nov.', 12 => 'Dec.',
  ];

  /**
   * Month names used alone or with only a year.
   */
  public const MONTHS = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
    7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
  ];

  /**
   * Days of the week, ISO-8601 numbering (1 = Monday).
   */
  public const DAYS = [
    1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday',
  ];

  /**
   * Time zone used for timestamps when none is given.
   */
  public const TZ = 'America/New_York';

  /**
   * Turns a Y-m-d string, timestamp or date object into a date, or NULL.
   */
  public static function toDate(\DateTimeInterface|string|int|null $value, ?string $tz = NULL): ?\DateTimeImmutable {
    $zone = new \DateTimeZone($tz ?: static::TZ);
    if ($value instanceof \DateTimeInterface) {
      return \DateTimeImmutable::createFromInterface($value);
    }
    if (is_int($value)) {
      return (new \DateTimeImmutable('@' . $value))->setTimezone($zone);
    }
    $value = trim((string) $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
      return $d && $d->format('Y-m-d') === $value ? $d : NULL;
    }
    return NULL;
  }

  /**
   * AP date: "Oct. 29, 2026", "Thursday, Oct. 29, 2026" or "Oct. 29".
   */
  public static function date(\DateTimeInterface|string|int|null $value, bool $weekday = FALSE, bool $year = TRUE, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    if (!$d) {
      return is_scalar($value) ? (string) $value : '';
    }
    $text = static::t(static::MONTHS_WITH_DAY[(int) $d->format('n')]) . ' ' . $d->format('j');
    if ($year) {
      $text .= ', ' . $d->format('Y');
    }
    return $weekday ? static::weekday($d) . ', ' . $text : $text;
  }

  /**
   * The weekday, for example "Thursday".
   */
  public static function weekday(\DateTimeInterface|string|int|null $value, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::t(static::DAYS[(int) $d->format('N')]) : '';
  }

  /**
   * Month for a separate day, e.g. "Oct." on a calendar tile.
   */
  public static function monthShort(\DateTimeInterface|string|int|null $value, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::t(static::MONTHS_WITH_DAY[(int) $d->format('n')]) : '';
  }

  /**
   * Month and year, never abbreviated: "October 2026".
   */
  public static function monthYear(\DateTimeInterface|string|int|null $value, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::t(static::MONTHS[(int) $d->format('n')]) . ' ' . $d->format('Y') : '';
  }

  /**
   * An AP date range with "to".
   *
   * For example "Oct. 29 to Nov. 2, 2026", "Oct. 1 to 29, 2026" or
   * "Dec. 30, 2026, to Jan. 2, 2027"; with weekdays each day is named.
   */
  public static function dateRange(\DateTimeInterface|string|int|null $start, \DateTimeInterface|string|int|null $end, bool $weekday = FALSE, ?string $tz = NULL): string {
    $s = static::toDate($start, $tz);
    $e = static::toDate($end, $tz);
    if (!$s || !$e || $s->format('Y-m-d') === $e->format('Y-m-d')) {
      return static::date($s ?? $start, $weekday, TRUE, $tz);
    }
    $to = static::t('to');
    if ($s->format('Y') !== $e->format('Y')) {
      return static::date($s, $weekday, TRUE) . ', ' . $to . ' ' . static::date($e, $weekday, TRUE);
    }
    if ($weekday) {
      return static::date($s, TRUE, FALSE) . ', ' . $to . ' ' . static::date($e, TRUE, TRUE);
    }
    if ($s->format('n') === $e->format('n')) {
      return static::date($s, FALSE, FALSE) . ' ' . $to . ' ' . $e->format('j') . ', ' . $e->format('Y');
    }
    return static::date($s, FALSE, FALSE) . ' ' . $to . ' ' . static::date($e, FALSE, TRUE);
  }

  /**
   * AP time from minutes after midnight.
   *
   * For example "9 a.m.", "4:30 p.m.", "noon" or "midnight" (0 and 1440).
   */
  public static function minutes(int $m): string {
    $m = (($m % 1440) + 1440) % 1440;
    if ($m === 0) {
      return static::t('midnight');
    }
    if ($m === 720) {
      return static::t('noon');
    }
    $h = intdiv($m, 60);
    $min = $m % 60;
    $text = (string) ($h % 12 ?: 12) . ($min ? sprintf(':%02d', $min) : '');
    return $text . ' ' . static::t($h < 12 ? 'a.m.' : 'p.m.');
  }

  /**
   * AP time of a timestamp or date: "4:30 p.m.".
   */
  public static function time(\DateTimeInterface|int $value, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::minutes((int) $d->format('G') * 60 + (int) $d->format('i')) : '';
  }

  /**
   * An AP time range from minutes after midnight: "9 a.m. to 5 p.m.".
   */
  public static function timeRange(int $start, int $end): string {
    return static::minutes($start) . ' ' . static::t('to') . ' ' . static::minutes($end);
  }

  /**
   * 1.6.8 (#586): an AP time range sharing the a.m./p.m. suffix.
   *
   * "6 to 8 p.m.", "11:30 a.m. to 1 p.m.", "noon to 1:30 p.m.",
   * "10 a.m. to noon"; the same start and end give one time.
   */
  public static function timeSpan(int $start, int $end): string {
    $start = (($start % 1440) + 1440) % 1440;
    $end = (($end % 1440) + 1440) % 1440;
    if ($start === $end) {
      return static::minutes($start);
    }
    $plain = static fn(int $m): bool => $m !== 0 && $m !== 720;
    $pm = static fn(int $m): bool => $m >= 720;
    if ($plain($start) && $plain($end) && $pm($start) === $pm($end) && $start < $end) {
      $h = intdiv($start, 60);
      $min = $start % 60;
      $first = (string) ($h % 12 ?: 12) . ($min ? sprintf(':%02d', $min) : '');
      return $first . ' ' . static::t('to') . ' ' . static::minutes($end);
    }
    return static::minutes($start) . ' ' . static::t('to') . ' ' . static::minutes($end);
  }

  /**
   * 1.6.8 (#586): an AP date with the year only when it is not this year.
   *
   * "Tuesday, Dec. 8" this year, "Tuesday, Jan. 5, 2027" next year. Pages
   * that show it set a cache max-age of secondsToYearEnd() at most.
   */
  public static function dateThisYear(\DateTimeInterface|string|int|null $value, bool $weekday = TRUE, ?string $tz = NULL, ?int $now = NULL): string {
    $d = static::toDate($value, $tz);
    if (!$d) {
      return '';
    }
    $year = (int) static::toDate($now ?? (int) (class_exists('\Drupal') && \Drupal::hasContainer() ? \Drupal::time()->getRequestTime() : time()), $tz)->format('Y');
    return static::date($d, $weekday, (int) $d->format('Y') !== $year);
  }

  /**
   * 1.6.8 (#570): a short AP time stamp, date then time: "Dec. 7, 1:20 a.m."
   * (", 2025" after the day when it is not this year).
   */
  public static function stamp(\DateTimeInterface|int $value, ?string $tz = NULL, ?int $now = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::dateThisYear($d, FALSE, $tz, $now) . ', ' . static::time($d) : '';
  }

  /**
   * 1.6.8: seconds until the next Jan. 1 (at least 60), for cache max-age.
   */
  public static function secondsToYearEnd(?string $tz = NULL, ?int $now = NULL): int {
    $now = $now ?? (class_exists('\Drupal') && \Drupal::hasContainer() ? \Drupal::time()->getRequestTime() : time());
    $d = static::toDate($now, $tz);
    $next = (new \DateTimeImmutable(((int) $d->format('Y') + 1) . '-01-01 00:00:00', $d->getTimezone()))->getTimestamp();
    return max(60, $next - $now);
  }

  /**
   * AP date and time, time first.
   *
   * For example "4:30 p.m. Oct. 29, 2026" or
   * "4:30 p.m. Thursday, Oct. 29, 2026".
   */
  public static function dateTime(\DateTimeInterface|int $value, bool $weekday = FALSE, ?string $tz = NULL): string {
    $d = static::toDate($value, $tz);
    return $d ? static::time($d) . ' ' . static::date($d, $weekday) : '';
  }

  /**
   * Translates a word when Drupal is running (context "AP style").
   */
  protected static function t(string $s): string {
    if (class_exists('\Drupal') && \Drupal::hasContainer() && \Drupal::getContainer()->has('string_translation')) {
      return (string) \Drupal::translation()->translate($s, [], ['context' => 'AP style']);
    }
    return $s;
  }

}
