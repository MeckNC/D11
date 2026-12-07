<?php

declare(strict_types=1);

namespace Drupal\acquia_connector\Commands;

use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use Drush\Commands\DrushCommands;

/**
 * Sends the Acquia Connector extension report on demand.
 *
 * @deprecated in acquia_connector:4.2.0 and is removed from
 *   acquia_connector:5.0.0. Drush 13.7 and later use
 *   \Drupal\acquia_connector\Drush\Commands\SendTelemetryCommand
 *   instead. This class is only loaded by earlier Drush versions through
 *   drush.services.yml.
 *
 * @see https://www.drupal.org/project/acquia_connector/issues/3594574
 */
final class SendTelemetry extends DrushCommands {

  /**
   * Constructs a new SendTelemetry command object.
   *
   * @param \Drupal\acquia_connector\Services\AcquiaTelemetryService $telemetry
   *   The Acquia telemetry service.
   */
  public function __construct(
    private readonly AcquiaTelemetryService $telemetry,
  ) {
    parent::__construct();
  }

  /**
   * Sends the Drupal module statistics telemetry report now.
   *
   * The automatic report is never sent from the command line and at most once
   * per day; this command bypasses the daily gate and restarts the 24 hour
   * window.
   *
   * @option force
   *   Send even when this is not an Acquia production environment.
   * @option dry-run
   *   Print the log lines that would be written, without logging them.
   *
   * @command acquia:telemetry-send
   * @aliases ac-ts
   */
  public function send(array $options = ['force' => FALSE, 'dry-run' => FALSE]): void {
    $items = $this->telemetry->collectExtensions();

    if ($options['dry-run']) {
      foreach ($this->telemetry->buildLines(AcquiaTelemetryService::DEFAULT_EVENT, $items) as $line) {
        $this->output()->writeln($line);
      }
      return;
    }

    if (!$options['force'] && !$this->telemetry->isProductionEnvironment()) {
      throw new \Exception(dt('Telemetry is only sent from Acquia production environments. Use --force to override.'));
    }

    $lines = $this->telemetry->send(AcquiaTelemetryService::DEFAULT_EVENT, $items, ['force' => TRUE]);
    if ($this->output()->isVerbose()) {
      foreach ($lines as $line) {
        $this->output()->writeln($line);
      }
    }

    if ($lines === []) {
      $this->logger()->warning(dt('No telemetry was logged. Set the acquia_connector.telemetry.loud state key to see the error.'));
      return;
    }
    $this->logger()->success(dt('Logged @count telemetry line(s).', ['@count' => count($lines)]));
  }

}
