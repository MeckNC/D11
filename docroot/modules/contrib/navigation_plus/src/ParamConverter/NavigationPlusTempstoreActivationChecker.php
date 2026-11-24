<?php

declare(strict_types=1);

namespace Drupal\navigation_plus\ParamConverter;

use Drupal\Core\Entity\EntityInterface;
use Drupal\navigation_plus\NavigationPlusUi;
use Drupal\tempstore_plus\ParamConverter\TempstoreActivationCheckerInterface;

/**
 * Navigation Plus activation checker for tempstore entity swapping.
 *
 * This decorator checks if edit mode is active via navigation_plus.ui.
 */
class NavigationPlusTempstoreActivationChecker implements TempstoreActivationCheckerInterface {

  /**
   * Constructs a new NavigationPlusTempstoreActivationChecker.
   *
   * @param \Drupal\tempstore_plus\ParamConverter\TempstoreActivationCheckerInterface $inner
   *   The decorated inner activation checker.
   * @param \Drupal\navigation_plus\NavigationPlusUi $navigationPlusUi
   *   The navigation plus UI service.
   */
  public function __construct(
    protected TempstoreActivationCheckerInterface $inner,
    protected NavigationPlusUi $navigationPlusUi,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function isActive(): bool {
    // Check if we're in edit mode.
    $mode = $this->navigationPlusUi->getMode();
    if ($mode !== 'edit') {
      return $this->inner->isActive();
    }

    return TRUE;
  }

  /**
   * {@inheritdoc}
   */
  public function onEntitySwapped(EntityInterface $entity): void {
    $this->inner->onEntitySwapped($entity);
  }

}
