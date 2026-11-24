<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_colors\Unit;

use Drupal\Component\Serialization\Yaml;
use Drupal\meck_colors\ColorMath;
use Drupal\meck_colors\Gradients;
use Drupal\Tests\UnitTestCase;

/**
 * Gradient tokens (1.1.4): mirroring, solid stop, safety and CSS.
 *
 * @group meck_colors
 * @coversDefaultClass \Drupal\meck_colors\Gradients
 */
class GradientsTest extends UnitTestCase {

  /**
   * The seed gradients from config/install.
   */
  protected function seeds(): array {
    $out = [];
    foreach (glob(dirname(__DIR__, 3) . '/config/install/meck_colors.gradient.*.yml') as $file) {
      $data = Yaml::decode(file_get_contents($file));
      $out[$data['id']] = $data;
    }
    return $out;
  }

  /**
   * The six seeds exist, are safe and keep white text at 4.5:1 or more.
   */
  public function testSeeds(): void {
    $seeds = $this->seeds();
    $ids = array_keys($seeds);
    sort($ids);
    $this->assertSame(['dark_blue', 'dark_gold', 'dark_green', 'dark_orange', 'dark_purple', 'dark_teal'], $ids);
    foreach ($seeds as $id => $g) {
      $this->assertTrue(Gradients::isSafe($g['css']), $id);
      $solid = Gradients::solidOf($g['css']);
      $this->assertNotNull($solid, $id);
      $this->assertGreaterThanOrEqual(4.5, ColorMath::contrast('#FFFFFF', $solid), $id);
    }
    $this->assertSame('#213F7D', Gradients::solidOf($seeds['dark_blue']['css']));
    $this->assertSame('#9C472A', Gradients::solidOf($seeds['dark_orange']['css']));
  }

  /**
   * @covers ::mirror
   */
  public function testMirror(): void {
    $left = 'linear-gradient(83.88deg,#213F7D 17.22%,rgba(33,63,125,.75) 41.93%,rgba(33,63,125,0) 71.49%), linear-gradient(129deg,#172C58 40.27%,rgba(23,44,88,0) 54.89%)';
    $right = 'linear-gradient(276.12deg,#213F7D 17.22%,rgba(33,63,125,.75) 41.93%,rgba(33,63,125,0) 71.49%), linear-gradient(231deg,#172C58 40.27%,rgba(23,44,88,0) 54.89%)';
    $this->assertSame($right, Gradients::mirror($left));
    $this->assertSame($left, Gradients::mirror($right));
    $this->assertSame('linear-gradient(246.05deg,#30170F 44.03%)', Gradients::mirror('linear-gradient(113.95deg,#30170F 44.03%)'));
    $this->assertSame('linear-gradient(0deg,#000 1%)', Gradients::mirror('linear-gradient(0deg,#000 1%)'));
    $this->assertSame('linear-gradient(to left,#000 1%)', Gradients::mirror('linear-gradient(to right,#000 1%)'));
  }

  /**
   * @covers ::isSafe
   */
  public function testIsSafe(): void {
    $this->assertFalse(Gradients::isSafe(''));
    $this->assertFalse(Gradients::isSafe('red'));
    $this->assertFalse(Gradients::isSafe('linear-gradient(90deg,#000 1%); } body { display:none'));
    $this->assertFalse(Gradients::isSafe('linear-gradient(90deg,url(x))"'));
    $this->assertTrue(Gradients::isSafe('linear-gradient(90deg,#000 1%,rgba(0,0,0,.5) 50%)'));
  }

  /**
   * @covers ::buildCss
   * @covers ::token
   */
  public function testBuildCss(): void {
    $css = Gradients::buildCss([
      ['id' => 'dark_teal', 'label' => 'Dark Teal', 'css' => 'linear-gradient(83.88deg,#1F4751 17.22%,rgba(31,71,81,0) 71.49%)'],
      ['id' => 'bad', 'label' => 'Bad', 'css' => 'red; }'],
    ]);
    $this->assertStringContainsString('--meck-gradient-dark-teal-left: linear-gradient(83.88deg,', $css);
    $this->assertStringContainsString('--meck-gradient-dark-teal: var(--meck-gradient-dark-teal-left);', $css);
    $this->assertStringContainsString('--meck-gradient-dark-teal-right: linear-gradient(276.12deg,', $css);
    $this->assertStringContainsString('--meck-gradient-dark-teal-solid: #1F4751;', $css);
    $this->assertStringContainsString('.meck-gradient--dark-teal.meck-gradient--right { background-image: var(--meck-gradient-dark-teal-right); }', $css);
    $this->assertStringContainsString('.meck-gradient-fade::before,', $css);
    $this->assertStringContainsString('--meck-gradient-fade-up: linear-gradient(0deg, color-mix(in srgb, var(--meck-gradient-fade-color, var(--meck-gradient-dark-blue-solid))', $css);
    $this->assertSame('--meck-gradient-dark-teal-left', Gradients::token('dark_teal'));
    $this->assertSame('--meck-gradient-dark-teal', Gradients::token('dark_teal', ''));
    $this->assertStringNotContainsString('bad', $css);
    $this->assertSame('', Gradients::buildCss([]));
  }

}
