<?php

declare(strict_types=1);

namespace Drupal\meck_property_page\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\FieldableEntityInterface;

/**
 * Shared parts of the property header and details blocks.
 */
abstract class PropertyBlockBase extends BlockBase {

  /**
   * The page's content, from the Layout Builder context.
   */
  protected function node(): ?FieldableEntityInterface {
    try {
      $entity = $this->getContextValue('entity');
    }
    catch (\Throwable) {
      return NULL;
    }
    return $entity instanceof FieldableEntityInterface ? $entity : NULL;
  }

  /**
   * Cache metadata for the content (and its terms and image).
   */
  protected function cacheFor(FieldableEntityInterface $node, array $tags = []): array {
    foreach (['field_park_amenities', 'field_park_region', 'field_historic_area', 'field_historic_property_type'] as $field) {
      if ($node->hasField($field)) {
        foreach ($node->get($field) as $item) {
          if ($item->entity) {
            $tags = Cache::mergeTags($tags, $item->entity->getCacheTags());
          }
        }
      }
    }
    return ['tags' => Cache::mergeTags($node->getCacheTags(), $tags), 'contexts' => $node->getCacheContexts()];
  }

}
