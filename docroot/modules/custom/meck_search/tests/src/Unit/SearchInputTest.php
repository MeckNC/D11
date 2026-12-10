<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search\Unit;

use Drupal\meck_search\SearchInput;
use Drupal\Tests\UnitTestCase;

/**
 * The search page queries only when there are search words (1.9.0).
 *
 * @group meck_search
 * @coversDefaultClass \Drupal\meck_search\SearchInput
 */
final class SearchInputTest extends UnitTestCase {

  /**
   * @covers ::isBlank
   */
  public function testIsBlank(): void {
    foreach ([NULL, '', ' ', "\t\n", "\u{00A0}", ['pay taxes'], 0] as $value) {
      $this->assertTrue(SearchInput::isBlank($value), var_export($value, TRUE));
    }
    foreach (['pay taxes', ' x ', '0'] as $value) {
      $this->assertFalse(SearchInput::isBlank($value), $value);
    }
  }

}
