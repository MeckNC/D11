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
    $this->assertSame('department', $view['noun']);
    $groups = array_values(array_filter($view['body'], fn($r) => isset($r['group'])));
    $this->assertSame([1, 2], array_column($groups, 'acc'));
    $this->assertSame([1, 2], array_column($groups, 'n'));
    $this->assertTrue($groups[1]['split']);
    // Every department folds. One program: marked single (its total shows
    // closed, its program open). Two programs: total cost in the group row.
    $this->assertSame([TRUE, TRUE], array_column($groups, 'fold'));
    $this->assertSame([TRUE, FALSE], array_column($groups, 'single'));
    $this->assertSame('$250', $groups[1]['amt']);
    $this->assertSame('Total cost', $groups[1]['amt_label']);
    $rows = array_values(array_filter($view['body'], fn($r) => isset($r['class']) && str_contains($r['class'], 'mbb-acc__row')));
    $this->assertCount(3, $rows);
    $subtotals = array_values(array_filter($view['body'], fn($r) => ($r['class'] ?? '') === 'mbb-row--subtotal'));
    $this->assertCount(2, $subtotals);
    $this->assertSame('Department total', $subtotals[0]['cells'][0]['text']);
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
   * The choice matrix folds by quadrant.
   *
   * @covers ::view
   */
  public function testChoiceMatrixCollapsesByQuadrant(): void {
    $t = Spec::table('summaries', 'tbl_ChoiceMatrix');
    $this->assertNotNull($t);
    $row = fn(string $q, string $p) => [
      'Program' => $p,
      'Agency code' => 'X',
      'Quadrant' => $q,
      'FT' => 1,
      'PT' => 0,
      'LPT' => 0,
      'Federal' => 0,
      'State' => 0,
      'Other' => 0,
      'Fund balance' => 0,
      'County' => 10,
    ];
    $view = Tables::view($t, [$row('Mandated', 'A'), $row('Mandated', 'B'), $row('Discretionary', 'C'), $row('Discretionary', 'D')], 2027, 'Adopted');
    $this->assertTrue($view['collapse']);
    $this->assertSame('quadrant', $view['noun']);
    $labels = array_map(fn($r) => $r['cells'][0]['text'] ?? '', array_filter($view['body'], fn($r) => ($r['class'] ?? '') === 'mbb-row--subtotal'));
    $this->assertSame(['Quadrant total', 'Quadrant total'], array_values($labels));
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
