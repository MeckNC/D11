<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_layouts\Exchange\SectionImportReport;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * The import preview rows (feature 13; editor-import-desktop-1280.png).
 */
#[Group('meck_layouts')]
#[RunTestsInSeparateProcesses]
final class SectionImportReportKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'filter', 'text', 'block', 'block_content',
    'contextual', 'layout_discovery', 'layout_builder', 'meck_component_base',
    'meck_colors', 'meck_layouts',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_colors', 'meck_layouts']);
    // Inline blocks are block_content entities: their table must exist.
    $this->installEntitySchema('block_content');
  }

  public function testRowsListEverything(): void {
    $report = $this->container->get('meck_layouts.section_import_report');
    $section = new Section('meck_full_width', ['spacing_outer' => 'remove', 'spacing_inner' => 'xl']);
    $section->appendComponent(new SectionComponent('n1', 'column_one', ['id' => 'meck_layouts_page_title', 'label' => 'Title']));
    $data = [
      'site_name' => 'Mecklenburg County',
      'module_version' => '2.0.0',
      'exported' => '2026-11-22T09:58:00-05:00',
      'sections' => [
        [
          'layout_id' => 'meck_full_width',
          'layout_settings' => ['bg_color' => 'gone/color'],
          'components' => [
            ['configuration' => ['id' => 'meck_layouts_page_title', 'label' => 'Title'], 'additional' => []],
            ['configuration' => ['id' => 'road_closures', 'label' => 'Road closures', 'provider' => 'road_closures'], 'additional' => []],
          ],
        ],
      ],
    ];
    $preview = [
      'sections' => [0 => $section],
      'findings' => [
        ['code' => 'unavailable_color', 'id' => 'gone/color', 'section' => 0],
        ['code' => 'missing_block', 'id' => 'road_closures', 'section' => 0, 'block' => 1, 'plugin' => 'road_closures'],
        ['code' => 'missing_reference', 'type' => 'media', 'id' => 7, 'asset' => 'abc', 'field' => 'field_image', 'section' => 0, 'block' => 0, 'plugin' => 'x'],
      ],
    ];
    $rows = $report->rows($preview, $data);
    $statuses = array_column($rows, 'status');
    self::assertSame([
      SectionImportReport::ADD,
      SectionImportReport::ADD,
      SectionImportReport::MISSING,
      SectionImportReport::SKIPPED,
      SectionImportReport::MISSING,
    ], $statuses);
    self::assertSame('Section: Full width', $rows[0]['item']);
    self::assertSame('No background · Outer None · Inner Extra large (120px/72px)', $rows[0]['details']);
    self::assertSame('Add, one block', $report->statusLabel($rows[1]['status'], $rows[1]['blocks']));
    self::assertSame('Color: gone/color', $rows[2]['item']);
    self::assertSame('Road closures block', $rows[3]['item']);
    self::assertSame('The road_closures module isn’t installed on this site.', $rows[3]['details']);
    self::assertSame('DAM asset not found on this site. The block is added without the image.', $rows[4]['details']);
    self::assertSame('One Meck page title (H1)', $rows[1]['item']);

    self::assertSame('Meck Layouts 2.0.0 export from Mecklenburg County, Nov. 22, 2026, 9:58 a.m. One section, two blocks.', $report->fileSummary($data, 'America/New_York'));
  }

}
