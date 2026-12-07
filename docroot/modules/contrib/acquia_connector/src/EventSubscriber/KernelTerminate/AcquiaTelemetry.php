<?php

namespace Drupal\acquia_connector\EventSubscriber\KernelTerminate;

use Drupal\acquia_connector\Services\AcquiaTelemetryService as TelemetryService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\KernelEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Acquia Telemetry Event Subscriber.
 *
 * Sends the daily extension report after the response has been sent. The
 * report is only ever sent automatically from a web request: Drush and other
 * CLI processes are skipped here, and the explicit
 * `drush acquia:telemetry-send` command exists for manual sends.
 *
 * @package Drupal\acquia_connector\EventSubscriber
 */
class AcquiaTelemetry implements EventSubscriberInterface {

  /**
   * Acquia Telemetry Service.
   *
   * @var \Drupal\acquia_connector\Services\AcquiaTelemetryService
   */
  private $telemetryService;

  /**
   * The PHP SAPI name to check; NULL uses PHP_SAPI.
   *
   * @var string|null
   */
  private $sapi;

  /**
   * Constructs a telemetry object.
   *
   * @param \Drupal\acquia_connector\Services\AcquiaTelemetryService $acquia_telemetry
   *   The Acquia Telemetry Service.
   * @param string|null $sapi
   *   (optional) The PHP SAPI name to check; NULL uses PHP_SAPI.
   */
  public function __construct(TelemetryService $acquia_telemetry, ?string $sapi = NULL) {
    $this->telemetryService = $acquia_telemetry;
    $this->sapi = $sapi;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    $events[KernelEvents::TERMINATE][] = ['onTerminateEvent'];
    return $events;
  }

  /**
   * Sends the daily extension report, at most once per day.
   *
   * @param \Symfony\Component\HttpKernel\Event\KernelEvent $event
   *   The event.
   */
  public function onTerminateEvent(KernelEvent $event) {
    if (($this->sapi ?? PHP_SAPI) === 'cli') {
      return;
    }
    try {
      $this->telemetryService->sendModuleStatistics();
    }
    catch (\Throwable) {
      // Telemetry must never affect the request; the service only rethrows
      // when the 'acquia_connector.telemetry.loud' State flag is set.
    }
  }

}
