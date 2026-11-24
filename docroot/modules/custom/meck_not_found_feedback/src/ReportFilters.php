<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback;

use Symfony\Component\HttpFoundation\Request;

/**
 * Report filters from the query string (?from=&to=&q=&internal=&comments=&status=).
 *
 * Dates are Y-m-d in the site's time zone; "to" includes the whole day.
 */
final class ReportFilters {

  /**
   * Days shown when no dates are picked.
   */
  public const DEFAULT_DAYS = 30;

  /**
   * Reads and cleans the filters.
   *
   * @return array{from: int, to: int, from_date: string, to_date: string, q: string, internal: bool, comments: bool, status: string, dated: bool}
   *   Filters for HitStorage::groups(), plus the date strings for the form.
   */
  public static function fromRequest(Request $request, string $timezone, ?int $now = NULL): array {
    $tz = new \DateTimeZone($timezone);
    $now = $now ?? \Drupal::time()->getRequestTime();
    $today = (new \DateTimeImmutable('@' . $now))->setTimezone($tz);
    $to = self::date((string) $request->query->get('to', ''), $tz) ?? $today;
    $from = self::date((string) $request->query->get('from', ''), $tz) ?? $today->modify('-' . (self::DEFAULT_DAYS - 1) . ' days');
    if ($from > $to) {
      [$from, $to] = [$to, $from];
    }
    $status = (string) $request->query->get('status', 'open');
    return [
      'from' => $from->setTime(0, 0)->getTimestamp(),
      'to' => $to->setTime(23, 59, 59)->getTimestamp(),
      'from_date' => $from->format('Y-m-d'),
      'to_date' => $to->format('Y-m-d'),
      'q' => mb_substr(trim((string) $request->query->get('q', '')), 0, 100),
      'internal' => (string) $request->query->get('internal', '') === '1',
      'comments' => (string) $request->query->get('comments', '') === '1',
      'status' => in_array($status, HitStorage::STATUSES, TRUE) ? $status : 'open',
      'dated' => $request->query->has('from') || $request->query->has('to'),
    ];
  }

  /**
   * Query string values for links (export, back to the report).
   */
  public static function query(array $filters): array {
    return array_filter([
      'from' => $filters['from_date'] ?? '',
      'to' => $filters['to_date'] ?? '',
      'q' => $filters['q'] ?? '',
      'internal' => !empty($filters['internal']) ? '1' : '',
      'comments' => !empty($filters['comments']) ? '1' : '',
      'status' => ($filters['status'] ?? 'open') !== 'open' ? $filters['status'] : '',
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
