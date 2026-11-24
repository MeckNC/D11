<?php

declare(strict_types=1);

namespace Drupal\tempstore_plus\ParamConverter;

use Drupal\Core\Entity\EntityInterface;

/**
 * Default activation checker that is always inactive.
 *
 * This no-op implementation ensures tempstore_plus works standalone
 * without any mode or permission checking. Modules like edit_plus
 * can decorate this service to add their activation logic.
 */
class DefaultTempstoreActivationChecker implements TempstoreActivationCheckerInterface {

  /**
   * {@inheritdoc}
   */
  public function isActive(): bool {
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function onEntitySwapped(EntityInterface $entity): void {
    // No-op by default.
  }

}
