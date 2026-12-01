<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_budget_book\Unit;

use Drupal\meck_budget_book\Spec;
use PHPUnit\Framework\TestCase;

/**
 * The agency code list the importer checks (1.8.6: CSG added).
 *
 * @group meck_budget_book
 */
final class AgencyCodesTest extends TestCase {

  /**
   * Community Service Grants' code is accepted, and the list stays sorted.
   */
  public function testCsgAndSorted(): void {
    $codes = Spec::schema()['lists']['AgencyCodes'];
    $this->assertContains('CSG', $codes);
    $sorted = $codes;
    sort($sorted);
    $this->assertSame($sorted, $codes);
    $this->assertSame(count($codes), count(array_unique($codes)));
  }

}
