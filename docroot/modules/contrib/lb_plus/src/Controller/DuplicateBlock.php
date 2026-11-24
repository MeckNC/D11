<?php

namespace Drupal\lb_plus\Controller;

use Drupal\lb_plus\Dropzones;
use Drupal\layout_builder\Section;
use Drupal\lb_plus\LbPlusRebuildTrait;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Block\BlockPluginInterface;
use Drupal\layout_builder\SectionComponent;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\Plugin\Block\InlineBlock;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for duplicating blocks in Layout Builder.
 */
class DuplicateBlock extends ControllerBase {

  use LbPlusRebuildTrait;

  /**
   * Constructs a DuplicateBlock controller.
   *
   * @param \Drupal\layout_builder\LayoutTempstoreRepositoryInterface $tempstoreRepository
   *   The layout tempstore repository.
   * @param \Drupal\lb_plus\Dropzones $dropzones
   *   The dropzones service.
   * @param \Drupal\Component\Uuid\UuidInterface $uuid
   *   The UUID generator.
   */
  public function __construct(
    protected UuidInterface $uuid,
    protected Dropzones $dropzones,
    protected LayoutTempstoreRepositoryInterface $tempstoreRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('uuid'),
      $container->get('lb_plus.dropzones'),
      $container->get('layout_builder.tempstore_repository'),
    );
  }

  /**
   * Duplicates a block.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   * @param string $uuid
   *   The UUID of the block to duplicate.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   An AJAX response to rebuild the layout.
   */
  public function duplicate(SectionStorageInterface $section_storage, string $uuid) {
    $component = $section_storage->getComponent($uuid);
    if (!$component) {
      throw new NotFoundHttpException("Block with UUID $uuid not found.");
    }

    $section = $section_storage->getSectionFor($uuid);
    if (!$section) {
      throw new NotFoundHttpException("Section for block $uuid not found.");
    }

    // Clone the block and its configuration.
    $block_plugin = $component->getPlugin();
    $configuration = $block_plugin->getConfiguration();
    $this->cloneBlock($block_plugin, $configuration);

    // Create cloned component and insert after the original.
    $cloned_component = new SectionComponent(
      $this->uuid->generate(),
      $component->getRegion(),
      ['id' => $block_plugin->getPluginId()],
      $component->get('additional')
    );
    $cloned_component->setConfiguration($configuration);
    $section->insertAfterComponent($component->getUuid(), $cloned_component);

    $this->tempstoreRepository->set($section_storage);

    // Derive layout block UUID for the response (for proper DOM targeting).
    $context = $section_storage->getNestedContext($uuid);
    $layoutBlockUuid = $context['layoutBlockUuid'] ?? NULL;

    return $this->rebuildAndClose($section_storage, $layoutBlockUuid);
  }

  /**
   * Clones a block and its nested content.
   *
   * Recursively traverses nested layouts and clones blocks, then updates
   * the plugin configuration.
   *
   * @param \Drupal\Core\Block\BlockPluginInterface $block_plugin
   *   The block plugin to clone.
   * @param array $configuration
   *   The plugin configuration (modified by reference).
   */
  protected function cloneBlock(BlockPluginInterface $block_plugin, array &$configuration): void {
    if ($block_plugin instanceof InlineBlock) {
      // Create a block_content clone using static method.
      $block_content = NestedAwareSectionStorage::extractBlockContent($block_plugin);
      $cloned_block_content = $block_content->createDuplicate();

      if (NestedAwareSectionStorage::pluginIsLayoutBlock($block_plugin)) {
        // Duplicate all the nested entities within the layouts.
        $cloned_sections = [];
        foreach ($block_content->layout_builder__layout->getSections() as $delta => $original_section) {
          $cloned_sections[$delta] = $this->cloneSection($original_section);
        }
        $cloned_block_content->layout_builder__layout->setValue($cloned_sections);
      }

      $configuration['block_serialized'] = serialize($cloned_block_content);
    }
  }

  /**
   * Clones a section and all its components.
   *
   * @param \Drupal\layout_builder\Section $section
   *   The section to clone.
   *
   * @return \Drupal\layout_builder\Section
   *   The deep cloned section.
   */
  protected function cloneSection(Section $section): Section {
    $components = $section->getComponents();
    foreach ($components as $component_uuid => $component) {
      $block_plugin = $component->getPlugin();
      $configuration = $block_plugin->getConfiguration();
      $this->cloneBlock($block_plugin, $configuration);

      // Replace the component with the cloned one.
      $cloned_component = new SectionComponent(
        $this->uuid->generate(),
        $component->getRegion(),
        ['id' => $block_plugin->getPluginId()],
        $component->get('additional')
      );
      $cloned_component->setConfiguration($configuration);
      $section->insertAfterComponent($component_uuid, $cloned_component);
      $section->removeComponent($component_uuid);
    }

    return $section;
  }

}
