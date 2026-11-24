<?php

namespace Drupal\lb_plus;

use Drupal\layout_builder\Section;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\layout_builder\SectionComponent;
use Drupal\block_content\BlockContentInterface;
use Drupal\layout_builder\SectionListInterface;
use Drupal\layout_builder\SectionStorageInterface;

/**
 * Interface for nested-aware section storage.
 *
 * This interface extends SectionStorageInterface and provides O(1) access to
 * blocks and sections anywhere in the layout tree, including nested layouts.
 *
 * Key design principles:
 * - getSections()/getSection() always operate at ROOT (for core compatibility)
 * - Use getSectionFor()/getSectionsFor() to access nested levels
 * - Bubbling is EXPLICIT via bubbleChangesToRoot() - NOT automatic
 * - Single wrapper: all operations use the same internal entity cache
 * - Unified TreeIndex: all UUIDs stored in single map, type inferred from path
 */
interface NestedSectionStorageInterface extends SectionStorageInterface {

  /**
   * Gets a component by UUID from anywhere in the tree.
   *
   * This is the primary method for accessing blocks. It uses the TreeIndex
   * for O(1) lookup regardless of nesting depth.
   *
   * @param string $uuid
   *   The block component UUID.
   *
   * @return \Drupal\layout_builder\SectionComponent|null
   *   The component, or NULL if not found.
   */
  public function getComponent(string $uuid): ?SectionComponent;

  /**
   * Gets a section by UUID from anywhere in the tree.
   *
   * Sections have UUIDs added by lb_plus via third-party settings.
   *
   * @param string $uuid
   *   The section UUID.
   *
   * @return \Drupal\layout_builder\Section|null
   *   The section, or NULL if not found.
   */
  public function getSectionByUuid(string $uuid): ?Section;

  /**
   * Gets the Section containing or identified by a UUID.
   *
   * For block UUIDs: Returns the section that CONTAINS the block.
   * For section UUIDs: Returns that section itself.
   *
   * Use this when you need to add/remove components from a section.
   *
   * @param string $uuid
   *   The UUID of a block or section.
   *
   * @return \Drupal\layout_builder\Section|null
   *   The section, or NULL if not found.
   */
  public function getSectionFor(string $uuid): ?Section;

  /**
   * Gets a SectionListInterface for operating on sections.
   *
   * The behavior differs based on the UUID type:
   * - Section UUID: Returns the section list CONTAINING this section.
   *   Use for adding/removing sibling sections.
   * - Block UUID (layout block): Returns the sections INSIDE this layout block.
   *   Use for adding sections to a nested layout.
   *
   * @param string $uuid
   *   The UUID of a section or layout block.
   *
   * @return \Drupal\layout_builder\SectionListInterface|null
   *   The section list, or NULL if not found (or not a layout block for
   *   block UUIDs).
   */
  public function getSectionsFor(string $uuid): ?SectionListInterface;

  /**
   * Gets a block_content entity by block UUID.
   *
   * This is a convenience method for getting the block_content entity of a
   * layout block. The entity is retrieved from the traversal cache, ensuring
   * the same instance is returned on repeated calls.
   *
   * @param string $block_uuid
   *   The UUID of the layout block component.
   *
   * @return \Drupal\block_content\BlockContentInterface|null
   *   The block_content entity, or NULL if not found or not a layout block.
   */
  public function getBlockContentEntity(string $block_uuid): ?BlockContentInterface;

  /**
   * Gets the block_content entity containing an item (parent layout block).
   *
   * This is a convenience method that gets the entity of the layout block
   * that CONTAINS the specified item. For example, if you have a text block
   * inside a layout block, this returns the layout block's entity.
   *
   * @param string $uuid
   *   The UUID of a block or section.
   *
   * @return \Drupal\block_content\BlockContentInterface|null
   *   The block_content entity, or NULL if at root or not found.
   */
  public function getEntityFor(string $uuid): ?BlockContentInterface;

  /**
   * Gets the tree index (lookup table).
   *
   * The index maps all UUIDs (block and section) to their paths, enabling
   * O(1) lookups. Use TreeIndexInterface::isBlock() or isSection() to
   * determine the type of an item.
   *
   * @return \Drupal\lb_plus\TreeIndexInterface
   *   The tree index.
   */
  public function getTreeIndex(): TreeIndexInterface;

  /**
   * Gets the path to any item by UUID.
   *
   * Works for both block and section UUIDs. The type can be determined from:
   * - Path length parity: odd = section, even = block
   * - TreeIndex::getType() or isBlock()/isSection()
   *
   * @param string $uuid
   *   The UUID of a block or section.
   *
   * @return array|null
   *   The path array, or NULL if not found.
   */
  public function getPath(string $uuid): ?array;

  /**
   * Checks if a block is a layout block (has nested sections).
   *
   * @param string $uuid
   *   The block UUID.
   *
   * @return bool
   *   TRUE if the block is a layout block.
   */
  public function isLayoutBlock(string $uuid): bool;

  /**
   * Gets the nested context for a UUID (block or section).
   *
   * Parses a TreeIndex path to extract the immediate parent layout block UUID
   * and the local section delta. This centralizes path-structure knowledge so
   * callers don't need to understand path internals.
   *
   * @param string $uuid
   *   The UUID of a block or section.
   *
   * @return array|null
   *   An associative array with keys:
   *   - 'layoutBlockUuid': The immediate parent layout block UUID.
   *   - 'localDelta': The section delta within the parent layout block.
   *   Returns NULL if the item is at root level or not found.
   */
  public function getNestedContext(string $uuid): ?array;

