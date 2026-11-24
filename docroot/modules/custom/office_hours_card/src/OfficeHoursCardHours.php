<?php

declare(strict_types=1);

namespace Drupal\office_hours_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Reads and formats weekly hours typed as plain text.
 *
 * Each day is text such as "8 a.m. to 5 p.m." (AP Style) or "8:00 AM – 5:00 PM";
 * with a lunch break, "8 a.m. to noon, 1 p.m. to 5 p.m.". "Closed" (or empty for Saturday
 * and Sunday) means closed; "24 hours" means open all day. Times are
 * minutes after midnight (0–1440) in Eastern time.
 */
final class OfficeHoursCardHours {

  /**
   * Hours fields => day name (for messages).
   */
  public const FIELDS = [
    'hours_weekdays' => 'Monday to Friday',
    'mon' => 'Monday',
    'tue' => 'Tuesday',
    'wed' => 'Wednesday',
    'thu' => 'Thursday',
    'fri' => 'Friday',
    'sat' => 'Saturday',
    'sun' => 'Sunday',
  ];

  /**
   * ISO day number => [field, name, short name].
   */
  public const DAYS = [
    1 => ['mon', 'Monday', 'Mon'],
    2 => ['tue', 'Tuesday', 'Tue'],
    3 => ['wed', 'Wednesday', 'Wed'],
    4 => ['thu', 'Thursday', 'Thu'],
    5 => ['fri', 'Friday', 'Fri'],
    6 => ['sat', 'Saturday', 'Sat'],
    7 => ['sun', 'Sunday', 'Sun'],
  ];

  /**
   * Parses one day's hours.
   *
   * @param string $text
   *   The typed hours.
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup|null $error
   *   Set to the reason when the text cannot be read.
   *
   * @return array<int, array{0: int, 1: int}>|null|false
   *   Sorted [open, close] minute pairs ([] = closed), NULL for empty text,
   *   or FALSE when the text cannot be read.
   */
  public static function parse(string $text, ?TranslatableMarkup &$error = NULL): array|null|false {
    $t = mb_strtolower(trim($text));
    $t = str_replace(["\u{2013}", "\u{2014}", "\u{2212}", "\u{00a0}"], ['-', '-', '-', ' '], $t);
    $t = (string) preg_replace('/\s+/', ' ', $t);
    $t = (string) preg_replace('/\s+(to|until|till|through)\s+/', ' - ', $t);
    if ($t === '') {
      return NULL;
    }
    if (preg_match('/^closed\.?$/', $t)) {
      return [];
    }
    if (preg_match('/^(open )?24 hours\.?$/', $t)) {
      return [[0, 1440]];
    }
    $ranges = [];
    foreach (preg_split('/\s*(?:,|;|&|\band\b)\s*/', $t) ?: [] as $part) {
      if ($part === '') {
        continue;
      }
      if (!preg_match('/^(.+?)\s*-\s*(.+)$/', $part, $m)) {
        $error = new TranslatableMarkup('"@part" is not a time range.', ['@part' => $part]);
        return FALSE;
      }
      $a = static::clock(trim($m[1]));
      $b = static::clock(trim($m[2]));
      if ($a === NULL || $b === NULL) {
        $error = new TranslatableMarkup('"@part" has a time that cannot be read.', ['@part' => $part]);
        return FALSE;
      }
      $range = static::resolve($a, $b);
      if ($range === NULL) {
        $error = new TranslatableMarkup('in "@part" the closing time is not after the opening time.', ['@part' => $part]);
        return FALSE;
      }
      $ranges[] = $range;
    }
    if (!$ranges) {
      $error = new TranslatableMarkup('no time range found.');
      return FALSE;
    }
    usort($ranges, static fn (array $x, array $y): int => $x[0] <=> $y[0]);
    for ($i = 1; $i < count($ranges); $i++) {
      if ($ranges[$i][0] < $ranges[$i - 1][1]) {
        $error = new TranslatableMarkup('two time ranges overlap.');
        return FALSE;
      }
    }
    return $ranges;
  }

  /**
   * Reads a clock time.
   *
   * @return array{0: int, 1: int, 2: string, 3: bool}|null
   *   [hour, minute, 'am'|'pm'|'', 24-hour clock] or NULL.
   */
  public static function clock(string $s): ?array {
    $s = trim($s, " .");
    if ($s === 'noon') {
      return [12, 0, 'pm', FALSE];
    }
    if ($s === 'midnight') {
      return [24, 0, '', TRUE];
    }
    if (!preg_match('/^(\d{1,2})(?:[:.](\d{2}))?\s*(?:([ap])\.?\s*m?\.?)?$/', $s, $m)) {
      return NULL;
    }
    $h = (int) $m[1];
    $i = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
    $mer = $m[3] ?? '';
    if ($i > 59) {
      return NULL;
    }
    if ($mer !== '') {
      return $h >= 1 && $h <= 12 ? [$h, $i, $mer . 'm', FALSE] : NULL;
    }
    // 24-hour clock: 13:00, 08:30 (leading zero) or 0:00.
    $h24 = $h > 12 || $h === 0 || ($m[1][0] === '0');
    return $h <= 24 ? [$h, $i, '', $h24] : NULL;
  }

