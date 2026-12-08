<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_event_page\EventDates;
use Drupal\meck_event_page\EventView;
use Drupal\node\NodeInterface;

/**
 * Future Dates: the event's other upcoming dates and its series' dates.
 */
#[Block(
  id: 'meck_event_future_dates',
  admin_label: new TranslatableMarkup('Meck Event: future dates'),
  category: new TranslatableMarkup('Meck Event'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Event')),
  ],
)]
class EventFutureDatesBlock extends EventBlockBase {

  /**
   * The most dates listed.
   */
  public const LIMIT = 12;

  /**
   * {@inheritdoc}
   */
  protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array {
    $entries = [];
    // The next date is in the banner; the rest of this event's dates follow.
    foreach (array_slice(EventDates::upcoming($node), 1) as $row) {
      $entries[] = ['row' => $row, 'node' => $node];
    }
    foreach (EventView::seriesDates($node, $cache) as $entry) {
      $entries[] = $entry;
    }
    usort($entries, static fn(array $a, array $b): int => $a['row']['start'] <=> $b['row']['start']);
    $dates = [];
    foreach (array_slice($entries, 0, self::LIMIT) as ['row' => $row, 'node' => $owner]) {
      $cache->addCacheableDependency($owner);
      $place = EventView::place($row);
      $dates[] = [
        'day' => EventView::shortDay($row['start']),
        'day_iso' => EventView::iso($row['start']),
        'times' => EventView::times($row),
        'place' => $place ? trim($place['name'] . ($place['lines'] ? ', ' . implode(', ', $place['lines']) : '')) : (EventView::online($owner, $row) !== '' ? (string) $this->t('Online') : ''),
        'note' => trim($row['note']),
        'signup' => trim($row['signup']),
        'ics' => EventView::icsUrl($owner, $row['start']),
        'other' => $owner->id() !== $node->id() ? ['title' => $owner->label(), 'url' => $owner->toUrl()->toString()] : NULL,
      ];
    }
    return $dates ? ['#theme' => 'meck_event_future_dates', '#dates' => $dates] : [];
  }

}
