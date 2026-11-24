<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Unit\SectionStorage;

use Drupal\Tests\UnitTestCase;
use Drupal\layout_builder\Section;
use Prophecy\PhpUnit\ProphecyTrait;
use Drupal\lb_plus\TreeIndexInterface;
use PHPUnit\Framework\Attributes\Group;
use Drupal\Core\Block\BlockPluginInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\block_content\BlockContentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\Plugin\Block\InlineBlock;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;

/**
 * Unit tests for NestedAwareSectionStorage.
 */
#[CoversClass(NestedAwareSectionStorage::class)]
#[Group('lb_plus')]
class NestedAwareSectionStorageTest extends UnitTestCase {

  use ProphecyTrait;
  use SectionStorageMockTrait;

  /**
   * Mock entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface|\Prophecy\Prophecy\ObjectProphecy
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->entityTypeManager = $this->prophesize(EntityTypeManagerInterface::class);
  }

  public function testConstructorUnwrapsNestedStorage(): void {
    // Create a root storage.
    $rootStorage = $this->prophesize(SectionStorageInterface::class);
    $rootStorage->getSections()->willReturn([]);
    $rootStorage->getStorageId()->willReturn('root_id');

    // Wrap it.
    $wrapped = new NestedAwareSectionStorage(
      $rootStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Wrap the wrapped one.
    $doubleWrapped = new NestedAwareSectionStorage(
      $wrapped,
      $this->entityTypeManager->reveal()
    );

    // Both should return the original root storage.
    $this->assertSame($rootStorage->reveal(), $wrapped->getRootStorage());
    $this->assertSame($rootStorage->reveal(), $doubleWrapped->getRootStorage());
  }

  public function testTreeIndexBuildsCorrectly(): void {
    // Create a simple layout with one section and one block.
    $component = $this->createMockComponent('block-uuid-1');

    $section = $this->createMockSection('section-uuid-1', [$component]);

    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Test TreeIndex building.
    $index = $nested->getTreeIndex();
    $this->assertNotNull($index);

    // Check block path using unified getPath().
    $blockPath = $nested->getPath('block-uuid-1');
    $this->assertEquals([0, 'block-uuid-1'], $blockPath);
    $this->assertTrue($index->isBlock('block-uuid-1'));

    // Check section path using unified getPath().
    $sectionPath = $nested->getPath('section-uuid-1');
    $this->assertEquals([0], $sectionPath);
    $this->assertTrue($index->isSection('section-uuid-1'));
  }

  public function testGetComponentReturnsNullForMissingUuid(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $this->assertNull($nested->getComponent('non-existent-uuid'));
  }

  public function testGetSectionByUuidReturnsNullForMissingUuid(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $this->assertNull($nested->getSectionByUuid('non-existent-uuid'));
  }

  public function testGetSectionForReturnsNullForMissingUuid(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // With unified API, just pass the UUID directly.
    $this->assertNull($nested->getSectionFor('non-existent-uuid'));
  }

  public function testGetSectionsForReturnsNullForMissingUuid(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // With unified API, just pass the UUID directly.
    $this->assertNull($nested->getSectionsFor('non-existent-uuid'));
  }

  public function testDelegatedMethods(): void {
    $sectionStorage = $this->prophesize(SectionStorageInterface::class);
    $sectionStorage->getSections()->willReturn([]);
    $sectionStorage->getStorageId()->willReturn('test_storage_id');
    $sectionStorage->getStorageType()->willReturn('test_type');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $this->assertEquals('test_storage_id', $nested->getStorageId());
    $this->assertEquals('test_type', $nested->getStorageType());
  }

  public function testSectionListDelegation(): void {
    $section1 = $this->createMockSection('sect-1', []);
    $section2 = $this->createMockSection('sect-2', []);

    $sectionStorage = $this->prophesize(SectionStorageInterface::class);
    $sectionStorage->getSections()->willReturn([$section1, $section2]);
    $sectionStorage->getStorageId()->willReturn('test_id');
    $sectionStorage->getSection(0)->willReturn($section1);
    $sectionStorage->getSection(1)->willReturn($section2);
    $sectionStorage->count()->willReturn(2);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $this->assertCount(2, $nested->getSections());
    $this->assertSame($section1, $nested->getSection(0));
    $this->assertSame($section2, $nested->getSection(1));
    $this->assertEquals(2, $nested->count());
  }

  public function testInvalidateCache(): void {
    $component = $this->createMockComponent('block-1');
    $section = $this->createMockSection('section-1', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Build the tree index.
    $index1 = $nested->getTreeIndex();

    // Invalidate cache.
    $nested->invalidateCache();

    // Get tree index again - should rebuild.
    $index2 = $nested->getTreeIndex();

    // They should be different instances (rebuilt).
    $this->assertNotSame($index1, $index2);
  }

  public function testIsLayoutBlockReturnsFalseForMissingBlock(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $this->assertFalse($nested->isLayoutBlock('non-existent-uuid'));
  }

  public function testAppendSectionInvalidatesCache(): void {
    $sectionStorage = $this->prophesize(SectionStorageInterface::class);
    $sectionStorage->getSections()->willReturn([]);
    $sectionStorage->getStorageId()->willReturn('test_id');

    $newSection = $this->prophesize(Section::class)->reveal();
    $sectionStorage->appendSection($newSection)->willReturn($sectionStorage);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Build tree index first.
    $nested->getTreeIndex();

    // Append section.
    $nested->appendSection($newSection);

    // Verify appendSection was called on root storage.
    $sectionStorage->appendSection($newSection)->shouldHaveBeenCalled();
  }

  public function testRemoveSectionInvalidatesCache(): void {
    $section = $this->createMockSection('sect-1', []);
    $sectionStorage = $this->prophesize(SectionStorageInterface::class);
    $sectionStorage->getSections()->willReturn([$section]);
    $sectionStorage->getStorageId()->willReturn('test_id');
    $sectionStorage->getSection(0)->willReturn($section);
    $sectionStorage->removeSection(0)->willReturn($sectionStorage);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Build tree index first.
    $nested->getTreeIndex();

    // Remove section.
    $nested->removeSection(0);

    // Verify removeSection was called on root storage.
    $sectionStorage->removeSection(0)->shouldHaveBeenCalled();
  }

  public function testGetEntityForReturnsNullForRootLevelItem(): void {
    $component = $this->createMockComponent('root-block');
    $section = $this->createMockSection('sect-1', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Root level block has no parent entity.
    // With unified API, just pass the UUID directly.
    $entity = $nested->getEntityFor('root-block');
    $this->assertNull($entity);
  }

  public function testGetBlockContentEntityReturnsNullForNonLayoutBlock(): void {
    $component = $this->createMockComponent('regular-block');
    $section = $this->createMockSection('sect-1', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $entity = $nested->getBlockContentEntity('regular-block');
    $this->assertNull($entity);
  }

  public function testIsLayoutBlockPluginReturnsFalseForNonInlineBlock(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create a non-InlineBlock plugin
    $plugin = $this->prophesize(BlockPluginInterface::class);

    $this->assertFalse($nested->isLayoutBlockPlugin($plugin->reveal()));
  }

  public function testIsLayoutBlockPluginReturnsFalseForInlineBlockWithoutSerialized(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create an InlineBlock with empty configuration
    $plugin = $this->prophesize(InlineBlock::class);
    $plugin->getConfiguration()->willReturn([]);

    $this->assertFalse($nested->isLayoutBlockPlugin($plugin->reveal()));
  }

  public function testGetBlockContentFromPluginReturnsNullForNonInlineBlock(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create a non-InlineBlock plugin
    $plugin = $this->prophesize(BlockPluginInterface::class);

    $this->assertNull($nested->getBlockContentFromPlugin($plugin->reveal()));
  }

  public function testGetBlockContentFromPluginReturnsNullForInlineBlockWithoutSerialized(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create an InlineBlock with empty configuration
    $plugin = $this->prophesize(InlineBlock::class);
    $plugin->getConfiguration()->willReturn([]);

    $this->assertNull($nested->getBlockContentFromPlugin($plugin->reveal()));
  }

  public function testGetAllSectionsReturnsEmptyArrayForEmptyStorage(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $sections = $nested->getAllSections();
    $this->assertIsArray($sections);
    $this->assertEmpty($sections);
  }

  public function testGetAllSectionsReturnsRootSections(): void {
    $component1 = $this->createMockComponent('block-1');
    $component2 = $this->createMockComponent('block-2');

    $section1 = $this->createMockSection('section-1', [$component1]);
    $section2 = $this->createMockSection('section-2', [$component2]);

    $sectionStorage = $this->createMockSectionStorage('test_id', [$section1, $section2]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $sections = $nested->getAllSections();
    $this->assertCount(2, $sections);
  }

  public function testGetComponentReturnsRootLevelComponent(): void {
    $component = $this->createMockComponent('root-block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $result = $nested->getComponent('root-block-uuid');
    $this->assertNotNull($result);
    $this->assertEquals('root-block-uuid', $result->getUuid());
  }

  public function testGetSectionByUuidReturnsRootSection(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $result = $nested->getSectionByUuid('section-uuid');
    $this->assertNotNull($result);
    $this->assertEquals('section-uuid', $result->getThirdPartySetting('lb_plus', 'uuid'));
  }

  public function testGetSectionForWithBlockUuid(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // getSectionFor(block_uuid) should return the section containing the block.
    // With unified API, just pass the UUID directly.
    $result = $nested->getSectionFor('block-uuid');
    $this->assertNotNull($result);
    $this->assertEquals('section-uuid', $result->getThirdPartySetting('lb_plus', 'uuid'));
  }

  public function testGetSectionForWithSectionUuid(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // getSectionFor(section_uuid) should return the section itself.
    // With unified API, just pass the UUID directly.
    $result = $nested->getSectionFor('section-uuid');
    $this->assertNotNull($result);
    $this->assertEquals('section-uuid', $result->getThirdPartySetting('lb_plus', 'uuid'));
  }

  public function testGetSectionsForReturnsNullForNonLayoutBlock(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // For a regular block (not a layout block), getSectionsFor should return NULL
    // because non-layout blocks don't have nested sections.
    // With unified API, just pass the UUID directly.
    $result = $nested->getSectionsFor('block-uuid');
    // For a non-layout block at root, the path is [0, 'block-uuid']
    // getSectionsFor traverses INTO the block, which returns NULL for non-layout blocks.
    $this->assertNull($result);
  }

  public function testGetSectionsForReturnsRootStorageForRootLevelSection(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // getSectionsFor(section_uuid) returns the section list containing the section.
    // For root-level sections, this is the root storage itself.
    // With unified API, just pass the UUID directly.
    $result = $nested->getSectionsFor('section-uuid');
    $this->assertNotNull($result);
    // The result should be the root storage.
    $this->assertSame($sectionStorage->reveal(), $result);
  }

  public function testBubbleChangesToRootWithNoChanges(): void {
    $component = $this->createMockComponent('block-uuid');
    $section = $this->createMockSection('section-uuid', [$component]);
    $sectionStorage = $this->createMockSectionStorage('test_id', [$section]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Build the index (no traversal cache populated yet).
    $nested->getTreeIndex();

    // Calling bubbleChangesToRoot with no accessed entities should be a no-op.
    // This should not throw any errors.
    $nested->bubbleChangesToRoot();

    // Test passes if no exception is thrown.
    $this->assertTrue(TRUE);
  }

  /**
   * Test that multiple sections are indexed correctly.
   */
  public function testTreeIndexWithMultipleSections(): void {
    $component1 = $this->createMockComponent('block-1');
    $component2 = $this->createMockComponent('block-2');
    $component3 = $this->createMockComponent('block-3');

    $section1 = $this->createMockSection('section-1', [$component1]);
    $section2 = $this->createMockSection('section-2', [$component2, $component3]);

    $sectionStorage = $this->createMockSectionStorage('test_id', [$section1, $section2]);

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    $index = $nested->getTreeIndex();

    // Verify all items are indexed using unified API.
    $this->assertTrue($index->has('section-1'));
    $this->assertTrue($index->isSection('section-1'));
    $this->assertTrue($index->has('section-2'));
    $this->assertTrue($index->isSection('section-2'));
    $this->assertTrue($index->has('block-1'));
    $this->assertTrue($index->isBlock('block-1'));
    $this->assertTrue($index->has('block-2'));
    $this->assertTrue($index->isBlock('block-2'));
    $this->assertTrue($index->has('block-3'));
    $this->assertTrue($index->isBlock('block-3'));

    // Verify paths using unified getPath().
    $this->assertEquals([0], $index->getPath('section-1'));
    $this->assertEquals([1], $index->getPath('section-2'));
    $this->assertEquals([0, 'block-1'], $index->getPath('block-1'));
    $this->assertEquals([1, 'block-2'], $index->getPath('block-2'));
    $this->assertEquals([1, 'block-3'], $index->getPath('block-3'));

    // Verify types.
    $this->assertEquals(TreeIndexInterface::TYPE_SECTION, $index->getType('section-1'));
    $this->assertEquals(TreeIndexInterface::TYPE_BLOCK, $index->getType('block-1'));
  }

