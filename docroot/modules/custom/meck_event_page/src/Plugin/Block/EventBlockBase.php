<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_event_page\EventDates;
use Drupal\meck_event_page\EventView;
use Drupal\node\NodeInterface;

/**
 * Shared by the Meck Event page blocks: the event from the layout context.
 */
abstract class EventBlockBase extends BlockBase {

  /**
   * The event, or NULL outside a Meck Event (or a Layout Builder preview).
   */
  protected function event(): ?NodeInterface {
    try {
      $node = $this->getContextValue('entity');
    }
    catch (\Throwable) {
      return NULL;
    }
    return $node instanceof NodeInterface && $node->bundle() === EventDates::BUNDLE ? $node : NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->event();
    if (!$node) {
      return [];
    }
    $cache = CacheableMetadata::createFromObject($node)->setCacheMaxAge(EventView::maxAge($node));
    $build = $this->buildEvent($node, $cache);
    if ($build) {
      $build['#attached']['library'][] = 'meck_event_page/event_page';
    }
    $cache->applyTo($build);
    return $build;
  }

  /**
   * The block for one event.
   */
  abstract protected function buildEvent(NodeInterface $node, CacheableMetadata $cache): array;

}
