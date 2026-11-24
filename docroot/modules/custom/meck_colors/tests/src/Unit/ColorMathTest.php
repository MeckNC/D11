<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Unit;

use Drupal\meck_colors\ColorMath;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Hex parsing, the shade ramp against Figma, and WCAG contrast math.
 *
 * @group meck_colors
 */
#[Group('meck_colors')]
class ColorMathTest extends UnitTestCase {

  /**
   * County 2027 shades from Figma "Mecklenburg Color Theme" (codes file,
   * Nov 14, 2026). Black lists one darker and White one lighter value.
   */
  public static function figma(): array {
    return [
      '#337687' => ['dark' => ['#2E6A7A', '#295E6D', '#23535F', '#1E4751', '#1A3B44', '#143036'], 'light' => ['#478493', '#5C919F', '#709FAB', '#84ADB7', '#99BAC3', '#ADC8CF']],
      '#DF663D' => ['dark' => ['#C95D37', '#B25231', '#9C472A', '#863D25', '#71331F', '#592918'], 'light' => ['#E27550', '#E58564', '#E99477', '#EDA38C', '#EFB29E', '#F2C2B1']],
      '#B5CF55' => ['dark' => ['#A3BB4D', '#91A645', '#7F913B', '#6D7C33', '#5B682B', '#485322'], 'light' => ['#BCD466', '#C4D976', '#CBDD88', '#D3E299', '#DAE7AB', '#E1ECBB']],
      '#B69542' => ['dark' => ['#A4863B', '#927735', '#80682D', '#6D5928', '#5B4B22', '#493C1A'], 'light' => ['#BEA055', '#C5AA68', '#CCB57B', '#D3BF8E', '#DBCAA0', '#E2D5B3']],
      '#0F1B33' => ['dark' => ['#0E182E', '#0C1629', '#0B1324', '#08111F', '#080E1A', '#060B14'], 'light' => ['#273247', '#3F495C', '#575F70', '#6F7685', '#878D99', '#9FA4AD']],
      '#4DA7B4' => ['dark' => ['#4596A2', '#3E8690', '#36757E', '#2E646C', '#27545A', '#1F4348'], 'light' => ['#5FB0BB', '#71B9C3', '#82C1CB', '#94CAD2', '#A6D3D9', '#B8DCE1']],
      '#F1C0B4' => ['dark' => ['#D9ADA2', '#C19A90', '#A9867E', '#91736C', '#79605A', '#604D48'], 'light' => ['#F2C6BB', '#F4CDC3', '#F5D3CB', '#F7D9D2', '#F8DFD9', '#F9E6E1']],
      '#357320' => ['dark' => ['#30681D', '#2A5C1A', '#255116', '#204513', '#1B3A10', '#152E0D'], 'light' => ['#498136', '#5D8F4D', '#729D63', '#86AB79', '#9AB98F', '#AEC7A6']],
      '#000000' => ['dark' => ['#000000'], 'light' => ['#1A1A1A', '#333333', '#4D4D4D', '#666666', '#808080', '#999999']],
      '#FFFFFF' => ['dark' => ['#E5E5E5', '#CCCCCC', '#B2B2B2', '#999999', '#808080', '#666666'], 'light' => ['#FFFFFF']],
      '#C0CFE9' => ['dark' => ['#ADBAD2', '#9AA6BA', '#8691A3', '#737C8C', '#606875', '#4D535D'], 'light' => ['#C6D4EB', '#CDD9ED', '#D3DDF0', '#D9E2F2', '#DFE7F4', '#E6ECF6']],
      '#1B3B3B' => ['dark' => ['#183535', '#162F2F', '#132929', '#102323', '#0E1E1E', '#0B1818'], 'light' => ['#324F4F', '#496262', '#5F7676', '#768989', '#8D9D9D', '#A4B1B1']],
      '#602138' => ['dark' => ['#561E32', '#4D1A2D', '#431727', '#3A1422', '#30111C', '#260D16'], 'light' => ['#70374C', '#804D60', '#906474', '#A07A88', '#AF909B', '#BFA6AF']],
      '#283E79' => ['dark' => ['#24386D', '#203261', '#1C2B55', '#182549', '#141F3D', '#101930'], 'light' => ['#3E5186', '#536594', '#6978A1', '#7E8BAF', '#939EBC', '#A9B2C9']],
      '#3B1D6C' => ['dark' => ['#351A61', '#2F1756', '#29144C', '#231141', '#1E0F36', '#180C2B'], 'light' => ['#4F347B', '#624A89', '#766198', '#8977A7', '#9D8EB5', '#B1A5C4']],
      '#ECAB3B' => ['dark' => ['#D49A35', '#BD892F', '#A57829', '#8E6723', '#76561E', '#5E4418'], 'light' => ['#EEB34F', '#F0BC62', '#F2C476', '#F4CD89', '#F5D59D', '#F7DDB1']],
      '#2058CA' => ['dark' => ['#1D4FB6', '#1A46A2', '#163E8D', '#133579', '#102C65', '#0D2351'], 'light' => ['#3669CF', '#4D79D5', '#638ADA', '#799BDF', '#8FABE5', '#A6BCEA']],
      '#213F7D' => ['dark' => ['#1E3971', '#1A3264', '#172C58', '#14264B', '#11203F', '#0D1932'], 'light' => ['#37528A', '#4D6597', '#6479A4', '#7A8CB1', '#909FBE', '#A6B2CB']],
    ];
  }

