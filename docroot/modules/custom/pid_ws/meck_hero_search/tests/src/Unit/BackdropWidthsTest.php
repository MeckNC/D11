<?php

namespace Drupal\Tests\meck_hero_search\Unit;

use Drupal\meck_hero_search\HeroSearchRenderer;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the phone widths of the hero search background photo.
 *
 * @group meck_hero_search
 */
class BackdropWidthsTest extends UnitTestCase {

  public function testWidenWidths(): void {
    $srcset = HeroSearchRenderer::damWidths([
      'src' => 'https://mecknc.widen.net/content/abc/web/x.jpeg?v=1&w=1920',
      'width' => 1920,
      'srcset' => 'old',
    ]);
    $this->assertStringContainsString('w=480 480w', $srcset);
    $this->assertStringContainsString('w=768 768w', $srcset);
    $this->assertStringContainsString('v=1&w=1920 1920w', $srcset);
    $this->assertSame(5, substr_count($srcset, 'w,') + 1);
  }

  public function testNarrowOriginal(): void {
    $srcset = HeroSearchRenderer::damWidths([
      'src' => 'https://mecknc.widen.net/content/abc/web/x.jpeg?w=1000',
      'width' => 1000,
    ]);
    $this->assertStringNotContainsString('1280w', $srcset);
    $this->assertStringContainsString('w=1000 1000w', $srcset);
  }

  public function testLocalFileKeepsSrcset(): void {
    $this->assertSame('a.jpg 960w', HeroSearchRenderer::damWidths([
      'src' => '/sites/default/files/a.jpg',
      'srcset' => 'a.jpg 960w',
    ]));
  }

}
