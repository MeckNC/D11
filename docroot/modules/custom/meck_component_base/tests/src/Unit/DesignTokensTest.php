<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The card and icon design tokens and the CSS that reads them agree.
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class DesignTokensTest extends TestCase {

  /**
   * The tokens in css/tokens.css: name => value.
   */
  private static function tokens(): array {
    $css = (string) file_get_contents(dirname(__DIR__, 3) . '/css/tokens.css');
    preg_match_all('/^\s*(--meck-[a-z0-9-]+):\s*([^;]+);/m', $css, $m);
    return array_combine($m[1], $m[2]);
  }

  /**
   * Every fallback equals the token, so nothing shifts without the sheet.
   */
  public function testFallbacksMatch(): void {
    $tokens = self::tokens();
    $this->assertNotEmpty($tokens);
    $custom = dirname(__DIR__, 4);
    $used = 0;
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($custom, \FilesystemIterator::SKIP_DOTS)) as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      preg_match_all('/var\((--meck-[a-z0-9-]+),\s*([^()]+)\)/', (string) file_get_contents($file->getPathname()), $m, PREG_SET_ORDER);
      foreach ($m as [, $name, $fallback]) {
        if (isset($tokens[$name])) {
          $this->assertSame($tokens[$name], trim($fallback), "$name in {$file->getPathname()}");
          $used++;
        }
      }
    }
    $this->assertGreaterThan(0, $used);
  }

  /**
   * Icon CTA has no raw color, font size, corner or icon size.
   */
  public function testIconCtaReadsTokens(): void {
    $css = (string) file_get_contents(dirname(__DIR__, 4) . '/pid_ws/meck_icon_cta/components/icon-cta/icon-cta.css');
    $css = (string) preg_replace(['~/\*.*?\*/~s', '/var\(--meck-[a-z0-9-]+,[^()]*\)/'], ['', 'TOKEN'], $css);
    $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{3,8}\b|rgba?\(/i', $css);
    $this->assertDoesNotMatchRegularExpression('/(font-size|border-radius|--mict-icon|--mict-circle|--mict-circle-icon):\s*[\d.]+(rem|px|em)/', $css);
  }

}
