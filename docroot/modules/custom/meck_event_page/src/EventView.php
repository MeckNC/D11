<?php

declare(strict_types=1);

namespace Drupal\meck_event_page;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\meck_component_base\ApDate;
use Drupal\node\NodeInterface;

/**
 * Builds the pieces of the Meck Event page (Figma "Events").
 */
final class EventView {

  /**
   * #586 (Mike, Dec. 7, 2026): AP style dates and times on event pages,
   * from Meck Component Base's ApDate: the weekday spelled out, AP months
   * (Jan., Feb., Aug., Sept., Oct., Nov., Dec.; March to July in full), the
   * year only when it is not this year, "6 p.m.", noon and midnight, and
   * ranges with "to" sharing the suffix ("6 to 8 p.m."). maxAge() keeps a
   * cached page from showing a wrong year after Dec. 31.
   */

  /**
   * "Tuesday, Dec. 8" (", 2027" when not this year).
   */
  public static function day(int $ts): string {
    return ApDate::dateThisYear($ts, TRUE, static::tz());
  }

  /**
   * The same as day(), for cards and lists (one date style everywhere).
   */
  public static function shortDay(int $ts): string {
    return static::day($ts);
  }

  /**
   * The date for a <time datetime> attribute: "2026-12-08".
   */
  public static function iso(int $ts): string {
    return (new \DateTimeImmutable('@' . $ts))->setTimezone(new \DateTimeZone(static::tz()))->format('Y-m-d');
  }

  /**
   * AP style time: "2 p.m.", "3:30 p.m.", "noon".
   */
  public static function time(int $ts): string {
    return ApDate::time($ts, static::tz());
  }

  /**
   * "6 to 8 p.m.", "All day", or a multi-day range
   * ("6 p.m. Dec. 8 to 2 p.m. Dec. 9").
   */
  public static function times(array $row): string {
    $tz = static::tz();
    $s = ApDate::toDate((int) $row['start'], $tz);
    $e = ApDate::toDate(max((int) $row['start'], (int) $row['end']), $tz);
    $sm = (int) $s->format('G') * 60 + (int) $s->format('i');
    $em = (int) $e->format('G') * 60 + (int) $e->format('i');
    if ($sm === 0 && ((int) $row['end'] - (int) $row['start']) >= 86340 && ($em === 0 || $em >= 1439)) {
      $days = (int) floor(((int) $row['end'] - (int) $row['start'] + 60) / 86400);
      return $days > 1 ? (string) t('All day, @from to @to', ['@from' => ApDate::date($s, FALSE, FALSE), '@to' => ApDate::date($e->modify($em === 0 ? '-1 day' : '+0 day'), FALSE, FALSE)]) : (string) t('All day');
    }
    if ($s->format('Ymd') !== $e->format('Ymd') && !($em === 0 && $s->modify('+1 day')->format('Ymd') === $e->format('Ymd'))) {
      return ApDate::minutes($sm) . ' ' . ApDate::date($s, FALSE, FALSE) . ' ' . (string) t('to') . ' ' . ApDate::minutes($em) . ' ' . ApDate::date($e, FALSE, FALSE);
    }
    return ApDate::timeSpan($sm, $em === 0 && $sm > 0 ? 1440 : $em);
  }

  /**
   * The site time zone (event dates are stored as timestamps).
   */
  public static function tz(): string {
    return (string) (\Drupal::config('system.date')->get('timezone.default') ?: ApDate::TZ);
  }

