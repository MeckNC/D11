<?php

namespace Drupal\Tests\lb_plus\Unit\SectionStorage;

use Prophecy\Argument;
use Drupal\layout_builder\Section;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionListInterface;
use Drupal\block_content\BlockContentInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\Plugin\Block\InlineBlock;

/**
 * Provides common mock creation methods for section storage tests.
 *
 * Use this trait in PHPUnit test classes that need to create mock
 * section storages, sections, and components.
 */
trait SectionStorageMockTrait {

  /**
   * Creates a mock section storage.
   *
   * @param string $storageId
   *   The storage ID.
   * @param array $sections
   *   Optional array of Section objects.
   *
   * @return \Drupal\layout_builder\SectionStorageInterface|\Prophecy\Prophecy\ObjectProphecy
   *   The mock section storage (revealed).
   */
  protected function createMockSectionStorage(string $storageId, array $sections = []) {
    $sectionStorage = $this->prophesize(SectionStorageInterface::class);
    $sectionStorage->getStorageId()->willReturn($storageId);
    $sectionStorage->getSections()->willReturn($sections);

    foreach ($sections as $delta => $section) {
      $sectionStorage->getSection($delta)->willReturn($section);
    }

    return $sectionStorage;
  }

  /**
   * Creates a mock section with components.
   *
   * @param string $uuid
   *   The section UUID.
   * @param array $components
   *   Array of SectionComponent objects.
   * @param string $layoutId
   *   The layout ID.
   *
   * @return \Drupal\layout_builder\Section
   *   The mock section (revealed).
   */
  protected function createMockSection(string $uuid, array $components = [], string $layoutId = 'layout_onecol') {
    $section = $this->prophesize(Section::class);
    $section->getThirdPartySetting('lb_plus', 'uuid')->willReturn($uuid);
    $section->setThirdPartySetting('lb_plus', 'uuid', Argument::any())->willReturn($section);
    $section->getLayoutId()->willReturn($layoutId);
    $section->getComponents()->willReturn($components);

    foreach ($components as $component) {
      $section->getComponent($component->getUuid())->willReturn($component);
    }

    return $section->reveal();
  }

  /**
   * Creates a mock block component.
   *
   * @param string $uuid
   *   The component UUID.
   * @param string $region
   *   The region name.
   * @param int $weight
   *   The weight.
   * @param object|null $plugin
   *   Optional plugin to return. If NULL, creates a non-layout InlineBlock.
   *
   * @return \Drupal\layout_builder\SectionComponent
   *   The mock section component (revealed).
   */
  protected function createMockComponent(string $uuid, string $region = 'content', int $weight = 0, $plugin = NULL) {
    $component = $this->prophesize(SectionComponent::class);
    $component->getUuid()->willReturn($uuid);
    $component->getRegion()->willReturn($region);
    $component->getWeight()->willReturn($weight);
    $component->getPluginId()->willReturn('inline_block:test');

    if ($plugin) {
      $component->getPlugin()->willReturn($plugin);
    }
    else {
      // Create a non-layout block plugin.
      $mockPlugin = $this->prophesize(InlineBlock::class);
      $mockPlugin->getConfiguration()->willReturn([]);
      $component->getPlugin()->willReturn($mockPlugin->reveal());
    }

    return $component->reveal();
  }

  /**
   * Creates a mock non-InlineBlock plugin.
   *
   * @return \Drupal\Core\Block\BlockPluginInterface
   *   The mock block plugin (revealed).
   */
  protected function createMockBlockPlugin() {
    return $this->prophesize(BlockPluginInterface::class)->reveal();
  }

  /**
   * Creates a mock InlineBlock plugin with empty configuration.
   *
   * @return \Drupal\layout_builder\Plugin\Block\InlineBlock
   *   The mock InlineBlock plugin (revealed).
   */
  protected function createMockInlineBlockPlugin() {
    $plugin = $this->prophesize(InlineBlock::class);
    $plugin->getConfiguration()->willReturn([]);
    return $plugin->reveal();
  }

  /**
   * Creates a mock layout block component with nested sections.
   *
   * Use with TestableNestedAwareSectionStorage, which overrides entity
   * extraction to look up the block_content entity by component UUID from
   * a pre-registered map.
   *
   * @param string $uuid
   *   The component UUID.
   * @param string $region
   *   The region name.
   * @param int $weight
   *   The weight.
   *
   * @return \Drupal\layout_builder\SectionComponent
   *   The mock section component (revealed).
   */
  protected function createMockLayoutBlockComponent(string $uuid, string $region = 'content', int $weight = 0) {
    // Use a standard InlineBlock plugin. TestableNestedAwareSectionStorage
    // will identify this as a layout block via the entity map.
    $plugin = $this->prophesize(InlineBlock::class);
    $plugin->getConfiguration()->willReturn([]);
    return $this->createMockComponent($uuid, $region, $weight, $plugin->reveal());
  }

  /**
   * Creates a mock block_content entity with a layout field.
   *
   * @param \Drupal\layout_builder\SectionListInterface $sectionList
   *   The section list to return from the layout field.
   *
   * @return \Drupal\block_content\BlockContentInterface
   *   The mock block_content entity (revealed).
   */
  protected function createMockBlockContentEntity(SectionListInterface $sectionList) {
    $entity = $this->prophesize(BlockContentInterface::class);
    $entity->hasField('layout_builder__layout')->willReturn(TRUE);
    $entity->get('layout_builder__layout')->willReturn($sectionList);
    return $entity->reveal();
  }

  /**
   * Creates a mock section list.
   *
   * @param array $sections
   *   Array of Section objects.
   *
   * @return \Drupal\layout_builder\SectionListInterface
   *   The mock section list (revealed).
   */
  protected function createMockSectionList(array $sections) {
    $sectionList = $this->prophesize(SectionListInterface::class);
    $sectionList->getSections()->willReturn($sections);

    foreach ($sections as $delta => $section) {
      $sectionList->getSection($delta)->willReturn($section);
    }

    return $sectionList->reveal();
  }

}
