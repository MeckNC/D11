<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Unit;

use Drupal\meck_layouts\EventSubscriber\PageTitleFallbackSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * A node page with no H1 gets one; a page with an H1 never gets a second.
 */
#[Group('meck_layouts')]
final class PageTitleFallbackTest extends TestCase {

  private const PAGE = '<main role="main" class="meck-main"><a id="main-content" tabindex="-1"></a><div class="layout-content">%s</div></main>';

  public function testAddsTitleWhenNone(): void {
    $html = sprintf(self::PAGE, '<h2>Severe Weather Safety</h2>');
    $out = PageTitleFallbackSubscriber::addTitle($html, 'Weather & Emergencies');
    $this->assertSame(1, preg_match_all('/<h1[\s>]/', $out));
    $this->assertStringContainsString('<a id="main-content" tabindex="-1"></a>' . "\n    " . '<h1 class="meck-page-title">Weather &amp; Emergencies</h1>', $out, 'Escaped, first in main.');
  }

  public function testLeavesPagesThatHaveAnH1(): void {
    foreach (['<h1 class="hero">Home</h1>', '<H1>Upper</H1>', '<h1>X</h1><h1>Y</h1>'] as $inner) {
      $html = sprintf(self::PAGE, $inner);
      $this->assertSame($html, PageTitleFallbackSubscriber::addTitle($html, 'Title'), $inner);
    }
    // h1-like tags that aren't headings don't count.
    $html = sprintf(self::PAGE, '<h10>x</h10><header>y</header>');
    $this->assertStringContainsString('<h1 class="meck-page-title">Title</h1>', PageTitleFallbackSubscriber::addTitle($html, 'Title'));
  }

  public function testLeavesOtherPages(): void {
    $this->assertSame('<p>No main</p>', PageTitleFallbackSubscriber::addTitle('<p>No main</p>', 'Title'), 'No skip-link target.');
    $html = sprintf(self::PAGE, '<span data-big-pipe-placeholder-id="x"></span>');
    $this->assertSame($html, PageTitleFallbackSubscriber::addTitle($html, 'Title'), 'BigPipe still sending parts.');
    $html = sprintf(self::PAGE, '');
    $this->assertSame($html, PageTitleFallbackSubscriber::addTitle($html, '  '), 'No title.');
  }

  public function testTitleFrames(): void {
    $out = PageTitleFallbackSubscriber::titleFrames('<iframe src="https://meck.ravnur.com/p/1"></iframe><iframe title="" src="https://mecknc.widen.net/view/x"></iframe><iframe title="Board meeting" src="x"></iframe><iframe src="https://example.org"></iframe>');
    $this->assertStringContainsString('title="Meeting video"', $out);
    $this->assertStringContainsString('title="Photo gallery"', $out, 'An empty title is replaced.');
    $this->assertStringContainsString('title="Board meeting"', $out);
    $this->assertStringContainsString('title="Embedded content"', $out);
    $this->assertSame(4, substr_count($out, 'title="'));
  }

  /**
   * Ravnur players no longer start on their own; other players are left.
   */
  public function testStopsRavnurAutostart(): void {
    $html = '<iframe src="https://mecklenburg-embed.ravnur.com/embed/media/3kwJdZ?autostart=1&amp;showann=0&amp;muted=1" title="Proclamation"></iframe>'
      . '<iframe src="https://x.ravnur.com/embed/live/ny1WRe?countdown=1&amp;autostart=1&amp;mute=1"></iframe>'
      . '<iframe src="https://www.youtube.com/embed/abc?autostart=1" title="Clip"></iframe>';
    $out = PageTitleFallbackSubscriber::titleFrames($html);
    $this->assertStringContainsString('3kwJdZ?autostart=0&amp;showann=0', $out);
    $this->assertStringContainsString('title="Proclamation"', $out);
    $this->assertStringContainsString('countdown=1&amp;autostart=0&amp;mute=1" title="Meeting video"', $out);
    $this->assertStringContainsString('youtube.com/embed/abc?autostart=1', $out);
  }

  /**
   * No link opens a new tab, and the new-tab notices go with it.
   */
  public function testSameTab(): void {
    $html = '<a href="https://x.gov" target="_blank" rel="noopener noreferrer" title="(opens in a new window)">Form<span class="usa-sr-only"> (opens in a new tab or window)</span></a>'
      . '<a href="/a" target=_blank>Plain</a><p>Share (opens in a new tab)</p><a href="/b" target="_self" title="Keep me">Same</a>';
    $out = PageTitleFallbackSubscriber::sameTab($html);
    $this->assertSame('<a href="https://x.gov">Form</a><a href="/a">Plain</a><p>Share</p><a href="/b" target="_self" title="Keep me">Same</a>', $out);
  }

  /**
   * Skipped heading levels in <main> move up; siblings stay siblings.
   */
  public function testFixOutline(): void {
    $html = '<header><h3>Menu</h3></header><main><h1>Page</h1><h3 class="x">A</h3><p>t</p><h3>B</h3><h5>B1</h5><h2>C</h2><h4 class="meckco-heading-4">C1</h4></main>';
    $out = PageTitleFallbackSubscriber::fixOutline($html);
    $this->assertSame('<header><h3>Menu</h3></header><main><h1>Page</h1><h2 class="meckco-heading-3 x">A</h2><p>t</p><h2 class="meckco-heading-3">B</h2><h3 class="meckco-heading-5">B1</h3><h2>C</h2><h3 class="meckco-heading-4">C1</h3></main>', $out);
    $ok = '<main><h1>P</h1><h2>A</h2><h3>B</h3></main>';
    $this->assertSame($ok, PageTitleFallbackSubscriber::fixOutline($ok));
  }

}