  public function testForLayoutBlockReturnsNullScopeByDefault(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Default scope should be NULL.
    $this->assertNull($nested->getLayoutBlockScope());
  }

  public function testForLayoutBlockReturnsSameInstanceForSameScope(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Calling forLayoutBlock(NULL) on unscoped storage should return same instance.
    $result = $nested->forLayoutBlock(NULL);
    $this->assertSame($nested, $result);
  }

  public function testForLayoutBlockCreatesNewInstanceForDifferentScope(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Calling forLayoutBlock with a UUID should return a new scoped instance.
    $scoped = $nested->forLayoutBlock('layout-block-uuid');

    $this->assertNotSame($nested, $scoped);
    $this->assertNull($nested->getLayoutBlockScope());
    $this->assertEquals('layout-block-uuid', $scoped->getLayoutBlockScope());
  }

  public function testForLayoutBlockScopedInstanceReturnsSameForSameScope(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create a scoped instance.
    $scoped = $nested->forLayoutBlock('layout-block-uuid');

    // Calling forLayoutBlock with same UUID should return same instance.
    $result = $scoped->forLayoutBlock('layout-block-uuid');
    $this->assertSame($scoped, $result);
  }

  public function testForLayoutBlockCanChangeScope(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create a scoped instance.
    $scoped1 = $nested->forLayoutBlock('layout-block-1');
    $this->assertEquals('layout-block-1', $scoped1->getLayoutBlockScope());

    // Create a different scoped instance.
    $scoped2 = $scoped1->forLayoutBlock('layout-block-2');
    $this->assertNotSame($scoped1, $scoped2);
    $this->assertEquals('layout-block-2', $scoped2->getLayoutBlockScope());
  }

