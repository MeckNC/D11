<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the install/uninstall telemetry events.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
class TelemetryHooksTest extends TelemetryTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Core's user module cleans users_data when a module is uninstalled.
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Installing and uninstalling an Acquia extension logs one event each.
   */
  public function testInstallAndUninstallEvents(): void {
    $this->goProd();

    $this->container->get('module_installer')->install(['acquia_connector_subdata_test']);

    $installed = $this->decoded('acquia_extensions_installed');
    $this->assertCount(1, $installed);
    $this->assertSame('installed', $installed[0]['category']);
    $this->assertSame(['acquia_connector_subdata_test'], array_keys($installed[0]['items']));
    $this->assertIsString($installed[0]['items']['acquia_connector_subdata_test']);
    $this->assertSame('mysite', $installed[0]['ah_site']);
    $this->assertSame([], $this->records('acquia_extensions_uninstalled'));

    \Drupal::service('module_installer')->uninstall(['acquia_connector_subdata_test']);

    $uninstalled = $this->decoded('acquia_extensions_uninstalled');
    $this->assertCount(1, $uninstalled);
    $this->assertSame('uninstalled', $uninstalled[0]['category']);
    $this->assertSame(['acquia_connector_subdata_test'], array_keys($uninstalled[0]['items']));
  }

  /**
   * Installing a module that is not an Acquia extension logs nothing.
   */
  public function testNonAcquiaModuleIsIgnored(): void {
    $this->goProd();

    $this->container->get('module_installer')->install(['big_pipe']);

    $this->assertSame([], $this->records('acquia_extensions_installed'));
  }

  /**
   * Outside production the install events are not logged.
   */
  public function testNoEventsOnNonProd(): void {
    $this->goNonProd();

    $this->container->get('module_installer')->install(['acquia_connector_subdata_test']);

    $this->assertSame([], $this->records('acquia_extensions_installed'));
    $this->assertSame([], $this->records('acquia_extensions_uninstalled'));
  }

}
