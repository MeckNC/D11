<?php

declare(strict_types=1);

namespace Drupal\Tests\fee_schedule\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\fee_schedule\FeeScheduleCsv;
use Drupal\Tests\UnitTestCase;

/**
 * Fees from a CSV file (1.5.0): reading, cost format, the file check and
 * writing.
 *
 * @group fee_schedule
 * @coversDefaultClass \Drupal\fee_schedule\FeeScheduleCsv
 */
final class FeeScheduleCsvTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * Headings in any order, a byte order mark, quoted commas and the
   * "Service area" heading as the category (not the service).
   */
  public function testParse(): void {
    $csv = "\xEF\xBB\xBFService area,Code,Description,Cost,Program,Source\n"
      . "Immunizations,90675,\"Rabies vaccine, im\",413.24,Immunization,main\n"
      . "Environmental health,,Private Well - New,550.00,Groundwater & Wastewater Systems,main\n"
      . ",,,,,\n";
    $parsed = FeeScheduleCsv::parse($csv);
    $this->assertTrue($parsed['matched']);
    $this->assertCount(2, $parsed['rows']);
    $this->assertSame('Immunizations', $parsed['rows'][0]['category']);
    $this->assertSame('90675', $parsed['rows'][0]['code']);
    $this->assertSame('Rabies vaccine, im', $parsed['rows'][0]['service']);
    $this->assertSame('413.24', $parsed['rows'][0]['fee']);
    $this->assertSame('Immunization', $parsed['rows'][0]['program']);
    $this->assertSame('', $parsed['rows'][1]['code']);
    $this->assertSame([2, 3], $parsed['lines']);
  }

  /**
   * Headings the printout uses also match.
   */
  public function testParsePrintoutHeadings(): void {
    $parsed = FeeScheduleCsv::parse("Code,Treatment or service,Program,FY 27 fee\n11976,Removal of contraceptive cap,Family Planning,163.57\n");
    $this->assertTrue($parsed['matched']);
    $this->assertSame('Removal of contraceptive cap', $parsed['rows'][0]['service']);
    $this->assertSame('163.57', $parsed['rows'][0]['fee']);
  }

  /**
   * Costs as shown on the page.
   */
  public function testFormatCost(): void {
    $this->assertSame('$163.57', FeeScheduleCsv::formatCost('163.57'));
    $this->assertSame('$1,200.00', FeeScheduleCsv::formatCost('1200.00'));
    $this->assertSame('$1.50–$3.00', FeeScheduleCsv::formatCost('1.50-3.00'));
    $this->assertSame('$1,400.00+', FeeScheduleCsv::formatCost('1400.00+'));
    $this->assertSame('as cost', FeeScheduleCsv::formatCost('as cost'));
    $this->assertSame('', FeeScheduleCsv::formatCost(''));
    $this->assertTrue(FeeScheduleCsv::costLooksRight('0.01-0.10'));
    $this->assertTrue(FeeScheduleCsv::costLooksRight('as cost'));
    $this->assertFalse(FeeScheduleCsv::costLooksRight('12..00'));
  }

  /**
   * The file check finds the problems in the FY 2027 data.
   */
  public function testCheck(): void {
    $rows = [
      ['code' => '', 'service' => 'Home Addition, Mobile Home Exchange', 'fee' => '300.00'],
      ['code' => '', 'service' => 'Home Addition, Mobile Home Exchange', 'fee' => '100.00'],
      ['code' => '', 'service' => 'Improvement Permit application (commercial)', 'fee' => '450.00'],
      ['code' => '', 'service' => 'Improvement Permit Application (Commercial)', 'fee' => '450.00'],
      ['code' => '90460', 'service' => 'Immunization administration', 'fee' => '26.77'],
      ['code' => '90460', 'service' => 'Immunization administration', 'fee' => '26.77'],
      ['code' => '90461', 'service' => 'Inadm Any Route Addl Vac/Tox', 'fee' => 'twelve'],
      ['code' => 'X1', 'service' => '', 'fee' => ''],
    ];
    $issues = implode("\n", FeeScheduleCsv::check($rows));
    $this->assertStringContainsString('Same code and description, different cost (lines 2, 3)', $issues);
    $this->assertStringContainsString('$300.00 and $100.00', $issues);
    $this->assertStringContainsString('differ only in capitals or spacing (lines 4, 5)', $issues);
    $this->assertStringContainsString('Duplicate rows (lines 6, 7)', $issues);
    $this->assertStringContainsString('check the cost “twelve”', $issues);
    $this->assertStringContainsString('Line 9 has no description.', $issues);
    $this->assertStringContainsString('Line 9 (X1) has no cost.', $issues);
    $this->assertSame([], FeeScheduleCsv::check([['code' => '1', 'service' => 'A', 'fee' => '1.00']]));
  }

  /**
   * Written files read back the same; formulas and line breaks are made
   * safe.
   */
  public function testWriteReadsBack(): void {
    $rows = [
      ['code' => '90675', 'service' => "Rabies vaccine, im\n(per dose)", 'fee' => '413.24', 'program' => 'Immunization', 'category' => 'Immunizations', 'unit' => '', 'notes' => ''],
      ['code' => '', 'service' => '=HYPERLINK("x")', 'fee' => '1.00', 'program' => '', 'category' => '', 'unit' => '', 'notes' => ''],
    ];
    $csv = FeeScheduleCsv::write($rows);
    $this->assertStringStartsWith("\xEF\xBB\xBFCode,Description,Cost,Program,\"Service area\",Unit,Notes", $csv);
    $back = FeeScheduleCsv::parse($csv)['rows'];
    $this->assertSame('Rabies vaccine, im (per dose)', $back[0]['service']);
    $this->assertSame('Immunizations', $back[0]['category']);
    $this->assertSame("'=HYPERLINK(\"x\")", $back[1]['service']);
  }

}
