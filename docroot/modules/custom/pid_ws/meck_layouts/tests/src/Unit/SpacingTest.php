<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Unit;

use Drupal\meck_layouts\Config\ShieldDevExclusion;
use Drupal\meck_layouts\Spacing;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Yaml\Yaml;

#[Group('meck_layouts')]
final class SpacingTest extends UnitTestCase {

  public function testNumericMatrix(): void {
    $spacing = Yaml::parseFile(dirname(__DIR__, 3) . '/config/install/meck_layouts.settings.yml')['spacing'];
    self::assertSame($spacing, Spacing::normalize($spacing));
    self::assertSame(['desktop' => 16, 'mobile' => 12], $spacing['block_inner']['xs']);
    self::assertSame(['desktop' => 120, 'mobile' => 72], $spacing['section_inner']['xl']);

    $bad = $spacing;
    $bad['section_outer']['xs']['desktop'] = '24';
    self::assertNull(Spacing::normalize($bad));
    $bad['section_outer']['xs']['desktop'] = -1;
    self::assertNull(Spacing::normalize($bad));
    unset($spacing['column_gap']['lg']['mobile']);
    self::assertNull(Spacing::normalize($spacing));
  }

  public function testShieldExclusionPreservesOtherPaths(): void {
    $paths = ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => '/existing']);
    self::assertStringStartsWith("/existing\n", $paths);
    self::assertStringContainsString('/meck-regions/settings/spacing', $paths);
    self::assertNull(ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => $paths]));
    self::assertNull(ShieldDevExclusion::mergePaths(['method' => 1, 'paths' => '/existing']));
  }

}