  /**
   * A date row's place for display: name, address lines, link.
   */
  public static function place(array $row): ?array {
    $name = trim($row['place']);
    $address = array_values(array_filter(array_map('trim', explode("\n", $row['address']))));
    if ($name === '' && !$address) {
      return NULL;
    }
    $url = trim($row['facility']) !== '' && preg_match('#^https?://#', $row['facility']) ? $row['facility'] : '';
    if ($url === '' && $address) {
      $url = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($name . ' ' . implode(' ', $address)));
    }
    return [
      'name' => $name !== '' ? $name : $address[0],
      'lines' => $name !== '' ? $address : array_slice($address, 1),
      'url' => $url,
      'key' => strtolower(preg_replace('/\W+/', '', $name . implode('', $address))),
    ];
  }

  /**
   * The Add to Calendar (.ics) address for one date.
   */
  public static function icsUrl(NodeInterface $node, int $start): string {
    return Url::fromRoute('meck_event_page.ics', ['node' => $node->id(), 'start' => $start])->toString();
  }

  /**
   * The Join Online link for a date (its own, else the event's).
   */
  public static function online(NodeInterface $node, ?array $row): string {
    $own = $row ? trim($row['online']) : '';
    return $own !== '' ? $own : EventDates::eventOnline($node);
  }

  /**
   * Upcoming dates of other events in the same series.
   *
   * @return array<int, array{row: array, node: \Drupal\node\NodeInterface}>
   */
  public static function seriesDates(NodeInterface $node, CacheableMetadata $cache): array {
    if (!$node->hasField(EventDates::SERIES) || $node->get(EventDates::SERIES)->isEmpty()) {
      return [];
    }
    $tid = (int) $node->get(EventDates::SERIES)->target_id;
    $cache->addCacheTags(['node_list:' . EventDates::BUNDLE]);
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $ids = $storage->getQuery()->accessCheck(TRUE)->condition('type', EventDates::BUNDLE)->condition('status', 1)
      ->condition(EventDates::SERIES, $tid)->condition('nid', $node->id(), '<>')->range(0, 50)->execute();
    $out = [];
    foreach ($storage->loadMultiple($ids) as $other) {
      foreach (EventDates::upcoming($other) as $row) {
        $out[] = ['row' => $row, 'node' => $other];
      }
    }
    usort($out, static fn(array $a, array $b): int => $a['row']['start'] <=> $b['row']['start']);
    return $out;
  }

  /**
   * Up to $limit upcoming events that share a category, soonest first.
   *
   * Falls back to any upcoming events when none share a category.
   *
   * @return \Drupal\node\NodeInterface[]
   */
  public static function related(NodeInterface $node, int $limit, CacheableMetadata $cache): array {
    $cache->addCacheTags(['node_list:' . EventDates::BUNDLE]);
    $storage = \Drupal::entityTypeManager()->getStorage('node');
    $now = \Drupal::time()->getRequestTime();
    $series = $node->hasField(EventDates::SERIES) ? (int) $node->get(EventDates::SERIES)->target_id : 0;
    $cats = $node->hasField('field_event_category') ? array_column($node->get('field_event_category')->getValue(), 'target_id') : [];
    $pick = function (?array $cats) use ($storage, $now, $node, $series, $limit): array {
      $q = $storage->getQuery()->accessCheck(TRUE)->condition('type', EventDates::BUNDLE)->condition('status', 1)
        ->condition('nid', $node->id(), '<>')->condition(EventDates::SMARTDATE . '.end_value', $now, '>=')
        ->sort(EventDates::SMARTDATE . '.value')->range(0, $limit * 4);
      if ($cats) {
        $q->condition('field_event_category', $cats, 'IN');
      }
      $found = [];
      foreach ($storage->loadMultiple($q->execute()) as $n) {
        if ($series && $n->hasField(EventDates::SERIES) && (int) $n->get(EventDates::SERIES)->target_id === $series) {
          continue;
        }
        $next = EventDates::upcoming($n, $now)[0] ?? NULL;
        if ($next) {
          $found[$n->id()] = [$next['start'], $n];
        }
      }
      uasort($found, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
      return array_slice(array_column($found, 1), 0, $limit);
    };
    $out = $cats ? $pick($cats) : [];
    if (count($out) < $limit) {
      $seen = array_map(static fn(NodeInterface $n) => $n->id(), $out);
      foreach ($pick(NULL) as $n) {
        if (count($out) >= $limit) {
          break;
        }
        if (!in_array($n->id(), $seen, TRUE)) {
          $out[] = $n;
        }
      }
    }
    return $out;
  }

  /**
   * A card for an event: type, title, link, next date, place summary.
   */
  public static function card(NodeInterface $node): array {
    $next = EventDates::next($node);
    $places = [];
    foreach (EventDates::upcoming($node) ?: ($next ? [$next] : []) as $row) {
      if ($p = static::place($row)) {
        $places[$p['key']] = $p['name'];
      }
    }
    $type = EventDates::eventType($node);
    return [
      'title' => $node->label(),
      'url' => $node->toUrl()->toString(),
      'type' => $type,
      'type_label' => EventDates::typeLabels()[$type] ?? '',
      'day' => $next ? static::shortDay($next['start']) : '',
      'day_iso' => $next ? static::iso($next['start']) : '',
      'place' => count($places) > 1 ? (string) t('Multiple Locations') : ($places ? reset($places) : ($type === 'online' ? (string) t('Online') : '')),
    ];
  }

  /**
   * Cache max-age: until the next date ends (so "next" moves on its own).
   */
  public static function maxAge(NodeInterface $node): int {
    $now = \Drupal::time()->getRequestTime();
    foreach (EventDates::upcoming($node, $now) as $row) {
      // #586: never past Dec. 31, so the year shown stays right.
      return max(60, min(86400, $row['end'] - $now + 1, ApDate::secondsToYearEnd(static::tz(), $now)));
    }
    return min(86400, ApDate::secondsToYearEnd(static::tz(), $now));
  }

}
