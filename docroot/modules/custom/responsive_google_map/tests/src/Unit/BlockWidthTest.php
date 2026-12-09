<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_google_map\Unit;

use Drupal\responsive_google_map\BlockWidth;
use Drupal\Tests\UnitTestCase;

/**
 * The block's Width menu.
 *
 * @group responsive_google_map
 * @coversDefaultClass \Drupal\responsive_google_map\BlockWidth
 */
class BlockWidthTest extends UnitTestCase {

  /**
   * Known values are kept; anything else is full width.
   *
   * @covers ::normalize
   */
  public function testNormalize(): void {
    $this->assertSame('text', BlockWidth::normalize('text'));
    $this->assertSame('75', BlockWidth::normalize(75));
    $this->assertSame('full', BlockWidth::normalize(NULL));
    $this->assertSame('full', BlockWidth::normalize('wide'));
  }

  /**
   * Full width is not wrapped; "Same width as the text" gets its class.
   *
   * @covers ::wrap
   */
  public function testWrap(): void {
    $build = ['#markup' => 'map'];
    $this->assertSame($build, BlockWidth::wrap($build, 'full'));
    $this->assertSame([], BlockWidth::wrap([], 'text'));
    $wrapped = BlockWidth::wrap($build, 'text');
    $this->assertSame(['rgm-width', 'rgm-width--text'], $wrapped['#attributes']['class']);
    $this->assertSame($build, $wrapped['content']);
  }

}
