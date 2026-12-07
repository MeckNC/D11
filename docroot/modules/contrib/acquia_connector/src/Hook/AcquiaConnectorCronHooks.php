<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Hook;

use Drupal\acquia_connector\AuthService;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Cron hook implementations for the Acquia Connector module.
 */
final class AcquiaConnectorCronHooks {

  /**
   * Constructs an AcquiaConnectorCronHooks object.
   *
   * @param \Drupal\acquia_connector\AuthService $authService
   *   The Acquia authentication service.
   */
  public function __construct(
    private AuthService $authService,
  ) {}

  /**
   * Implements hook_cron().
   */
  #[Hook('cron')]
  public function cron(): void {
    $this->authService->cronRefresh();
  }

}