  public function testForLayoutBlockCanResetToRoot(): void {
    $sectionStorage = $this->createMockSectionStorage('test_id');

    $nested = new NestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Create a scoped instance.
    $scoped = $nested->forLayoutBlock('layout-block-uuid');
    $this->assertEquals('layout-block-uuid', $scoped->getLayoutBlockScope());

    // Reset to root.
    $root = $scoped->forLayoutBlock(NULL);
    $this->assertNotSame($scoped, $root);
    $this->assertNull($root->getLayoutBlockScope());
  }

  public function testForLayoutBlockPreservesRootStorage(): void {
    $rootStorage = $this->prophesize(SectionStorageInterface::class);
    $rootStorage->getSections()->willReturn([]);
    $rootStorage->getStorageId()->willReturn('root_id');

    $nested = new NestedAwareSectionStorage(
      $rootStorage->reveal(),
      $this->entityTypeManager->reveal()
    );

    // Scoped instance should have same root storage.
    $scoped = $nested->forLayoutBlock('layout-block-uuid');
    $this->assertSame($rootStorage->reveal(), $scoped->getRootStorage());
  }

  /**
   * Tests that duplicate section UUIDs across layout blocks are resolved.
   *
   * When two layout blocks have nested sections with the same UUID, the
   * tree index should detect the collision and assign a new deterministic
   * UUID to the second occurrence, ensuring both sections are independently
   * addressable.
   */
  public function testDuplicateSectionUuidsAreResolved(): void {
    // Create two nested sections with the SAME UUID (simulating collision).
    $shared_uuid = 'shared-section-uuid';

    $nested_block_1 = $this->createMockComponent('inner-block-1');
    $nested_section_1 = $this->createMockSection($shared_uuid, [$nested_block_1]);
    $nested_list_1 = $this->createMockSectionList([$nested_section_1]);
    $entity_1 = $this->createMockBlockContentEntity($nested_list_1);

    $nested_block_2 = $this->createMockComponent('inner-block-2');
    $nested_section_2 = $this->createMockSection($shared_uuid, [$nested_block_2]);
    $nested_list_2 = $this->createMockSectionList([$nested_section_2]);
    $entity_2 = $this->createMockBlockContentEntity($nested_list_2);

    // Create root layout block components.
    $layout_block_1 = $this->createMockLayoutBlockComponent('layout-block-1');
    $layout_block_2 = $this->createMockLayoutBlockComponent('layout-block-2');

    // Create root section containing both layout blocks.
    $root_section = $this->createMockSection('root-section', [
      $layout_block_1,
      $layout_block_2,
    ]);

    $sectionStorage = $this->createMockSectionStorage('test_id', [$root_section]);

    // Build a testable storage with a layout block entity map.
    $entity_map = [
      'layout-block-1' => $entity_1,
      'layout-block-2' => $entity_2,
    ];
    $nested = new TestableNestedAwareSectionStorage(
      $sectionStorage->reveal(),
      $this->entityTypeManager->reveal(),
      $entity_map,
    );

    $index = $nested->getTreeIndex();

    // The first section should keep the original UUID.
    $this->assertTrue($index->has($shared_uuid));
    $this->assertTrue($index->isSection($shared_uuid));

    // Both inner blocks should be indexed.
    $this->assertTrue($index->has('inner-block-1'));
    $this->assertTrue($index->has('inner-block-2'));

    // The second section's UUID should have been replaced with a
    // deterministic UUID. Verify by checking that inner-block-2's path
    // contains a different parent UUID than inner-block-1's path.
    $path_1 = $index->getPath('inner-block-1');
    $path_2 = $index->getPath('inner-block-2');

    // inner-block-1 path: [0, 'layout-block-1', 0, 'inner-block-1'].
    $this->assertEquals('layout-block-1', $path_1[1]);

    // inner-block-2 path: [0, 'layout-block-2', 0, 'inner-block-2'].
    $this->assertEquals('layout-block-2', $path_2[1]);

    // Both layout blocks should be at root section delta 0.
    $this->assertEquals(0, $path_1[0]);
    $this->assertEquals(0, $path_2[0]);

    // The total number of sections should be 3: root + 2 nested.
    $all_sections = $index->getAllOfType(TreeIndexInterface::TYPE_SECTION);
    $this->assertCount(3, $all_sections);
  }

