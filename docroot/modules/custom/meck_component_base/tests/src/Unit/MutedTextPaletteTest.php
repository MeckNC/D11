<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\Tests\UnitTestCase;

/**
 * Muted text is palette County 2020 Dark Grey and keeps 4.5:1 (1.5.5).
 *
 * @coversDefaultClass \Drupal\meck_component_base\ComponentColors
 * @group meck_component_base
 */
class MutedTextPaletteTest extends UnitTestCase {

  /**
   * MUTED_TEXT is the palette color, not the old USWDS gray.
   */
  public function testMutedIsPaletteDarkGrey(): void {
    $this->assertSame('#5d594d', ComponentColors::MUTED_TEXT);
    $this->assertSame(ComponentColors::MUTED_TEXT, ComponentColors::PALETTE_HEX['county_2020/dark_grey']);
    // The old USWDS gray is not a palette color.
    $this->assertNotContains('#565c65', ComponentColors::PALETTE_HEX);
    $this->assertSame('7.00', number_format(ButtonStyles::ratio(ComponentColors::MUTED_TEXT, '#ffffff'), 2));
  }

  /**
   * Every palette background a block can pick keeps muted text at 4.5:1.
   *
   * @covers ::blockStyle
   * @covers ::mutedText
   */
  public function testEveryPickableBackground(): void {
    $checked = 0;
    foreach (ComponentColors::PALETTE_HEX as $ref => $hex) {
      if (!ComponentColors::roleColorOk('background', $hex)) {
        continue;
      }
      $checked++;
      $muted = ComponentColors::mutedText($hex);
      $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio($muted, $hex), $ref);
      $this->assertContains($muted, [ComponentColors::MUTED_TEXT, ComponentColors::MUTED_TEXT_ON_TINT], $ref);
      // The picked background always carries that muted value, so a
      // component root that still resets to the old gray is overridden.
      $style = ComponentColors::blockStyle(['bg' => $ref]);
      $this->assertStringEndsWith('--meck-block-muted: ' . $muted, $style, $ref);
      $this->assertStringNotContainsString('565c65', $style, $ref);
    }
    // White, Faded Purple, Overlay Gray, Light Turquoise 50 and the 7 tints.
    $this->assertGreaterThanOrEqual(11, $checked);
    foreach (ComponentColors::BACKGROUND_TINTS as $ref) {
      $this->assertSame(ComponentColors::MUTED_TEXT_ON_TINT, ComponentColors::mutedText(ComponentColors::PALETTE_HEX[$ref]), $ref);
    }
    $this->assertSame(ComponentColors::MUTED_TEXT, ComponentColors::mutedText('#b8dce1'));
  }

  /**
   * No base code uses the old gray any more (hex, short or rgb form).
   */
  public function testOldGrayIsGoneFromCode(): void {
    $dir = dirname(__DIR__, 3);
    $hits = [];
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
      $path = $file->getPathname();
      $code = ['css', 'php', 'twig', 'js', 'yml', 'module', 'inc', 'install'];
      if (!$file->isFile() || str_contains($path, '/tests/') || !in_array(strtolower($file->getExtension()), $code, TRUE)) {
        continue;
      }
      if (preg_match('/#565c65\b|rgba?\(\s*86\s*,\s*92\s*,\s*101\b/i', (string) file_get_contents($path))) {
        $hits[] = substr($path, strlen($dir) + 1);
      }
    }
    $this->assertSame([], $hits);
  }

}
