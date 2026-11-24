<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\SemanticRoles;
use Drupal\meck_colors\TokenBuilder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Token CSS output and the semantic map of each seeded group.
 *
 * Reads the real seed config in config/install.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class TokenBuilderTest extends UnitTestCase {

  /**
   * Seed groups and colors as TokenBuilder arrays.
   */
  public static function seed(): array {
    $dir = dirname(__DIR__, 3) . '/config/install';
    $groups = [];
    $colors = [];
    foreach (glob($dir . '/meck_colors.group.*.yml') as $file) {
      $g = Yaml::decode(file_get_contents($file));
      $groups[] = ['id' => $g['id'], 'label' => $g['label'], 'weight' => $g['weight'], 'shades' => $g['shades'], 'hidden' => $g['hidden'], 'semantic' => $g['semantic'], 'sites' => $g['sites']];
    }
    foreach (glob($dir . '/meck_colors.color.*.yml') as $file) {
      $c = Yaml::decode(file_get_contents($file));
      $colors[] = ['group' => $c['group'], 'key' => $c['color_key'], 'label' => $c['label'], 'hex' => $c['hex'], 'weight' => $c['weight'], 'hidden' => $c['hidden'], 'dark' => $c['shades']['dark'] ?: [], 'light' => $c['shades']['light'] ?: [], 'source' => $c['shade_source'], 'id' => $c['id']];
    }
    return [$groups, $colors];
  }

  /**
   * The seeded County 2027 shades are exactly the Figma values.
   */
  public function testSeedMatchesFigma(): void {
    [, $colors] = self::seed();
    $figma = ColorMathTest::figma();
    $c27 = array_filter($colors, static fn($c) => $c['group'] === 'county_2027');
    $this->assertCount(19, $c27);
    $checked = 0;
    foreach ($c27 as $c) {
      if ($c['hex'] === '#001E62') {
        // Navy: no labeled shades in Figma, so generated (flagged).
        $this->assertSame('generated', $c['source']);
        $this->assertSame(ColorMath::shades('#001E62'), ['dark' => $c['dark'], 'light' => $c['light']]);
        continue;
      }
      $this->assertArrayHasKey($c['hex'], $figma, $c['label']);
      $this->assertSame('figma', $c['source'], $c['label']);
      foreach (['dark', 'light'] as $dir) {
        $expected = $figma[$c['hex']][$dir];
        if (count($expected) === 1) {
          $expected = array_fill(0, 6, $expected[0]);
        }
        $this->assertSame($expected, $c[$dir], $c['label'] . ' ' . $dir);
        $checked += 6;
      }
    }
    $this->assertSame(216, $checked);
    $pr = array_filter($colors, static fn($c) => $c['group'] === 'park_and_rec');
    $this->assertCount(13, $pr);
    $this->assertContains('#1B3A10', array_column($pr, 'hex'));
    $c20 = array_filter($colors, static fn($c) => $c['group'] === 'county_2020');
    $this->assertSame([
      '#00768A', '#EF3E3D', '#211746', '#5D594D', '#A1A1A4', '#C1962E', '#5AA3D2',
      '#B0D239', '#D93838', '#001E62', '#333333', '#FFFFFF', '#F5F5FA', '#F5F5F6',
    ], array_values(array_map(static fn($c) => $c['hex'], self::sortByWeight($c20))));
    foreach ($c20 as $c) {
      $this->assertSame([], $c['dark']);
      $this->assertSame([], $c['light']);
    }
  }

  /**
   * Sorts colors by weight.
   */
  private static function sortByWeight(array $colors): array {
    usort($colors, static fn($a, $b) => $a['weight'] <=> $b['weight']);
    return $colors;
  }

  /**
   * Layer 1: every color and shade gets a core token.
   */
  public function testCoreTokens(): void {
    [$groups, $colors] = self::seed();
    $b = new TokenBuilder($groups, $colors);
    $tokens = $b->coreTokens();
    // 19 x 13 + 13 x 13 + 14 solid (1.0.2: 6 theme colors in County 2020).
    $this->assertCount(430, $tokens);
    $this->assertSame('#709FAB', $tokens['--meck-county-2027-teal-light-3']);
    $this->assertSame('#143036', $tokens['--meck-county-2027-teal-dark-6']);
    $this->assertSame('#1B3A10', $tokens['--meck-county-2027-green-dark-5']);
    $this->assertSame('#1B3A10', $tokens['--meck-park-and-rec-park-green']);
    $this->assertSame('#211746', $tokens['--meck-county-2020-purple']);
    $this->assertArrayNotHasKey('--meck-county-2020-purple-light-1', $tokens);
    $this->assertSame('--meck-county-2027-teal-light-3', TokenBuilder::coreToken('county_2027', 'teal', 'light-3'));
  }

  /**
   * Semantic map per group, and every contrast pair passes.
   */
  public function testSemanticMapPerGroup(): void {
    [$groups, $colors] = self::seed();
    $b = new TokenBuilder($groups, $colors);
    $expect = [
      'county_2027' => ['primary' => '#337687', 'secondary' => '#001E62', 'button-bg' => '#337687', 'button-text' => '#FFFFFF', 'header-bg' => '#001E62', 'footer-bg' => '#0F1B33', 'link' => '#2058CA', 'text' => '#1A1A1A', 'surface' => '#FFFFFF'],
      'park_and_rec' => ['primary' => '#1B3A10', 'button-bg' => '#1B3A10', 'header-bg' => '#172C58', 'footer-bg' => '#182549', 'text' => '#333333', 'warning' => '#ECAB3B'],
      'county_2020' => ['primary' => '#211746', 'secondary' => '#00768A', 'link' => '#00768A', 'surface-alt' => '#EFEEED', 'heading-highlight' => '#C1962E', 'heading-highlight-text' => '#000000'],
    ];
    foreach ($expect as $gid => $roles) {
      $this->assertSame([], $b->semanticErrors($gid), $gid);
      $map = $b->semanticMap($gid);
      $this->assertCount(count(SemanticRoles::ROLES), $map, $gid . ': every role mapped');
      foreach ($roles as $role => $hex) {
        $this->assertSame($hex, $map[$role]['hex'], "$gid $role");
      }
      $report = $b->contrastReport($gid);
      $this->assertCount(count(SemanticRoles::PAIRS), $report);
      foreach ($report as $r) {
        $this->assertTrue($r['pass'], sprintf('%s: %s on %s is %.2f, needs %.1f', $gid, $r['fg'], $r['bg'], $r['ratio'], $r['min']));
      }
    }
    // Core references stay references; auto text is a literal.
    $map = $b->semanticMap('park_and_rec');
    $this->assertSame('var(--meck-park-and-rec-park-green)', $map['primary']['css']);
    $this->assertSame('var(--meck-county-2027-amber)', $map['warning']['css']);
    $this->assertSame('#FFFFFF', $map['button-text']['css']);
    // County 2020 maps to solid colors only.
    foreach ($b->semanticMap('county_2020') as $role => $v) {
      $this->assertDoesNotMatchRegularExpression('/-(dark|light)-\d/', $v['css'], $role);
    }
  }

  /**
   * The generated stylesheet: :root, semantic layer, group scopes, site layer.
   */
  public function testCssOutput(): void {
    [$groups, $colors] = self::seed();
    $b = new TokenBuilder($groups, $colors);
    $css = $b->css('county_2027');
    $this->assertStringStartsWith('/* Generated by the meck_colors module.', $css);
    $this->assertStringContainsString("  --meck-county-2027-teal-light-3: #709FAB;\n", $css);
    $this->assertStringContainsString("  --meck-color-primary: var(--meck-county-2027-teal);\n", $css);
    $this->assertStringContainsString("  --meck-color-button-text: #FFFFFF;\n", $css);
    $this->assertStringContainsString('.meck-colors--park-and-rec, [data-meck-colors="park_and_rec"] {', $css);
    $this->assertStringContainsString('.meck-colors--county-2020, [data-meck-colors="county_2020"] {', $css);
    // :root block ends before the group scopes.
    $root = substr($css, strpos($css, ':root {'), strpos($css, "}\n") - strpos($css, ':root {'));
    $this->assertSame(430 + count(SemanticRoles::ROLES), substr_count($root, "\n  --"));
    // Balanced braces, one declaration per line.
    $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));
    $this->assertSame(4, substr_count($css, '{'));
    // Per-site layer: Park and Rec as the site default.
    $pr = $b->css('park_and_rec');
    $root = substr($pr, 0, strpos($pr, "}\n"));
    $this->assertStringContainsString('--meck-color-primary: var(--meck-park-and-rec-park-green);', $root);
    $this->assertStringContainsString('--meck-color-header-bg: var(--meck-park-and-rec-county-dark-blue-200);', $root);
    // Per-site override on top.
    $over = $b->css('county_2027', ['link' => 'navy', 'focus' => '#005EA2']);
    $root = substr($over, 0, strpos($over, "}\n"));
    $this->assertStringContainsString('--meck-color-link: var(--meck-county-2027-navy);', $root);
    $this->assertStringContainsString('--meck-color-focus: #005EA2;', $root);
    // Unknown default falls back to the first group.
    $this->assertSame($css, $b->css('nope'));
  }

  /**
   * Hidden colors keep their tokens; labels cannot break out of comments.
   */
  public function testHiddenAndEscaping(): void {
    $b = new TokenBuilder(
      [['id' => 'test', 'label' => 'Bad */ body{color:red} /*', 'weight' => 0, 'shades' => FALSE, 'semantic' => ['primary' => 'red']]],
      [['group' => 'test', 'key' => 'red', 'label' => 'Red', 'hex' => 'ff0000', 'weight' => 0, 'hidden' => TRUE]],
    );
    $css = $b->css('test');
    $this->assertStringContainsString('--meck-test-red: #FF0000;', $css);
    // "*/" is stripped from labels, so every comment opens and closes once.
    $this->assertSame(substr_count($css, '/*'), substr_count($css, '*/'));
    $this->assertStringContainsString('/* Core palette: Bad  body{color:red}  */', $css);
    // Hex values are normalized; a bad hex never reaches the CSS.
    $this->assertStringNotContainsString('ff0000', $css);
  }

  /**
   * References resolve, and bad ones are rejected.
   */
  public function testRefs(): void {
    [$groups, $colors] = self::seed();
    $b = new TokenBuilder($groups, $colors);
    $this->assertSame('#295E6D', $b->resolve('county_2027/teal:dark-2')['hex']);
    $this->assertSame('var(--meck-county-2027-teal-dark-2)', $b->resolve('teal:dark-2', 'county_2027')['css']);
    $this->assertSame('#EFEEED', $b->resolve('#efeeed')['hex']);
    foreach (['county_2020/teal:dark-1', 'county_2027/nope', 'nope/teal', 'teal;}body{x:1}', 'county_2027/teal:dark-7', 'teal', '#12345', 'auto:primary'] as $bad) {
      try {
        $b->resolve($bad);
        $this->fail("$bad should not resolve");
      }
      catch (\InvalidArgumentException) {
        $this->addToAssertionCount(1);
      }
    }
    $errors = (new TokenBuilder([['id' => 'g', 'label' => 'G', 'semantic' => ['primary' => 'x', 'on-primary' => 'auto:nothing', 'bogus' => 'y']]], []))->semanticErrors('g');
    $this->assertSame(['primary', 'on-primary', 'bogus'], array_keys($errors));
  }

}
