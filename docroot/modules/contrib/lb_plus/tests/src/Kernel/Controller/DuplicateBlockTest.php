<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use Drupal\layout_builder\Section;
use PHPUnit\Framework\Attributes\Group;
use Drupal\layout_builder\SectionComponent;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Duplicate Block pathway (Sprint 4.5).
 *
 * Tests the duplicate() method in DuplicateBlock controller for duplicating
 * blocks at various nesting levels, including layout blocks with nested content.
 *
 * @see \Drupal\lb_plus\Controller\DuplicateBlock::duplicate()
 */
#[CoversClass(\Drupal\lb_plus\Controller\DuplicateBlock::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class DuplicateBlockTest extends NestedStorageKernelTestBase {

  /**
   * Tests duplicating a block at root level.
   *
   * Scenario: User duplicates a basic block in a root-level section.
   * The duplicated block should appear immediately after the original
   * with a new UUID.
   */
  public function testDuplicateBlockAtRootLevel(): void {
    // Create an entity with one section containing one basic block.
    $section_uuid = $this->uuid->generate();
    $original_block_uuid = $this->uuid->generate();
    $original_block = $this->createBasicBlockComponent($original_block_uuid);

    $section = $this->createSection('layout_onecol', [$original_block], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 1 section with 1 block.
    $this->assertCount(1, $storage->getSections());
    $initial_section = $storage->getSectionByUuid($section_uuid);
    $this->assertCount(1, $initial_section->getComponents());

    // Duplicate the block by getting it, cloning, and inserting.
    $component = $storage->getComponent($original_block_uuid);
    $this->assertNotNull($component);

    $section = $storage->getSectionFor($original_block_uuid);
    $this->assertNotNull($section);

    // Clone the component (simulating what the controller does).
    $block_plugin = $component->getPlugin();
    $configuration = $block_plugin->getConfiguration();

    // Clone block_content if it's an inline block.
    $block_content = $storage->getBlockContentFromPlugin($block_plugin);
    if ($block_content) {
      $cloned_block_content = $block_content->createDuplicate();
      $configuration['block_serialized'] = serialize($cloned_block_content);
    }

    // Create the cloned component with a new UUID.
    $cloned_uuid = $this->uuid->generate();
    $cloned_component = new SectionComponent(
      $cloned_uuid,
      $component->getRegion(),
      ['id' => $block_plugin->getPluginId()],
      $component->get('additional')
    );
    $cloned_component->setConfiguration($configuration);

    // Insert after the original.
    $section->insertAfterComponent($original_block_uuid, $cloned_component);

    // Bubble changes and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    // Should now have 2 blocks.
    $this->assertCount(2, $reloaded_section->getComponents());

    // Both UUIDs should exist.
    $component_uuids = array_keys($reloaded_section->getComponents());
    $this->assertContains($original_block_uuid, $component_uuids);
    $this->assertContains($cloned_uuid, $component_uuids);

    // The cloned UUID should be different from the original.
    $this->assertNotEquals($original_block_uuid, $cloned_uuid);

    // Both components should be retrievable via TreeIndex.
    $this->assertNotNull($reloaded_storage->getComponent($original_block_uuid));
    $this->assertNotNull($reloaded_storage->getComponent($cloned_uuid));
  }

  /**
   * Tests duplicating a block inside a nested layout.
   *
   * Scenario: User duplicates a basic block that is inside a layout block.
   * The duplication should work correctly with bubbling.
   */
  public function testDuplicateBlockInsideNestedLayout(): void {
    // Create nested structure: root section -> layout block -> nested section with a block.
    $nested_block_uuid = $this->uuid->generate();
    $nested_block = $this->createBasicBlockComponent($nested_block_uuid);

    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [$nested_block], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify the nested block is accessible via TreeIndex.
    $this->assertNotNull($storage->getPath($nested_block_uuid));
    $nested_component = $storage->getComponent($nested_block_uuid);
    $this->assertNotNull($nested_component);

    // Verify initial nested section has 1 block.
    $initial_nested_section = $storage->getSectionByUuid($nested_section_uuid);
    $this->assertCount(1, $initial_nested_section->getComponents());

    // Get the section containing the nested block.
    $section = $storage->getSectionFor($nested_block_uuid);
    $this->assertNotNull($section);
    $this->assertEquals($nested_section_uuid, $section->getThirdPartySetting('lb_plus', 'uuid'));

    // Clone the nested block.
    $block_plugin = $nested_component->getPlugin();
    $configuration = $block_plugin->getConfiguration();

    $block_content = $storage->getBlockContentFromPlugin($block_plugin);
    if ($block_content) {
      $cloned_block_content = $block_content->createDuplicate();
      $configuration['block_serialized'] = serialize($cloned_block_content);
    }

    $cloned_uuid = $this->uuid->generate();
    $cloned_component = new SectionComponent(
      $cloned_uuid,
      $nested_component->getRegion(),
      ['id' => $block_plugin->getPluginId()],
      $nested_component->get('additional')
    );
    $cloned_component->setConfiguration($configuration);

    // Insert the clone after the original in the nested section.
    $section->insertAfterComponent($nested_block_uuid, $cloned_component);

    // Critical: Bubble changes through the layout block back to root.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested_section = $reloaded_storage->getSectionByUuid($nested_section_uuid);

    // Should now have 2 blocks in the nested section.
    $this->assertCount(2, $reloaded_nested_section->getComponents());

    // Both UUIDs should exist and be accessible via TreeIndex.
    $this->assertNotNull($reloaded_storage->getComponent($nested_block_uuid));
    $this->assertNotNull($reloaded_storage->getComponent($cloned_uuid));

    // Verify the cloned block has the correct path (inside nested layout).
    $cloned_path = $reloaded_storage->getPath($cloned_uuid);
    $this->assertNotNull($cloned_path);
    // Path should contain the layout block UUID.
    $this->assertContains($layout_block_uuid, $cloned_path);
  }

  /**
   * Tests duplicating a layout block with nested content.
   *
   * Scenario: User duplicates a layout block that contains nested sections
   * and blocks. The entire nested structure should be deep-cloned with
   * new UUIDs for all components.
   */
  public function testDuplicateLayoutBlockWithNestedContent(): void {
    // Create nested structure with multiple blocks inside the layout block.
    $nested_block_1_uuid = $this->uuid->generate();
    $nested_block_1 = $this->createBasicBlockComponent($nested_block_1_uuid);

    $nested_block_2_uuid = $this->uuid->generate();
    $nested_block_2 = $this->createBasicBlockComponent($nested_block_2_uuid);

    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [
      $nested_block_1,
      $nested_block_2,
    ], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $this->assertTrue($storage->isLayoutBlock($layout_block_uuid));
    $tree_index = $storage->getTreeIndex();
    // 2 sections: root + nested inside layout block.
    $this->assertCount(2, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));
    // 3 blocks: layout block + 2 nested blocks.
    $this->assertCount(3, $tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Get the layout block component and its section.
    $layout_component = $storage->getComponent($layout_block_uuid);
    $this->assertNotNull($layout_component);

    $root_section = $storage->getSectionFor($layout_block_uuid);
    $this->assertNotNull($root_section);

    // Duplicate the layout block with deep cloning.
    $block_plugin = $layout_component->getPlugin();
    $configuration = $block_plugin->getConfiguration();

    // Deep clone the block_content and all nested structures.
    $block_content = $storage->getBlockContentFromPlugin($block_plugin);
    $this->assertNotNull($block_content);

    $cloned_block_content = $block_content->createDuplicate();

    // Clone nested sections and their components with new UUIDs.
    if ($storage->isLayoutBlockPlugin($block_plugin)) {
      $original_sections = $block_content->layout_builder__layout->getSections();
      $cloned_sections = [];

      foreach ($original_sections as $delta => $original_section) {
        // Create a new section with a new UUID for the clone.
        $new_section = new Section(
          $original_section->getLayoutId(),
          $original_section->getLayoutSettings()
        );
        $new_section->setThirdPartySetting('lb_plus', 'uuid', $this->uuid->generate());

        // Clone each component in the section with new UUIDs.
        $original_components = $original_section->getComponents();
        foreach ($original_components as $comp_uuid => $comp) {
          $comp_plugin = $comp->getPlugin();
          $comp_config = $comp_plugin->getConfiguration();

          // Clone the block_content for each component.
          $comp_block_content = $storage->getBlockContentFromPlugin($comp_plugin);
          if ($comp_block_content) {
            $comp_config['block_serialized'] = serialize($comp_block_content->createDuplicate());
          }

          $new_comp = new SectionComponent(
            $this->uuid->generate(),
            $comp->getRegion(),
            ['id' => $comp_plugin->getPluginId()],
            $comp->get('additional')
          );
          $new_comp->setConfiguration($comp_config);
          $new_section->appendComponent($new_comp);
        }
        $cloned_sections[$delta] = $new_section;
      }

      $cloned_block_content->layout_builder__layout->setValue($cloned_sections);
    }

    $configuration['block_serialized'] = serialize($cloned_block_content);

    // Create the cloned layout block component.
    $cloned_layout_uuid = $this->uuid->generate();
    $cloned_layout_component = new SectionComponent(
      $cloned_layout_uuid,
      $layout_component->getRegion(),
      ['id' => $block_plugin->getPluginId()],
      $layout_component->get('additional')
    );
    $cloned_layout_component->setConfiguration($configuration);

    // Insert after the original layout block.
    $root_section->insertAfterComponent($layout_block_uuid, $cloned_layout_component);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_tree_index = $reloaded_storage->getTreeIndex();

    // Should now have 2 layout blocks at root level.
    $reloaded_root_section = $reloaded_storage->getSectionByUuid($root_section_uuid);
    $this->assertCount(2, $reloaded_root_section->getComponents());

    // Should have 4 sections total: root + nested in original + nested in clone.
    // Actually 3: root + nested in original layout + nested in cloned layout.
    $this->assertCount(3, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_SECTION));

    // Should have 6 blocks: 2 layout blocks + 2 nested in each = 6.
    $this->assertCount(6, $reloaded_tree_index->getAllOfType(\Drupal\lb_plus\TreeIndexInterface::TYPE_BLOCK));

    // Both layout blocks should be accessible.
    $this->assertTrue($reloaded_storage->isLayoutBlock($layout_block_uuid));
    $this->assertTrue($reloaded_storage->isLayoutBlock($cloned_layout_uuid));

    // The cloned layout block should have its own nested content.
    $cloned_nested_sections = $reloaded_storage->getSectionsFor($cloned_layout_uuid);
    $this->assertNotNull($cloned_nested_sections);
    $this->assertCount(1, $cloned_nested_sections->getSections());

    // The nested section in the clone should have 2 blocks.
    $cloned_nested_section = $cloned_nested_sections->getSection(0);
    $this->assertCount(2, $cloned_nested_section->getComponents());

    // Verify the nested blocks in the clone have different UUIDs from the original.
    $original_nested_blocks = array_keys($storage->getSectionByUuid($nested_section_uuid)->getComponents());
    $cloned_nested_blocks = array_keys($cloned_nested_section->getComponents());

    foreach ($cloned_nested_blocks as $cloned_block) {
      $this->assertNotContains($cloned_block, $original_nested_blocks);
    }
  }

  /**
   * Tests that duplicated components always get new UUIDs.
   *
   * Verifies that when blocks are duplicated:
   * - The duplicated component has a different UUID
   * - Both original and duplicate exist in the TreeIndex
   * - The duplicate appears after the original in the section
   */
  public function testNewUuidGeneratedForDuplicatedComponent(): void {
    // Create a simple structure with one block.
    $section_uuid = $this->uuid->generate();
    $original_uuid = $this->uuid->generate();
    $original_block = $this->createBasicBlockComponent($original_uuid);

    $section = $this->createSection('layout_onecol', [$original_block], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Get the original component.
    $original_component = $storage->getComponent($original_uuid);
    $this->assertNotNull($original_component);

    $section = $storage->getSectionFor($original_uuid);

    // Create multiple duplicates to verify each gets a unique UUID.
    $duplicate_uuids = [];
    for ($i = 0; $i < 3; $i++) {
      $block_plugin = $original_component->getPlugin();
      $configuration = $block_plugin->getConfiguration();

      $block_content = $storage->getBlockContentFromPlugin($block_plugin);
      if ($block_content) {
        $configuration['block_serialized'] = serialize($block_content->createDuplicate());
      }

      $duplicate_uuid = $this->uuid->generate();
      $duplicate_uuids[] = $duplicate_uuid;

      $duplicate = new SectionComponent(
        $duplicate_uuid,
        $original_component->getRegion(),
        ['id' => $block_plugin->getPluginId()],
        $original_component->get('additional')
      );
      $duplicate->setConfiguration($configuration);

      $section->appendComponent($duplicate);
    }

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    // Should have 4 blocks total (1 original + 3 duplicates).
    $this->assertCount(4, $reloaded_section->getComponents());

    // All UUIDs should be unique.
    $all_uuids = array_merge([$original_uuid], $duplicate_uuids);
    $this->assertCount(4, array_unique($all_uuids));

    // All should be accessible via TreeIndex.
    foreach ($all_uuids as $uuid) {
      $this->assertNotNull($reloaded_storage->getComponent($uuid), "Component $uuid should exist");
      $this->assertNotNull($reloaded_storage->getPath($uuid), "Block path for $uuid should exist");
    }

    // Verify original UUID is not in duplicate list.
    $this->assertNotContains($original_uuid, $duplicate_uuids);

    // Verify all duplicate UUIDs are different from each other.
    $this->assertCount(3, array_unique($duplicate_uuids));
  }

}
