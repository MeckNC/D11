<?php

declare(strict_types=1);

namespace Drupal\Tests\league_schedule\Unit;

use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The standings scroll box keeps its hidden column names inside (1.3.2).
 *
 * The visually hidden column names are position: absolute. When the scroll
 * box was not positioned they were laid out past its right edge and widened
 * the page at 320px (node 533 sideways scroll).
 *
 * @group league_schedule
 */
#[Group('league_schedule')]
class StandingsScrollTest extends UnitTestCase {

  /**
   * The .ls-scroll box is positioned and scrolls sideways.
   */
  public function testScrollBoxIsPositioned(): void {
    $css = file_get_contents(dirname(__DIR__, 3) . '/css/league.css');
    $this->assertSame(1, preg_match('/\n\.ls-scroll \{([^}]*)\}/', $css, $m));
    $this->assertMatchesRegularExpression('/\bposition:\s*relative;/', $m[1]);
    $this->assertMatchesRegularExpression('/\boverflow-x:\s*auto;/', $m[1]);
  }

}
