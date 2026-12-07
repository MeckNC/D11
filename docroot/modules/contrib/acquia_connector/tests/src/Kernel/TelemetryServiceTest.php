<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Composer\InstalledVersions;
use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Extension\Exception\UnknownExtensionException;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ProfileExtensionList;
use Drupal\Core\Extension\ThemeExtensionList;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Logger\RfcLogLevel;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the telemetry service: gating, line format, splitting and collection.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
class TelemetryServiceTest extends TelemetryTestBase {

  /**
   * Nothing is sent, collected or recorded outside Acquia production.
   */
  public function testNoSendOnNonProd(): void {
    $this->goNonProd();

    $this->assertSame([], $this->telemetry()->sendModuleStatistics());
    $this->assertSame([], $this->records());
    $this->assertNull($this->state()->get($this->timestampKey()));
  }

  /**
   * The daily report is five category lines sharing one envelope.
   */
  public function testSendsCategoryLines(): void {
    $this->goProd();
    $this->fixTime();

    $lines = $this->telemetry()->sendModuleStatistics();
    $this->assertCount(5, $lines);

    $records = $this->records();
    $this->assertCount(5, $records);
    foreach ($records as $record) {
      $this->assertSame(RfcLogLevel::INFO, $record['level']);
      $this->assertSame('@message', $record['message']);
      $this->assertSame('drupal_module_statistics', $record['context']['channel']);
    }

    $decoded = $this->decoded();
    $this->assertSame(['contrib', 'core', 'profiles', 'themes', 'unmanaged'], array_column($decoded, 'category'));
    foreach ($decoded as $line) {
      $this->assertSame('2023-11-14T22:13:20Z', $line['batch']);
      $this->assertSame(Crypt::hashBase64(self::SITE_UUID), $line['site']);
      $this->assertSame('mysite', $line['ah_site']);
      $this->assertSame('prod', $line['ah_env']);
      $this->assertSame(\Drupal::VERSION, $line['drupal']);
      $this->assertSame(phpversion(), $line['php']);
      // PHPUnit itself runs through the Composer autoloader.
      $this->assertSame(InstalledVersions::getRootPackage()['name'], $line['composer']);
      $this->assertSame(1, $line['part']);
      $this->assertSame(1, $line['parts']);
    }

    $items = array_column($decoded, 'items', 'category');
    $this->assertSame(\Drupal::VERSION, $items['core']['system']);
    $this->assertArrayHasKey('user', $items['core']);
    $this->assertArrayHasKey('acquia_connector', $items['contrib']);
    $this->assertArrayNotHasKey('system', $items['contrib']);
    $this->assertSame([], $items['themes']);
    // Core modules are never checked against Composer.
    $this->assertArrayNotHasKey('system', $items['unmanaged']);

    foreach ($lines as $line) {
      $this->assertLessThanOrEqual(AcquiaTelemetryService::LINE_BUDGET, strlen($line));
      // Empty categories must encode as an object, never as a list.
      $this->assertStringNotContainsString('"items":[]', $line);
    }
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * A second call in the same request is ignored.
   */
  public function testInRequestGuard(): void {
    $this->goProd();
    $this->fixTime();
    $telemetry = $this->telemetry();

    $this->assertCount(5, $telemetry->sendModuleStatistics());
    $this->assertSame([], $telemetry->sendModuleStatistics());
    $this->assertCount(5, $this->records());
  }

  /**
   * Nothing is sent again within 24 hours of the last send.
   */
  public function testNoSecondSendWithin24h(): void {
    $this->goProd();
    $this->fixTime();
    $this->state()->set($this->timestampKey(), self::NOW - AcquiaTelemetryService::SEND_INTERVAL + 60);

    $this->assertSame([], $this->telemetry()->sendModuleStatistics());
    $this->assertSame([], $this->records());
    $this->assertSame(
      self::NOW - AcquiaTelemetryService::SEND_INTERVAL + 60,
      $this->state()->get($this->timestampKey()),
    );
  }

  /**
   * The report is sent again once 24 hours have passed.
   */
  public function testSendsAgainAfter24h(): void {
    $this->goProd();
    $this->fixTime();
    $this->state()->set($this->timestampKey(), self::NOW - AcquiaTelemetryService::SEND_INTERVAL - 1);

    $this->assertCount(5, $this->telemetry()->sendModuleStatistics());
    $this->assertCount(5, $this->records());
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * Forcing bypasses the environment gate, the interval and the request guard.
   */
  public function testForceBypassesGates(): void {
    $this->goNonProd();
    $this->fixTime();
    $this->state()->set($this->timestampKey(), self::NOW - 10);
    $telemetry = $this->telemetry();

    $this->assertCount(5, $telemetry->sendModuleStatistics(TRUE));
    $this->assertCount(5, $telemetry->send(AcquiaTelemetryService::DEFAULT_EVENT, $telemetry->collectExtensions(), ['force' => TRUE]));
    $this->assertCount(10, $this->records());
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * An interval of zero disables throttling but keeps the environment gate.
   */
  public function testZeroIntervalIsNotThrottled(): void {
    $this->goProd();
    $telemetry = $this->telemetry();
    $items = ['installed' => ['acquia_search' => '3.1.0']];

    $this->assertCount(1, $telemetry->send('Test Event', $items, ['interval' => 0]));
    $this->assertCount(1, $telemetry->send('Test Event', $items, ['interval' => 0]));
    $this->assertCount(2, $this->records('test_event'));

    $this->goNonProd();
    $this->assertSame([], $telemetry->send('Test Event', $items, ['interval' => 0]));
    $this->assertCount(2, $this->records('test_event'));
  }

  /**
   * Extra envelope keys reach every line but cannot shadow reserved keys.
   */
  public function testExtraEnvelopeKeys(): void {
    $this->goProd();
    $options = [
      'interval' => 0,
      'extra' => ['source' => 'unit', 'category' => 'hijack', 'batch' => 'hijack'],
    ];

    $this->telemetry()->send('Test Event', ['a' => ['x' => '1'], 'b' => ['y' => '2']], $options);

    $decoded = $this->decoded('test_event');
    $this->assertCount(2, $decoded);
    $this->assertSame(['a', 'b'], array_column($decoded, 'category'));
    foreach ($decoded as $line) {
      $this->assertSame('unit', $line['source']);
      $this->assertNotSame('hijack', $line['batch']);
    }
  }

  /**
   * The deprecated sendTelemetry() still logs through the new format.
   *
   * @group legacy
   */
  #[IgnoreDeprecations]
  public function testSendTelemetryBackwardsCompatibility(): void {
    $this->goProd();
    $this->fixTime();
    $message = 'Drupal\acquia_connector\Services\AcquiaTelemetryService::sendTelemetry() is deprecated in acquia_connector:4.2.0 and is removed from acquia_connector:5.0.0. Use send() or sendModuleStatistics() instead. See https://www.drupal.org/project/acquia_connector/issues/3630737';
    // Drupal 12 removed expectDeprecation() in favor of the PHPUnit method,
    // which PHPUnit 9 on Drupal 10 does not have.
    if (method_exists($this, 'expectUserDeprecationMessage')) {
      $this->expectUserDeprecationMessage($message);
    }
    else {
      $this->expectDeprecation($message);
    }

    $this->telemetry()->sendTelemetry('Drupal Module Statistics', ['installed_extensions' => ['acquia_search']]);

    $decoded = $this->decoded('drupal_module_statistics');
    $this->assertCount(5, $decoded);
    foreach ($decoded as $line) {
      $this->assertSame(['acquia_search'], $line['installed_extensions']);
    }
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * A category that exceeds the line budget is split into numbered parts.
   */
  public function testSplitsLongCategoriesIntoParts(): void {
    $this->goProd();
    $items = [];
    for ($i = 0; $i < 700; $i++) {
      $items[sprintf('module_%04d', $i)] = '8.x-1.' . $i;
    }

    $lines = $this->telemetry()->send('Test Event', ['contrib' => $items], ['interval' => 0]);

    $this->assertGreaterThan(1, count($lines));
    $decoded = $this->decoded('test_event');
    $this->assertCount(count($lines), $decoded);

    $parts = count($lines);
    $merged = [];
    foreach ($decoded as $index => $line) {
      $this->assertLessThanOrEqual(AcquiaTelemetryService::LINE_BUDGET, strlen($lines[$index]));
      $this->assertSame('contrib', $line['category']);
      $this->assertSame($index + 1, $line['part']);
      $this->assertSame($parts, $line['parts']);
      $keys = array_keys($line['items']);
      $sorted = $keys;
      sort($sorted);
      $this->assertSame($sorted, $keys, 'Items within a part are sorted by name.');
      $this->assertEmpty(array_intersect_key($merged, $line['items']), 'No item appears in two parts.');
      $merged += $line['items'];
    }
    $this->assertSame($items, $merged);
  }

  /**
   * Custom extensions are skipped, categories classified and keys sorted.
   */
  public function testCustomExtensionsExcludedAndSorted(): void {
    $this->goProd();

    $module_list = $this->createStub(ModuleExtensionList::class);
    $module_list->method('getAllInstalledInfo')->willReturn([
      'zeta' => ['version' => '2.0.0'],
      'alpha' => ['project' => 'no_such_project'],
      // The 'project' key resolves a submodule to its parent package;
      // drupal/core is the one package every Composer-run test suite has.
      'kappa' => ['version' => '1.19.0', 'project' => 'core'],
      'custom_mod' => ['version' => '1.0.0'],
      'acquia_connector' => ['version' => '4.2.0', 'project' => 'acquia_connector'],
      'node' => ['version' => '10.0.0'],
      'standard' => ['version' => '10.0.0'],
      'ghost' => ['version' => '1.0.0'],
    ]);
    $module_list->method('getPath')->willReturnCallback(static function (string $name): string {
      return match ($name) {
        'zeta' => 'modules/contrib/zeta',
        'alpha' => 'modules/contrib/alpha',
        'kappa' => 'modules/contrib/kappa',
        'custom_mod' => 'modules/custom/custom_mod',
        'acquia_connector' => 'modules/custom/acquia_connector',
        'node' => 'core/modules/node',
        'standard' => 'core/profiles/standard',
        default => throw new UnknownExtensionException("Unknown module $name"),
      };
    });

    $theme_list = $this->createStub(ThemeExtensionList::class);
    $theme_list->method('getAllInstalledInfo')->willReturn([
      'custom_theme' => ['version' => '1.0.0'],
      'theme_zeta' => ['version' => '1.0.0'],
      'olivero' => ['version' => '10.0.0'],
    ]);
    $theme_list->method('getPath')->willReturnMap([
      ['custom_theme', 'themes/custom/custom_theme'],
      ['theme_zeta', 'themes/contrib/theme_zeta'],
      ['olivero', 'core/themes/olivero'],
    ]);

    $profile_list = $this->createStub(ProfileExtensionList::class);
    $profile_list->method('getExtensionInfo')->willReturn(['version' => '10.0.0']);
    $profile_list->method('getPath')->willReturn('core/profiles/standard');

    $this->config('core.extension')->set('profile', 'standard')->save();
    $this->container->set('extension.list.module', $module_list);
    $this->container->set('extension.list.theme', $theme_list);
    $this->container->set('extension.list.profile', $profile_list);

    $unmanaged = [
      'alpha' => 'dev',
      'theme_zeta' => '1.0.0',
      'zeta' => '2.0.0',
    ];
    // Whether this module itself is a Composer package depends on how the
    // test runner was assembled.
    if (!InstalledVersions::isInstalled('drupal/acquia_connector')) {
      $unmanaged['acquia_connector'] = '4.2.0';
      ksort($unmanaged);
    }

    $this->assertSame([
      'core' => ['node' => '10.0.0'],
      'contrib' => [
        'acquia_connector' => '4.2.0',
        'alpha' => 'dev',
        'kappa' => '1.19.0',
        'zeta' => '2.0.0',
      ],
      'themes' => [
        'olivero' => '10.0.0',
        'theme_zeta' => '1.0.0',
      ],
      'profiles' => ['standard' => '10.0.0'],
      'unmanaged' => $unmanaged,
    ], $this->telemetry()->collectExtensions());
  }

  /**
   * Composer management is resolved through the info.yml project key.
   */
  public function testIsComposerManaged(): void {
    $telemetry = $this->telemetry();

    // drupal/core is installed in every Composer-run test suite.
    $this->assertTrue($telemetry->isComposerManaged('core', []));
    // A submodule resolves to its parent package only through 'project'.
    $this->assertTrue($telemetry->isComposerManaged('core_submodule', ['project' => 'core']));
    $this->assertFalse($telemetry->isComposerManaged('core_submodule', []));
    $this->assertFalse($telemetry->isComposerManaged('zeta', ['project' => 'no_such_project']));
  }

  /**
   * The Composer root package is read from the runtime API.
   */
  public function testGetComposerRootPackage(): void {
    $root = $this->telemetry()->getComposerRootPackage();

    $this->assertNotEmpty($root);
    $this->assertSame(InstalledVersions::getRootPackage()['name'], $root);
  }

  /**
   * Versions of named modules are resolved, with 'dev' for unknown ones.
   */
  public function testGetExtensionVersions(): void {
    $versions = $this->telemetry()->getExtensionVersions(['system', 'no_such_module', 'acquia_connector']);

    $this->assertSame(['acquia_connector', 'no_such_module', 'system'], array_keys($versions));
    $this->assertSame(\Drupal::VERSION, $versions['system']);
    $this->assertSame('dev', $versions['no_such_module']);
  }

  /**
   * When the lock is held elsewhere nothing is sent or recorded.
   */
  public function testLockContentionSkips(): void {
    $this->goProd();
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->method('acquire')->willReturn(FALSE);
    $lock->expects($this->never())->method('release');
    $this->container->set('lock', $lock);

    $this->assertSame([], $this->telemetry()->sendModuleStatistics());
    $this->assertSame([], $this->records());
    $this->assertNull($this->state()->get($this->timestampKey()));
  }

  /**
   * The lock is acquired once per send and always released.
   */
  public function testLockReleasedAfterSend(): void {
    $this->goProd();
    $lock = $this->createMock(LockBackendInterface::class);
    $lock->expects($this->once())->method('acquire')
      ->with('acquia_connector_telemetry_drupal_module_statistics')
      ->willReturn(TRUE);
    $lock->expects($this->once())->method('release')
      ->with('acquia_connector_telemetry_drupal_module_statistics');
    $this->container->set('lock', $lock);

    $this->assertCount(5, $this->telemetry()->sendModuleStatistics());
  }

  /**
   * A failing logger is swallowed, and the send time is still recorded.
   */
  public function testTimestampWrittenBeforeLogging(): void {
    $this->goProd();
    $this->fixTime();
    $this->logger()->throw = TRUE;

    $this->assertSame([], $this->telemetry()->sendModuleStatistics());
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * With the loud flag set, logger failures are rethrown.
   */
  public function testLoudRethrows(): void {
    $this->goProd();
    $this->logger()->throw = TRUE;
    $this->state()->set(AcquiaTelemetryService::STATE_LOUD, TRUE);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Logger failure');
    $this->telemetry()->sendModuleStatistics();
  }

  /**
   * Building lines has no side effects.
   */
  public function testBuildLinesIsPure(): void {
    $this->goNonProd();
    $telemetry = $this->telemetry();

    $lines = $telemetry->buildLines(AcquiaTelemetryService::DEFAULT_EVENT, $telemetry->collectExtensions());

    $this->assertCount(5, $lines);
    foreach ($lines as $line) {
      $this->assertIsString($line);
    }
    $this->assertSame([], $this->records());
    $this->assertNull($this->state()->get($this->timestampKey()));
  }

  /**
   * Event types map to predictable machine names.
   */
  public function testEventMachineName(): void {
    $this->assertSame('drupal_module_statistics', AcquiaTelemetryService::getEventMachineName('Drupal Module Statistics'));
    $this->assertSame('acquia_extensions_installed', AcquiaTelemetryService::getEventMachineName('Acquia extensions installed'));
    $this->assertSame('a-b_c_', AcquiaTelemetryService::getEventMachineName('A-B  c!'));
  }

  /**
   * The Acquia extension filter matches this module.
   */
  public function testGetAcquiaExtensionNames(): void {
    $this->assertContains('acquia_connector', $this->telemetry()->getAcquiaExtensionNames());
  }

  /**
   * Production detection follows AH_SITE_ENVIRONMENT and the ACSF global.
   */
  public function testIsProductionEnvironment(): void {
    $telemetry = $this->telemetry();

    $this->clearEnv('AH_SITE_ENVIRONMENT');
    $this->assertFalse($telemetry->isProductionEnvironment());

    foreach (['prod', '01live'] as $env) {
      $this->setEnv('AH_SITE_ENVIRONMENT', $env);
      $this->assertTrue($telemetry->isProductionEnvironment(), $env);
    }
    foreach (['dev', 'test', 'stg', '01dev', '01test', 'ode1'] as $env) {
      $this->setEnv('AH_SITE_ENVIRONMENT', $env);
      $this->assertFalse($telemetry->isProductionEnvironment(), $env);
    }

    // ACSF overrides the environment variable with the gardens settings.
    $this->setEnv('AH_SITE_ENVIRONMENT', 'dev');
    $GLOBALS['gardens_site_settings'] = ['env' => '01live'];
    $this->assertTrue($telemetry->isProductionEnvironment());
    unset($GLOBALS['gardens_site_settings']);
  }

}