  /**
   * Minutes after midnight for a clock time with a meridiem.
   */
  public static function minutes(int $h, int $i, string $mer): int {
    if ($mer === '') {
      return $h * 60 + $i;
    }
    return ($h % 12 + ($mer === 'pm' ? 12 : 0)) * 60 + $i;
  }

  /**
   * Resolves a range, filling in AM/PM the way people write office hours.
   *
   * "8-5" is 8 AM to 5 PM; "8 - 5 PM" and "8 AM - 5" too; "1-5 pm" is
   * 1 PM to 5 PM. A closing time of 12:00 AM or midnight means the end of
   * the day.
   *
   * @return array{0: int, 1: int}|null
   *   [open, close] or NULL if close is not after open.
   */
  public static function resolve(array $a, array $b): ?array {
    [$ah, $ai, $am, $a24] = $a;
    [$bh, $bi, $bm, $b24] = $b;
    if ($am === '' && !$a24 && $bm !== '') {
      $start = static::minutes($ah, $ai, $bm);
      $end = static::minutes($bh, $bi, $bm);
      if ($start >= $end) {
        $start = static::minutes($ah, $ai, $bm === 'pm' ? 'am' : 'pm');
      }
    }
    else {
      if ($am === '' && !$a24) {
        // Business-hours guess: 7-11 morning, 12 noon, 1-6 afternoon.
        $am = ($ah >= 7 && $ah <= 11) ? 'am' : 'pm';
      }
      $start = static::minutes($ah, $ai, $am);
      if ($bm === '' && !$b24) {
        $end = static::minutes($bh, $bi, 'am');
        if ($end <= $start) {
          $end = static::minutes($bh, $bi, 'pm');
        }
      }
      else {
        $end = static::minutes($bh, $bi, $bm);
      }
    }
    if ($end === 0) {
      $end = 1440;
    }
    return $end > $start && $end <= 1440 ? [$start, $end] : NULL;
  }

  /**
   * The resolved week for a location.
   *
   * @return array<int, array<int, array{0: int, 1: int}>>
   *   ISO day (1-7) => ranges ([] = closed). Unreadable text counts as
   *   closed (validation stops it from being saved).
   */
  public static function week(array $loc): array {
    $weekday = static::parse((string) ($loc['hours_weekdays'] ?? ''));
    $week = [];
    foreach (static::DAYS as $n => [$field]) {
      $own = static::parse((string) ($loc[$field] ?? ''));
      if (!is_array($own) && $n <= 5) {
        $own = $weekday;
      }
      $week[$n] = is_array($own) ? $own : [];
    }
    return $week;
  }

  /**
   * Formats minutes after midnight in AP Style, for example "8 a.m.".
   */
  public static function time(int $m): string {
    // AP Style: "9 a.m.", "4:30 p.m.", "noon", "midnight".
    return ApDate::minutes($m);
  }

  /**
   * Display rows, grouping shared hours while showing weekend-only pairs separately.
   *
   * @return array<int, array<string, mixed>>
   *   Rows for the template.
   */
  public static function rows(array $week, bool $group): array {
    $rows = [];
    foreach ($week as $n => $ranges) {
      $last = $rows ? count($rows) - 1 : -1;
      if ($group && $last >= 0 && $rows[$last]['_ranges'] === $ranges) {
        $rows[$last]['_days'][] = $n;
        continue;
      }
      $rows[] = ['_days' => [$n], '_ranges' => $ranges];
    }
    foreach ($rows as $index => $row) {
      if ($row['_days'] === [6, 7]) {
        array_splice($rows, $index, 1, [
          ['_days' => [6], '_ranges' => $row['_ranges']],
          ['_days' => [7], '_ranges' => $row['_ranges']],
        ]);
        break;
      }
    }
    foreach ($rows as &$row) {
      $days = $row['_days'];
      $first = static::DAYS[$days[0]];
      $lastd = static::DAYS[end($days)];
      $ranges = $row['_ranges'];
      $row += [
        'days' => implode(',', $days),
        'count' => count($days),
        'first' => (string) new TranslatableMarkup($first[1]),
        'last' => (string) new TranslatableMarkup($lastd[1]),
        'closed' => $ranges === [],
        'allday' => $ranges === [[0, 1440]],
        'ranges' => array_map(static fn (array $r): array => ['a' => static::time($r[0]), 'b' => static::time($r[1])], $ranges),
      ];
    }
    unset($row);
    return array_map(static function (array $r): array {
      unset($r['_days'], $r['_ranges']);
      return $r;
    }, $rows);
  }

}
