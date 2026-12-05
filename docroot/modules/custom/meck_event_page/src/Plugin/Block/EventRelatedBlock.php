<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Plugin\Context\EntityContextDefinition;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_event_page\EventView;
use Drupal\node\NodeInterface;

/**
 * Related Events: three upcoming events in the same category.
 */
#[Block(
  id: 'meck_event_related',
  admin_label: new TranslatableMarkup('Meck Event: related events'),
  category: new TranslatableMarkup('Meck Event'),
  context_definitions: [
    'entity' => new EntityContextDefinition('entity:node', new TranslatableMarkup('Event')),
  ],
)]
class EventRelatedBlock extends EventBlockBase {

  /**
   * {@inheritdoc}
   */
  protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array {
    $cards = array_map([EventView::class, 'card'], EventView::related($node, 3, $cache));
    return $cards ? ['#theme' => 'meck_event_related', '#cards' => $cards] : [];
  }

}
