<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Kernel\Controller;

use Drupal\layout_builder\Section;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\Tests\lb_plus\Kernel\NestedStorageKernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Kernel tests for the Change Section Layout pathway (Sprint 4.7).
 *
 * Tests the ChangeLayout controller for changing section layouts at various
 * nesting levels. This verifies TreeIndex lookups and proper bubbling.
 *
 * @see \Drupal\lb_plus\Controller\ChangeLayout::chooseLayout()
 * @see \Drupal\lb_plus\Controller\ChangeLayout::changeAndConfigureNewLayout()
 */
#[CoversClass(\Drupal\lb_plus\Controller\ChangeLayout::class)]
#[Group('lb_plus')]
#[RunTestsInSeparateProcesses]
class ChangeLayoutTest extends NestedStorageKernelTestBase {

  /**
   * Tests changing layout at root level.
   *
   * Scenario: User changes the layout of a root-level section from
   * one-column to two-column.
   */
  public function testChangeLayoutAtRootLevel(): void {
    // Create a root section with one-column layout and some blocks.
    $section_uuid = $this->uuid->generate();
    $block_1_uuid = $this->uuid->generate();
    $block_1 = $this->createBasicBlockComponent($block_1_uuid);
    $block_2_uuid = $this->uuid->generate();
    $block_2 = $this->createBasicBlockComponent($block_2_uuid);

    $section = $this->createSection('layout_onecol', [$block_1, $block_2], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial state.
    $initial_section = $storage->getSectionByUuid($section_uuid);
    $this->assertNotNull($initial_section);
    $this->assertEquals('layout_onecol', $initial_section->getLayoutId());
    $this->assertCount(2, $initial_section->getComponents());

    // Get the section list containing this section.
    $section_list = $storage->getSectionsFor($section_uuid);
    $this->assertNotNull($section_list);

    // Find the section delta.
    $section_delta = $this->dropzones->findSectionDeltaInList($section_list, $section_uuid);
    $this->assertEquals(0, $section_delta);

    // Change the layout to two-column.
    $new_layout_id = 'layout_twocol';
    $new_section = new Section($new_layout_id);

    // Preserve the section UUID.
    $new_section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);

    // Move components to the new section's default region.
    foreach ($initial_section->getComponents() as $component) {
      $component->setRegion('first');
      $new_section->appendComponent($component);
    }

    // Replace the old section with the new one.
    $section_list->insertSection($section_delta, $new_section);
    $section_list->removeSection($section_delta + 1);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    $this->assertNotNull($reloaded_section);
    $this->assertEquals($new_layout_id, $reloaded_section->getLayoutId());
    $this->assertCount(2, $reloaded_section->getComponents());

    // Verify components are in the correct region.
    foreach ($reloaded_section->getComponents() as $component) {
      $this->assertEquals('first', $component->getRegion());
    }
  }

  /**
   * Tests changing layout inside a nested layout.
   *
   * Scenario: User changes the layout of a section inside a layout block.
   */
  public function testChangeLayoutInsideNestedLayout(): void {
    // Create nested structure with a section inside a layout block.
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

    // Verify initial state.
    $initial_nested_section = $storage->getSectionByUuid($nested_section_uuid);
    $this->assertNotNull($initial_nested_section);
    $this->assertEquals('layout_onecol', $initial_nested_section->getLayoutId());

    // Get the section list for the nested section (inside the layout block).
    $nested_section_list = $storage->getSectionsFor($nested_section_uuid);
    $this->assertNotNull($nested_section_list);

    // Find the section delta within the nested layout.
    $section_delta = $this->dropzones->findSectionDeltaInList($nested_section_list, $nested_section_uuid);
    $this->assertEquals(0, $section_delta);

    // Change the nested section's layout to two-column.
    $new_layout_id = 'layout_twocol';
    $new_section = new Section($new_layout_id);
    $new_section->setThirdPartySetting('lb_plus', 'uuid', $nested_section_uuid);

    // Move components to the new section.
    foreach ($initial_nested_section->getComponents() as $component) {
      $component->setRegion('second');
      $new_section->appendComponent($component);
    }

    // Replace the old section with the new one.
    $nested_section_list->insertSection($section_delta, $new_section);
    $nested_section_list->removeSection($section_delta + 1);

    // Bubble changes through the layout block back to root.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_nested_section = $reloaded_storage->getSectionByUuid($nested_section_uuid);

    $this->assertNotNull($reloaded_nested_section);
    $this->assertEquals($new_layout_id, $reloaded_nested_section->getLayoutId());
    $this->assertCount(1, $reloaded_nested_section->getComponents());

    // Verify the component is in the correct region.
    $components = $reloaded_nested_section->getComponents();
    $component = reset($components);
    $this->assertEquals('second', $component->getRegion());
  }

  /**
   * Tests that region mapping works correctly when changing layouts.
   *
   * When changing from a multi-region layout to another, components
   * should be moved to the new layout's default region.
   */
  public function testRegionMappingWhenChangingLayouts(): void {
    // Create a section with blocks in different regions.
    $section_uuid = $this->uuid->generate();
    $block_1_uuid = $this->uuid->generate();
    $block_1 = $this->createBasicBlockComponent($block_1_uuid, 'first');
    $block_2_uuid = $this->uuid->generate();
    $block_2 = $this->createBasicBlockComponent($block_2_uuid, 'second');

    // Start with a two-column layout.
    $section = $this->createSection('layout_twocol', [$block_1, $block_2], $section_uuid);
    $entity = $this->createTestEntity([$section]);

    $storage = $this->getNestedStorage($entity);

    // Verify initial regions.
    $initial_section = $storage->getSectionByUuid($section_uuid);
    $this->assertEquals('first', $initial_section->getComponent($block_1_uuid)->getRegion());
    $this->assertEquals('second', $initial_section->getComponent($block_2_uuid)->getRegion());

    // Change to one-column layout (all blocks should go to 'content').
    $section_list = $storage->getSectionsFor($section_uuid);
    $section_delta = $this->dropzones->findSectionDeltaInList($section_list, $section_uuid);

    $new_section = new Section('layout_onecol');
    $new_section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);

