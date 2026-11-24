<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Form;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for section removal at various nesting levels.
 *
 * Tests section removal via the storage API, including sections
 * containing blocks, and verifies proper TreeIndex updates.
 */
#[CoversClass(\Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class RemoveSectionFormTest extends NestedStorageKernelTestBase {

  /**
   * Tests removing a section at root level.
   *
   * Scenario: User removes a section from the root layout.
   * After removal, the section and its blocks should no longer exist.
   */
  public function testRemoveSectionAtRootLevel(): void {
    // Create an entity with two sections.
    $section1_uuid = $this->uuid->generate();
    $section2_uuid = $this->uuid->generate();
    $block_1_uuid = $this->uuid->generate();
    $block_2_uuid = $this->uuid->generate();

    $block_1 = $this->createBasicBlockComponent($block_1_uuid);
    $block_2 = $this->createBasicBlockComponent($block_2_uuid);

    $section1 = $this->createSection('layout_onecol', [$block_1], $section1_uuid);
    $section2 = $this->createSection('layout_onecol', [$block_2], $section2_uuid);

    $entity = $this->createTestEntity([$section1, $section2]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $this->assertCount(2, $storage->getSections());
    $this->assertNotNull($storage->getSectionByUuid($section1_uuid));
    $this->assertNotNull($storage->getSectionByUuid($section2_uuid));
    $this->assertNotNull($storage->getComponent($block_1_uuid));
    $this->assertNotNull($storage->getComponent($block_2_uuid));

    // Remove section1 using the pattern from RemoveSectionForm.
    $section_list = $storage->getSectionsFor($section1_uuid);
    $this->assertNotNull($section_list);

    $delta = $this->dropzones->findSectionDeltaInList($section_list, $section1_uuid);
    $this->assertEquals(0, $delta);
    $section_list->removeSection($delta);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);

    // Should now have 1 section.
    $this->assertCount(1, $reloaded_storage->getSections());

    // section1 should be gone.
    $this->assertNull($reloaded_storage->getSectionByUuid($section1_uuid));
    $this->assertNull($reloaded_storage->getPath($section1_uuid));

    // section1's block should also be gone.
    $this->assertNull($reloaded_storage->getComponent($block_1_uuid));
    $this->assertNull($reloaded_storage->getPath($block_1_uuid));

    // section2 and its block should still exist.
    $this->assertNotNull($reloaded_storage->getSectionByUuid($section2_uuid));
    $this->assertNotNull($reloaded_storage->getComponent($block_2_uuid));
  }

  /**
   * Tests removing a section inside a nested layout.
   *
   * Scenario: User removes a section that is inside a layout block.
   * The removal should work correctly with bubbling.
   */
  public function testRemoveSectionInsideNestedLayout(): void {
    // Create nested structure: root section -> layout block -> 2 nested sections.
    $nested_block_1_uuid = $this->uuid->generate();
    $nested_block_2_uuid = $this->uuid->generate();
    $nested_block_1 = $this->createBasicBlockComponent($nested_block_1_uuid);
    $nested_block_2 = $this->createBasicBlockComponent($nested_block_2_uuid);

    $nested_section_1_uuid = $this->uuid->generate();
    $nested_section_2_uuid = $this->uuid->generate();
    $nested_section_1 = $this->createSection('layout_onecol', [$nested_block_1], $nested_section_1_uuid);
    $nested_section_2 = $this->createSection('layout_onecol', [$nested_block_2], $nested_section_2_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([
      $nested_section_1,
      $nested_section_2,
    ], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $tree_index = $storage->getTreeIndex();
    // 3 sections: root + 2 nested.
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    // 3 blocks: layout block + 2 nested blocks.
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    $this->assertNotNull($storage->getSectionByUuid($nested_section_1_uuid));
    $this->assertNotNull($storage->getSectionByUuid($nested_section_2_uuid));

    // Remove nested_section_1 using the pattern from RemoveSectionForm.
    $section_list = $storage->getSectionsFor($nested_section_1_uuid);
    $this->assertNotNull($section_list);

    $delta = $this->dropzones->findSectionDeltaInList($section_list, $nested_section_1_uuid);
    $this->assertEquals(0, $delta);
    $section_list->removeSection($delta);

    // Critical: Bubble changes through the layout block back to root.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_tree_index = $reloaded_storage->getTreeIndex();

    // Should now have 2 sections: root + 1 nested.
    $this->assertCount(2, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    // Should now have 2 blocks: layout block + 1 nested block.
    $this->assertCount(2, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // nested_section_1 and its block should be gone.
    $this->assertNull($reloaded_storage->getSectionByUuid($nested_section_1_uuid));
    $this->assertNull($reloaded_storage->getComponent($nested_block_1_uuid));

    // nested_section_2 and its block should still exist.
    $this->assertNotNull($reloaded_storage->getSectionByUuid($nested_section_2_uuid));
    $this->assertNotNull($reloaded_storage->getComponent($nested_block_2_uuid));

    // The layout block should still exist.
    $this->assertNotNull($reloaded_storage->getComponent($layout_block_uuid));
    $this->assertTrue($reloaded_storage->isLayoutBlock($layout_block_uuid));
  }

  /**
   * Tests removing a section with multiple blocks.
   *
   * Scenario: User removes a section that contains multiple blocks.
   * All blocks in the section should be removed along with the section.
   */
  public function testRemoveSectionWithBlocks(): void {
    // Create a section with multiple blocks.
    $section_uuid = $this->uuid->generate();
    $block_uuids = [];
    $blocks = [];

    for ($i = 0; $i < 3; $i++) {
      $uuid = $this->uuid->generate();
      $block_uuids[] = $uuid;
      $blocks[] = $this->createBasicBlockComponent($uuid);
    }

    $section = $this->createSection('layout_onecol', $blocks, $section_uuid);

    // Also create a second section to verify it's not affected.
    $other_section_uuid = $this->uuid->generate();
    $other_block_uuid = $this->uuid->generate();
    $other_block = $this->createBasicBlockComponent($other_block_uuid);
    $other_section = $this->createSection('layout_onecol', [$other_block], $other_section_uuid);

    $entity = $this->createTestEntity([$section, $other_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $tree_index = $storage->getTreeIndex();
    $this->assertCount(2, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(4, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    foreach ($block_uuids as $uuid) {
      $this->assertNotNull($storage->getComponent($uuid));
    }

    // Remove the section with 3 blocks.
    $section_list = $storage->getSectionsFor($section_uuid);
    $delta = $this->dropzones->findSectionDeltaInList($section_list, $section_uuid);
    $section_list->removeSection($delta);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_tree_index = $reloaded_storage->getTreeIndex();

    // Should now have 1 section.
    $this->assertCount(1, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    // Should now have 1 block.
    $this->assertCount(1, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Removed section and all its blocks should be gone.
    $this->assertNull($reloaded_storage->getSectionByUuid($section_uuid));
    foreach ($block_uuids as $uuid) {
      $this->assertNull($reloaded_storage->getComponent($uuid));
      $this->assertNull($reloaded_storage->getPath($uuid));
    }

    // Other section and its block should still exist.
    $this->assertNotNull($reloaded_storage->getSectionByUuid($other_section_uuid));
    $this->assertNotNull($reloaded_storage->getComponent($other_block_uuid));
  }

  /**
   * Tests that TreeIndex is properly updated after section removal.
   *
   * Verifies that after removing a section:
   * - The removed section's UUID is no longer in the index
   * - All blocks from the removed section are no longer in the index
   * - Other sections and blocks remain correctly indexed
   */
  public function testTreeIndexUpdatesAfterSectionRemoval(): void {
    // Create multiple sections with blocks.
    $sections = [];
    $section_data = [];

    for ($i = 0; $i < 3; $i++) {
      $section_uuid = $this->uuid->generate();
      $block_uuid = $this->uuid->generate();
      $block = $this->createBasicBlockComponent($block_uuid);

      $sections[] = $this->createSection('layout_onecol', [$block], $section_uuid);
      $section_data[] = [
        'section_uuid' => $section_uuid,
        'block_uuid' => $block_uuid,
      ];
    }

    $entity = $this->createTestEntity($sections);
    $storage = $this->getNestedStorage($entity);

    // Verify initial TreeIndex state.
    $tree_index = $storage->getTreeIndex();
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    foreach ($section_data as $data) {
      $this->assertTrue($tree_index->isSection($data['section_uuid']));
      $this->assertTrue($tree_index->isBlock($data['block_uuid']));
    }

    // Remove the middle section.
    $uuid_to_remove = $section_data[1]['section_uuid'];
    $block_uuid_to_remove = $section_data[1]['block_uuid'];

    $section_list = $storage->getSectionsFor($uuid_to_remove);
    $delta = $this->dropzones->findSectionDeltaInList($section_list, $uuid_to_remove);
    $section_list->removeSection($delta);

    // Invalidate cache to force TreeIndex rebuild.
    $storage->invalidateCache();

    // After structural change, TreeIndex should update.
    $updated_tree_index = $storage->getTreeIndex();

    // Should now have 2 sections.
    $this->assertCount(2, $updated_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    // Should now have 2 blocks.
    $this->assertCount(2, $updated_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Removed section and its block should not be in index.
    $this->assertFalse($updated_tree_index->isSection($uuid_to_remove));
    $this->assertNull($updated_tree_index->getPath($uuid_to_remove));
    $this->assertFalse($updated_tree_index->isBlock($block_uuid_to_remove));
    $this->assertNull($updated_tree_index->getPath($block_uuid_to_remove));

    // Other sections and blocks should still be indexed.
    foreach ($section_data as $index => $data) {
      if ($index === 1) {
        continue;
      }
      $this->assertTrue($updated_tree_index->isSection($data['section_uuid']));
      $this->assertTrue($updated_tree_index->isBlock($data['block_uuid']));
    }

    // Bubble, save, and reload to verify persistence.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_tree_index = $reloaded_storage->getTreeIndex();

    $this->assertCount(2, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(2, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));
    $this->assertFalse($reloaded_tree_index->isSection($uuid_to_remove));
    $this->assertFalse($reloaded_tree_index->isBlock($block_uuid_to_remove));
  }

}
