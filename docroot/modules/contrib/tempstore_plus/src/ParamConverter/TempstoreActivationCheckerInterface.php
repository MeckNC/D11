<?php

declare(strict_types=1);

namespace Drupal\tempstore_plus\ParamConverter;

use Drupal\Core\Entity\EntityInterface;

/**
 * Interface for checking if tempstore entity swapping should be active.
 *
 * Implementations determine whether the param converter should swap
 * entities with their tempstore versions. This allows modules like
 * edit_plus to inject their mode and permission checking logic.
 */
interface TempstoreActivationCheckerInterface {

  /**
   * Determines if tempstore swapping should be active.
   *
   * @return bool
   *   TRUE if tempstore entities should be loaded, FALSE otherwise.
   */
  public function isActive(): bool;

  /**
   * Called when an entity is swapped with its tempstore version.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The tempstore entity that was swapped in.
   */
  public function onEntitySwapped(EntityInterface $entity): void;

}
