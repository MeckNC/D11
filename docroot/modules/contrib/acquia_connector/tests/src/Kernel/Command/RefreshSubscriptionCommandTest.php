<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel\Command;

use Drupal\acquia_connector\Command\RefreshSubscriptionCommand;
use Drupal\Core\DependencyInjection\Compiler\ConsoleCompilerPass;
use Drupal\Tests\acquia_connector\Kernel\AcquiaConnectorTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Tests the acquia:refresh-subscription console command.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class RefreshSubscriptionCommandTest extends AcquiaConnectorTestBase {

  /**
   * Tests that the core CLI discovers the command.
   */
  public function testDiscovery(): void {
    if (!class_exists(ConsoleCompilerPass::class)) {
      $this->markTestSkipped('The core CLI only exists in Drupal 11.4 and later.');
    }
    $definition = $this->container->getDefinition(RefreshSubscriptionCommand::class);
    self::assertTrue($definition->hasTag('console.command'));
    $command = $this->container->get(RefreshSubscriptionCommand::class);
    self::assertSame('acquia:refresh-subscription', $command->getName());
    self::assertSame(['ac-r'], $command->getAliases());
  }

  /**
   * Tests refreshing with and without --reset.
   */
  public function testRefresh(): void {
    $state = $this->container->get('state');
    $state->setMultiple([
      'acquia_connector.identifier' => 'ABC',
      'acquia_connector.key' => 'DEF',
      'acquia_connector.application_uuid' => 'a47ac10b-58cc-4372-a567-0e02b2c3d470',
      'acquia_connector.subscription_data' => ['active' => TRUE, 'uuid' => 'stale'],
    ]);
    $this->populateOauthSettings();
    $tester = $this->getTester();

    self::assertSame(Command::SUCCESS, $tester->execute([], ['verbosity' => OutputInterface::VERBOSITY_VERBOSE]));
    $display = $tester->getDisplay();
    self::assertStringContainsString('Subscription ID: ABC', $display);
    self::assertStringContainsString('Successfully refreshed Subscription.', $display);
    self::assertSame('a47ac10b-58cc-4372-a567-0e02b2c3d470', $state->get('acquia_connector.subscription_data')['uuid']);

    self::assertSame(Command::SUCCESS, $tester->execute(['--reset' => TRUE]));
    self::assertNull($state->get('acquia_connector.identifier'));
    self::assertNull($state->get('acquia_connector.key'));
    self::assertNull($state->get('acquia_connector.application_uuid'));
  }

  /**
   * Gets a tester for a command built from the container.
   *
   * @return \Symfony\Component\Console\Tester\CommandTester
   *   The tester.
   */
  private function getTester(): CommandTester {
    $command = new RefreshSubscriptionCommand(
      $this->container->get('acquia_connector.subscription'),
      $this->container->get('state'),
    );
    return new CommandTester($command);
  }

}
