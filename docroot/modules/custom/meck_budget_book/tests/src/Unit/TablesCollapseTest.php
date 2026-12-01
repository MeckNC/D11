<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Unit;

use Drupal\meck_budget_book\Spec;
use Drupal\meck_budget_book\Tables;
use Drupal\Tests\UnitTestCase;

/**
 * Accordion groups in Budget by agency and program (1.8.6).
 *
 * @group meck_budget_book
 * @coversDefaultClass \Drupal\meck_budget_book\Tables
 */
final class TablesCollapseTest extends UnitTestCase {

  /**
   * Two agencies, three programs.
   */
  private function rows(): array {
    $row = fn(string $a, string $p, int $c) => [
      'Agency' => $a,
      'Program' => $p,
      'FT' => 1,
      'PT' => 0,
      'LPT' => 0,
      'Federal' => 0,
      'State' => 0,
      'Other' => 0,
      'Fund balance' => 0,
      'County' => $c,
      'Prior year total' => $c,
    ];
    return [
      $row('Board of Elections', 'Elections', 100),
      $row('Public Library', 'Branches', 200),
      $row('Public Library', 'Digital', 50),
    ];
  }

  /**
   * Each group gets an accordion key, its rows the row class and a subtotal.
   *
   * @covers ::view
   */
  public function testAgencyProgramCollapses(): void {
    $t = Spec::table('summaries', 'tbl_AgencyProgram');
    $this->assertNotNull($t);
    $view = Tables::view($t, $this->rows(), 2027, 'Adopted');
    $this->assertTrue($view['collapse']);
    $groups = array_values(array_filter($view['body'], fn($r) => isset($r['group'])));
    $this->assertSame([1, 2], array_column($groups, 'acc'));
    $this->assertSame([1, 2], array_column($groups, 'n'));
    $this->assertTrue($groups[1]['split']);
    $rows = array_values(array_filter($view['body'], fn($r) => isset($r['class']) && str_contains($r['class'], 'mbb-acc__row')));
    $this->assertCount(3, $rows);
    $subtotals = array_filter($view['body'], fn($r) => ($r['class'] ?? '') === 'mbb-row--subtotal');
    $this->assertCount(2, $subtotals);
  }

  /**
   * One group only: nothing to fold, so no accordion.
   *
   * @covers ::view
   */
  public function testSingleGroupDoesNotCollapse(): void {
    $t = Spec::table('summaries', 'tbl_AgencyProgram');
    $view = Tables::view($t, array_slice($this->rows(), 1), 2027, 'Adopted');
    $this->assertFalse($view['collapse']);
  }

  /**
   * Other grouped tables are unchanged.
   *
   * @covers ::view
   */
  public function testOtherGroupedTablesUnchanged(): void {
    $t = Spec::table('summaries', 'tbl_ScorecardFocusAreas');
    $this->assertNotNull($t);
    $this->assertEmpty($t['display']['collapse'] ?? NULL);
  }

}
