<?php

declare(strict_types=1);

namespace Drupal\Tests\depcalc\Kernel\Command;

use Drupal\Core\DependencyInjection\Compiler\ConsoleCompilerPass;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Tests the depcalc:clear-cache command for the core "dr" CLI.
 *
 * @group depcalc
 */
#[Group('depcalc')]
#[RunTestsInSeparateProcesses]
final class ClearCacheCommandTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['depcalc'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    if (!class_exists(ConsoleCompilerPass::class)) {
      $this->markTestSkipped('The core "dr" CLI requires Drupal 11.4 or later.');
    }
    parent::setUp();
  }

  /**
   * Tests that the command is discovered and clears the depcalc cache.
   */
  public function testClearCache(): void {
    $loader = $this->container->get('console.command_loader');
    $this->assertTrue($loader->has('depcalc:clear-cache'));

    $cache = $this->container->get('cache.depcalc');
    $cache->set('test', 'value');
    $this->assertNotFalse($cache->get('test'));

    $command = $loader->get('depcalc:clear-cache');
    $this->assertSame(['dep-cc'], $command->getAliases());
    $tester = new CommandTester($command);
    $this->assertSame(Command::SUCCESS, $tester->execute([]));
    $this->assertStringContainsString('Cleared depcalc cache.', $tester->getDisplay());
    $this->assertFalse($cache->get('test'));
  }

}
