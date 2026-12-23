<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\BlockWidth;
use Drupal\Tests\UnitTestCase;

/**
 * Width in the column and placement (1.6.9).
 *
 * @group meck_component_base
 * @coversDefaultClass \Drupal\meck_component_base\BlockWidth
 */
class BlockWidthTest extends UnitTestCase {

  /**
   * Known widths are kept; anything else, the old "text" included, is full.
   *
   * @covers ::width
   * @covers ::place
   */
  public function testNormalize(): void {
    $this->assertSame('75', BlockWidth::width(75));
    $this->assertSame('650', BlockWidth::width('650'));
    $this->assertSame('full', BlockWidth::width('text'));
    $this->assertSame('full', BlockWidth::width(NULL));
    $this->assertSame('right', BlockWidth::place('right', '50'));
    $this->assertSame('center', BlockWidth::place(NULL, '67'), 'A narrower block saved before placement stays centered.');
    $this->assertSame('left', BlockWidth::place(NULL, 'full'));
    $this->assertSame('left', BlockWidth::place('justify'));
  }

  /**
   * Full width is not wrapped; a narrower block gets its classes.
   *
   * @covers ::wrap
   */
  public function testWrap(): void {
    $build = ['#markup' => 'map'];
    $this->assertSame($build, BlockWidth::wrap($build, 'full'));
    $this->assertSame($build, BlockWidth::wrap($build, 'text'));
    $this->assertSame([], BlockWidth::wrap([], '50'));
    $wrapped = BlockWidth::wrap($build, '67', 'right');
    $this->assertSame(['meck-block-width', 'meck-block-width--67', 'meck-block-width--place-right'], $wrapped['#attributes']['class']);
    $this->assertSame(['meck_component_base/block_width'], $wrapped['#attached']['library']);
    $this->assertSame($build, $wrapped['content']);
    $this->assertContains('meck-block-width--650', BlockWidth::wrap($build, '650', 'left')['#attributes']['class']);
    $this->assertContains('meck-block-width--place-center', BlockWidth::wrap($build, '75')['#attributes']['class']);
  }

}
