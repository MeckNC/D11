<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Number and date formatting (AP Style dates).
 */
final class Format {

  private const MONTHS = [1 => 'Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];

  /**
   * AP Style date: "Nov. 1, 2026".
   */
  public static function apDate(int|string|null $ts): string {
    if ($ts === NULL || $ts === '') {
      return '';
    }
    $d = is_numeric($ts) ? (new \DateTime('@' . $ts))->setTimezone(new \DateTimeZone(date_default_timezone_get())) : new \DateTime((string) $ts);
    return self::MONTHS[(int) $d->format('n')] . ' ' . $d->format('j, Y');
  }

  /**
   * A value as shown in a table cell.
   */
  public static function value(mixed $v, string $kind): string {
    if ($v === NULL || $v === '') {
      return '';
    }
    if (!is_numeric($v)) {
      return (string) $v;
    }
    $v = (float) $v;
    $neg = $v < 0 ? '-' : '';
    $a = abs($v);
    return match ($kind) {
      'money' => $neg . '$' . number_format($a),
      'fee' => $neg . '$' . number_format($a, 2),
      'millions' => $neg . '$' . number_format($a, 2) . 'M',
      'cents' => $neg . number_format($a, 2) . '¢',
      'pct' => $neg . number_format($a * 100, 2) . '%',
      'count' => $neg . number_format($a, floor($a) == $a ? 0 : 2),
      default => (string) $v,
    };
  }

  /**
   * Screen reader text where symbols read badly ("49.27 cents").
   */
  public static function spoken(mixed $v, string $kind): string {
    if (!is_numeric($v)) {
      return (string) $v;
    }
    return match ($kind) {
      'cents' => number_format((float) $v, 2) . ' cents per $100 of value',
      'millions' => '$' . number_format((float) $v, 2) . ' million',
      default => self::short($v, $kind),
    };
  }

  /**
   * Short form for cards and chart labels: "$2.59 billion".
   */
  public static function short(mixed $v, string $kind): string {
    if (!is_numeric($v)) {
      return (string) $v;
    }
    $v = (float) $v;
    if ($kind === 'money' && abs($v) >= 1e9) {
      return ($v < 0 ? '-' : '') . '$' . rtrim(rtrim(number_format(abs($v) / 1e9, 2), '0'), '.') . ' billion';
    }
    if ($kind === 'money' && abs($v) >= 1e6) {
      return ($v < 0 ? '-' : '') . '$' . rtrim(rtrim(number_format(abs($v) / 1e6, 1), '0'), '.') . ' million';
    }
    return self::value($v, $kind);
  }

  /**
   * Percent change text, or '' when it can't be worked out.
   */
  public static function pctChange(mixed $from, mixed $to): string {
    if (!is_numeric($from) || !is_numeric($to) || (float) $from == 0.0) {
      return '';
    }
    $p = ((float) $to - (float) $from) / abs((float) $from) * 100;
    return ($p > 0 ? '+' : '') . number_format($p, 1) . '%';
  }

  /**
   * Difference in the value's own unit, signed.
   */
  public static function diff(mixed $from, mixed $to, string $kind): string {
    if (!is_numeric($from) || !is_numeric($to)) {
      return '';
    }
    $d = (float) $to - (float) $from;
    $s = self::value($d, $kind);
    return $d > 0 ? '+' . $s : $s;
  }

}
