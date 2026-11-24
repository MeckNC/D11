<?php

declare(strict_types=1);

namespace Drupal\Tests\fee_schedule\Kernel;

use Drupal\Core\Render\RendererInterface;
use Drupal\fee_schedule\FeeScheduleSpec;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The import template (1.4.4): workbook layout, sample-row skip and link.
 *
 * Reads the shipped .xlsx the way the import does (first sheet, one line
 * per row, tab-separated cells), then checks that the untouched sample row
 * is skipped, that a changed sample row imports and that the link says it
 * is an .xlsx file and gives its size.
 *
 * @group fee_schedule
 */
#[Group('fee_schedule')]
class FeeScheduleImportTemplateTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['fee_schedule']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The template file in the module.
   */
  protected function templatePath(): string {
    return \Drupal::service('extension.list.module')->getPath('fee_schedule') . '/' . FeeScheduleSpec::TEMPLATE;
  }

  /**
   * Reads a workbook: sheet names in order and each sheet's rows of text.
   *
   * @return array<string, list<list<string>>>
   *   Rows (cell text, columns A to E) keyed by sheet name, in sheet order.
   */
  protected function readWorkbook(string $file): array {
    $zip = new \ZipArchive();
    $this->assertTrue($zip->open($file) === TRUE, 'The template opens as a zip (xlsx).');
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== FALSE) {
      foreach (simplexml_load_string($xml)->si as $si) {
        $shared[] = trim(implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]'))));
      }
    }
    $book = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
    $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
    $targets = [];
    foreach ($rels->Relationship as $rel) {
      $targets[(string) $rel['Id']] = (string) $rel['Target'];
    }
    $out = [];
    foreach ($book->sheets->sheet as $sheet) {
      $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
      $target = ltrim(str_replace('/xl/', '', $targets[$rid]), '/');
      $ws = simplexml_load_string($zip->getFromName('xl/' . $target));
      $rows = [];
      foreach ($ws->sheetData->row as $row) {
        $cells = array_fill(0, 5, '');
        foreach ($row->c as $c) {
          $col = ord(substr((string) $c['r'], 0, 1)) - 65;
          if ($col > 4) {
            continue;
          }
          $type = (string) $c['t'];
          $value = $type === 'inlineStr'
            ? implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]')))
            : ($type === 's' ? $shared[(int) $c->v] : (string) $c->v);
          $cells[$col] = $value;
        }
        if (trim(implode('', $cells)) !== '') {
          $rows[] = $cells;
        }
      }
      $out[(string) $sheet['name']] = $rows;
    }
    $zip->close();
    return $out;
  }

  /**
   * The Fees sheet as the browser puts it in the paste box (tab-separated).
   */
  protected function feesText(array $rows): string {
    return implode("\n", array_map(static fn (array $r): string => implode("\t", $r), $rows));
  }

  /**
   * Block settings with pasted text ("Add to the current list").
   */
  protected function section(string $text): array {
    return [
      'bulk' => $text,
      'bulk_headings' => TRUE,
      'bulk_mode' => 'add',
      'fees' => [],
    ];
  }

  /**
   * Fees sheet first (headings + one sample row), then Instructions.
   */
  public function testWorkbookLayout(): void {
    $file = $this->templatePath();
    $this->assertFileExists($file);
    $this->assertLessThan(64 * 1024, filesize($file));
    $book = $this->readWorkbook($file);
    $this->assertSame(['Fees', 'Instructions'], array_keys($book));
    $this->assertSame(['Category', 'Service', 'Fee', 'Unit', 'Notes'], $book['Fees'][0]);
    $this->assertCount(2, $book['Fees'], 'Headings and exactly one sample row.');
    $this->assertSame(array_values(FeeScheduleSpec::SAMPLE), $book['Fees'][1]);
    $instructions = implode("\n", array_column($book['Instructions'], 0));
    $this->assertStringContainsString('sample row (EXAMPLE Residential building permit) is ignored if you leave it as it is', $instructions);
    $this->assertStringContainsString('Service: required', $instructions);
    $this->assertStringContainsString('Fee: required', $instructions);
    $this->assertStringContainsString('Up to 200 fees', $instructions);
    // The import group points at the same file.
    $this->assertSame(FeeScheduleSpec::TEMPLATE, FeeScheduleSpec::definition()['import']['template']);
  }

  /**
   * The untouched template imports nothing and says the sample was skipped.
   */
  public function testUnchangedSampleRowIsSkipped(): void {
    $book = $this->readWorkbook($this->templatePath());
    $text = $this->feesText($book['Fees']);
    $parsed = FeeScheduleSpec::parseRows($text, TRUE);
    $this->assertTrue($parsed['header']);
    $this->assertSame([], $parsed['rows']);
    $this->assertSame(1, $parsed['sample']);
    $this->assertStringContainsString('sample row', implode(' ', $parsed['notes']));

    $section = $this->section($text);
    $result = FeeScheduleSpec::importRows($section);
    $this->assertSame(0, $result['added']);
    $this->assertSame(1, $result['sample']);
    $this->assertSame([], $result['skipped']);
    $this->assertStringContainsString('only the template\'s sample row was found', FeeScheduleSpec::importMessage($result));
    $this->assertSame(0, FeeScheduleSpec::pendingCount($section, 'fees'));
    $this->assertSame([], FeeScheduleSpec::validate($section));

    // Same row with other case and spaces is still the sample.
    $this->assertTrue(FeeScheduleSpec::isSample([
      'category' => 'example permits',
      'service' => ' EXAMPLE  Residential building permit ',
      'fee' => '$24.00',
      'unit' => 'Per permit',
      'notes' => 'EXAMPLE Plus plan review',
    ]));

    // "Replace" with only the sample row keeps the current fees.
    $current = [['category' => 'Records', 'service' => 'Copy', 'fee' => '$1.00', 'unit' => '', 'notes' => '']];
    $replace = FeeScheduleSpec::importRows(['bulk_mode' => 'replace', 'fees' => $current] + $section);
    $this->assertSame(0, $replace['added']);
    $this->assertSame('Copy', $replace['items'][0]['service']);
  }

  /**
   * A changed sample row imports; real rows below the sample import too.
   */
  public function testChangedSampleRowImports(): void {
    $book = $this->readWorkbook($this->templatePath());
    $rows = $book['Fees'];
    foreach (['category' => 0, 'service' => 1, 'fee' => 2, 'unit' => 3, 'notes' => 4] as $key => $col) {
      $changed = $rows;
      $changed[1][$col] = $col === 2 ? '$30.00' : 'Changed ' . $key;
      $result = FeeScheduleSpec::importRows($this->section($this->feesText($changed)));
      $this->assertSame(1, $result['added'], "Changed $key imports the row.");
      $this->assertSame(0, $result['sample']);
      $this->assertSame($changed[1][$col], $result['items'][0][$key]);
    }

    $more = $rows;
    $more[] = ['Records', 'Copy of a report', '$0.10', 'per page', 'First 10 pages free'];
    $more[] = ['Records', 'Certified copy', '$5.00', 'each', ''];
    $result = FeeScheduleSpec::importRows($this->section($this->feesText($more)));
    $this->assertSame(2, $result['added']);
    $this->assertSame(1, $result['sample']);
    $this->assertSame('Copy of a report', $result['items'][0]['service']);
    $this->assertSame('Certified copy', $result['items'][1]['service']);
    $message = FeeScheduleSpec::importMessage($result);
    $this->assertStringContainsString('2 fees imported.', $message);
    $this->assertStringContainsString('The template\'s sample row was skipped.', $message);
  }

  /**
   * The link says it is an .xlsx file, gives its size and downloads it.
   */
  public function testTemplateLink(): void {
    $build = FeeScheduleSpec::templateLink();
    $renderer = \Drupal::service('renderer');
    $this->assertInstanceOf(RendererInterface::class, $renderer);
    $html = (string) $renderer->renderInIsolation($build);
    $doc = new \DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    $links = $doc->getElementsByTagName('a');
    $this->assertSame(1, $links->length);
    $a = $links->item(0);
    $name = preg_replace('/\s+/', ' ', trim($a->textContent));
    $this->assertStringStartsWith('Download template (.xlsx), Excel workbook, ', $name);
    $this->assertMatchesRegularExpression('/\d+(\.\d+)? KB$/', $name);
    $this->assertSame('fee-schedule-import-template.xlsx', $a->getAttribute('download'));
    $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $a->getAttribute('type'));
    $this->assertStringEndsWith('/fee_schedule/assets/fee-schedule-import-template.xlsx', $a->getAttribute('href'));
    $this->assertStringContainsString('skipped if you leave it unchanged', $doc->textContent);
  }

}
