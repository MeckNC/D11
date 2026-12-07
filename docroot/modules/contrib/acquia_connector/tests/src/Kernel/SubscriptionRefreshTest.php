<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Drupal\Component\Uuid\Php as PhpUuid;
use Drupal\Core\Site\Settings as CoreSettings;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for refreshing a subscription.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class SubscriptionRefreshTest extends AcquiaConnectorTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('user', ['users_data']);
    $this->installConfig(['system']);
    $this->config('system.site')
      ->set('uuid', (new PhpUuid())->generate())
      ->save();
  }

  /**
   * Tests acquia_connector_modules_installed().
   */
  public function testModulesInstalled(): void {
    $this->container->get('state')->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
    ]);
    $this->container->get('acquia_connector.subscription')->populateSettings();

    self::assertEquals(
      [
        'active' => TRUE,
        'href' => '',
        'uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
        'subscription_name' => '',
        'expiration_date' => '',
        'product' => [
          'view' => 'Acquia Network',
        ],
        'search_service_enabled' => 1,
        'gratis' => FALSE,
      ],
      $this->container->get('acquia_connector.subscription')->getSubscription()
    );

    $this->container->get('module_installer')->install([
      'acquia_connector_subdata_test',
    ]);

    self::assertEquals(
      [
        'active' => TRUE,
        'href' => '',
        'uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
        'subscription_name' => '',
        'expiration_date' => '',
        'product' => [
          'view' => 'Acquia Network',
          'acquia_subdata_product' => [
            'foo' => 'bar',
            'data_from_subscription' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
          ],
        ],
        'search_service_enabled' => 1,
        'gratis' => FALSE,
      ],
      $this->container->get('acquia_connector.subscription')->getSubscription()
    );
  }

  /**
   * Tests acquia_connector_modules_uninstalled().
   */
  public function testModuleUninstalled(): void {
    $this->container->get('state')->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
    ]);
    $this->container->get('acquia_connector.subscription')->populateSettings();

    $this->container->get('module_installer')->install([
      'acquia_connector_subdata_test',
    ]);

    self::assertEquals(
      [
        'active' => TRUE,
        'href' => '',
        'uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
        'subscription_name' => '',
        'expiration_date' => '',
        'product' => [
          'view' => 'Acquia Network',
          'acquia_subdata_product' => [
            'foo' => 'bar',
            'data_from_subscription' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
          ],
        ],
        'search_service_enabled' => 1,
        'gratis' => FALSE,

      ],
      $this->container->get('acquia_connector.subscription')->getSubscription()
    );

    $this->container->get('module_installer')->uninstall([
      'acquia_connector_subdata_test',
    ]);

    self::assertEquals(
      [
        'active' => TRUE,
        'href' => '',
        'uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
        'subscription_name' => '',
        'expiration_date' => '',
        'product' => [
          'view' => 'Acquia Network',
        ],
        'search_service_enabled' => 1,
        'gratis' => FALSE,
      ],
      $this->container->get('acquia_connector.subscription')->getSubscription()
    );

  }

  /**
   * Test getSubscription().
   */
  public function testGetSubscription(): void {
    $this->container->get('state')->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
      'acquia_connector.subscription_data' => 'bogus_data',
    ]);
    $this->container->get('acquia_connector.subscription')->populateSettings();

    // Assert that we don't get data if oAuth data is empty.
    $keys = ["subscription_name", "expiration_date"];
    $subscription_data_no_oauth = $this->container->get('acquia_connector.subscription')
      ->getSubscription(TRUE);

    foreach ($keys as $key) {
      $this->assertEmpty($subscription_data_no_oauth[$key]);
    }

    // Assert again with oAuth data set.
    $this->populateOauthSettings();
    $subscription_data_with_oauth = $this->container->get('acquia_connector.subscription')
      ->getSubscription(TRUE);

    foreach ($keys as $key) {
      $this->assertNotEmpty($subscription_data_with_oauth[$key]);
    }
  }

  /**
   * Tests a site whose database was copied from another application.
   */
  public function testClonedFromAnotherApplication(): void {
    $state = $this->container->get('state');
    $subscription = $this->container->get('acquia_connector.subscription');
    $this->setCloudEnvironment('ID-CLONE', 'key-clone', 'uuid-clone');

    // Subscription data stored by the parent site.
    $state->set('acquia_connector.subscription_data', [
      'active' => TRUE,
      'uuid' => 'uuid-parent',
    ]);
    $subscription->populateSettings();
    self::assertSame('uuid-clone', $subscription->getSettings()->getApplicationUuid());
    self::assertSame([], $subscription->getEnvironmentOverrides());

    // A refresh updates the legacy location of the UUID and does not copy the
    // environment's values to state, where they would override the
    // environment of the next clone.
    $data = $subscription->getSubscription(TRUE);
    self::assertSame('uuid-clone', $data['uuid']);
    self::assertSame('uuid-clone', $state->get('acquia_connector.subscription_data')['uuid']);
    self::assertNull($state->get('acquia_connector.identifier'));
    self::assertNull($state->get('acquia_connector.key'));
    self::assertNull($state->get('acquia_connector.application_uuid'));

    // Settings stored by the parent site take priority and are reported.
    $state->setMultiple([
      'acquia_connector.identifier' => 'ID-PARENT',
      'acquia_connector.key' => 'key-clone',
      'acquia_connector.application_uuid' => 'uuid-parent',
    ]);
    $subscription->populateSettings();
    self::assertSame('uuid-parent', $subscription->getSettings()->getApplicationUuid());
    self::assertSame([
      'acquia_connector.identifier',
      'acquia_connector.application_uuid',
    ], $subscription->getEnvironmentOverrides());

    // Removing them, as the --reset option does, restores the environment.
    $state->deleteMultiple([
      'acquia_connector.identifier',
      'acquia_connector.key',
      'acquia_connector.application_uuid',
    ]);
    $subscription->populateSettings();
    self::assertSame('uuid-clone', $subscription->getSettings()->getApplicationUuid());
    self::assertSame([], $subscription->getEnvironmentOverrides());
  }

  /**
   * Tests that overrides are only reported on Acquia Cloud.
   */
  public function testEnvironmentOverridesOutsideCloud(): void {
    $this->container->get('state')->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
    ]);
    $subscription = $this->container->get('acquia_connector.subscription');
    $subscription->populateSettings();
    self::assertSame('core_state', $subscription->getProvider());
    self::assertSame([], $subscription->getEnvironmentOverrides());
  }

  /**
   * Sets up the environment of an Acquia Cloud application.
   *
   * @param string $identifier
   *   The network identifier.
   * @param string $key
   *   The network key.
   * @param string $uuid
   *   The application UUID.
   */
  private function setCloudEnvironment(string $identifier, string $key, string $uuid): void {
    $this->putEnv('AH_SITE_ENVIRONMENT', 'test');
    $this->putEnv('AH_SITE_NAME', 'foo');
    $this->putEnv('AH_SITE_GROUP', 'bar');
    $this->putEnv('AH_APPLICATION_UUID', $uuid);
    $settings = CoreSettings::getAll();
    $settings['ah_network_identifier'] = $identifier;
    $settings['ah_network_key'] = $key;
    new CoreSettings($settings);
  }

}
