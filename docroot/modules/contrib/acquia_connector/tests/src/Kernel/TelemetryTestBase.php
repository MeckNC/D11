<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\State\StateInterface;

/**
 * Shared setup for the telemetry kernel tests.
 */
abstract class TelemetryTestBase extends AcquiaConnectorTestBase {

  /**
   * The fixed "current time" used by fixTime(): 2023-11-14T22:13:20Z.
   */
  protected const NOW = 1700000000;

  /**
   * The site uuid written to system.site in setUp().
   */
  protected const SITE_UUID = 'test-site-uuid';

  /**
   * Original environment variables to restore in tearDown.
   *
   * @var array<string, string|false>
   */
  private array $originalEnv = [];

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    // The logger channel factory collects every 'logger' tagged service, so
    // this survives container rebuilds (e.g. during module installs).
    $container->register('acquia_connector_test.logger', MemoryLogger::class)
      ->addTag('logger')
      ->setPublic(TRUE);
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->config('system.site')->set('uuid', self::SITE_UUID)->save();
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    foreach ($this->originalEnv as $name => $value) {
      if ($value === FALSE) {
        putenv($name);
      }
      else {
        putenv("$name=$value");
      }
    }
    parent::tearDown();
  }

  /**
   * Sets an environment variable, preserving the original for tearDown.
   *
   * @param string $name
   *   The environment variable name.
   * @param string $value
   *   The value to set.
   */
  protected function setEnv(string $name, string $value): void {
    if (!array_key_exists($name, $this->originalEnv)) {
      $this->originalEnv[$name] = getenv($name);
    }
    putenv("$name=$value");
  }

  /**
   * Clears an environment variable, preserving the original for tearDown.
   *
   * @param string $name
   *   The environment variable name.
   */
  protected function clearEnv(string $name): void {
    if (!array_key_exists($name, $this->originalEnv)) {
      $this->originalEnv[$name] = getenv($name);
    }
    putenv($name);
  }

  /**
   * Makes the service report an Acquia production environment.
   */
  protected function goProd(): void {
    $this->setEnv('AH_SITE_ENVIRONMENT', 'prod');
    $this->setEnv('AH_SITE_GROUP', 'mysite');
  }

  /**
   * Makes the service report a non-Acquia environment.
   */
  protected function goNonProd(): void {
    $this->clearEnv('AH_SITE_ENVIRONMENT');
    $this->clearEnv('AH_SITE_GROUP');
  }

  /**
   * Replaces the time service with a fixed clock.
   *
   * Must be called before the telemetry service is first fetched.
   *
   * @param int $timestamp
   *   The Unix timestamp the clock reports.
   */
  protected function fixTime(int $timestamp = self::NOW): void {
    $time = $this->createStub(TimeInterface::class);
    $time->method('getCurrentTime')->willReturn($timestamp);
    $time->method('getRequestTime')->willReturn($timestamp);
    $this->container->set('datetime.time', $time);
  }

  /**
   * Gets the telemetry service from the current container.
   */
  protected function telemetry(): AcquiaTelemetryService {
    return \Drupal::getContainer()->get('acquia_connector.telemetry_service');
  }

  /**
   * Gets the state service from the current container.
   */
  protected function state(): StateInterface {
    return \Drupal::getContainer()->get('state');
  }

  /**
   * Gets the in-memory logger from the current container.
   */
  protected function logger(): MemoryLogger {
    return \Drupal::getContainer()->get('acquia_connector_test.logger');
  }

  /**
   * Gets the captured log records, optionally for one channel.
   *
   * @param string|null $channel
   *   The channel name, or NULL for all.
   *
   * @return array<int, array{level: mixed, message: string, context: array}>
   *   The records.
   */
  protected function records(?string $channel = NULL): array {
    return $this->logger()->getRecords($channel);
  }

  /**
   * Gets the captured records decoded from their JSON message.
   *
   * @param string|null $channel
   *   The channel name, or NULL for all.
   *
   * @return array<int, array<string, mixed>>
   *   One decoded line per record.
   */
  protected function decoded(?string $channel = NULL): array {
    return array_map(static function (array $record): array {
      return json_decode($record['context']['@message'], TRUE, 512, JSON_THROW_ON_ERROR);
    }, $this->records($channel));
  }

  /**
   * Gets the State key holding the last send time of an event type.
   *
   * @param string $event_type
   *   The event type.
   *
   * @return string
   *   The State key.
   */
  protected function timestampKey(string $event_type = AcquiaTelemetryService::DEFAULT_EVENT): string {
    return AcquiaTelemetryService::STATE_PREFIX . AcquiaTelemetryService::getEventMachineName($event_type) . '.timestamp';
  }

}
