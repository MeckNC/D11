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
    $rows = [
      $row('Mandated', 'A'),
      $row('Mandated', 'B'),
      $row('Discretionary', 'C'),
      $row('Discretionary', 'D'),
    ];
    $view = Tables::view($t, $rows, 2027, 'Adopted');
    $this->assertTrue($view['collapse']);
    $this->assertSame('quadrant', $view['noun']);
    $labels = array_map(fn($r) => $r['cells'][0]['text'] ?? '', array_filter($view['body'], fn($r) => ($r['class'] ?? '') === 'mbb-row--subtotal'));
    $this->assertSame(['Quadrant total', 'Quadrant total'], array_values($labels));
  }

  /**
   * Focus areas fold, and closed groups show Total budget, not the share.
   *
   * @covers ::view
   */
  public function testFocusAreasShowKeyColumn(): void {
    $t = Spec::table('summaries', 'tbl_ScorecardFocusAreas');
    $this->assertNotNull($t);
    $row = fn(string $f, string $o, int $b) => [
      'Perspective' => 'Community',
      'Focus area' => $f,
      'Strategic objective' => $o,
      'Total budget' => $b,
      'County cost' => 1,
      'FT' => 1,
    ];
    $rows = [$row('Safe', 'A', 100), $row('Safe', 'B', 50), $row('Healthy', 'C', 30)];
    $view = Tables::view($t, $rows, 2027, 'Adopted');
    $this->assertTrue($view['collapse']);
    $this->assertSame('focus area', $view['noun']);
    $this->assertSame('objective', $view['rows_noun']);
    $this->assertSame('Total budget', $view['head'][$view['key']]['text']);
    $groups = array_values(array_filter($view['body'], fn($r) => isset($r['group'])));
    $this->assertSame('$150', $groups[0]['amt']);
    $this->assertSame('Total budget', $groups[0]['amt_label']);
  }

  /**
   * Flat fold tables: the key column is the compare column.
   *
   * @covers ::view
   */
  public function testFoldTablesKeyColumn(): void {
    $tables = ['tbl_StaffSummary', 'tbl_StaffChanges', 'tbl_CmsFunding', 'tbl_CpccFunding', 'tbl_KeyFigures'];
    foreach ($tables as $table) {
      $t = Spec::table($table === 'tbl_KeyFigures' ? 'glance' : 'summaries', $table);
      $this->assertNotNull($t, $table);
      $this->assertTrue($t['display']['fold'] ?? FALSE, $table);
      $this->assertArrayNotHasKey('collapse', $t['display'], $table);
    }
    $t = Spec::table('summaries', 'tbl_StaffSummary');
    $row = ['Agency' => 'Board of Elections'];
    foreach (['Three years prior', 'Two years prior', 'Prior year', 'Budget year'] as $y) {
      foreach (['FT', 'PT', 'LPT'] as $k) {
        $row["$y $k"] = 1;
      }
    }
    $view = Tables::view($t, [$row, ['Agency' => 'Public Library'] + $row], 2027, 'Adopted');
    $this->assertFalse($view['collapse']);
    $this->assertStringContainsString('FT', $view['head'][$view['key']]['text']);
    $this->assertSame(10, $view['key']);
  }

  /**
   * One table per department, plus an "All departments" table (1.11.0).
   *
   * @covers ::parts
   * @covers ::colWidths
   */
  public function testParts(): void {
    $t = Spec::table('summaries', 'tbl_AgencyProgram');
    $view = Tables::view($t, $this->rows(), 2027, 'Adopted');
    $parts = Tables::parts($view);
    $this->assertSame(['Board of Elections', 'Public Library', 'All departments'], array_column($parts, 'name'));
    // Each department: its programs and its Department total; no group row.
    $this->assertCount(2, $parts[0]['rows']);
    $this->assertCount(3, $parts[1]['rows']);
    // A one-program department names its program (1.11.2); others do not.
    $this->assertTrue($parts[0]['single']);
    $this->assertSame($parts[0]['rows'][0]['cells'][0]['text'], $parts[0]['only']);
    $this->assertNotSame('', $parts[0]['only']);
    $this->assertSame('', $parts[1]['only']);
    $this->assertSame('', $parts[2]['only']);
    $this->assertSame('Department total', end($parts[1]['rows'])['cells'][0]['text']);
    $this->assertSame('$250', $parts[1]['amt']);
    // The grand total is the last part's only row.
    $this->assertTrue($parts[2]['all']);
    $this->assertCount(1, $parts[2]['rows']);
    $this->assertSame('$350', $parts[2]['amt']);
    // Not an accordion: no parts.
    $this->assertSame([], Tables::parts(['collapse' => FALSE, 'body' => [], 'foot' => []]));
    // Shared widths add up to 100%.
    foreach ([3, 4, 6, 11] as $n) {
      $this->assertEqualsWithDelta(100, array_sum(Tables::colWidths($n)), 0.01);
      $this->assertCount($n, Tables::colWidths($n));
    }
  }

}
