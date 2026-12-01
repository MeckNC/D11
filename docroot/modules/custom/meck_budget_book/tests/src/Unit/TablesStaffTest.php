<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Unit;

use Drupal\meck_budget_book\Tables;
use PHPUnit\Framework\TestCase;

/**
 * Staff by agency: Staff summary and Staff changes merged (1.8.6).
 *
 * @group meck_budget_book
 * @coversDefaultClass \Drupal\meck_budget_book\Tables
 */
final class TablesStaffTest extends TestCase {

  /**
   * One agency's Staff summary row.
   */
  private function summary(string $agency, int $prior, int $budget): array {
    $r = ['Agency' => $agency];
    $years = [
      'Three years prior' => $prior - 2,
      'Two years prior' => $prior - 1,
      'Prior year' => $prior,
      'Budget year' => $budget,
    ];
    foreach ($years as $y => $ft) {
      $r["$y FT"] = $ft;
      $r["$y PT"] = 0;
      $r["$y LPT"] = 0;
    }
    return $r;
  }

  /**
   * One Staff changes row (zeros except the given values).
   */
  private function change(string $agency, ?string $title, array $vals): array {
    $r = ['Agency' => $agency, 'Position title' => $title];
    foreach (['Prior year', 'Transfers', 'Changes after prior-year budget', 'Changes in budget year'] as $st) {
      foreach (['FT', 'PT', 'LPT'] as $k) {
        $r["$st $k"] = $vals["$st $k"] ?? 0;
      }
    }
    return $r;
  }

  /**
   * Groups, change lines, totals and the closed summary.
   *
   * @covers ::staff
   */
  public function testMerged(): void {
    $view = Tables::staff(
      [$this->summary('Public Health', 100, 103), $this->summary('Public Library', 50, 50)],
      [
        $this->change('Public Health', NULL, ['Prior year FT' => 100, 'Changes in budget year FT' => 3]),
        $this->change('Public Health', 'Nurse', ['Changes in budget year FT' => 2]),
        $this->change('Public Health', 'Analyst', ['Transfers FT' => 1]),
        $this->change('Public Library', NULL, ['Prior year FT' => 50]),
      ],
      2027,
      'Adopted',
    );
    $this->assertTrue($view['collapse']);
    $this->assertSame(['FT', 'PT', 'LPT'], array_column(array_slice($view['head'], 1), 'text'));
    $groups = array_values(array_filter($view['body'], fn($r) => isset($r['group'])));
    $this->assertSame(['Public Health', 'Public Library'], array_column($groups, 'group'));
    // Closed: budget-year FT and the net change; one line per position.
    $this->assertSame('103 FT · +3', $groups[0]['amt']);
    $this->assertSame('50 FT', $groups[1]['amt']);
    $this->assertSame([2, 0], array_column($groups, 'n'));
    $changes = array_values(array_filter($view['body'], fn($r) => str_contains($r['class'] ?? '', 'mbb-row--change')));
    $this->assertSame('Nurse (change in FY2027)', $changes[0]['cells'][0]['text']);
    $this->assertSame('+2', $changes[0]['cells'][1]['text']);
    $this->assertSame('', $changes[0]['cells'][2]['text']);
    $this->assertSame('Analyst (transfer)', $changes[1]['cells'][0]['text']);
    // History years, then the budget year as each group's total row.
    $subtotals = array_values(array_filter($view['body'], fn($r) => ($r['class'] ?? '') === 'mbb-row--subtotal'));
    $this->assertSame('FY2027 Adopted', $subtotals[0]['cells'][0]['text']);
    $this->assertSame('153', $view['foot'][0]['cells'][1]['text']);
  }

  /**
   * An agency with no position lines falls back to its total row.
   *
   * @covers ::staff
   */
  public function testAgencyTotalFallback(): void {
    $view = Tables::staff(
      [$this->summary('Public Health', 10, 12), $this->summary('Public Library', 5, 5)],
      [$this->change('Public Health', NULL, ['Changes in budget year FT' => 2])],
      2027,
      'Adopted',
    );
    $changes = array_values(array_filter($view['body'], fn($r) => str_contains($r['class'] ?? '', 'mbb-row--change')));
    $this->assertCount(1, $changes);
    $this->assertSame('All positions (change in FY2027)', $changes[0]['cells'][0]['text']);
  }

}
