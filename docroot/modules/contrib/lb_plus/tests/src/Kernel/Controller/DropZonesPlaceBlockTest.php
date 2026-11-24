<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Place Block pathway (Sprint 4.1).
 *
 * Tests the placeBlock() method in DropZones controller and related
 * functionality for placing blocks at various nesting levels.
 *
 * @see \Drupal\lb_plus\Controller\DropZones::placeBlock()
 * @see \Drupal\lb_plus\Dropzones::getOrCreateSection()
 */
#[CoversClass(\Drupal\lb_plus\Controller\DropZones::class)]
#[CoversClass(\Drupal\lb_plus\Dropzones::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class DropZonesPlaceBlockTest extends NestedStorageKernelTestBase {

  /**
   * Tests placing a block in a root section (region dropzone).
   *
   * Scenario: User drops a block into a region of an existing section
   * at the root level.
   */
  public function testPlaceBlockInRootSection(): void {
    // Create an entity with one section.
    $section_uuid = $this->uuid->generate();
    $section = $this->createSection('layout_onecol', [], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 1 section with 0 blocks.
    $this->assertCount(1, $storage->getSections());
    $initial_section = $storage->getSectionByUuid($section_uuid);
    $this->assertCount(0, $initial_section->getComponents());

    // Simulate placing a block via getOrCreateSection() (region dropzone).
    $destination = [
      'type' => 'region',
      'section' => $section_uuid,
      'region' => 'content',
    ];

    [$result_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // The section should be the same as the existing section.
    $this->assertEquals(0, $delta);
    $this->assertEquals($section_uuid, $result_section->getThirdPartySetting('lb_plus', 'uuid'));

    // Now create a block and add it to the section.
    $component = $this->createBasicBlockComponent();
    $result_section->appendComponent($component);

    // Bubble changes (no nested entities at root, but call for completeness).
    $storage->bubbleChangesToRoot();

    // Save the entity directly (simulating tempstore->set + save).
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    $this->assertNotNull($reloaded_section);
    $this->assertCount(1, $reloaded_section->getComponents());
    $this->assertEquals($component->getUuid(), array_key_first($reloaded_section->getComponents()));
  }

  /**
   * Tests placing a block in a new section at root (section dropzone).
   *
   * Scenario: User drops a block into a section dropzone at the root level,
   * which creates a new section and places the block in it.
   */
  public function testPlaceBlockInNewSectionAtRoot(): void {
    // Create an entity with one section.
    $existing_section_uuid = $this->uuid->generate();
    $section = $this->createSection('layout_onecol', [], $existing_section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 1 section.
    $this->assertCount(1, $storage->getSections());

    // Simulate placing a block via section dropzone (creates new section).
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => $existing_section_uuid,
    ];

    [$new_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should have created section at delta 1 (after existing section).
    $this->assertEquals(1, $delta);
    $this->assertNotNull($new_section->getThirdPartySetting('lb_plus', 'uuid'));
    $new_section_uuid = $new_section->getThirdPartySetting('lb_plus', 'uuid');
    $this->assertNotEquals($existing_section_uuid, $new_section_uuid);

    // Now we should have 2 sections.
    $this->assertCount(2, $storage->getSections());

    // Add a block to the new section.
    $component = $this->createBasicBlockComponent();
    $new_section->appendComponent($component);

    // Bubble changes and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);

    $this->assertCount(2, $reloaded_storage->getSections());

    $reloaded_new_section = $reloaded_storage->getSectionByUuid($new_section_uuid);
    $this->assertNotNull($reloaded_new_section);
    $this->assertCount(1, $reloaded_new_section->getComponents());
  }

  /**
   * Tests placing a block in a nested layout section (region dropzone).
   *
   * Scenario: User drops a block into a region of a section inside
   * a layout block (nested layout).
   */
  public function testPlaceBlockInNestedLayoutSection(): void {
    // Create nested structure: root section -> layout block -> nested section.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify TreeIndex built correctly.
    $this->assertNotNull($storage->getPath($layout_block_uuid));
    $this->assertNotNull($storage->getPath($nested_section_uuid));

    // Get the nested section via TreeIndex.
    $retrieved_nested_section = $storage->getSectionByUuid($nested_section_uuid);
    $this->assertNotNull($retrieved_nested_section);
    $this->assertCount(0, $retrieved_nested_section->getComponents());

    // Simulate placing a block in the nested section (region dropzone).
    $destination = [
      'type' => 'region',
      'section' => $nested_section_uuid,
      'region' => 'content',
    ];

    [$result_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be delta 0 within the nested layout.
    $this->assertEquals(0, $delta);
    $this->assertEquals($nested_section_uuid, $result_section->getThirdPartySetting('lb_plus', 'uuid'));

    // Add a block to the nested section.
    $component = $this->createBasicBlockComponent();
    $result_section->appendComponent($component);

    // This is the critical test: bubbleChangesToRoot must serialize the
    // nested block_content entity back to the parent layout block's config.
    $storage->bubbleChangesToRoot();

    // Save the entity.
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify the nested block was persisted.
    $reloaded_storage = $this->reloadStorage($entity);

    // The layout block should still exist.
    $this->assertTrue($reloaded_storage->isLayoutBlock($layout_block_uuid));

    // The nested section should contain the new block.
    $reloaded_nested_section = $reloaded_storage->getSectionByUuid($nested_section_uuid);
    $this->assertNotNull($reloaded_nested_section);
    $this->assertCount(1, $reloaded_nested_section->getComponents());

    // Verify the block UUID matches.
    $component_uuids = array_keys($reloaded_nested_section->getComponents());
    $this->assertEquals($component->getUuid(), $component_uuids[0]);
  }

  /**
   * Tests placing a block in a new section inside a nested layout.
   *
   * Scenario: User drops a block into a section dropzone inside a layout block,
   * creating a new section in the nested layout.
   */
  public function testPlaceBlockInNewSectionInsideNestedLayout(): void {
    // Create nested structure with one initial section.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial nested layout has 1 section.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(1, $nested_sections->getSections());

    // Simulate placing a block in a new section inside the nested layout.
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => $nested_section_uuid,
      'layout_block_uuid' => $layout_block_uuid,
    ];

    [$new_nested_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be delta 1 (after the existing nested section).
    $this->assertEquals(1, $delta);
    $new_nested_section_uuid = $new_nested_section->getThirdPartySetting('lb_plus', 'uuid');
    $this->assertNotEquals($nested_section_uuid, $new_nested_section_uuid);

    // Nested layout should now have 2 sections.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $nested_sections->getSections());

    // Add a block to the new nested section.
    $component = $this->createBasicBlockComponent();
    $new_nested_section->appendComponent($component);

    // Bubble changes and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);

    // The new nested section should exist and contain the block.
    $reloaded_new_section = $reloaded_storage->getSectionByUuid($new_nested_section_uuid);
    $this->assertNotNull($reloaded_new_section);
    $this->assertCount(1, $reloaded_new_section->getComponents());

    // Verify nested layout has 2 sections.
    $reloaded_nested_sections = $reloaded_storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $reloaded_nested_sections->getSections());
  }

  /**
   * Tests placing a layout block and verifying tree index updates.
   *
   * Scenario: User places a layout block (which creates nested layouts),
   * and we verify the tree index correctly updates to include the new
   * nested sections.
   */
  public function testPlaceLayoutBlockAndVerifyTreeIndexUpdates(): void {
    // Create an entity with one section.
    $section_uuid = $this->uuid->generate();
    $section = $this->createSection('layout_onecol', [], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial TreeIndex.
    $initial_tree_index = $storage->getTreeIndex();
    $this->assertCount(1, $initial_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(0, $initial_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Place a layout block with a nested section.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    // Add the layout block to the root section.
    $root_section = $storage->getSectionByUuid($section_uuid);
    $root_section->appendComponent($layout_block);

    // Invalidate cache to rebuild TreeIndex.
    $storage->invalidateCache();

    // Verify the TreeIndex now includes the layout block and nested section.
    $updated_tree_index = $storage->getTreeIndex();

    // Should have 2 sections: root + nested.
    $this->assertCount(2, $updated_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertTrue($updated_tree_index->isSection($section_uuid));
    $this->assertTrue($updated_tree_index->isSection($nested_section_uuid));

    // Should have 1 block: the layout block.
    $this->assertCount(1, $updated_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));
    $this->assertTrue($updated_tree_index->isBlock($layout_block_uuid));

    // Verify paths are correct.
    $layout_block_path = $updated_tree_index->getPath($layout_block_uuid);
    $this->assertEquals([0, $layout_block_uuid], $layout_block_path);

    $nested_section_path = $updated_tree_index->getPath($nested_section_uuid);
    // Nested section path should be: [root_delta, layout_block_uuid, nested_delta]
    $this->assertEquals([0, $layout_block_uuid, 0], $nested_section_path);

    // Verify isLayoutBlock returns true.
    $this->assertTrue($storage->isLayoutBlock($layout_block_uuid));

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify TreeIndex is still correct.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_tree_index = $reloaded_storage->getTreeIndex();

    $this->assertCount(2, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(1, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));
    $this->assertTrue($reloaded_storage->isLayoutBlock($layout_block_uuid));
  }

  /**
   * Tests placing blocks at multiple nesting levels.
   *
   * Scenario: Creates a 3-level deep layout (root -> layout block -> nested
   * layout block) and places blocks at each level, verifying bubbling works
   * correctly through all levels.
   */
  public function testPlaceBlocksAtMultipleNestingLevels(): void {
    // Create 3-level structure:
    // - Root section
    //   - Layout block 1
    //     - Nested section 1
    //       - Layout block 2
    //         - Deeply nested section.
    $deeply_nested_section_uuid = $this->uuid->generate();
    $deeply_nested_section = $this->createSection('layout_onecol', [], $deeply_nested_section_uuid);

    $layout_block_2_uuid = $this->uuid->generate();
    $layout_block_2 = $this->createLayoutBlockComponent([$deeply_nested_section], $layout_block_2_uuid);

    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [$layout_block_2], $nested_section_uuid);

    $layout_block_1_uuid = $this->uuid->generate();
    $layout_block_1 = $this->createLayoutBlockComponent([$nested_section], $layout_block_1_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block_1], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify TreeIndex correctly maps all levels.
    $tree_index = $storage->getTreeIndex();
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    $this->assertCount(2, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Verify paths.
    $lb1_path = $storage->getPath($layout_block_1_uuid);
    $this->assertEquals([0, $layout_block_1_uuid], $lb1_path);

    $lb2_path = $storage->getPath($layout_block_2_uuid);
    // layout_block_2 is at: root delta 0 -> layout_block_1 -> delta 0 in its sections
    $this->assertEquals([0, $layout_block_1_uuid, 0, $layout_block_2_uuid], $lb2_path);

    $deeply_nested_path = $storage->getPath($deeply_nested_section_uuid);
    // Should be: 0 -> lb1 -> 0 -> lb2 -> 0.
    $this->assertEquals([0, $layout_block_1_uuid, 0, $layout_block_2_uuid, 0], $deeply_nested_path);

    // Place a block at the deepest level.
    $deep_section = $storage->getSectionByUuid($deeply_nested_section_uuid);
    $deep_block = $this->createBasicBlockComponent();
    $deep_section->appendComponent($deep_block);

    // Bubble through all levels and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify the deeply nested block was persisted.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_deep_section = $reloaded_storage->getSectionByUuid($deeply_nested_section_uuid);

    $this->assertNotNull($reloaded_deep_section);
    $this->assertCount(1, $reloaded_deep_section->getComponents());
    $this->assertEquals($deep_block->getUuid(), array_key_first($reloaded_deep_section->getComponents()));
  }

}