  /**
   * Typed or pasted hex codes are normalized; anything else is rejected.
   */
  public function testNormalizeHex(): void {
    $this->assertSame('#337687', ColorMath::normalizeHex('#337687'));
    $this->assertSame('#337687', ColorMath::normalizeHex(' 337687 '));
    $this->assertSame('#ABCDEF', ColorMath::normalizeHex('abcdef'));
    $this->assertSame('#337788', ColorMath::normalizeHex('#378'));
    $this->assertNull(ColorMath::normalizeHex('#33768'));
    $this->assertNull(ColorMath::normalizeHex('teal'));
    $this->assertNull(ColorMath::normalizeHex('#33768G'));
    $this->assertNull(ColorMath::normalizeHex(''));
    $this->assertNull(ColorMath::normalizeHex('red;}body{x:1'));
  }

  /**
   * The generated ramp stays within 2 RGB units of Figma on every step.
   *
   * Figma rounds a little differently on some steps, so the seed config
   * stores Figma's own values; this checks "Generate shades" is the same
   * ramp. The exact differences are listed in the report.
   */
  public function testShadesMatchFigmaRamp(): void {
    $steps = 0;
    $exact = 0;
    foreach (self::figma() as $base => $expected) {
      $generated = ColorMath::shades($base);
      foreach (['dark', 'light'] as $dir) {
        $this->assertCount(6, $generated[$dir]);
        if (count($expected[$dir]) !== 6) {
          // Black darker / White lighter: Figma lists the base once.
          foreach ($generated[$dir] as $hex) {
            $this->assertSame($expected[$dir][0], $hex, "$base $dir");
          }
          continue;
        }
        foreach ($expected[$dir] as $i => $hex) {
          $steps++;
          $g = ColorMath::toRgb($generated[$dir][$i]);
          $e = ColorMath::toRgb($hex);
          $diff = max(abs($g[0] - $e[0]), abs($g[1] - $e[1]), abs($g[2] - $e[2]));
          $this->assertLessThanOrEqual(2, $diff, sprintf('%s %s-%d: generated %s, Figma %s', $base, $dir, $i + 1, $generated[$dir][$i], $hex));
          $exact += (int) ($generated[$dir][$i] === $hex);
        }
      }
    }
    $this->assertSame(204, $steps);
    // 170 of 204 Figma steps match exactly; the rest are 1 to 2 units off.
    $this->assertGreaterThanOrEqual(170, $exact);
  }

  /**
   * Single steps and out-of-range steps.
   */
  public function testShadeEndpointsAndErrors(): void {
    $this->assertSame('#2E6A7A', ColorMath::shade('#337687', 'dark', 1));
    $this->assertSame('#478493', ColorMath::shade('#337687', 'light', 1));
    $this->assertSame('#ADC8CF', ColorMath::shade('#337687', 'light', 6));
    $this->assertSame('#142F36', ColorMath::shade('#337687', 'dark', 6));
    $this->expectException(\InvalidArgumentException::class);
    ColorMath::shade('#337687', 'dark', 7);
  }

  /**
   * Ratios shown in the reviewed concept (white or black text).
   */
  public function testConceptRatios(): void {
    $cases = [
      '#001E62' => 'white text 15.4:1',
      '#337687' => 'white text 5.1:1',
      '#DF663D' => 'black text 6.1:1',
      '#B5CF55' => 'black text 12.0:1',
      '#B69542' => 'black text 7.4:1',
      '#0F1B33' => 'white text 17.1:1',
      '#FFFFFF' => 'black text 21.0:1',
      '#000000' => 'white text 21.0:1',
      '#1B3A10' => 'white text 12.7:1',
      '#BF472D' => 'white text 5.1:1',
      '#94CAD2' => 'black text 11.6:1',
      '#00768A' => 'white text 5.3:1',
      '#EF3E3D' => 'black text 5.4:1',
      '#5D594D' => 'white text 7.0:1',
      '#A1A1A4' => 'black text 8.1:1',
      '#211746' => 'white text 16.5:1',
    ];
    foreach ($cases as $hex => $label) {
      $this->assertSame($label, ColorMath::bestText($hex)['label'], $hex);
    }
  }

  /**
   * WCAG luminance, ratios and levels.
   */
  public function testContrastMath(): void {
    $this->assertEqualsWithDelta(21.0, ColorMath::contrast('#000000', '#FFFFFF'), 0.0001);
    $this->assertEqualsWithDelta(1.0, ColorMath::contrast('#337687', '#337687'), 0.0001);
    $this->assertEqualsWithDelta(ColorMath::contrast('#FFFFFF', '#337687'), ColorMath::contrast('#337687', '#FFFFFF'), 0.0001);
    $this->assertEqualsWithDelta(0.0, ColorMath::luminance('#000000'), 0.0001);
    $this->assertEqualsWithDelta(1.0, ColorMath::luminance('#FFFFFF'), 0.0001);
    // #767676 on white is the classic 4.54:1 AA edge.
    $this->assertEqualsWithDelta(4.54, ColorMath::contrast('#767676', '#FFFFFF'), 0.01);
    $this->assertSame('AA', ColorMath::level(4.54));
    $this->assertSame('AA large', ColorMath::level(4.49));
    $this->assertSame('AAA', ColorMath::level(7.0));
    $this->assertSame('Fail', ColorMath::level(2.9));
    // White or black always reaches at least 4.58:1, so "Aa" always passes.
    foreach (['#777777', '#7F7F7F', '#808080', '#00A0A0', '#FF0000'] as $hex) {
      $this->assertGreaterThanOrEqual(4.5, ColorMath::bestText($hex)['ratio'], $hex);
    }
  }

}
