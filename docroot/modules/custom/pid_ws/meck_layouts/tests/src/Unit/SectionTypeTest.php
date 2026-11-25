<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_layouts\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Layout\LayoutInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\meck_layouts\SectionType;
use Drupal\Tests\UnitTestCase;

/**
 * Changing a Meck section's type.
 *
 * @group meck_layouts
 * @coversDefaultClass \Drupal\meck_layouts\SectionType
 */
final class SectionTypeTest extends UnitTestCase {

  protected function setUp(): void {
    parent::setUp();
    // Section reads its settings back through the layout plugin.
    $manager = $this->createMock(LayoutPluginManagerInterface::class);
    $manager->method('createInstance')->willReturnCallback(function (string $id, array $config) {
      $layout = $this->createMock(LayoutInterface::class);
      $layout->method('getConfiguration')->willReturn($config);
      return $layout;
    });
    $container = new ContainerBuilder();
    $container->set('plugin.manager.core.layout', $manager);
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  private function section(string $layout, array $regions, array $settings = []): Section {
    $components = [];
    foreach ($regions as $region => $ids) {
      foreach ($ids as $weight => $id) {
        $components[$id] = new SectionComponent($id, $region, ['id' => 'inline_block:basic'], []);
        $components[$id]->setWeight($weight);
      }
    }
    return new Section($layout, $settings, $components);
  }

  private function regions(Section $section): array {
    $out = [];
    foreach ($section->getComponents() as $uuid => $component) {
      $out[$component->getRegion()][$component->getWeight()] = $uuid;
    }
    foreach ($out as &$list) {
      ksort($list);
      $list = array_values($list);
    }
    return $out;
  }

  public function testOneToFullWidthKeepsBlocksAndSettings(): void {
    $section = $this->section('meck_one_column', ['column_one' => ['a', 'b']], ['label' => 'Hero', 'bg_color' => '', 'spacing_outer' => 'lg', 'spacing_inner' => 'remove']);
    $new = SectionType::convert($section, 'full_width');
    $this->assertSame('meck_full_width', $new->getLayoutId());
    $this->assertSame(['column_one' => ['a', 'b']], $this->regions($new));
    $this->assertSame('Hero', $new->getLayoutSettings()['label']);
    $this->assertSame('lg', $new->getLayoutSettings()['spacing_outer']);
  }

  public function testFewerColumnsMergeIntoTheLast(): void {
    $section = $this->section('meck_three_column', ['column_one' => ['a'], 'column_two' => ['b'], 'column_three' => ['c', 'd']]);
    $new = SectionType::convert($section, 'two_column');
    $this->assertSame(['column_one' => ['a'], 'column_two' => ['b', 'c', 'd']], $this->regions($new));
    $this->assertArrayHasKey('columns', $new->getLayoutSettings());
  }

  public function testMoreColumnsKeepPositions(): void {
    $section = $this->section('meck_two_column', ['column_one' => ['a'], 'column_two' => ['b']]);
    $this->assertSame(['column_one' => ['a'], 'column_two' => ['b']], $this->regions(SectionType::convert($section, 'four_column')));
  }

  public function testCardContainerRules(): void {
    $cards = $this->section('meck_card_container', ['row_one' => ['h'], 'row_two' => ['card'], 'row_three' => ['f']]);
    $this->assertNotNull(SectionType::blocker($cards, 'one_column'));
    $this->assertNull(SectionType::convert($cards, 'one_column'));

    $empty_cards = $this->section('meck_card_container', ['row_one' => ['h'], 'row_three' => ['f']]);
    $this->assertSame(['column_one' => ['h', 'f']], $this->regions(SectionType::convert($empty_cards, 'two_column')));

    $columns = $this->section('meck_two_column', ['column_one' => ['a'], 'column_two' => ['b']]);
    $this->assertSame(['row_one' => ['a', 'b']], $this->regions(SectionType::convert($columns, 'card_container')));
  }

  public function testOtherLayoutsAreLeftAlone(): void {
    $this->assertNull(SectionType::kind('layout_onecol'));
    $this->assertNull(SectionType::convert($this->section('layout_onecol', []), 'one_column'));
  }

}
