<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Drupal\acquia_connector\Hook\AcquiaConnectorRequirementsHooks;
use Drupal\acquia_connector\Subscription;
use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests requirements for acquia_connector.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class RequirementsTest extends AcquiaConnectorTestBase {

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    // Fake the installation profile for system_requirements().
    $container->setParameter('install_profile', 'standard');
  }

  /**
   * Tests that the runtime PHP requirement is never reported as an error.
   */
  public function testPhpEol(): void {
    // Preload install files for system and acquia_connector to ensure their
    // hooks are discovered. They are not loaded in `drupal_load_updates` due to
    // the fact module schema is not registered in Kernel tests.
    $module_handler = $this->container->get('module_handler');
    $module_handler->loadInclude('system', 'install');
    $module_handler->loadInclude('acquia_connector', 'install');

    $requirements = $this->container->get('system.manager')->listRequirements();

    self::assertArrayHasKey('php', $requirements);
    // Severity is only set if there is an issue with PHP. If it is set, ensure
    // it is not an error.
    if (isset($requirements['php']['severity'])) {
      self::assertNotEquals(self::severity('error'), $requirements['php']['severity']);
    }
  }

  /**
   * Tests that a PHP requirement error is downgraded to a warning.
   */
  public function testPhpEolAlter(): void {
    $requirements = [
      'php' => [
        'title' => 'PHP',
        'severity' => self::severity('error'),
        'description' => 'PHP is too old.',
      ],
    ];
    $this->container->get(AcquiaConnectorRequirementsHooks::class)->runtimeAlter($requirements);
    self::assertSame(self::severity('warning'), $requirements['php']['severity']);
    self::assertStringContainsString('PHP is too old.', (string) $requirements['php']['description']);
    self::assertStringContainsString('Acquia supports older versions of PHP', (string) $requirements['php']['description']);

    // A requirement that is not an error is left alone.
    $requirements['php'] = ['title' => 'PHP', 'severity' => self::severity('ok')];
    $this->container->get(AcquiaConnectorRequirementsHooks::class)->runtimeAlter($requirements);
    self::assertSame(['title' => 'PHP', 'severity' => self::severity('ok')], $requirements['php']);
  }

  /**
   * Checks the requirements for acquia connector subscription.
   *
   * @dataProvider subscriptionDataProvider
   */
  #[DataProvider('subscriptionDataProvider')]
  public function testSubscriptionRequirements(bool $is_active, bool $has_credentials): void {
    $app_uuid = '1b2c3456-a123-456d-a789-e1234567895d';
    $subscription = $this->createStub(Subscription::class);
    $subscription
      ->method('isActive')
      ->willReturn($is_active);
    $subscription
      ->method('hasCredentials')
      ->willReturn($has_credentials);
    $subscription
      ->method('getSubscription')
      ->willReturn(['uuid' => $app_uuid]);
    $this->container->set('acquia_connector.subscription', $subscription);

    $requirements = $this->container->get(AcquiaConnectorRequirementsHooks::class)->runtime();
    // The procedural hook, which is what runs before Drupal 11.2, returns the
    // same requirements.
    $this->container->get('module_handler')->loadInclude('acquia_connector', 'install');
    self::assertEquals($requirements, acquia_connector_requirements('runtime'));
    self::assertSame([], acquia_connector_requirements('install'));

    self::assertArrayHasKey('acquia_subscription_status', $requirements);
    $subscription_requirements = $requirements['acquia_subscription_status'];
    self::assertEquals('Acquia Subscription status', $subscription_requirements['title']);
    $description = $subscription_requirements['description']->__toString();
    self::assertStringContainsString('manually refresh the subscription status', $description);
    if ($is_active) {
      self::assertSame(self::severity('ok'), $subscription_requirements['severity']);
      self::assertEquals('Active', $subscription_requirements['value']);
    }
    elseif (!$has_credentials) {
      self::assertSame(self::severity('warning'), $subscription_requirements['severity']);
      self::assertEquals('Unknown', $subscription_requirements['value']);
      self::assertStringContainsString('You did not complete your signup to Acquia. You can provide the subscription identifier and the subscription key', $description);
    }
    else {
      self::assertSame(self::severity('warning'), $subscription_requirements['severity']);
      self::assertEquals('Inactive', $subscription_requirements['value']);
      self::assertStringContainsString("https://cloud.acquia.com/app/develop/applications/$app_uuid", $description);
      self::assertStringContainsString('Your subscription is expired or you are using an invalid identifier and key pair. You can check the subscription identifier and the subscription key', $description);
    }
  }

  /**
   * Gets the severity value the running core version uses.
   *
   * @param string $level
   *   One of 'ok', 'warning' or 'error'.
   *
   * @return \Drupal\Core\Extension\Requirement\RequirementSeverity|int
   *   The enum case on Drupal 11.2 and later, the legacy integer before that.
   */
  private static function severity(string $level) {
    $values = ['ok' => 0, 'warning' => 1, 'error' => 2];
    return enum_exists(RequirementSeverity::class) ? RequirementSeverity::from($values[$level]) : $values[$level];
  }

  /**
   * Data provider for subscription.
   *
   * @return iterable
   *   Iterable.
   */
  public static function subscriptionDataProvider(): iterable {
    yield [
      TRUE,
      TRUE,
    ];
    yield [
      FALSE,
      FALSE,
    ];
    yield [
      FALSE,
      TRUE,
    ];
  }

}
