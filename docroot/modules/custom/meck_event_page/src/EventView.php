<?php

declare(strict_types=1);

namespace Drupal\meck_event_page;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;

/**
 * Builds the pieces of the Meck Event page (Figma "Events").
 */
final class EventView {

  /**
   * "Thursday, April 2, 2026".
   */
  public static function day(int $ts): string {
    return \Drupal::service('date.formatter')->format($ts, 'custom', 'l, F j, Y');
  }

  /**
   * "Thu, Apr 16, 2026" for cards.
   */
  public static function shortDay(int $ts): string {
    return \Drupal::service('date.formatter')->format($ts, 'custom', 'l, M j, Y');
  }

  /**
   * AP style time: "2 p.m.", "3:30 p.m.", "noon".
   */
  public static function time(int $ts): string {
    $f = \Drupal::service('date.formatter');
    $h = $f->format($ts, 'custom', 'G:i');
    if ($h === '12:00') {
      return 'noon';
    }
    if ($h === '0:00') {
      return 'midnight';
    }
    $t = $f->format($ts, 'custom', 'i') === '00' ? $f->format($ts, 'custom', 'g') : $f->format($ts, 'custom', 'g:i');
    return $t . ' ' . ($f->format($ts, 'custom', 'a') === 'am' ? 'a.m.' : 'p.m.');
  }

  /**
   * "2 p.m. - 3:30 p.m." (or an all-day/multi-day range).
   */
  public static function times(array $row): string {
    $f = \Drupal::service('date.formatter');
    if ($f->format($row['start'], 'custom', 'Ymd') !== $f->format($row['end'] - 1, 'custom', 'Ymd')) {
      return static::time($row['start']) . ' - ' . $f->format($row['end'], 'custom', 'M j') . ', ' . static::time($row['end']);
    }
    return static::time($row['start']) . ' - ' . static::time($row['end']);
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
      'place' => count($places) > 1 ? (string) t('Multiple Locations') : ($places ? reset($places) : ($type === 'online' ? (string) t('Online') : '')),
    ];
  }

  /**
   * Cache max-age: until the next date ends (so "next" moves on its own).
   */
  public static function maxAge(NodeInterface $node): int {
    $now = \Drupal::time()->getRequestTime();
    foreach (EventDates::upcoming($node, $now) as $row) {
      return max(60, min(86400, $row['end'] - $now + 1));
    }
    return 86400;
  }

}