  /**
   * Returns a scoped view of this storage for a specific layout block.
   *
   * When scoped, getSections()/getSection()/count() and mutation methods
   * operate relative to the specified layout block instead of root.
   * This enables core/contrib forms using delta-based access to work
   * transparently with nested layouts.
   *
   * @param string|null $layoutBlockUuid
   *   The layout block UUID to scope to, or NULL for root.
   *
   * @return static
   *   A new instance scoped to the specified block. If already scoped
   *   to the same UUID, returns $this.
   */
  public function forLayoutBlock(?string $layoutBlockUuid): static;

  /**
   * Gets the current layout block scope.
   *
   * @return string|null
   *   The layout block UUID this storage is scoped to, or NULL if at root.
   */
  public function getLayoutBlockScope(): ?string;

  /**
   * Gets the root (unwrapped) section storage.
   *
   * Use this when you need direct access to the underlying storage,
   * for example when passing to core Layout Builder code.
   *
   * @return \Drupal\layout_builder\SectionStorageInterface
   *   The root section storage.
   */
  public function getRootStorage(): SectionStorageInterface;

  /**
   * Bubbles changes from nested levels to root.
   *
   * This serializes modified block_content entities back into their parent
   * component configurations, working up through the tree to root.
   *
   * IMPORTANT: This method must be called EXPLICITLY before saving to tempstore
   * when nested changes have been made. There is NO auto-bubbling.
   *
   * This replaces the current updateSectionStorage() pattern:
   *
   * BEFORE:
   *   $section_storage = $this->sectionStorageHandler->updateSectionStorage(
   *     $section_storage, $nested_storage_path, $current_section_storage
   *   );
   *
   * AFTER:
   *   $section_storage->bubbleChangesToRoot();
   *   $this->layoutBuilderTempstore->set($section_storage);
   */
  public function bubbleChangesToRoot(): void;

  /**
   * Invalidates the internal caches, forcing rebuild on next access.
   *
   * Call this if you've made structural changes to the layout (adding/removing
   * sections or blocks) that would affect the TreeIndex.
   */
  public function invalidateCache(): void;

  /**
   * Extracts the block_content entity from a block plugin.
   *
   * This is useful when you have a block plugin and need to access its
   * underlying block_content entity (for InlineBlock plugins).
   *
   * NOTE: This creates a NEW deserialized entity each time it's called.
   * For cached access (same instance guarantee), use getBlockContentEntity()
   * which uses the traversal cache.
   *
   * @param \Drupal\Core\Block\BlockPluginInterface $plugin
   *   The block plugin.
   *
   * @return \Drupal\block_content\BlockContentInterface|null
   *   The block_content entity, or NULL if not applicable (not an InlineBlock).
   */
  public function getBlockContentFromPlugin(BlockPluginInterface $plugin): ?BlockContentInterface;

  /**
   * Checks if a block plugin is a layout block (has nested sections).
   *
   * @param \Drupal\Core\Block\BlockPluginInterface $plugin
   *   The block plugin.
   *
   * @return bool
   *   TRUE if the block has nested sections.
   */
  public function isLayoutBlockPlugin(BlockPluginInterface $plugin): bool;

  /**
   * Gets all sections including nested ones.
   *
   * Returns all sections across all nesting levels in the layout tree.
   * Uses TreeIndex internally for efficient traversal.
   *
   * @return \Drupal\layout_builder\Section[]
   *   Array of all sections in the layout tree.
   */
  public function getAllSections(): array;

  /**
   * Maps context ID to parent entity context when moving field blocks.
   *
   * When a field block is moved into a nested layout, its context needs to
   * be remapped to reference the parent entity. This method finds the correct
   * context ID for the parent entity.
   *
   * @param string $original_context_id
   *   The original context ID (e.g., 'layout_builder.entity').
   *
   * @return string|null
   *   The mapped context ID, or the original if no mapping needed.
   */
  public function mapContextToParentEntity(string $original_context_id): ?string;

  /**
   * Maps context back to layout_builder.entity context.
   *
   * When a field block is moved from a nested layout back to root level,
   * this remaps its context back to 'layout_builder.entity'.
   *
   * @param string $original_context_id
   *   The context ID to map.
   *
   * @return string
   *   The mapped context ID ('layout_builder.entity' if applicable).
   */
  public function mapContextBackToLbEntity(string $original_context_id): string;

  /**
   * Gets the current section storage for settings/context lookups.
   *
   * When editing a nested layout block, the "current" storage is the
   * block_content entity's storage (for retrieving settings like promoted
   * blocks). When editing at the root level, it's the main storage itself.
   *
   * @param string|null $layoutBlockUuid
   *   The UUID of the layout block being edited, or NULL for root level.
   *
   * @return \Drupal\layout_builder\SectionStorageInterface
   *   The section storage to use for settings lookups.
   */
  public function getCurrentSectionStorage(?string $layoutBlockUuid = NULL): \Drupal\layout_builder\SectionStorageInterface;

  /**
   * Checks whether the storage has unsaved changes that need persisting.
   *
   * @return bool
   *   TRUE if the storage has been modified since the last save.
   */
  public function isDirty(): bool;

  /**
   * Marks the storage as having unsaved changes.
   */
  public function markDirty(): void;

}