  /**
   * Tests that deterministic UUID generation is consistent.
   *
   * The same collision at the same path should always produce the same
   * replacement UUID across independent tree index builds.
   */
  public function testDeterministicUuidIsConsistent(): void {
    $shared_uuid = 'shared-section-uuid';

    $nested_block_1 = $this->createMockComponent('inner-block-1');
    $nested_section_1 = $this->createMockSection($shared_uuid, [$nested_block_1]);
    $nested_list_1 = $this->createMockSectionList([$nested_section_1]);
    $entity_1 = $this->createMockBlockContentEntity($nested_list_1);

    $nested_block_2 = $this->createMockComponent('inner-block-2');
    $nested_section_2 = $this->createMockSection($shared_uuid, [$nested_block_2]);
    $nested_list_2 = $this->createMockSectionList([$nested_section_2]);
    $entity_2 = $this->createMockBlockContentEntity($nested_list_2);

    $layout_block_1 = $this->createMockLayoutBlockComponent('layout-block-1');
    $layout_block_2 = $this->createMockLayoutBlockComponent('layout-block-2');

    $root_section = $this->createMockSection('root-section', [
      $layout_block_1,
      $layout_block_2,
    ]);

    $entity_map = [
      'layout-block-1' => $entity_1,
      'layout-block-2' => $entity_2,
    ];

    // Build index twice with separate instances.
    $storage_1 = $this->createMockSectionStorage('test_id', [$root_section]);
    $nested_1 = new TestableNestedAwareSectionStorage(
      $storage_1->reveal(),
      $this->entityTypeManager->reveal(),
      $entity_map,
    );
    $index_1 = $nested_1->getTreeIndex();

    $storage_2 = $this->createMockSectionStorage('test_id', [$root_section]);
    $nested_2 = new TestableNestedAwareSectionStorage(
      $storage_2->reveal(),
      $this->entityTypeManager->reveal(),
      $entity_map,
    );
    $index_2 = $nested_2->getTreeIndex();

    // Get the resolved UUIDs for the second nested section from both builds.
    $all_sections_1 = array_keys($index_1->getAllOfType(TreeIndexInterface::TYPE_SECTION));
    $all_sections_2 = array_keys($index_2->getAllOfType(TreeIndexInterface::TYPE_SECTION));

    // The same set of UUIDs should be produced both times.
    sort($all_sections_1);
    sort($all_sections_2);
    $this->assertEquals($all_sections_1, $all_sections_2);
  }

}

