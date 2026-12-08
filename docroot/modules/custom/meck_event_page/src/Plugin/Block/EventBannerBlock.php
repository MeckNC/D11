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
 * The event banner: title (H1), next date and time, and the four buttons.
 */
#[Block(
  id: 'meck_event_banner',
  admin_label: new TranslatableMarkup('Meck Event: banner'),
  category: new TranslatableMarkup('Meck Event'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Event')),
  ],
)]
class EventBannerBlock extends EventBlockBase {

  /**
   * {@inheritdoc}
   */
  protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array {
    $next = EventDates::next($node);
    $upcoming = $next && $next['end'] >= \Drupal::time()->getRequestTime();
    $url = $node->toUrl('canonical', ['absolute' => TRUE])->toString();
    return [
      '#theme' => 'meck_event_banner',
      '#title' => $node->label(),
      '#day' => $next ? EventView::day($next['start']) : '',
      '#day_iso' => $next ? EventView::iso($next['start']) : '',
      '#times' => $next ? EventView::times($next) : '',
      '#past' => $next && !$upcoming,
      '#signup' => $upcoming ? trim($next['signup']) : '',
      '#ics' => $upcoming ? EventView::icsUrl($node, $next['start']) : '',
      '#online' => $upcoming ? EventView::online($node, $next) : '',
      '#share' => [
        'url' => $url,
        'title' => $node->label(),
        'id' => 'meck-event-share-' . $node->id(),
      ],
    ];
  }

}
