<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use Drupal\layout_builder\Section;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Add Empty Section pathway (Sprint 4.2).
 *
 * Tests the addEmptySection() method in DropZones controller and related
 * functionality for adding sections at various nesting levels.
 *
 * @see \Drupal\lb_plus\Controller\DropZones::addEmptySection()
 * @see \Drupal\lb_plus\Dropzones::getOrCreateSection()
 */
#[CoversClass(\Drupal\lb_plus\Controller\DropZones::class)]
#[CoversClass(\Drupal\lb_plus\Dropzones::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class DropZonesAddSectionTest extends NestedStorageKernelTestBase {

  /**
   * Tests adding a section at the root level (beginning).
   *
   * Scenario: User clicks the "add section" dropzone at the very beginning
   * of the layout (before all existing sections).
   */
  public function testAddSectionAtRootBeginning(): void {
    // Create an entity with one section.
    $existing_section_uuid = $this->uuid->generate();
    $section = $this->createSection('layout_onecol', [], $existing_section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 1 section.
    $this->assertCount(1, $storage->getSections());

    // Simulate adding a section at the beginning (before the existing section).
    $destination = [
      'type' => 'section',
      'preceding_section' => $existing_section_uuid,
      'reference_section' => $existing_section_uuid,
    ];

    [$new_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be inserted at delta 0 (before the existing section).
    $this->assertEquals(0, $delta);
    $new_section_uuid = $new_section->getThirdPartySetting('lb_plus', 'uuid');
    $this->assertNotEquals($existing_section_uuid, $new_section_uuid);

    // Should now have 2 sections.
    $this->assertCount(2, $storage->getSections());

    // Verify order: new section first, existing section second.
    $sections = $storage->getSections();
    $this->assertEquals($new_section_uuid, $sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($existing_section_uuid, $sections[1]->getThirdPartySetting('lb_plus', 'uuid'));

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify order is preserved.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_sections = $reloaded_storage->getSections();

    $this->assertCount(2, $reloaded_sections);
    $this->assertEquals($new_section_uuid, $reloaded_sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($existing_section_uuid, $reloaded_sections[1]->getThirdPartySetting('lb_plus', 'uuid'));
  }

  /**
   * Tests adding a section at the root level (end).
   *
   * Scenario: User clicks the "add section" dropzone at the end of the layout.
   */
  public function testAddSectionAtRootEnd(): void {
    // Create an entity with two sections.
    $section1_uuid = $this->uuid->generate();
    $section1 = $this->createSection('layout_onecol', [], $section1_uuid);
    $section2_uuid = $this->uuid->generate();
    $section2 = $this->createSection('layout_onecol', [], $section2_uuid);
    $entity = $this->createTestEntity([$section1, $section2]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state: 2 sections.
    $this->assertCount(2, $storage->getSections());

    // Simulate adding a section at the end.
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => $section2_uuid,
    ];

    [$new_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be inserted at delta 2 (after both existing sections).
    $this->assertEquals(2, $delta);
    $new_section_uuid = $new_section->getThirdPartySetting('lb_plus', 'uuid');

    // Should now have 3 sections.
    $this->assertCount(3, $storage->getSections());

    // Verify order: section1, section2, new_section.
    $sections = $storage->getSections();
    $this->assertEquals($section1_uuid, $sections[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($section2_uuid, $sections[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($new_section_uuid, $sections[2]->getThirdPartySetting('lb_plus', 'uuid'));

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $this->assertCount(3, $reloaded_storage->getSections());
  }

  /**
   * Tests adding a section inside a nested layout (beginning).
   *
   * Scenario: User clicks the "add section" dropzone at the beginning
   * of a layout block's nested sections.
   */
  public function testAddSectionInsideNestedLayoutBeginning(): void {
    // Create nested structure with one nested section.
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

    // Simulate adding a section at the beginning of the nested layout.
    $destination = [
      'type' => 'section',
      'preceding_section' => $nested_section_uuid,
      'reference_section' => $nested_section_uuid,
      'layout_block_uuid' => $layout_block_uuid,
    ];

    [$new_nested_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be inserted at delta 0 (before the existing nested section).
    $this->assertEquals(0, $delta);
    $new_nested_section_uuid = $new_nested_section->getThirdPartySetting('lb_plus', 'uuid');
    $this->assertNotEquals($nested_section_uuid, $new_nested_section_uuid);

    // Nested layout should now have 2 sections.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $nested_sections->getSections());

    // Verify order: new section first, existing section second.
    $nested_sections_array = $nested_sections->getSections();
    $this->assertEquals($new_nested_section_uuid, $nested_sections_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested_section_uuid, $nested_sections_array[1]->getThirdPartySetting('lb_plus', 'uuid'));

    // Bubble and save - this is the critical test for nested sections.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify the nested section order is preserved.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested_sections = $reloaded_storage->getSectionsFor($layout_block_uuid);

    $this->assertCount(2, $reloaded_nested_sections->getSections());

    $reloaded_nested_array = $reloaded_nested_sections->getSections();
    $this->assertEquals($new_nested_section_uuid, $reloaded_nested_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested_section_uuid, $reloaded_nested_array[1]->getThirdPartySetting('lb_plus', 'uuid'));
  }

  /**
   * Tests adding a section inside a nested layout (end).
   *
   * Scenario: User clicks the "add section" dropzone at the end of
   * a layout block's nested sections.
   */
  public function testAddSectionInsideNestedLayoutEnd(): void {
    // Create nested structure with two nested sections.
    $nested_section1_uuid = $this->uuid->generate();
    $nested_section1 = $this->createSection('layout_onecol', [], $nested_section1_uuid);
    $nested_section2_uuid = $this->uuid->generate();
    $nested_section2 = $this->createSection('layout_onecol', [], $nested_section2_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([
      $nested_section1,
      $nested_section2,
    ], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial nested layout has 2 sections.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(2, $nested_sections->getSections());

    // Simulate adding a section at the end of the nested layout.
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => $nested_section2_uuid,
      'layout_block_uuid' => $layout_block_uuid,
    ];

    [$new_nested_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be inserted at delta 2 (after both existing nested sections).
    $this->assertEquals(2, $delta);
    $new_nested_section_uuid = $new_nested_section->getThirdPartySetting('lb_plus', 'uuid');

    // Nested layout should now have 3 sections.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(3, $nested_sections->getSections());

    // Verify order.
    $nested_sections_array = $nested_sections->getSections();
    $this->assertEquals($nested_section1_uuid, $nested_sections_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($nested_section2_uuid, $nested_sections_array[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($new_nested_section_uuid, $nested_sections_array[2]->getThirdPartySetting('lb_plus', 'uuid'));

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested_sections = $reloaded_storage->getSectionsFor($layout_block_uuid);

    $this->assertCount(3, $reloaded_nested_sections->getSections());
  }

  /**
   * Tests bubbling works correctly for nested sections.
   *
   * This specifically tests that when we modify a nested section list,
   * the changes are correctly serialized back through the parent layout
   * block to the root storage.
   */
  public function testBubblingWorksCorrectlyForNestedSections(): void {
    // Create a 2-level nested structure.
    $nested_section_uuid = $this->uuid->generate();
    $nested_section = $this->createSection('layout_onecol', [], $nested_section_uuid);

    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([$nested_section], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Get the nested section list.
    $nested_section_list = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(1, $nested_section_list->getSections());

    // Add multiple new sections.
    $new_section1 = $this->createSection('layout_onecol');
    $new_section1_uuid = $new_section1->getThirdPartySetting('lb_plus', 'uuid');
    $nested_section_list->appendSection($new_section1);

    $new_section2 = $this->createSection('layout_onecol');
    $new_section2_uuid = $new_section2->getThirdPartySetting('lb_plus', 'uuid');
    $nested_section_list->appendSection($new_section2);

    // Now we should have 3 nested sections.
    $this->assertCount(3, $nested_section_list->getSections());

    // Invalidate cache since structure changed.
    $storage->invalidateCache();

    // Bubble changes to root - this serializes the block_content entity.
    $storage->bubbleChangesToRoot();

    // Save the entity.
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify all nested sections were persisted.
    $reloaded_storage = $this->reloadStorage($entity);

    // Root should still have 1 section.
    $this->assertCount(1, $reloaded_storage->getSections());

    // Nested layout should have 3 sections.
    $reloaded_nested_sections = $reloaded_storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(3, $reloaded_nested_sections->getSections());

    // Verify all section UUIDs are present.
    $reloaded_nested_array = $reloaded_nested_sections->getSections();
    $this->assertEquals($nested_section_uuid, $reloaded_nested_array[0]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($new_section1_uuid, $reloaded_nested_array[1]->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals($new_section2_uuid, $reloaded_nested_array[2]->getThirdPartySetting('lb_plus', 'uuid'));

    // Verify TreeIndex is correctly rebuilt after reload.
    $tree_index = $reloaded_storage->getTreeIndex();
    $this->assertTrue($tree_index->isSection($nested_section_uuid));
    $this->assertTrue($tree_index->isSection($new_section1_uuid));
    $this->assertTrue($tree_index->isSection($new_section2_uuid));
  }

  /**
   * Tests adding a section to an empty nested layout.
   *
   * Scenario: A layout block is placed but has no sections yet.
   * The user adds the first section to this empty nested layout.
   */
  public function testAddSectionToEmptyNestedLayout(): void {
    // Create a layout block with no sections.
    $layout_block_uuid = $this->uuid->generate();
    $layout_block = $this->createLayoutBlockComponent([], $layout_block_uuid);

    $root_section_uuid = $this->uuid->generate();
    $root_section = $this->createSection('layout_onecol', [$layout_block], $root_section_uuid);

    $entity = $this->createTestEntity([$root_section]);
    $storage = $this->getNestedStorage($entity);

    // Verify the layout block exists but has no nested sections.
    $this->assertTrue($storage->isLayoutBlock($layout_block_uuid));
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertNotNull($nested_sections);
    $this->assertCount(0, $nested_sections->getSections());

    // Simulate adding the first section to the empty nested layout.
    // When there's no reference_section, we use layout_block_uuid.
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => '',
      'layout_block_uuid' => $layout_block_uuid,
    ];

    [$new_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);

    // Should be inserted at delta 0.
    $this->assertEquals(0, $delta);
    $new_section_uuid = $new_section->getThirdPartySetting('lb_plus', 'uuid');
    $this->assertNotEmpty($new_section_uuid);

    // Nested layout should now have 1 section.
    $nested_sections = $storage->getSectionsFor($layout_block_uuid);
    $this->assertCount(1, $nested_sections->getSections());

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested_sections = $reloaded_storage->getSectionsFor($layout_block_uuid);

    $this->assertCount(1, $reloaded_nested_sections->getSections());
    $this->assertEquals(
      $new_section_uuid,
      $reloaded_nested_sections->getSections()[0]->getThirdPartySetting('lb_plus', 'uuid')
    );
  }

  /**
   * Tests adding sections in a deeply nested layout (3 levels).
   *
   * Scenario: Tests that sections can be added at the deepest level
   * and bubbling correctly propagates through all levels.
   */
  public function testAddSectionInDeeplyNestedLayout(): void {
    // Create 3-level structure.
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

    // Verify initial deep nested layout has 1 section.
    $deep_sections = $storage->getSectionsFor($layout_block_2_uuid);
    $this->assertCount(1, $deep_sections->getSections());

    // Add a new section at the deepest level.
    $destination = [
      'type' => 'section',
      'preceding_section' => 'last',
      'reference_section' => $deeply_nested_section_uuid,
      'layout_block_uuid' => $layout_block_2_uuid,
    ];

    [$new_deep_section, $delta] = $this->dropzones->getOrCreateSection($storage, $destination);
    $new_deep_section_uuid = $new_deep_section->getThirdPartySetting('lb_plus', 'uuid');

    // Should be at delta 1.
    $this->assertEquals(1, $delta);

    // Deep nested layout should now have 2 sections.
    $deep_sections = $storage->getSectionsFor($layout_block_2_uuid);
    $this->assertCount(2, $deep_sections->getSections());

    // Bubble through all levels and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify deep nested sections were persisted.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_deep_sections = $reloaded_storage->getSectionsFor($layout_block_2_uuid);

    $this->assertCount(2, $reloaded_deep_sections->getSections());
    $this->assertEquals(
      $deeply_nested_section_uuid,
      $reloaded_deep_sections->getSections()[0]->getThirdPartySetting('lb_plus', 'uuid')
    );
    $this->assertEquals(
      $new_deep_section_uuid,
      $reloaded_deep_sections->getSections()[1]->getThirdPartySetting('lb_plus', 'uuid')
    );

    // Verify TreeIndex correctly maps the deeply nested section.
    $tree_index = $reloaded_storage->getTreeIndex();
    $this->assertTrue($tree_index->isSection($new_deep_section_uuid));

    $new_deep_path = $tree_index->getPath($new_deep_section_uuid);
    // Path should be: 0 -> lb1 -> 0 -> lb2 -> 1.
    $this->assertEquals(
      [0, $layout_block_1_uuid, 0, $layout_block_2_uuid, 1],
      $new_deep_path
    );
  }

}
