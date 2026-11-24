<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback;

use Symfony\Component\HttpFoundation\Request;

/**
 * Report filters from the query string (?from=&to=&page_filter=&vote=&q=).
 *
 * Dates are Y-m-d in the site's time zone; "to" includes the whole day.
 */
final class ReportFilters {

  /**
   * Reads and cleans the filters.
   *
   * @return array{from: int, to: int, from_date: string, to_date: string, page: string, vote: string, q: string}
   *   Filters for FeedbackStorage, plus the date strings for the form.
   */
  public static function fromRequest(Request $request, int $default_days, string $timezone, ?int $now = NULL): array {
    $tz = new \DateTimeZone($timezone);
    $now = $now ?? \Drupal::time()->getRequestTime();
    $today = (new \DateTimeImmutable('@' . $now))->setTimezone($tz);
    $to = self::date((string) $request->query->get('to', ''), $tz) ?? $today;
    $from = self::date((string) $request->query->get('from', ''), $tz) ?? $today->modify('-' . max(0, $default_days - 1) . ' days');
    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }
    // "page" is the pager's parameter, so the Page filter is "page_filter".
    $page = trim((string) $request->query->get('page_filter', ''));
    if ($page !== '' && !ctype_digit($page)) {
      $page = '/' . ltrim((string) parse_url($page, PHP_URL_PATH), '/');
    }
    $vote = (string) $request->query->get('vote', '');
    return [
      'from' => $from->setTime(0, 0)->getTimestamp(),
      'to' => $to->setTime(23, 59, 59)->getTimestamp(),
      'from_date' => $from->format('Y-m-d'),
      'to_date' => $to->format('Y-m-d'),
      'page' => mb_substr($page, 0, 255),
      'vote' => in_array($vote, ['yes', 'no'], TRUE) ? $vote : '',
      'q' => mb_substr(trim((string) $request->query->get('q', '')), 0, 100),
    ];
  }

  /**
   * Query string values for links (export, pre-filtered report).
   */
  public static function query(array $filters): array {
    return array_filter([
      'from' => $filters['from_date'] ?? '',
      'to' => $filters['to_date'] ?? '',
      'page_filter' => $filters['page'] ?? '',
      'vote' => $filters['vote'] ?? '',
      'q' => $filters['q'] ?? '',
    ], static fn ($v) => $v !== '');
  }

  /**
   * A Y-m-d date at midnight, or NULL.
   */
  protected static function date(string $value, \DateTimeZone $tz): ?\DateTimeImmutable {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return NULL;
    }
    $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
    return ($d && $d->format('Y-m-d') === $value) ? $d : NULL;
  }

}