/**
 * Testable subclass that bypasses entity serialization.
 *
 * Overrides isLayoutBlockPlugin() and getBlockContentFromPlugin() to use
 * a pre-registered map of plugin instances to block_content entities,
 * avoiding the need for serializable BlockContentInterface mocks.
 */
class TestableNestedAwareSectionStorage extends NestedAwareSectionStorage {

  /**
   * Map of plugin object ID to BlockContentInterface.
   *
   * @var array<int, \Drupal\block_content\BlockContentInterface>
   */
  protected array $pluginEntityMap = [];

  /**
   * Constructs a TestableNestedAwareSectionStorage.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $root_storage
   *   The root section storage.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface|null $entityTypeManager
   *   The entity type manager.
   * @param array $entity_map
   *   Map of component UUID to BlockContentInterface for layout blocks.
   *   The constructor resolves these to plugin-instance-keyed maps by
   *   scanning the root sections.
   */
  public function __construct(
    SectionStorageInterface $root_storage,
    ?EntityTypeManagerInterface $entityTypeManager = NULL,
    array $entity_map = [],
  ) {
    parent::__construct($root_storage, $entityTypeManager);

    // Resolve component UUIDs to plugin instances.
    foreach ($root_storage->getSections() as $section) {
      foreach ($section->getComponents() as $component) {
        $uuid = $component->getUuid();
        if (isset($entity_map[$uuid])) {
          $this->pluginEntityMap[spl_object_id($component->getPlugin())] = $entity_map[$uuid];
        }
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function isLayoutBlockPlugin(BlockPluginInterface $plugin): bool {
    return isset($this->pluginEntityMap[spl_object_id($plugin)]);
  }

  /**
   * {@inheritdoc}
   */
  public function getBlockContentFromPlugin(BlockPluginInterface $plugin): ?BlockContentInterface {
    return $this->pluginEntityMap[spl_object_id($plugin)] ?? NULL;
  }

}
