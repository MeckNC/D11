<?php

declare(strict_types=1);

namespace Drupal\meck_event_page;

use Drupal\node\NodeInterface;

/**
 * Reads a Meck Event's dates, series and In person / Online / Hybrid type.
 */
final class EventDates {

  public const DATES = 'field_event_dates';
  public const SERIES = 'field_event_series';
  public const ONLINE = 'field_join_online';
  public const INFO = 'field_info_message';
  public const CONTACTS = 'field_event_contacts';
  public const ATTENDANCE = 'field_event_attendance';
  public const SMARTDATE = 'field_event_datetime';
  public const BUNDLE = 'meck_event';
  public const VOCABULARY = 'event_series';

  /**
   * The county facilities (Meck Service Locations' list), when available.
   *
   * @return array<string, array{title: string, url: string, address: string}>
   */
  public static function facilities(): array {
    return \Drupal::hasService('meck_service_locations.facilities') ? \Drupal::service('meck_service_locations.facilities')->all() : [];
  }

  /**
   * Facility select options: key => name.
   */
  public static function facilityOptions(): array {
    return array_map(static fn(array $f): string => $f['title'], static::facilities());
  }

  /**
   * The event's dates as plain arrays, earliest first.
   *
   * @return array<int, array{start: int, end: int, facility: string, place: string, address: string, signup: string, online: string, note: string}>
   */
  public static function rows(NodeInterface $node): array {
    if (!$node->hasField(self::DATES)) {
      return [];
    }
    $rows = [];
    foreach ($node->get(self::DATES) as $item) {
      if ($item->isEmpty()) {
        continue;
      }
      $start = (int) $item->start;
      $rows[] = [
        'start' => $start,
        'end' => is_numeric($item->end) && (int) $item->end > $start ? (int) $item->end : $start + 3600,
        'facility' => (string) $item->facility,
        'place' => (string) $item->place,
        'address' => (string) $item->address,
        'signup' => (string) $item->signup,
        'online' => (string) $item->online,
        'note' => (string) $item->note,
      ];
    }
    usort($rows, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
    return $rows;
  }

  /**
   * Dates that have not ended yet, earliest first.
   */
  public static function upcoming(NodeInterface $node, ?int $now = NULL): array {
    $now ??= \Drupal::time()->getRequestTime();
    return array_values(array_filter(static::rows($node), static fn(array $r): bool => $r['end'] >= $now));
  }

  /**
   * The next date (or the last one, when every date has passed).
   */
  public static function next(NodeInterface $node, ?int $now = NULL): ?array {
    $upcoming = static::upcoming($node, $now);
    if ($upcoming) {
      return $upcoming[0];
    }
    $rows = static::rows($node);
    return $rows ? end($rows) : NULL;
  }

  /**
   * The event-wide Join Online link, or ''.
   */
  public static function eventOnline(NodeInterface $node): string {
    return $node->hasField(self::ONLINE) && !$node->get(self::ONLINE)->isEmpty() ? (string) $node->get(self::ONLINE)->first()->getUrl()->toString() : '';
  }

  /**
   * In person, Online or Hybrid for one date: 'in_person', 'online', 'hybrid' or ''.
   */
  public static function rowType(array $row, string $event_online = ''): string {
    $place = trim($row['facility'] . $row['place'] . $row['address']) !== '';
    $online = trim($row['online']) !== '' || $event_online !== '';
    return $place && $online ? 'hybrid' : ($place ? 'in_person' : ($online ? 'online' : ''));
  }

  /**
   * The event's type: from its next date, else from all of its dates.
   */
  public static function eventType(NodeInterface $node): string {
    $online = static::eventOnline($node);
    $next = static::next($node);
    if ($next && ($type = static::rowType($next, $online)) !== '') {
      return $type;
    }
    return $online !== '' ? 'online' : '';
  }

  /**
   * Labels for the three types.
   */
  public static function typeLabels(): array {
    return [
      'in_person' => (string) t('In person'),
      'online' => (string) t('Online'),
      'hybrid' => (string) t('Hybrid'),
    ];
  }

}
