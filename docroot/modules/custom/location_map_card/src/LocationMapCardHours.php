<?php

declare(strict_types=1);

namespace Drupal\location_map_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Opening hours rows: options and AP Style text.
 *
 * AP Style: "8 a.m.", "8:30 a.m.", "noon", "midnight"; days spelled out;
 * ranges with "to". Each row is entered as select lists (first day, last
 * day, opens, closes) and a "Closed all day" checkbox, never as typed text.
 * The card shows each row as two columns, days ("Monday to Friday") and time
 * ("8 a.m. to 5 p.m."); only the editor form legend joins them with a colon.
 */
final class LocationMapCardHours {

  /**
   * Days of the week, Monday first.
   */
  public const DAYS = [
    'mon' => 'Monday',
    'tue' => 'Tuesday',
    'wed' => 'Wednesday',
    'thu' => 'Thursday',
    'fri' => 'Friday',
    'sat' => 'Saturday',
    'sun' => 'Sunday',
  ];

  /**
   * Time options every 30 minutes, keyed HH:MM, labeled in AP Style.
   *
   * @return array<string, string>
   *   Options.
   */
  public static function times(): array {
    static $times;
    if ($times === NULL) {
      $times = [];
      for ($m = 0; $m < 24 * 60; $m += 30) {
        $key = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        $times[$key] = static::apTime($key);
      }
    }
    return $times;
  }

  /**
   * One HH:MM time in AP Style ("8 a.m.", "4:30 p.m.", "noon", "midnight").
   */
  public static function apTime(string $time): string {
    if (!preg_match('/^(\d{2}):(\d{2})$/', $time, $m)) {
      return '';
    }
    $h = (int) $m[1];
    $min = (int) $m[2];
    if ($min === 0 && $h === 12) {
      return 'noon';
    }
    if ($min === 0 && $h === 0) {
      return 'midnight';
    }
    $h12 = $h % 12 ?: 12;
    return ($min ? sprintf('%d:%02d', $h12, $min) : (string) $h12) . ($h < 12 ? ' a.m.' : ' p.m.');
  }

  /**
   * The day label of a row: "Monday" or "Monday to Friday".
   */
  public static function days(array $row): string {
    $first = (string) ($row['first_day'] ?? '');
    $last = (string) ($row['last_day'] ?? '');
    if (!isset(static::DAYS[$first])) {
      return '';
    }
    if ($last !== '' && $last !== $first && isset(static::DAYS[$last])) {
      return (string) new TranslatableMarkup('@first to @last', ['@first' => static::DAYS[$first], '@last' => static::DAYS[$last]]);
    }
    return static::DAYS[$first];
  }

  /**
   * The time text of a row: "8 a.m. to 5 p.m." or "Closed".
   */
  public static function time(array $row): string {
    if (!empty($row['closed'])) {
      return (string) new TranslatableMarkup('Closed');
    }
    return (string) new TranslatableMarkup('@opens to @closes', [
      '@opens' => static::apTime((string) ($row['opens'] ?? '')),
      '@closes' => static::apTime((string) ($row['closes'] ?? '')),
    ]);
  }

  /**
   * Rows for display: [['days' => ..., 'time' => ...], ...].
   *
   * @return array<int, array{days: string, time: string}>
   *   Rows with a first day.
   */
  public static function rows(array $items): array {
    $out = [];
    foreach ($items as $row) {
      if (!is_array($row) || ($days = static::days($row)) === '') {
        continue;
      }
      $out[] = ['days' => $days, 'time' => static::time($row)];
    }
    return $out;
  }

  /**
   * Editor form legend summary, for example "Monday to Friday: 8 a.m. to 5 p.m.".
   */
  public static function summary(array $row): string {
    $days = static::days($row);
    return $days === '' ? '' : $days . ': ' . static::time($row);
  }

  /**
   * Validation messages for one used row, keyed by field.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Messages.
   */
  public static function validateRow(array $row): array {
    $errors = [];
    $order = array_flip(array_keys(static::DAYS));
    $first = (string) ($row['first_day'] ?? '');
    $last = (string) ($row['last_day'] ?? '');
    if ($last !== '' && isset($order[$first], $order[$last]) && $order[$last] < $order[$first]) {
      $errors['last_day'] = new TranslatableMarkup('The last day must come after the first day (the week starts on Monday). Use two rows for a range across Sunday.');
    }
    if (empty($row['closed']) && strcmp((string) ($row['closes'] ?? ''), (string) ($row['opens'] ?? '')) <= 0 && ($row['closes'] ?? '') !== '00:00') {
      $errors['closes'] = new TranslatableMarkup('The closing time must be after the opening time, or check "Closed all day".');
    }
    return $errors;
  }

}
