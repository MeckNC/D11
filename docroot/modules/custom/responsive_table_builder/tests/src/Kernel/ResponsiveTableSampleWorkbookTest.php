<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\responsive_table_builder\Element\ResponsiveTableBuilder;
use Drupal\responsive_table_builder\TableData;
use Drupal\responsive_table_builder\TablePaste;
use PHPUnit\Framework\Attributes\Group;

/**
 * The sample workbook (1.6.2): it imports, and its link is accessible.
 *
 * Reads the shipped .xlsx the way the import does (first sheet, one line
 * per row, tab-separated cells) and parses it with TablePaste, then checks
 * that the link says it is an .xlsx file and gives its size.
 *
 * @group responsive_table_builder
 */
#[Group('responsive_table_builder')]
class ResponsiveTableSampleWorkbookTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['responsive_table_builder']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Reads the first sheet's cells and the sheet names, in order.
   *
   * @return array{names: string[], rows: list<list<string>>}
   *   Sheet names and the first sheet's rows of text.
   */
  protected function readFirstSheet(string $file): array {
    $zip = new \ZipArchive();
    $this->assertTrue($zip->open($file) === TRUE, 'The sample opens as a zip (xlsx).');
    $shared = [];
    if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== FALSE) {
      foreach (simplexml_load_string($xml)->si as $si) {
        $shared[] = implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]')));
      }
    }
    $book = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
    $names = [];
    foreach ($book->sheets->sheet as $sheet) {
      $names[] = (string) $sheet['name'];
    }
    $ws = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
    $rows = [];
    foreach ($ws->sheetData->row as $row) {
      $cells = [];
      foreach ($row->c as $c) {
        $col = ord(substr((string) $c['r'], 0, 1)) - 65;
        $type = (string) $c['t'];
        $cells[$col] = $type === 'inlineStr'
          ? implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]')))
          : ($type === 's' ? $shared[(int) $c->v] : (string) $c->v);
      }
      if ($cells) {
        $width = max(array_keys($cells)) + 1;
        $rows[] = array_replace(array_fill(0, $width, ''), $cells);
      }
    }
    $zip->close();
    return ['names' => $names, 'rows' => $rows];
  }

  /**
   * The sample parses into a table within the limits.
   */
  public function testSampleImports(): void {
    $file = \Drupal::service('extension.list.module')->getPath('responsive_table_builder') . '/' . ResponsiveTableBuilder::SAMPLE;
    $this->assertFileExists($file);
    $this->assertLessThan(64 * 1024, filesize($file));
    $sheet = $this->readFirstSheet($file);
    $this->assertSame('Table', $sheet['names'][0]);
    $this->assertCount(2, $sheet['names']);
    $text = implode("\n", array_map(static fn (array $r): string => implode("\t", $r), $sheet['rows']));
    $parsed = TablePaste::parse($text);
    $this->assertSame('tab', $parsed['delimiter']);
    $this->assertGreaterThanOrEqual(2, count($parsed['rows']));
    $this->assertLessThanOrEqual(TableData::MAX_ROWS, count($parsed['rows']));
    $this->assertLessThanOrEqual(TableData::MAX_COLS, count($parsed['rows'][0]));
    $this->assertSame('Branch', $parsed['rows'][0][0]);
    $this->assertSame('EXAMPLE Main Library', $parsed['rows'][1][0]);
    $widths = array_unique(array_map('count', $parsed['rows']));
    $this->assertCount(1, $widths, 'Every row has the same number of cells.');
  }

  /**
   * The link says it is an .xlsx file, gives its size and downloads it.
   */
  public function testSampleLink(): void {
    $build = ResponsiveTableBuilder::sampleLink();
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    $doc = new \DOMDocument();
    @$doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    $links = $doc->getElementsByTagName('a');
    $this->assertSame(1, $links->length);
    $a = $links->item(0);
    $name = preg_replace('/\s+/', ' ', trim($a->textContent));
    $this->assertStringStartsWith('Download a sample workbook (.xlsx), Excel workbook, ', $name);
    $this->assertMatchesRegularExpression('/\d+(\.\d+)? KB$/', $name);
    $this->assertSame('responsive-table-sample.xlsx', $a->getAttribute('download'));
    $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $a->getAttribute('type'));
    $this->assertStringEndsWith('/responsive_table_builder/assets/responsive-table-sample.xlsx', $a->getAttribute('href'));
  }

}
