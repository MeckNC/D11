<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Hook;

use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use Drupal\acquia_connector\Subscription;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Reacts to modules being installed and uninstalled.
 */
final class AcquiaConnectorExtensionHooks {

  /**
   * Constructs an AcquiaConnectorExtensionHooks object.
   *
   * @param \Drupal\acquia_connector\Services\AcquiaTelemetryService $telemetryService
   *   The Acquia telemetry service.
   * @param \Drupal\acquia_connector\Subscription $subscription
   *   The Acquia subscription service.
   */
  public function __construct(
    private AcquiaTelemetryService $telemetryService,
    private Subscription $subscription,
  ) {}

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules): void {
    $this->sendExtensionEvent('Acquia extensions installed', 'installed', $modules);
    $this->refreshSubscription($modules);
  }

  /**
   * Implements hook_modules_uninstalled().
   */
  #[Hook('modules_uninstalled')]
  public function modulesUninstalled(array $modules): void {
    $this->sendExtensionEvent('Acquia extensions uninstalled', 'uninstalled', $modules);
    $this->refreshSubscription($modules);
  }

  /**
   * Logs a telemetry event for the Acquia extensions among the given modules.
   *
   * These events are not throttled: every install or uninstall of an Acquia
   * extension is reported, but still only on production environments.
   *
   * @param string $event_type
   *   The telemetry event type.
   * @param string $category
   *   The category the module list is reported under.
   * @param string[] $modules
   *   The module names that changed.
   */
  private function sendExtensionEvent(string $event_type, string $category, array $modules): void {
    $names = array_values(array_intersect($modules, $this->telemetryService->getAcquiaExtensionNames()));
    if ($names === []) {
      return;
    }
    $this->telemetryService->send(
      $event_type,
      [$category => $this->telemetryService->getExtensionVersions($names)],
      ['interval' => 0],
    );
  }

  /**
   * Refreshes the subscription data when an Acquia module changed.
   *
   * @param string[] $modules
   *   The names of the modules that were installed or uninstalled.
   */
  private function refreshSubscription(array $modules): void {
    $acquia_modules = array_filter($modules, static function (string $name) {
      return str_starts_with($name, 'acquia_');
    });
    if (count($acquia_modules) > 0) {
      $this->subscription->getSubscription(TRUE);
    }
  }

}
