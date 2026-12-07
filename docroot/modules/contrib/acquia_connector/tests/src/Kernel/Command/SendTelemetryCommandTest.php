<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel\Command;

use Drupal\acquia_connector\Command\SendTelemetryCommand;
use Drupal\Core\DependencyInjection\Compiler\ConsoleCompilerPass;
use Drupal\Tests\acquia_connector\Kernel\TelemetryTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Tests the acquia:telemetry-send console command.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
final class SendTelemetryCommandTest extends TelemetryTestBase {

  /**
   * Tests that the core CLI discovers the command.
   */
  public function testDiscovery(): void {
    if (!class_exists(ConsoleCompilerPass::class)) {
      $this->markTestSkipped('The core CLI only exists in Drupal 11.4 and later.');
    }
    $definition = $this->container->getDefinition(SendTelemetryCommand::class);
    self::assertTrue($definition->hasTag('console.command'));
    $command = $this->container->get(SendTelemetryCommand::class);
    self::assertSame('acquia:telemetry-send', $command->getName());
    self::assertSame(['ac-ts'], $command->getAliases());
  }

  /**
   * Tests that --dry-run prints the lines and logs nothing.
   */
  public function testDryRun(): void {
    $this->goProd();
    $tester = $this->getTester();
    self::assertSame(Command::SUCCESS, $tester->execute(['--dry-run' => TRUE]));
    $lines = array_filter(explode("\n", $tester->getDisplay()));
    self::assertNotEmpty($lines);
    foreach ($lines as $line) {
      self::assertIsArray(json_decode($line, TRUE), $line);
    }
    self::assertSame([], $this->records());
  }

  /**
   * Tests that sending outside production needs --force.
   */
  public function testForce(): void {
    $this->goNonProd();
    $tester = $this->getTester();
    self::assertSame(Command::FAILURE, $tester->execute([]));
    self::assertStringContainsString('--force', $tester->getDisplay());
    self::assertSame([], $this->records());

    self::assertSame(Command::SUCCESS, $tester->execute(['--force' => TRUE]));
    self::assertStringContainsString('[OK]', $tester->getDisplay());
    self::assertNotEmpty($this->records());
  }

  /**
   * Gets a tester for a command built from the container.
   *
   * @return \Symfony\Component\Console\Tester\CommandTester
   *   The tester.
   */
  private function getTester(): CommandTester {
    return new CommandTester(new SendTelemetryCommand($this->telemetry()));
  }

}
