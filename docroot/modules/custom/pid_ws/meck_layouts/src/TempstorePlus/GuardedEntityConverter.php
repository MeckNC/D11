<?php

declare(strict_types=1);

namespace Drupal\meck_layouts\TempstorePlus;

use Drupal\Core\Entity\EntityInterface;
use Drupal\tempstore_plus\ParamConverter\EntityConverter;

/**
 * Tempstore Plus's entity converter, without its endless loop (2.0.33).
 *
 * In edit mode, loadEntityFromTempstore() compares the draft and saved node
 * with toArray(). That computes the Metatag field, whose [node:url] token
 * builds the node's URL; Navigation Plus's outbound path processor turns
 * that URL back into a route match, which converts the node again, which
 * calls loadEntityFromTempstore() again, and so on until PHP gives up. Every
 * Layout Builder action on a page with a draft (move section, drag, ...)
 * timed out with a 502 after two minutes (Dec. 3, 2026, HLC home).
 *
 * While a node is being compared, a nested conversion of the same node
 * returns it as it is; the outer call still swaps in the draft.
 */
final class GuardedEntityConverter extends EntityConverter {

  /**
   * Entities being compared right now, by type and id.
   *
   * @var array<string, true>
   */
  private static array $active = [];

  /**
   * {@inheritdoc}
   */
  public function loadEntityFromTempstore(EntityInterface $entity): EntityInterface {
    $key = $entity->getEntityTypeId() . ':' . $entity->id();
    if (isset(self::$active[$key])) {
      return $entity;
    }
    self::$active[$key] = TRUE;
    try {
      return parent::loadEntityFromTempstore($entity);
    }
    finally {
      unset(self::$active[$key]);
    }
  }

}