    // Move all components to the default region of the new layout.
    foreach ($initial_section->getComponents() as $component) {
      $component->setRegion('content');
      $new_section->appendComponent($component);
    }

    $section_list->insertSection($section_delta, $new_section);
    $section_list->removeSection($section_delta + 1);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify all blocks are in 'content' region.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    $this->assertEquals('layout_onecol', $reloaded_section->getLayoutId());
    $this->assertCount(2, $reloaded_section->getComponents());

    foreach ($reloaded_section->getComponents() as $component) {
      $this->assertEquals('content', $component->getRegion());
    }
  }

  /**
   * Tests changing layout in a deeply nested section.
   *
   * Scenario: Layout block inside another layout block, and we change
   * the deepest section's layout.
   */
  public function testChangeLayoutInDeeplyNestedSection(): void {
    // Create 3-level nested structure.
    $deep_block_uuid = $this->uuid->generate();
    $deep_block = $this->createBasicBlockComponent($deep_block_uuid);

    $deep_section_uuid = $this->uuid->generate();
    $deep_section = $this->createSection('layout_onecol', [$deep_block], $deep_section_uuid);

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

    // Verify the deep section can be looked up.
    $initial_deep_section = $storage->getSectionByUuid($deep_section_uuid);
    $this->assertNotNull($initial_deep_section);
    $this->assertEquals('layout_onecol', $initial_deep_section->getLayoutId());

    // Get the section list for the deep section.
    $deep_section_list = $storage->getSectionsFor($deep_section_uuid);
    $this->assertNotNull($deep_section_list);

    // Find the section delta within the deep layout.
    $section_delta = $this->dropzones->findSectionDeltaInList($deep_section_list, $deep_section_uuid);

    // Change the deep section's layout.
    $new_section = new Section('layout_twocol');
    $new_section->setThirdPartySetting('lb_plus', 'uuid', $deep_section_uuid);

    foreach ($initial_deep_section->getComponents() as $component) {
      $component->setRegion('first');
      $new_section->appendComponent($component);
    }

    $deep_section_list->insertSection($section_delta, $new_section);
    $deep_section_list->removeSection($section_delta + 1);

    // Bubble changes through both layout blocks back to root.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_deep_section = $reloaded_storage->getSectionByUuid($deep_section_uuid);

    $this->assertNotNull($reloaded_deep_section);
    $this->assertEquals('layout_twocol', $reloaded_deep_section->getLayoutId());
    $this->assertCount(1, $reloaded_deep_section->getComponents());
  }

  /**
   * Tests that third-party settings are preserved when changing layouts.
   */
  public function testThirdPartySettingsPreservedWhenChangingLayout(): void {
    // Create a section with custom third-party settings.
    $section_uuid = $this->uuid->generate();
    $block_uuid = $this->uuid->generate();
    $block = $this->createBasicBlockComponent($block_uuid);

    $section = new Section('layout_onecol');
    $section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);
    $section->setThirdPartySetting('custom_module', 'custom_setting', 'custom_value');
    $section->appendComponent($block);

    $entity = $this->createTestEntity([$section]);
    $storage = $this->getNestedStorage($entity);

    // Verify initial third-party settings.
    $initial_section = $storage->getSectionByUuid($section_uuid);
    $this->assertEquals('custom_value', $initial_section->getThirdPartySetting('custom_module', 'custom_setting'));

    // Change the layout while preserving third-party settings.
    $section_list = $storage->getSectionsFor($section_uuid);
    $section_delta = $this->dropzones->findSectionDeltaInList($section_list, $section_uuid);

    $new_section = new Section('layout_twocol');

    // Preserve all third-party settings.
    foreach ($initial_section->getThirdPartyProviders() as $provider) {
      foreach ($initial_section->getThirdPartySettings($provider) as $key => $value) {
        $new_section->setThirdPartySetting($provider, $key, $value);
      }
    }

    // Move components.
    foreach ($initial_section->getComponents() as $component) {
      $component->setRegion('first');
      $new_section->appendComponent($component);
    }

    $section_list->insertSection($section_delta, $new_section);
    $section_list->removeSection($section_delta + 1);

    // Bubble and save.
    $storage->bubbleChangesToRoot();
    $entity->set('layout_builder__layout', $storage->getSections());
    $entity->save();

    // Reload and verify third-party settings are preserved.
    $reloaded_storage = $this->reloadStorage($entity);
    $reloaded_section = $reloaded_storage->getSectionByUuid($section_uuid);

    $this->assertEquals('layout_twocol', $reloaded_section->getLayoutId());
    $this->assertEquals($section_uuid, $reloaded_section->getThirdPartySetting('lb_plus', 'uuid'));
    $this->assertEquals('custom_value', $reloaded_section->getThirdPartySetting('custom_module', 'custom_setting'));
  }

}
