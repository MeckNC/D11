<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Unit;

use Drupal\responsive_table_builder\Element\ResponsiveTableBuilder;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * 1.7.0: HTML typed or pasted into a cell is kept as HTML.
 */
#[Group('responsive_table_builder')]
class LooksLikeHtmlTest extends UnitTestCase {

  public function testLooksLikeHtml(): void {
    $this->assertTrue(ResponsiveTableBuilder::looksLikeHtml('<a href="/forms/x.pdf">Form</a>'));
    $this->assertTrue(ResponsiveTableBuilder::looksLikeHtml('Line one<br>line two'));
    $this->assertTrue(ResponsiveTableBuilder::looksLikeHtml('<strong>Due</strong> Jan. 5'));
    $this->assertFalse(ResponsiveTableBuilder::looksLikeHtml('Income < $2,000 and > $1,000'));
    $this->assertFalse(ResponsiveTableBuilder::looksLikeHtml('3 < 4'));
    $this->assertFalse(ResponsiveTableBuilder::looksLikeHtml('Plain text'));
  }

}
