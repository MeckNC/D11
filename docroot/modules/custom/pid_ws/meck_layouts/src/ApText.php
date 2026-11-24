<?php

declare(strict_types=1);

namespace Drupal\meck_layouts;

/**
 * AP style for numbers and dates in editor text.
 *
 * Numbers one through nine are spelled out, 10 and up are figures. Dates
 * read "Nov. 22, 2026, 10:02 a.m." (March, April, May, June and July are
 * not abbreviated; "10 a.m." on the hour).
 */
final class ApText {

  private const WORDS = [1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];

  private const MONTHS = [1 => 'Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];

  /**
   * "two", "nine", "10", "1,200".
   */
  public static function number(int $n): string {
    return self::WORDS[$n] ?? number_format($n);
  }

  /**
   * "Nov. 22, 2026, 10:02 a.m." in the given time zone.
   */
  public static function date(int $timestamp, string $timezone): string {
    $d = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone($timezone));
    $minutes = $d->format('i');
    $time = $d->format('g') . ($minutes === '00' ? '' : ':' . $minutes) . ($d->format('a') === 'am' ? ' a.m.' : ' p.m.');
    if ($d->format('Hi') === '1200') {
      $time = 'noon';
    }
    elseif ($d->format('Hi') === '0000') {
      $time = 'midnight';
    }
    return self::MONTHS[(int) $d->format('n')] . ' ' . $d->format('j, Y') . ', ' . $time;
  }

  /**
   * "two sections", "one block", "12 blocks": AP number and the noun.
   *
   * The nouns come in translated (t('section'), t('sections')).
   */
  public static function count(int $n, string|\Stringable $singular, string|\Stringable $plural): string {
    return self::number($n) . ' ' . ($n === 1 ? (string) $singular : (string) $plural);
  }

  /**
   * "Two sections" (sentence start).
   */
  public static function ucfirst(string|\Stringable $text): string {
    $text = (string) $text;
    return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
  }

}
