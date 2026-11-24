<?php

namespace Drupal\lb_plus\EventSubscriber;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Access\AccessibleInterface;
use Drupal\block_content\BlockContentInterface;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Drupal\block_content\Event\BlockContentGetDependencyEvent;
use Drupal\layout_builder\EventSubscriber\SetInlineBlockDependency as CoreSetInlineBlockDependency;

/**
 * Set inline block dependency.
 *
 * Extends Drupal core's SetInlineBlockDependency to provide recursive
 * dependency resolution for nested layout blocks. Instead of stopping
 * at the immediate parent Layout Block, it follows the dependency chain all the
 * way to the main entity (usually a Node or Page Variant).
 *
 * This ensures that nested inline blocks inherit access permissions from the
 * main entity rather than intermediate Layout Blocks.
 *
 * @see \Drupal\layout_builder\EventSubscriber\SetInlineBlockDependency
 *
 * @internal
 *   Tagged services are internal.
 */
class SetInlineBlockDependency extends CoreSetInlineBlockDependency {

  /**
   * Maximum recursion depth to prevent infinite loops.
   */
  const MAX_RECURSION_DEPTH = 10;

  /**
   * Handles the BlockContentEvents::BLOCK_CONTENT_GET_DEPENDENCY event.
   *
   * @param \Drupal\block_content\Event\BlockContentGetDependencyEvent $event
   *   The event.
   */
  public function onGetDependency(BlockContentGetDependencyEvent $event) {
    if ($dependency = $this->getRecursiveInlineBlockDependency($event->getBlockContentEntity())) {
      $event->setAccessDependency($dependency);
    }
  }

  /**
   * Gets the recursive access dependency of an inline block.
   *
   * Follows the dependency chain recursively until it finds the main entity
   * (e.g., a Node), rather than stopping at an intermediate Layout Block.
   *
   * @param \Drupal\block_content\BlockContentInterface $block_content
   *   The block content entity.
   * @param array $visited
   *   Array of already visited block IDs to prevent circular references.
   * @param int $depth
   *   Current recursion depth.
   *
   * @return \Drupal\Core\Access\AccessibleInterface|null
   *   The main entity that should be used for access dependency, or NULL
   *   if no dependency can be determined.
   */
  protected function getRecursiveInlineBlockDependency(
    BlockContentInterface $block_content,
    array $visited = [],
    int $depth = 0,
  ): ?AccessibleInterface {

    if ($depth >= self::MAX_RECURSION_DEPTH) {
      \Drupal::logger('lb_plus')->warning(
        'Maximum recursion depth reached while resolving dependency for block @id',
        ['@id' => $block_content->id()]
      );
      return NULL;
    }

    $block_id = $block_content->id();
    if (in_array($block_id, $visited)) {
      \Drupal::logger('lb_plus')->warning(
        'Circular reference detected in dependency chain for block @id. Chain: @chain',
        ['@id' => $block_id, '@chain' => implode(' -> ', $visited)]
      );
      return NULL;
    }

    $visited[] = $block_id;

    $core_dependency = $this->getInlineBlockDependency($block_content);

    if (!$core_dependency) {
      return NULL;
    }

    // If the core dependency is layout-compatible AND is a block_content
    // entity, it's likely a Layout Block that might have its own parent.
    if ($this->isLayoutCompatibleEntity($core_dependency) && $core_dependency instanceof BlockContentInterface) {
      $recursive_dependency = $this->getRecursiveInlineBlockDependency($core_dependency, $visited, $depth + 1);
      if ($recursive_dependency) {
        return $recursive_dependency;
      }
    }

    return $core_dependency;
  }

  /**
   * Overrides LayoutEntityHelperTrait->getEntitySections.
   *
   * Makes the dependency setting aware of sections in nested layouts.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The layout builder enabled entity.
   *
   * @return array|\Drupal\layout_builder\Section[]
   *   All sections within this entity.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function getEntitySections(EntityInterface $entity) {
    $section_storage = $this->getSectionStorageForEntity($entity);
    if (!$section_storage) {
      return [];
    }

    // Wrap the storage to get nested-aware capabilities.
    $section_storage = NestedAwareSectionStorage::wrap($section_storage);

    return $section_storage->getAllSections();
  }

}
