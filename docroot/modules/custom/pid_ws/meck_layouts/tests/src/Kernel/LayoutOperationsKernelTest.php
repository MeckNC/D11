<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Kernel;

use Drupal\block_content\Entity\BlockContent;
use Drupal\block_content\Entity\BlockContentType;
use Drupal\KernelTests\KernelTestBase;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionListInterface;
use Drupal\layout_builder\SectionListTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Duplicate section, move up/down and insert (features 9, 10, 12, 13).
 */
#[Group('meck_layouts')]
#[RunTestsInSeparateProcesses]
final class LayoutOperationsKernelTest extends KernelTestBase {

  protected static $modules = [
    'system', 'user', 'field', 'filter', 'text', 'block', 'block_content',
    'contextual', 'layout_discovery', 'layout_builder', 'meck_component_base',
    'meck_colors', 'meck_layouts',
  ];

  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_colors', 'meck_layouts']);
    $this->installEntitySchema('block_content');
    BlockContentType::create(['id' => 'sample', 'label' => 'Sample'])->save();
  }

  /**
   * A plain in-memory section list.
   */
  private function layout(Section ...$sections): SectionListInterface {
    $list = new class() implements SectionListInterface {
      use SectionListTrait;

      public array $sections = [];

      public function getSections() {
        return $this->sections;
      }

      protected function setSections(array $sections) {
        $this->sections = array_values($sections);
        return $this;
      }

    };
    foreach ($sections as $section) {
      $list->appendSection($section);
    }
    return $list;
  }

  private function section(string $label, array $additional = []): Section {
    $section = new Section('meck_one_column', ['label' => $label, 'bg_color' => '', 'spacing_outer' => 'md'], [], ['lb_plus' => ['uuid' => 'uuid-' . $label]]);
    $section->appendComponent(new SectionComponent('c-' . $label, 'column_one', ['id' => 'meck_layouts_page_title', 'label' => 'Title'], $additional));
    return $section;
  }

  public function testMoveUpAndDown(): void {
    $ops = $this->container->get('meck_layouts.layout_operations');
    $list = $this->layout($this->section('a'), $this->section('b'), $this->section('c'));
    self::assertSame(0, $ops->moveSection($list, 1, -1));
    self::assertSame(['b', 'a', 'c'], array_map(static fn(Section $s) => $s->getLayoutSettings()['label'], $list->getSections()));
    self::assertSame(2, $ops->moveSection($list, 1, 1));
    self::assertSame(['b', 'c', 'a'], array_map(static fn(Section $s) => $s->getLayoutSettings()['label'], $list->getSections()));
    try {
      $ops->moveSection($list, 0, -1);
      self::fail('The first section cannot move up.');
    }
    catch (\InvalidArgumentException $e) {
      self::assertSame('The section is already first.', $e->getMessage());
    }
    $this->expectException(\InvalidArgumentException::class);
    $ops->moveSection($list, 2, 1);
  }

  public function testDuplicateKeepsStylesWithNewIds(): void {
    $ops = $this->container->get('meck_layouts.layout_operations');
    $style = ['meck_layouts' => ['bg_color' => 'county_2027/teal', 'spacing_outer' => 'sm', 'spacing_inner' => 'md']];
    $original = $this->section('a', $style);
    $inline = BlockContent::create(['type' => 'sample', 'info' => 'One-off', 'reusable' => FALSE]);
    $original->appendComponent(new SectionComponent('inline-a', 'column_one', [
      'id' => 'inline_block:sample',
      'label' => 'One-off',
      'block_serialized' => serialize($inline),
    ]));
    $list = $this->layout($original, $this->section('b'));

    self::assertSame(1, $ops->duplicateSection($list, 0));
    self::assertCount(3, $list->getSections());
    $copy = $list->getSection(1);
    self::assertSame('a', $copy->getLayoutSettings()['label']);
    self::assertNotSame('uuid-a', $copy->getThirdPartySetting('lb_plus', 'uuid'));
    self::assertSame('uuid-a', $list->getSection(0)->getThirdPartySetting('lb_plus', 'uuid'), 'The original keeps its ID.');

    $components = array_values($copy->getComponents());
    self::assertCount(2, $components);
    self::assertNotContains($components[0]->getUuid(), ['c-a', 'inline-a']);
    self::assertSame($style['meck_layouts'], $components[0]->get('meck_layouts'), 'Padding and background come along.');
    $copied = unserialize($components[1]->get('configuration')['block_serialized']);
    self::assertTrue($copied->isNew());
    self::assertNotSame($inline->uuid(), $copied->uuid(), 'The one-off block is its own new copy.');
    self::assertSame('One-off', $copied->label());
    // The original section still has its own components.
    self::assertNotNull($list->getSection(0)->getComponent('c-a'));
  }

  public function testInsertAndLabels(): void {
    $ops = $this->container->get('meck_layouts.layout_operations');
    $list = $this->layout($this->section('a'), $this->section('b'));
    $ops->insertSections($list, [$this->section('x'), $this->section('y')], 1);
    self::assertSame(['a', 'x', 'y', 'b'], array_map(static fn(Section $s) => $s->getLayoutSettings()['label'], $list->getSections()));
    self::assertNotSame('uuid-x', $list->getSection(1)->getThirdPartySetting('lb_plus', 'uuid'), 'Imported sections get a new ID.');

    $two = new Section('meck_two_column', ['columns' => '67/33']);
    self::assertSame('Section 2: Two columns 67/33', (string) $ops->sectionLabel($two, 1));
    self::assertSame('Section 1: Two columns', (string) $ops->sectionLabel(new Section('meck_two_column', ['columns' => '50/50']), 0));
    self::assertSame('Section 3: Full width', (string) $ops->sectionLabel(new Section('meck_full_width'), 2));
  }

}
