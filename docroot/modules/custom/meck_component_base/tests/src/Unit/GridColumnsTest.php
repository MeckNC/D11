<?php

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\GridColumns;
use Drupal\Tests\UnitTestCase;

/**
 * Card grids leave no lone card on the last row (#988).
 *
 * @coversDefaultClass \Drupal\meck_component_base\GridColumns
 * @group meck_component_base
 */
class GridColumnsTest extends UnitTestCase {

  /**
   * @covers ::balanced
   * @dataProvider cases
   */
  public function testBalanced(int $columns, int $count, int $max, int $expected): void {
    $this->assertSame($expected, GridColumns::balanced($columns, $count, $max));
  }

  /**
   * Configured columns, cards, maximum, expected columns.
   */
  public static function cases(): array {
    return [
      '4 in 3 is 2 + 2' => [3, 4, 4, 2],
      '7 in 3 is 4 + 3' => [3, 7, 4, 4],
      '10 in 3 is 4 + 4 + 2' => [3, 10, 4, 4],
      '13 in 3 keeps 3' => [3, 13, 4, 3],
      '3 in 2 is one row' => [2, 3, 4, 3],
      '5 in 4 is 3 + 2' => [4, 5, 6, 3],
      '6 in 5 is 4 + 2' => [5, 6, 6, 4],
      '8 in 3 unchanged' => [3, 8, 4, 3],
      'one row unchanged' => [3, 3, 4, 3],
      'max respected' => [3, 7, 3, 3],
      '1 column unchanged' => [1, 5, 4, 1],
    ];
  }

}
