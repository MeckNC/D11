<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Unit;

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\responsive_table_builder\TableData;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * 1.7.1: tables fit in one Layout Builder section and read back unchanged.
 *
 * Layout Builder stores each section in one MySQL BLOB column
 * (node__layout_builder__layout.layout_builder__layout_section), capped at
 * 65,535 bytes. AQ /forms (node 61) could not be saved once a section held
 * eight tables of links ("Data too long for column").
 */
#[Group('responsive_table_builder')]
final class CompactStorageTest extends TestCase {

  /**
   * MySQL's BLOB limit.
   */
  private const BLOB = 65535;

  /**
   * A normalized table of $rows rows of links, bold and lists.
   */
  private function table(int $n, int $rows): array {
    $cells = [['text' => 'Form', 'format' => 'full_html'], ['text' => 'Description', 'format' => 'full_html'], ['text' => 'Spanish', 'format' => 'full_html'], ['text' => 'Updated', 'format' => 'full_html']];
    $data = ['caption' => "Forms $n", 'header_row' => TRUE, 'rows' => [$cells]];
    for ($r = 1; $r < $rows; $r++) {
      $data['rows'][] = [
        ['text' => '<a href="https://mecknc.widen.net/s/' . substr(md5("$n-$r"), 0, 10) . '/air-quality-permit-application-form-' . $r . '">Air quality permit application form ' . $r . '</a>', 'format' => 'full_html'],
        ['text' => '<strong>Required</strong> for sources that emit regulated air pollutants.<br>See <a href="/forms#permits">permit guidance</a>.', 'format' => 'full_html'],
        ['text' => '<ul><li><a href="https://mecknc.widen.net/s/' . substr(md5("es-$n-$r"), 0, 10) . '/formulario-' . $r . '">Formulario ' . $r . '</a></li><li><em>PDF</em></li></ul>', 'format' => 'full_html'],
        ['text' => 'Sept. ' . (($r % 28) + 1) . ', 2026', 'format' => 'full_html', 'align' => 'right'],
      ];
    }
    return TableData::normalize($data);
  }

  /**
   * A section holding these tables as Responsive table blocks.
   */
  private function sectionBytes(array $tables): int {
    $components = [];
    foreach ($tables as $i => $table) {
      $components[] = new SectionComponent("uuid-$i", 'content', [
        'id' => 'responsive_table_builder',
        'label' => "Table $i",
        'provider' => 'responsive_table_builder',
        'label_display' => '0',
        'table' => $table,
      ]);
    }
    return strlen(serialize(new Section('meck_one_column', [], $components)));
  }

  public function testTenLargeTablesFitOneSection(): void {
    $tables = [];
    for ($n = 1; $n <= 10; $n++) {
      $tables[] = $this->table($n, 22);
    }
    $full = $this->sectionBytes($tables);
    $this->assertGreaterThan(self::BLOB, $full, 'The old (full) storage does not fit: this is the bug.');
    $compact = $this->sectionBytes(array_map([TableData::class, 'compact'], $tables));
    $this->assertLessThan(self::BLOB, $compact, "10 tables of 22 rows of HTML cells take $compact bytes compact.");
    // Every reader normalizes: the table reads back exactly as saved.
    foreach ($tables as $table) {
      $this->assertSame($table, TableData::normalize(TableData::compact($table)));
    }
  }

  public function testSmallTableStaysReadable(): void {
    $table = TableData::normalize(['rows' => [[['text' => 'A', 'format' => 'full_html'], ['text' => 'B', 'format' => '']]]]);
    $compact = TableData::compact($table);
    $this->assertArrayNotHasKey('rows_z', $compact, 'Small tables are not compressed.');
    $this->assertSame('full_html', $compact['cell_format']);
    $this->assertSame([['text' => 'A'], ['text' => 'B', 'format' => '']], $compact['rows'][0]);
    $this->assertSame($table, TableData::normalize($compact));
    // A full table saved before 1.7.1 reads the same.
    $this->assertSame($table, TableData::normalize($table));
  }

}
