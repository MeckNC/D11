<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Muted gray and gray header focus outline from the palette (1.6.4).
 *
 * - The muted gray #565c65 (USWDS gray-50, not a MeckNC Colors color) is
 *   gone: --meck-block-muted is palette County 2020 Dark Grey #5d594d.
 * - On the meck theme, links in gray header cells (#e9eef3) get a palette
 *   County 2027 Bright Blue #2058ca focus outline (the theme's #2491ff was
 *   2.74:1), and the teal first row keeps its white outline.
 *
 * @group responsive_table_builder
 */
#[Group('responsive_table_builder')]
class ResponsiveTableMutedGrayTest extends UnitTestCase {

  public const MUTED = '#5d594d';

  public const FOCUS = '#2058ca';

  public const GRAY_HEAD = '#e9eef3';

  /**
   * The module folder.
   */
  protected function moduleDir(): string {
    return dirname(__DIR__, 3);
  }

  /**
   * A file of the module, comments removed for CSS.
   */
  protected function css(string $rel): string {
    $css = (string) file_get_contents($this->moduleDir() . '/' . $rel);
    return (string) preg_replace('~/\*.*?\*/~s', ' ', $css);
  }

  /**
   * No source file uses the old gray, in hex, short or rgb() form.
   */
  public function testOldGrayIsGone(): void {
    $hits = [];
    $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->moduleDir(), \FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
      $ext = strtolower($file->getExtension());
      if (!$file->isFile() || !in_array($ext, ['css', 'php', 'twig', 'js', 'yml', 'mjs'], TRUE) || $file->getFilename() === basename(__FILE__)) {
        continue;
      }
      $src = (string) file_get_contents($file->getPathname());
      if (preg_match('/#565c65\b|rgba?\(\s*86\s*,\s*92\s*,\s*101\b/i', $src)) {
        $hits[] = substr($file->getPathname(), strlen($this->moduleDir()) + 1);
      }
    }
    $this->assertSame([], $hits);
  }

  /**
   * The muted reset and the label fallback are palette Dark Grey, 4.5:1.
   */
  public function testMutedIsPaletteDarkGrey(): void {
    $css = $this->css('components/responsive-table/responsive-table.css');
    $this->assertMatchesRegularExpression('/\.rtb\s*\{[^}]*--meck-block-muted:\s*#5d594d;/i', $css);
    $this->assertStringContainsString('--rtb-label-fg: var(--meck-block-muted, #5d594d);', $css);
    $this->assertSame(self::MUTED, ComponentColors::PALETTE_HEX['county_2020/dark_grey']);
    // Labels sit on the white card; the gray header is checked as well.
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio(self::MUTED, '#ffffff'));
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio(self::MUTED, self::GRAY_HEAD));
  }

  /**
   * Gray header links: palette Bright Blue outline, at least 3:1.
   */
  public function testGrayHeaderFocusOutline(): void {
    $css = $this->css('css/meck-head.css');
    $this->assertMatchesRegularExpression('/\.rtb th\.rtb__cell:not\(\.rtb__cell--hs\) a:focus\s*\{\s*outline:\s*0\.25rem solid #2058ca;\s*outline-offset:\s*0;\s*\}/', $css);
    $this->assertSame(self::FOCUS, ComponentColors::PALETTE_HEX['county_2027/bright_blue']);
    $this->assertGreaterThanOrEqual(3.0, ButtonStyles::ratio(self::FOCUS, self::GRAY_HEAD));
    // Was the theme's #2491ff.
    $this->assertLessThan(3.0, ButtonStyles::ratio('#2491ff', self::GRAY_HEAD));
    // The teal first row keeps the cell color (white) with a selector that
    // outranks the gray rule, so the blue (1.20:1 on teal) never shows there.
    $this->assertMatchesRegularExpression('/\.rtb \.rtb__head > \.rtb__row:first-child > th\.rtb__cell:not\(\.rtb__cell--hs\) a:focus\s*\{\s*outline:\s*3px solid currentColor;/', $css);
    $this->assertLessThan(strpos($css, 'outline: 3px solid currentColor'), strpos($css, '#2058ca'));
    $this->assertLessThan(3.0, ButtonStyles::ratio(self::FOCUS, '#00768a'));
    $this->assertGreaterThanOrEqual(3.0, ButtonStyles::ratio('#ffffff', '#00768a'));
  }

}
