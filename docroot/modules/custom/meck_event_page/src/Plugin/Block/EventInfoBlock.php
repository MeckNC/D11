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
 * The info message and the Locations row (the next date's place, then any
 * other places used by upcoming dates).
 */
#[Block(
  id: 'meck_event_info',
  admin_label: new TranslatableMarkup('Meck Event: info message and locations'),
  category: new TranslatableMarkup('Meck Event'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Event')),
  ],
)]
class EventInfoBlock extends EventBlockBase {

  /**
   * {@inheritdoc}
   */
  protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array {
    $info = NULL;
    if ($node->hasField(EventDates::INFO) && !$node->get(EventDates::INFO)->isEmpty()) {
      $item = $node->get(EventDates::INFO)->first();
      $info = ['#type' => 'processed_text', '#text' => (string) $item->value, '#format' => (string) ($item->format ?: 'basic_html')];
    }
    $rows = EventDates::upcoming($node) ?: array_filter([EventDates::next($node)]);
    $places = [];
    foreach ($rows as $row) {
      if (($p = EventView::place($row)) && !isset($places[$p['key']])) {
        $places[$p['key']] = $p;
      }
    }
    $online = EventView::online($node, $rows[0] ?? NULL);
    if (!$info && !$places && $online === '') {
      return [];
    }
    return [
      '#theme' => 'meck_event_info',
      '#info' => $info,
      '#places' => array_values($places),
      '#online' => $online !== '' && !$places,
    ];
  }

}
