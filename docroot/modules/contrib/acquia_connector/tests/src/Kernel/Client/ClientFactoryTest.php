<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel\Client;

use Drupal\acquia_connector\Client\ClientFactory;
use Drupal\acquia_connector\ConnectorException;
use Drupal\Tests\acquia_connector\Kernel\AcquiaConnectorTestBase;
use GuzzleHttp\HandlerStack;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * @coversDefaultClass \Drupal\acquia_connector\Client\ClientFactory
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class ClientFactoryTest extends AcquiaConnectorTestBase {

  /**
   * Tests the config for the created client.
   */
  public function testClientConfig(): void {
    $this->populateOauthSettings();
    $client = $this->container->get('acquia_connector.client.factory')->getCloudApiClient();
    $config = $client->getConfig();
    self::assertEquals('https://cloud.acquia.com', (string) $config['base_uri']);
    self::assertStringContainsString('AcquiaConnector/', $config['headers']['User-Agent']);
    self::assertEquals('application/json, version=2', $config['headers']['Accept']);
  }

  /**
   * Tests exception if we don't have a token set.
   */
  public function testConnectorException(): void {
    $this->expectException(ConnectorException::class);
    $this->expectExceptionMessage("Missing access token.");
    $this->container->get('acquia_connector.client.factory')->getCloudApiClient();
  }

  /**
   * Tests that the service does not depend on the logger factory.
   *
   * The subscription service is loaded early by other services. A dependency
   * on the logger factory from here can close a circular reference.
   */
  public function testNoLoggerFactoryDependency(): void {
    $definition = $this->container->getDefinition('acquia_connector.client.factory');
    $arguments = array_map('strval', $definition->getArguments());
    self::assertNotContains('logger.factory', $arguments);
    $definition = $this->container->getDefinition('acquia_connector.settings.acquiacloud');
    $arguments = array_map('strval', $definition->getArguments());
    self::assertEquals(['state'], $arguments);
  }

  /**
   * Tests the deprecated constructor signature with the logger factory.
   *
   * @group legacy
   */
  #[IgnoreDeprecations]
  public function testDeprecatedConstructor(): void {
    $message = 'Calling Drupal\acquia_connector\Client\ClientFactory::__construct() with the $logger_factory argument is deprecated in acquia_connector:4.2.0 and is removed from acquia_connector:5.0.0. See https://www.drupal.org/node/3600834';
    // Drupal 12 removed expectDeprecation() in favor of the PHPUnit method,
    // which PHPUnit 9 on Drupal 10 does not have.
    if (method_exists($this, 'expectUserDeprecationMessage')) {
      $this->expectUserDeprecationMessage($message);
    }
    else {
      $this->expectDeprecation($message);
    }
    $this->populateOauthSettings();
    $factory = new ClientFactory(
      $this->container->get('logger.factory'),
      $this->container->get('extension.list.module'),
      $this->container->get('http_client_factory'),
      $this->container->get('datetime.time'),
      $this->container->get('acquia_connector.auth_service'),
      HandlerStack::create()
    );
    $config = $factory->getCloudApiClient()->getConfig();
    self::assertEquals('https://cloud.acquia.com', (string) $config['base_uri']);
  }

}
