<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_text\Unit;

use Drupal\meck_text\TableRegions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tables get a labelled, focusable scroll region.
 *
 * @group meck_text
 */
#[Group('meck_text')]
class TableRegionsTest extends TestCase {

  /**
   * Wrapping, naming and idempotence.
   */
  public function testWrap(): void {
    $html = TableRegions::wrap('<p>x</p><table><caption>Sites</caption><tr><th scope="col">A</th></tr></table><table><tr><td>1</td></tr></table>');
    $this->assertSame(2, substr_count($html, '<div class="meck-text__table" role="region" tabindex="0"'));
    $this->assertMatchesRegularExpression('/aria-labelledby="(meck-text-caption-[0-9a-f]{8}-1)"><table>\s*<caption id="\1">Sites<\/caption>/', $html);
    $this->assertStringContainsString('aria-label="Table 2"', $html);
    // Wrapping twice changes nothing; no table, nothing to do.
    $this->assertSame($html, TableRegions::wrap($html));
    $this->assertSame('<p>No tables</p>', TableRegions::wrap('<p>No tables</p>'));
    // An existing caption id is kept.
    $this->assertStringContainsString('aria-labelledby="mine"', TableRegions::wrap('<table><caption id="mine">C</caption><tr><td>1</td></tr></table>'));
  }

}
