<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_fontawesome\Unit;

use Drupal\Core\Config\MemoryStorage;
use Drupal\meck_fontawesome\Config\ShieldDevExclusion;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Shield feed exclusion is on for Dev only and keeps existing paths.
 *
 * @group meck_fontawesome
 */
#[Group('meck_fontawesome')]
final class ShieldDevExclusionTest extends UnitTestCase {

  /**
   * Shield settings as found on the county sites (8.x-1.8, exclude method).
   */
  private const COUNTY_PATHS = "/acquia-contenthub/*\r\n/meck_regions/*\r\n/themes/custom/meck/images/mecknc_logo_seal.svg\r\n/mo*";

  /**
   * A storage holding shield.settings (or no Shield at all).
   */
  private function storage(?array $shield): MemoryStorage {
    $storage = new MemoryStorage();
    if ($shield !== NULL) {
      $storage->write('shield.settings', $shield);
    }
    return $storage;
  }

  /**
   * The county settings, Shield on.
   */
  private function county(): array {
    return ['shield_enable' => TRUE, 'method' => 0, 'paths' => self::COUNTY_PATHS];
  }

  /**
   * Dev (Cloud and Site Factory names): the feed is appended, nothing lost.
   */
  public function testOnForDev(): void {
    foreach (['dev', '01dev', '02dev', '01DEV', ' 01dev '] as $env) {
      $override = new ShieldDevExclusion($this->storage($this->county()), $env);
      $this->assertTrue($override->isDev(), $env);
      $this->assertSame(
        ['shield.settings' => ['paths' => self::COUNTY_PATHS . "\r\n" . ShieldDevExclusion::PATH]],
        $override->loadOverrides(['system.site', 'shield.settings']),
        $env,
      );
      $this->assertSame('meck_fa_shield_dev', $override->getCacheSuffix());
    }
  }

  /**
   * Test, Prod, the IDE, local and lookalikes: no change at all.
   */
  public function testOffForProdAndOthers(): void {
    $envs = [
      '', 'prod', 'live', '01live', 'test', '01test', 'stage', '01update',
      'ide', 'ode123', 'devtest', 'dev2', 'mydev',
    ];
    foreach ($envs as $env) {
      $override = new ShieldDevExclusion($this->storage($this->county()), $env);
      $this->assertFalse($override->isDev(), "'$env'");
      $this->assertSame([], $override->loadOverrides(['shield.settings']), "'$env'");
      $this->assertSame('meck_fa_shield_off', $override->getCacheSuffix());
    }
  }

  /**
   * The environment variable is read when no name is passed.
   */
  public function testReadsAcquiaEnvironment(): void {
    $before = getenv('AH_SITE_ENVIRONMENT');
    try {
      putenv('AH_SITE_ENVIRONMENT=01dev');
      $this->assertTrue((new ShieldDevExclusion($this->storage(NULL)))->isDev());
      putenv('AH_SITE_ENVIRONMENT=01live');
      $this->assertFalse((new ShieldDevExclusion($this->storage(NULL)))->isDev());
      putenv('AH_SITE_ENVIRONMENT');
      $this->assertFalse((new ShieldDevExclusion($this->storage(NULL)))->isDev());
    }
    finally {
      putenv($before === FALSE ? 'AH_SITE_ENVIRONMENT' : "AH_SITE_ENVIRONMENT=$before");
    }
  }

  /**
   * No Shield, other config, include method, already listed: no change.
   */
  public function testNoOps(): void {
    $this->assertSame([], (new ShieldDevExclusion($this->storage(NULL), '01dev'))->loadOverrides(['shield.settings']));
    $this->assertSame([], (new ShieldDevExclusion($this->storage($this->county()), '01dev'))->loadOverrides(['system.site']));
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 1, 'paths' => '/admin/*']));
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/a\n /meck-fontawesome/allowed.json\n"]));
  }

  /**
   * Empty or "\n"-separated path lists.
   */
  public function testMerge(): void {
    $this->assertSame(ShieldDevExclusion::PATH, ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => '']));
    $this->assertSame(ShieldDevExclusion::PATH, ShieldDevExclusion::mergePaths([]));
    $merged = ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/a/*\n/b\n"]);
    $this->assertSame("/a/*\n/b\n" . ShieldDevExclusion::PATH, $merged);
  }

}
