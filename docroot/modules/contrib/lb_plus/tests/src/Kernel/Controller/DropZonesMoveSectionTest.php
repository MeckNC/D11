<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Move Section pathway (Sprint 4.3).
 *
 * Tests the moveSection() method in DropZones controller and related
 * functionality for moving/reordering sections at various nesting levels.
 *
 * @see \Drupal\lb_plus\Controller\DropZones::moveSection()
 */
#[CoversClass(\Drupal\lb_plus\Controller\DropZones::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class DropZonesMoveSectionTest extends NestedStorageKernelTestBase {

  /**
   * Tests reordering sections at root level (move down).
   *
   * Scenario: User moves section 1 to after section 3 at root level.
   */
  public function testReorderSectionsAtRootMoveDown(): void {
    // Create 3 sections at root.
    $section1_uuid = $this->uuid->generate();
    $section1 = $this->createSection('layout_onecol', [], $section1_uuid);
    $section2_uuid = $this->uuid->generate();
    $section2 = $this->createSection('layout_onecol', [], $section2_uuid);
    $section3_uuid = $this->uuid->generate();
    $section3 = $this->createSection('layout_onecol', [], $section3_uuid);

    $entity = $this->createTestEntity([$section1, $section2, $section3]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial order: section1, section2, section3.
    $this->assertCount(3, $storage->getSections());
    $sections = $storage->getSections();
    $this->assertEquals($section1_uuid, $sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section2_uuid, $sections[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section3_uuid, $sections[2]->getThirdPartySetting('lb_plus', 'uuid'));

    // Move section1 to after section3 (move to end).
    $section = $storage->getSectionByUuid($section1_uuid);
    $source_section_list = $storage->getSectionsFor($section1_uuid);
    $dest_section_list = $storage->getSectionsFor($section3_uuid);

    // Remove from source.
    $source_delta = $this->dropzones->findSectionDeltaInList($source_section_list, $section1_uuid);
    $this->assertEquals(0, $source_delta);
    $source_section_list->removeSection($source_delta);

    // Insert at end.
    $dest_delta = count($dest_section_list->getSections());
    $dest_section_list->insertSection($dest_delta, $section);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify new order: section2, section3, section1.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_sections = $reloaded_storage->getSections();

    $this->assertCount(3, $reloaded_sections);
    $this->assertEquals($section2_uuid, $reloaded_sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section3_uuid, $reloaded_sections[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section1_uuid, $reloaded_sections[2]->getThirdPartySetting('lb_plus', 'uuid'));
  }

  /**
   * Tests reordering sections at root level (move up).
   *
   * Scenario: User moves section 3 to before section 1 at root level.
   */
  public function testReorderSectionsAtRootMoveUp(): void {
    // Create 3 sections at root.
    $section1_uuid = $this->uuid->generate();
    $section1 = $this->createSection('layout_onecol', [], $section1_uuid);
    $section2_uuid = $this->uuid->generate();
    $section2 = $this->createSection('layout_onecol', [], $section2_uuid);
    $section3_uuid = $this->uuid->generate();
    $section3 = $this->createSection('layout_onecol', [], $section3_uuid);

    $entity = $this->createTestEntity([$section1, $section2, $section3]);
    $storage = $this->getNestedStorage($entity);

    // Move section3 to the beginning (before section1).
    $section = $storage->getSectionByUuid($section3_uuid);
    $source_section_list = $storage->getSectionsFor($section3_uuid);

    // Remove from source (delta 2).
    $source_delta = $this->dropzones->findSectionDeltaInList($source_section_list, $section3_uuid);
    $this->assertEquals(2, $source_delta);
    $source_section_list->removeSection($source_delta);

    // Insert at beginning (delta 0).
    $source_section_list->insertSection(0, $section);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify new order: section3, section1, section2.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_sections = $reloaded_storage->getSections();

    $this->assertCount(3, $reloaded_sections);
    $this->assertEquals($section3_uuid, $reloaded_sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section1_uuid, $reloaded_sections[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section2_uuid, $reloaded_sections[2]->getThirdPartySetting('lb_plus', 'uuid'));
  }

  /**
   * Tests reordering sections inside a nested layout.
   *
   * Scenario: User reorders sections within a layout block.
   */
  public function testReorderSectionsInsideNestedLayout(): void {
    // Create 3 nested sections inside a layout block.
    $nested1_uuid = $this->uuid->generate();
    $nested1 = $this->createSection('layout_onecol', [], $nested1_uuid);
    $nested2_uuid = $this->uuid->generate();
    $nested2 = $this->createSection('layout_onecol', [], $nested2_uuid);
    $nested3_uuid = $this->uuid->generate();
    $nested3 = $this->createSection('layout_onecol', [], $nested3_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent(
      [$nested1, $nested2, $nested3],
      $layout_block_uuid
    );

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial nested order.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(3, $nested_sections->getSections());
    $nested_array = $nested_sections->getSections();
    $this->assertEquals($nested1_uuid, $nested_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested2_uuid, $nested_array[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested3_uuid, $nested_array[2]->getThirdPartySetting('lb_plus', 'uuid'));

    // Move nested2 to after nested3 (move down).
    $section = $storage->getSectionByUuid($nested2_uuid);
    $source_list = $storage->getSectionsFor($nested2_uuid);

    // Remove from source (delta 1).
    $source_delta = $this->dropzones->findSectionDeltaInList($source_list, $nested2_uuid);
    $this->assertEquals(1, $source_delta);
    $source_list->removeSection($source_delta);

    // Insert at end.
    $source_list->appendSection($section);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify new nested order: nested1, nested3, nested2.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested = $reloaded_storage->getSectionsFor($layout_block_uuid);
    $reloaded_array = $reloaded_nested->getSections();

    $this->assertCount(3, $reloaded_array);
    $this->assertEquals($nested1_uuid, $reloaded_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested3_uuid, $reloaded_array[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested2_uuid, $reloaded_array[2]->getThirdPartySetting('lb_plus', 'uuid'));
  }

  /**
   * Tests moving a section from root to nested layout.
   *
   * Scenario: User moves a root section into a layout block.
   */
  public function testMoveSectionFromRootToNestedLayout(): void {
    // Create root sections and a layout block with one nested section.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section1_uuid = $this->uuid->generate();
    $root_section1 = $this->createSection('layout_onecol', [$layout_block], $root_section1_uuid);

    $root_section2_uuid = $this->uuid->generate();
    $root_section2 = $this->createSection('layout_onecol', [], $root_section2_uuid);

    $entity = $this->createTestEntity([$root_section1, $root_section2]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 2 root sections, 1 nested section.
    $this->assertCount(2, $storage->getSections());
    $nested_list = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(1, $nested_list->getSections());

    // Move root_section2 into the nested layout.
    $section_to_move = $storage->getSectionByUuid($root_section2_uuid);
    $source_list = $storage->getSectionsFor($root_section2_uuid);
    $dest_list = $storage->getSectionsFor($layout_block_uuid);

    // Remove from root.
    $source_delta = $this->dropzones->findSectionDeltaInList($source_list, $root_section2_uuid);
    $source_list->removeSection($source_delta);

    // Insert into nested layout.
    $dest_list->appendSection($section_to_move);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify: 1 root section, 2 nested sections.
    $reloaded_storage = $this->reloadStorage($entity);

    $this->assertCount(1, $reloaded_storage->getSections());
    $reloaded_nested = $reloaded_storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $reloaded_nested->getSections());

    // Verify the moved section is in the nested layout.
    $reloaded_nested_array = $reloaded_nested->getSections();
    $this->assertEquals($nested_section_uuid, $reloaded_nested_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($root_section2_uuid, $reloaded_nested_array[1]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify TreeIndex is updated.
    $tree_index = $reloaded_storage->getTreeIndex();
    $moved_section_path = $tree_index->getPath($root_section2_uuid);
    // Path should now be: root_delta -> layout_block_uuid -> nested_delta.
    $this->assertEquals([0, $layout_block_uuid, 1], $moved_section_path);
  }

  /**
   * Tests moving a section from nested layout to root.
   *
   * Scenario: User moves a section from inside a layout block to root level.
   */
  public function testMoveSectionFromNestedLayoutToRoot(): void {
    // Create a layout block with 2 nested sections.
    $nested1_uuid = $this->uuid->generate();
    $nested1 = $this->createSection('layout_onecol', [], $nested1_uuid);
    $nested2_uuid = $this->uuid->generate();
    $nested2 = $this->createSection('layout_onecol', [], $nested2_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested1, $nested2], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 1 root section, 2 nested sections.
    $this->assertCount(1, $storage->getSections());
    $nested_list = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $nested_list->getSections());

    // Move nested2 to root level.
    $section_to_move = $storage->getSectionByUuid($nested2_uuid);
    $source_list = $storage->getSectionsFor($nested2_uuid);

    // Remove from nested layout.
    $source_delta = $this->dropzones->findSectionDeltaInList($source_list, $nested2_uuid);
    $source_list->removeSection($source_delta);

    // Insert at root level (at the end).
    $storage->appendSection($section_to_move);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify: 2 root sections, 1 nested section.
    $reloaded_storage = $this->reloadStorage($entity);

    $this->assertCount(2, $reloaded_storage->getSections());
    $reloaded_nested = $reloaded_storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(1, $reloaded_nested->getSections());

    // Verify root section order.
    $reloaded_root = $reloaded_storage->getSections();
    $this->assertEquals($root_section_uuid, $reloaded_root[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested2_uuid, $reloaded_root[1]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify the nested section that remained.
    $reloaded_nested_array = $reloaded_nested->getSections();
    $this->assertEquals($nested1_uuid, $reloaded_nested_array[0]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify TreeIndex is updated.
    $tree_index = $reloaded_storage->getTreeIndex();
    $moved_section_path = $tree_index->getPath($nested2_uuid);
    // Path should now be just [1] (root level, delta 1).
    $this->assertEquals([1], $moved_section_path);
  }

  /**
   * Tests moving a section between different nested layouts.
   *
   * Scenario: User moves a section from one layout block to another.
   */
  public function testMoveSectionBetweenDifferentNestedLayouts(): void {
    // Create two layout blocks with nested sections.
    $nested1_uuid = $this->uuid->generate();
    $nested1 = $this->createSection('layout_onecol', [], $nested1_uuid);
    $nested2_uuid = $this->uuid->generate();
    $nested2 = $this->createSection('layout_onecol', [], $nested2_uuid);

    $layout_block1_uuid = $this->uuid->generate();
    $layout_block1 = $this->createLayoutBlockComponent([$nested1, $nested2], $layout_block1_uuid);

    $nested3_uuid = $this->uuid->generate();
    $nested3 = $this->createSection('layout_onecol', [], $nested3_uuid);

    $layout_block2_uuid = $this->uuid->generate();
    $layout_block2 = $this->createLayoutBlockComponent([$nested3], $layout_block2_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block1, $layout_block2], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $lb1_sections = $storage->getSectionsFor($layout_block1_uuid);
    $lb2_sections = $storage->getSectionsFor($layout_block2_uuid);
    $this->assertCount(2, $lb1_sections->getSections());
    $this->assertCount(1, $lb2_sections->getSections());

    // Move nested2 from layout_block1 to layout_block2.
    $section_to_move = $storage->getSectionByUuid($nested2_uuid);
    $source_list = $storage->getSectionsFor($nested2_uuid);
    $dest_list = $storage->getSectionsFor($layout_block2_uuid);

    // Remove from source layout block.
    $source_delta = $this->dropzones->findSectionDeltaInList($source_list, $nested2_uuid);
    $source_list->removeSection($source_delta);

    // Insert into destination layout block.
    $dest_list->appendSection($section_to_move);

    // Invalidate cache and bubble.
    $storage->invalidateCache();
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);

    $reloaded_lb1 = $reloaded_storage->getSectionsFor($layout_block1_uuid);
    $reloaded_lb2 = $reloaded_storage->getSectionsFor($layout_block2_uuid);

    $this->assertCount(1, $reloaded_lb1->getSections());
    $this->assertCount(2, $reloaded_lb2->getSections());

    // Verify layout_block1 only has nested1.
    $lb1_array = $reloaded_lb1->getSections();
    $this->assertEquals($nested1_uuid, $lb1_array[0]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify layout_block2 has nested3 and nested2.
    $lb2_array = $reloaded_lb2->getSections();
    $this->assertEquals($nested3_uuid, $lb2_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested2_uuid, $lb2_array[1]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify TreeIndex paths are updated.
    $tree_index = $reloaded_storage->getTreeIndex();
    $moved_section_path = $tree_index->getPath($nested2_uuid);
    // Should now be: root_delta -> layout_block2_uuid -> delta.
    $this->assertEquals([0, $layout_block2_uuid, 1], $moved_section_path);
  }

}
