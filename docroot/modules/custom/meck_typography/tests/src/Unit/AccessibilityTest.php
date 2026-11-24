<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Unit;

use Drupal\meck_typography\Accessibility;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * WCAG 2.2 typography guards.
 *
 * @group meck_typography
 * @coversDefaultClass \Drupal\meck_typography\Accessibility
 */
#[Group('meck_typography')]
class AccessibilityTest extends TestCase {

  /**
   * Rem parsing and px conversion.
   *
   * @covers ::parseLength
   * @covers ::isRem
   * @covers ::toPx
   */
  public function testRemAndPx(): void {
    $this->assertTrue(Accessibility::isRem('1.125rem'));
    $this->assertTrue(Accessibility::isRem('3rem'));
    $this->assertFalse(Accessibility::isRem('18px'));
    $this->assertFalse(Accessibility::isRem('80%'));
    $this->assertFalse(Accessibility::isRem('1.5'));
    $this->assertSame(18.0, Accessibility::toPx('1.125rem'));
    $this->assertSame(16.0, Accessibility::toPx('1rem'));
    $this->assertSame(48.0, Accessibility::toPx('3rem'));
    $this->assertNull(Accessibility::toPx('70ch'));
    $this->assertSame(['num' => 1.125, 'unit' => 'rem'], Accessibility::parseLength('1.125rem'));
  }

  /**
   * Unitless and rem line-heights become a ratio.
   *
   * @covers ::lineHeightRatio
   */
  public function testLineHeightRatio(): void {
    $this->assertSame(1.5, Accessibility::lineHeightRatio('1.5', '1rem'));
    $this->assertEqualsWithDelta(1.208, Accessibility::lineHeightRatio('1.208', '3rem'), 0.001);
    $this->assertEqualsWithDelta(1.333, Accessibility::lineHeightRatio('1.333', '1.125rem'), 0.001);
    $this->assertSame(1.5, Accessibility::lineHeightRatio('1.5rem', '1rem'));
  }

  /**
   * Contrast of known pairs, including large-text threshold.
   *
   * @covers ::contrast
   * @covers ::normalizeHex
   * @covers ::isLargeText
   * @covers ::requiredContrast
   */
  public function testContrast(): void {
    $this->assertSame('#211746', Accessibility::normalizeHex('#211746'));
    $this->assertSame('#333333', Accessibility::normalizeHex('#333'));
    $this->assertGreaterThan(10, Accessibility::contrast('#333333', '#FFFFFF'));
    $this->assertGreaterThan(4.5, Accessibility::contrast('#211746', '#FFFFFF'));
    $this->assertGreaterThan(4.5, Accessibility::contrast('#00768A', '#FFFFFF'));
    $this->assertLessThan(4.5, Accessibility::contrast('#A1A1A4', '#FFFFFF'));
    // Form help text seed since 1.0.7 (MeckNC muted gray).
    $this->assertGreaterThan(6.7, Accessibility::contrast('#565C65', '#FFFFFF'));
    // 1.0.10 seed: County 2020 Dark Grey, 7.00:1.
    $this->assertEqualsWithDelta(7.0, Accessibility::contrast('#5D594D', '#FFFFFF'), 0.01);
    $this->assertFalse(Accessibility::isLargeText('1.125rem', 400));
    $this->assertTrue(Accessibility::isLargeText('1.5rem', 700));
    $this->assertSame(4.5, Accessibility::requiredContrast('1.125rem', 400));
    $this->assertSame(3.0, Accessibility::requiredContrast('1.5rem', 700));
  }

  /**
   * Body size and line-height floors warn; rem-only is enforced.
   *
   * @covers ::warnings
   */
  public function testBodyWarnings(): void {
    $ok = [
      'id' => 'paragraph',
      'element' => 'paragraph',
      'is_body' => TRUE,
      'size_desktop' => '1.125rem',
      'size_mobile' => '1.125rem',
      'line_height_desktop' => '1.5',
      'line_height_mobile' => '1.5',
      'font_weight' => 400,
      'spacing_after' => '2em',
      'color' => '#333333',
      'background' => '#FFFFFF',
    ];
    $this->assertSame([], Accessibility::warnings($ok));

    $small = $ok;
    $small['size_desktop'] = '0.875rem';
    $w = Accessibility::warnings($small);
    $this->assertNotEmpty($w);
    $this->assertTrue((bool) preg_grep('/below the 16px/', $w));

    $tight = $ok;
    $tight['line_height_desktop'] = '1.333';
    $w = Accessibility::warnings($tight);
    $this->assertTrue((bool) preg_grep('/below the 1.5 minimum/', $w));

    $px = $ok;
    $px['size_mobile'] = '18px';
    $w = Accessibility::warnings($px);
    $this->assertTrue((bool) preg_grep('/must be in rem/', $w));
  }

