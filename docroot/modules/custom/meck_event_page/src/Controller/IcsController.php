<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\meck_event_page\EventDates;
use Drupal\meck_event_page\EventView;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Add to Calendar: one date of an event as an .ics file.
 */
final class IcsController {

  /**
   * The .ics file for the date that starts at $start.
   */
  public function download(NodeInterface $node, string $start): CacheableResponse {
    if ($node->bundle() !== EventDates::BUNDLE) {
      throw new NotFoundHttpException();
    }
    $row = NULL;
    foreach (EventDates::rows($node) as $r) {
      if ($r['start'] === (int) $start) {
        $row = $r;
        break;
      }
    }
    if (!$row) {
      throw new NotFoundHttpException();
    }
    $place = EventView::place($row);
    $location = $place ? trim($place['name'] . ($place['lines'] ? ', ' . implode(', ', $place['lines']) : '')) : '';
    $online = EventView::online($node, $row);
    $url = $node->toUrl('canonical', ['absolute' => TRUE])->toString();
    $summary = $node->hasField('field_summary') && !$node->get('field_summary')->isEmpty() ? trim(strip_tags((string) $node->get('field_summary')->value)) : '';
    $description = trim($summary . "\n\n" . ($online !== '' ? 'Join online: ' . $online . "\n" : '') . $url);
    $host = \Drupal::request()->getHost();
    $lines = [
      'BEGIN:VCALENDAR',
      'VERSION:2.0',
      'PRODID:-//Mecklenburg County//Meck Event//EN',
      'CALSCALE:GREGORIAN',
      'METHOD:PUBLISH',
      'BEGIN:VEVENT',
      'UID:meck-event-' . $node->id() . '-' . $row['start'] . '@' . $host,
      'DTSTAMP:' . gmdate('Ymd\THis\Z'),
      'DTSTART:' . gmdate('Ymd\THis\Z', $row['start']),
      'DTEND:' . gmdate('Ymd\THis\Z', $row['end']),
      'SUMMARY:' . static::escape($node->label()),
      'DESCRIPTION:' . static::escape($description),
      'URL:' . $url,
    ];
    if ($location !== '' || $online !== '') {
      $lines[] = 'LOCATION:' . static::escape($location !== '' ? $location : $online);
    }
    $lines[] = 'END:VEVENT';
    $lines[] = 'END:VCALENDAR';
    $body = implode("\r\n", array_map([static::class, 'fold'], $lines)) . "\r\n";
    $name = preg_replace('/[^a-z0-9]+/', '-', strtolower($node->label())) ?: 'event';
    $response = new CacheableResponse($body, 200, [
      'Content-Type' => 'text/calendar; charset=utf-8',
      'Content-Disposition' => 'attachment; filename="' . trim(substr($name, 0, 60), '-') . '-' . gmdate('Y-m-d', $row['start']) . '.ics"',
    ]);
    $response->addCacheableDependency(CacheableMetadata::createFromObject($node));
    return $response;
  }

  /**
   * iCalendar text escaping.
   */
  public static function escape(string $text): string {
    return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], $text);
  }

  /**
   * Folds a line to 75 octets.
   */
  public static function fold(string $line): string {
    $out = '';
    while (strlen($line) > 75) {
      $cut = 75;
      while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
        $cut--;
      }
      $out .= substr($line, 0, $cut) . "\r\n ";
      $line = substr($line, $cut);
    }
    return $out . $line;
  }

}
