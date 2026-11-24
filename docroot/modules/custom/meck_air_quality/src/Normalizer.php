<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

/**
 * Turns raw feed JSON into small, validated, display-ready arrays.
 *
 * Never invents values: anything missing or malformed is dropped.
 */
final class Normalizer {

  public const TIMEZONE = 'America/New_York';

  private const POLLUTANTS = [
    'OZONE' => 'Ozone',
    'O3' => 'Ozone',
    'PM2.5' => 'PM2.5',
  ];

  /**
   * Current reading: the highest valid ozone / PM2.5 row, or NULL.
   */
  public static function current(mixed $decoded, ?\DateTimeZone $tz = NULL): ?array {
    $tz ??= new \DateTimeZone(self::TIMEZONE);
    if (!is_array($decoded) || !isset($decoded['rows']) || !is_array($decoded['rows'])) {
      return NULL;
    }
    $best = NULL;
    foreach ($decoded['rows'] as $wrap) {
      $row = is_array($wrap) && isset($wrap['row']) && is_array($wrap['row']) ? $wrap['row'] : NULL;
      if (!$row) {
        continue;
      }
      $pollutant = self::pollutant($row['parameter'] ?? NULL);
      $aqi = Aqi::parseAqi($row['aqi'] ?? NULL);
      if ($pollutant === NULL || $aqi === NULL) {
        continue;
      }
      if ($best === NULL || $aqi > $best['aqi']) {
        $category = Aqi::categoryForAqi($aqi);
        $best = [
          'aqi' => $aqi,
          'category' => $category,
          'category_label' => Aqi::label($category),
          'pollutant' => $pollutant,
          'observed' => self::observed($row['datetime'] ?? NULL, $tz),
        ];
      }
    }
    return $best;
  }

  /**
   * Forecast: up to two dates on/after "today" in Eastern time.
   */
  public static function forecast(mixed $decoded, \DateTimeImmutable $now): array {
    if (!is_array($decoded) || !array_is_list($decoded)) {
      return [];
    }
    $tz = new \DateTimeZone(self::TIMEZONE);
    $today = $now->setTimezone($tz)->format('Y-m-d');
    $days = [];
    foreach ($decoded as $row) {
      if (!is_array($row)) {
        continue;
      }
      $date = trim((string) ($row['DateForecast'] ?? $row['dateValid'] ?? ''));
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) || $date < $today) {
        continue;
      }
      $pollutant = self::pollutant($row['ParameterName'] ?? $row['parameterName'] ?? NULL);
      if ($pollutant === NULL) {
        continue;
      }
      $aqi = Aqi::parseAqi($row['AQI'] ?? $row['aqi'] ?? NULL);
      $catRaw = $row['Category']['Number'] ?? $row['categoryNumber'] ?? NULL;
      $category = $aqi !== NULL ? Aqi::categoryForAqi($aqi) : (is_numeric($catRaw) && Aqi::label((int) $catRaw) ? (int) $catRaw : NULL);
      if ($category === NULL) {
        continue;
      }
      $days[$date][$pollutant] = [
        'pollutant' => $pollutant,
        'aqi' => $aqi,
        'category' => $category,
        'category_label' => Aqi::label($category),
      ];
    }
    ksort($days);
    $out = [];
    $tomorrow = (new \DateTimeImmutable($today, $tz))->modify('+1 day')->format('Y-m-d');
    foreach (array_slice($days, 0, 2, TRUE) as $date => $items) {
      $d = new \DateTimeImmutable($date, $tz);
      $day = $date === $today ? 'Today' : ($date === $tomorrow ? 'Tomorrow' : $d->format('l'));
      $ordered = [];
      foreach (['Ozone', 'PM2.5'] as $p) {
        if (isset($items[$p])) {
          $ordered[] = $items[$p] + ['missing' => FALSE];
        }
        else {
          $ordered[] = ['pollutant' => $p, 'aqi' => NULL, 'category' => NULL, 'category_label' => NULL, 'missing' => TRUE];
        }
      }
      $out[] = ['date' => $date, 'heading' => $day . ' · ' . self::apDate($d), 'items' => $ordered];
    }
    return $out;
  }

  /**
   * AP-style short date, e.g. "Nov. 6", "March 3", "Sept. 3".
   */
  public static function apDate(\DateTimeInterface $d): string {
    $m = ['', 'Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
    return $m[(int) $d->format('n')] . ' ' . $d->format('j');
  }

  /**
   * Formats a source timestamp only if it carries an explicit zone/offset.
   */
  private static function observed(mixed $raw, \DateTimeZone $tz): ?string {
    if (!is_string($raw) || !preg_match('/(Z|[+-]\d{2}:?\d{2})$/', trim($raw))) {
      return NULL;
    }
    try {
      $d = (new \DateTimeImmutable(trim($raw)))->setTimezone($tz);
    }
    catch (\Exception) {
      return NULL;
    }
    $ampm = $d->format('a') === 'am' ? 'a.m.' : 'p.m.';
    return self::apDate($d) . ', ' . $d->format('Y') . ' · ' . $d->format('g:i') . " $ampm " . $d->format('T');
  }

  /**
   * Maps a feed parameter name to a display name, or NULL.
   */
  private static function pollutant(mixed $raw): ?string {
    return is_string($raw) ? (self::POLLUTANTS[strtoupper(trim($raw))] ?? NULL) : NULL;
  }

}