  /**
   * Caps, justify, italic paragraphs, contrast and link underline.
   *
   * @covers ::warnings
   */
  public function testStyleWarnings(): void {
    $base = [
      'id' => 'paragraph',
      'element' => 'paragraph',
      'is_body' => TRUE,
      'size_desktop' => '1.125rem',
      'size_mobile' => '1.125rem',
      'line_height_desktop' => '1.5',
      'line_height_mobile' => '1.5',
      'font_weight' => 400,
      'spacing_after' => '2em',
    ];
    $caps = $base + ['text_transform' => 'uppercase'];
    $this->assertTrue((bool) preg_grep('/all caps/', Accessibility::warnings($caps)));

    $just = $base + ['text_align' => 'justify'];
    $this->assertTrue((bool) preg_grep('/Justified/', Accessibility::warnings($just)));

    $italic = $base + ['font_style' => 'italic'];
    $this->assertTrue((bool) preg_grep('/Italic is only for short runs/', Accessibility::warnings($italic)));

    $low = $base + ['color' => '#A1A1A4', 'background' => '#FFFFFF'];
    $this->assertTrue((bool) preg_grep('/contrast is .* below/', Accessibility::warnings($low)));

    $link = [
      'id' => 'link',
      'element' => 'link',
      'is_body' => FALSE,
      'size_desktop' => '1.125rem',
      'line_height_desktop' => '1.5',
      'text_decoration' => 'none',
      'color' => '#00768A',
    ];
    $this->assertTrue((bool) preg_grep('/underlined/', Accessibility::warnings($link)));
  }

  /**
   * Heading sizes must step down from H1 to H6.
   *
   * @covers ::headingOrderWarnings
   */
  public function testHeadingOrder(): void {
    $ok = [
      'h1' => ['heading_level' => 1, 'size_desktop' => '3rem'],
      'h2' => ['heading_level' => 2, 'size_desktop' => '2.2rem'],
      'h3' => ['heading_level' => 3, 'size_desktop' => '1.95rem'],
    ];
    $this->assertSame([], Accessibility::headingOrderWarnings($ok, 'desktop'));

    $broken = $ok + [
      'h5' => ['heading_level' => 5, 'size_desktop' => '1.46rem'],
      'h6' => ['heading_level' => 6, 'size_desktop' => '1.5rem'],
    ];
    $w = Accessibility::headingOrderWarnings($broken, 'desktop');
    $this->assertNotEmpty($w);
    $this->assertTrue((bool) preg_grep('/do not step down: H6/', $w));
  }

  /**
   * Strict order (1.0.8): equal sizes warn too.
   *
   * @covers ::headingOrderWarnings
   */
  public function testHeadingOrderStrict(): void {
    $equal = [
      'h4' => ['heading_level' => 4, 'size_mobile' => '1.5rem'],
      'h5' => ['heading_level' => 5, 'size_mobile' => '1.5rem'],
    ];
    $w = Accessibility::headingOrderWarnings($equal, 'mobile');
    $this->assertSame(['Mobile heading sizes do not step down: H5 (24px) is the same size as H4 (24px).'], $w);

    // The 1.0.8 seeds, desktop and mobile.
    $sizes = [
      1 => ['3rem', '1.71rem'],
      2 => ['2.2rem', '1.46rem'],
      3 => ['1.95rem', '1.375rem'],
      4 => ['1.71rem', '1.3rem'],
      5 => ['1.625rem', '1.2rem'],
      6 => ['1.5rem', '1.1rem'],
    ];
    $styles = [];
    foreach ($sizes as $level => [$desktop, $mobile]) {
      $styles['h' . $level] = ['heading_level' => $level, 'size_desktop' => $desktop, 'size_mobile' => $mobile];
    }
    $this->assertSame([], Accessibility::headingOrderWarnings($styles, 'desktop'));
    $this->assertSame([], Accessibility::headingOrderWarnings($styles, 'mobile'));
  }

  /**
   * 1.4.12 helper CSS.
   *
   * @covers ::textSpacingCss
   */
  public function testTextSpacingCss(): void {
    $css = Accessibility::textSpacingCss();
    $this->assertStringContainsString('line-height: 1.5', $css);
    $this->assertStringContainsString('letter-spacing: 0.12em', $css);
    $this->assertStringContainsString('word-spacing: 0.16em', $css);
    $this->assertStringContainsString('margin-bottom: 2em', $css);
  }

}
