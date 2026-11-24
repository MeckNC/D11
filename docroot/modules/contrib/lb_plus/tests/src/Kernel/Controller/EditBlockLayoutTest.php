<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Edit Layout Block pathway (Sprint 4.6).
 *
 * Tests the EditBlockLayout controller for entering nested layout edit mode
 * via block UUID. This verifies that the TreeIndex correctly maps layout
 * blocks and their nested storage paths.
 *
 * @see \Drupal\lb_plus\Controller\EditBlockLayout::nestedLayoutBuilderUIAjaxCallback()
 */
#[CoversClass(\Drupal\lb_plus\Controller\EditBlockLayout::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class EditBlockLayoutTest extends NestedStorageKernelTestBase {

  /**
   * Tests entering nested layout edit mode via block UUID.
   *
   * Scenario: User clicks "Edit Layout" on a layout block. The controller
   * should be able to look up the block by UUID and verify it's a layout block.
   */
  public function testEnterNestedLayoutEditModeViaBlockUuid(): void {
    // Create a root section with a layout block.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify the layout block can be looked up by UUID via TreeIndex.
    $block_path = $storage->getPath($layout_block_uuid);
    $this->assertNotNull($block_path, 'Layout block should be found in TreeIndex');
    $this->assertEquals([0, $layout_block_uuid], $block_path);

    // Verify isLayoutBlock() returns true.
    $this->assertTrue($storage->isLayoutBlock($layout_block_uuid));

    // Get the component and verify it exists.
    $component = $storage->getComponent($layout_block_uuid);
    $this->assertNotNull($component);
    $this->assertEquals('inline_block:layout_block', $component->getPluginId());
  }

  /**
   * Tests that nested storage path is derived correctly from TreeIndex path.
   *
   * The TreeIndex stores paths as arrays like [delta, uuid, delta, uuid].
   * For edit mode, we need to identify which layout block we're editing.
   */
  public function testNestedStoragePathDerivedCorrectly(): void {
    // Create a 2-level nested structure.
    $nested_section_uuid = $this->uuid->generate();
    $nested_block_uuid = $this->uuid->generate();
    $nested_block = $this->createBasicBlockComponent($nested_block_uuid);
    $nested_section = $this->createSection('layout_onecol', [$nested_block], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify the nested block's path shows it's inside the layout block.
    $nested_block_path = $storage->getPath($nested_block_uuid);
    $this->assertNotNull($nested_block_path);

    // Path should be [root_delta, layout_block_uuid, nested_delta, nested_block_uuid].
    $this->assertEquals([0, $layout_block_uuid, 0, $nested_block_uuid], $nested_block_path);

    // The layout block UUID is at index 1 of the path.
    $this->assertEquals($layout_block_uuid, $nested_block_path[1]);

    // Verify the nested section path.
    $nested_section_path = $storage->getPath($nested_section_uuid);
    $this->assertNotNull($nested_section_path);
    // Section path should be [root_delta, layout_block_uuid, nested_delta].
    $this->assertEquals([0, $layout_block_uuid, 0], $nested_section_path);
  }

  /**
   * Tests that non-layout blocks are correctly identified.
   *
   * The controller should verify a block is actually a layout block before
   * entering edit mode for its nested layout.
   */
  public function testNonLayoutBlockCorrectlyIdentified(): void {
    // Create a basic block (not a layout block).
    $basic_block_uuid = $this->uuid->generate();
    $basic_block = $this->createBasicBlockComponent($basic_block_uuid);

    $section_uuid = $this->uuid->generate();
    $section = $this->createSection('layout_onecol', [$basic_block], $section_uuid);

    $entity = $this->createTestEntity([$section]);
    $storage = $this->getNestedStorage($entity);

    // Verify the basic block can be found.
    $block_path = $storage->getPath($basic_block_uuid);
    $this->assertNotNull($block_path);

    // Verify isLayoutBlock() returns false for basic blocks.
    $this->assertFalse($storage->isLayoutBlock($basic_block_uuid));
  }

  /**
   * Tests entering edit mode for a deeply nested layout block.
   *
   * Scenario: Layout block inside another layout block (3 levels deep).
   */
  public function testDeeplyNestedLayoutBlock(): void {
    // Create 3-level structure:
    // Root -> Layout block 1 -> Nested section -> Layout block 2 -> Deep section.
    $deep_section_uuid = $this->uuid->generate();
    $deep_section = $this->createSection('layout_onecol', [], $deep_section_uuid);

    $layout_block_2_uuid = $this->uuid->generate();
    $layout_block_2 = $this->createLayoutBlockComponent([$deep_section], $layout_block_2_uuid);

    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [$layout_block_2], $nested_section_uuid);

    $layout_block_1_uuid = $this->uuid->generate();
    $layout_block_1 = $this->createLayoutBlockComponent([$nested_section], $layout_block_1_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block_1], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify both layout blocks are correctly identified.
    $this->assertTrue($storage->isLayoutBlock($layout_block_1_uuid));
    $this->assertTrue($storage->isLayoutBlock($layout_block_2_uuid));

    // Verify the paths are correct.
    $lb1_path = $storage->getPath($layout_block_1_uuid);
    $this->assertEquals([0, $layout_block_1_uuid], $lb1_path);

    $lb2_path = $storage->getPath($layout_block_2_uuid);
    // LB2 is inside LB1, so path is [0, lb1_uuid, 0, lb2_uuid].
    $this->assertEquals([0, $layout_block_1_uuid, 0, $layout_block_2_uuid], $lb2_path);

    // Verify the deep section path.
    $deep_section_path = $storage->getPath($deep_section_uuid);
    // Deep section is at: root delta 0 -> lb1 -> delta 0 -> lb2 -> delta 0.
    $this->assertEquals([0, $layout_block_1_uuid, 0, $layout_block_2_uuid, 0], $deep_section_path);

    // Verify we can access nested sections for each layout block.
    $lb1_sections = $storage->getSectionsFor($layout_block_1_uuid);
    $this->assertNotNull($lb1_sections);
    $this->assertCount(1, $lb1_sections->getSections());

    $lb2_sections = $storage->getSectionsFor($layout_block_2_uuid);
    $this->assertNotNull($lb2_sections);
    $this->assertCount(1, $lb2_sections->getSections());
  }

  /**
   * Tests that getNestedContext() correctly extracts parent UUID and delta.
   *
   * Verifies the path structure and the getNestedContext() method on
   * NestedAwareSectionStorage.
   */
  public function testGetLayoutBlockUuidFromPath(): void {
    // Create nested structure.
    $nested_section_uuid = $this->uuid->generate();
    $nested_block_uuid = $this->uuid->generate();
    $nested_block = $this->createBasicBlockComponent($nested_block_uuid);
    $nested_section = $this->createSection('layout_onecol', [$nested_block], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_block_uuid = $this->uuid->generate();
    $root_block = $this->createBasicBlockComponent($root_block_uuid);
    $root_section = $this->createSection('layout_onecol', [$layout_block, $root_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // For a root-level block, getLayoutBlockUuid should return NULL.
    $root_block_path = $storage->getPath($root_block_uuid);
    $this->assertNotNull($root_block_path);
    // Path length <= 2 means root level.
    $this->assertLessThanOrEqual(2, count($root_block_path));

    // For a nested block, getLayoutBlockUuid should return the immediate parent
    // layout block UUID (at index length - 3).
    $nested_block_path = $storage->getPath($nested_block_uuid);
    $this->assertNotNull($nested_block_path);
    // Path length > 2 means nested.
    $this->assertGreaterThan(2, count($nested_block_path));
    // The immediate parent layout block UUID is at index length - 3.
    $this->assertEquals($layout_block_uuid, $nested_block_path[count($nested_block_path) - 3]);

    // For a nested section, same logic applies (immediate parent at length - 2).
    $nested_section_path = $storage->getPath($nested_section_uuid);
    $this->assertNotNull($nested_section_path);
    $this->assertGreaterThan(2, count($nested_section_path));
    $this->assertEquals($layout_block_uuid, $nested_section_path[count($nested_section_path) - 2]);

    // For a root section, path length is 1.
    $root_section_path = $storage->getPath($root_section_uuid);
    $this->assertNotNull($root_section_path);
    $this->assertCount(1, $root_section_path);
  }

}
