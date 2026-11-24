<?php

namespace Drupal\lb_plus\Controller;

use Drupal\Core\Url;
use Drupal\Core\Database\Database;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\RemoveCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\lb_plus\LbPlusRebuildTrait;
use Drupal\lb_plus\LbPlusSettingsTrait;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\layout_builder\SectionComponent;
use Drupal\Core\Layout\LayoutPluginManager;
use Drupal\Core\Block\BlockManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Drupal\lb_plus\Dropzones as DropzonesService;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\layout_builder\Plugin\Block\FieldBlock;
use Drupal\Core\Plugin\ContextAwarePluginAssignmentTrait;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Drupal\layout_builder\Context\LayoutBuilderContextTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Returns responses for Layout Builder + routes.
 */
class DropZones extends ControllerBase {

  use LbPlusRebuildTrait;
  use LbPlusSettingsTrait;
  use LayoutBuilderContextTrait;
  use ContextAwarePluginAssignmentTrait;

  public function __construct(
    protected UuidInterface $uuid,
    protected EventDispatcherInterface $eventDispatcher,
    protected DropzonesService $dropzones,
    protected BlockManagerInterface $blockManager,
    protected LayoutPluginManager $layoutManager,
    protected LayoutTempstoreRepositoryInterface $layoutTempstoreRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('uuid'),
      $container->get('event_dispatcher'),
      $container->get('lb_plus.dropzones'),
      $container->get('plugin.manager.block'),
      $container->get('plugin.manager.core.layout'),
      $container->get('layout_builder.tempstore_repository'),
    );
  }

  /**
   * Move section.
   *
   * Stores the updated position after a section has been moved and reordered.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request containing:
   *   - section_uuid: UUID of the section being moved
   *   - preceding_section_uuid: UUID of section to place after, or 'last'
   *   - reference_section_uuid: A valid section UUID to identify the dest section list.
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage (automatically wrapped as NestedSectionStorageInterface).
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   The layout builder UI with the section in its new position.
   */
  public function moveSection(Request $request, SectionStorageInterface $section_storage) {
    try {
      $transaction = Database::getConnection()->startTransaction();

      // Get section info from JS.
      $section_uuid = $request->request->get('section_uuid');
      $preceding_section_uuid = $request->request->get('preceding_section_uuid');
      $reference_section_uuid = $request->request->get('reference_section_uuid');

      // Get the section being moved.
      $section = $section_storage->getSectionByUuid($section_uuid);
      if (!$section) {
        throw new \InvalidArgumentException("Section $section_uuid not found.");
      }

      // Get source and destination section lists.
      $source_section_list = $section_storage->getSectionsFor($section_uuid);
      $dest_section_list = $section_storage->getSectionsFor($reference_section_uuid);

      // Remove the section from its source position.
      $source_delta = $this->dropzones->findSectionDeltaInList($source_section_list, $section_uuid);
      $source_section_list->removeSection($source_delta);

      // Calculate destination delta.
      if ($preceding_section_uuid === 'last') {
        $dest_delta = count($dest_section_list->getSections());
      }
      else {
        $dest_delta = $this->dropzones->findSectionDeltaInList($dest_section_list, $preceding_section_uuid);
      }

      // Insert the section at destination.
      $dest_section_list->insertSection($dest_delta, $section);

      // Invalidate cache (structure changed).
      $section_storage->invalidateCache();
      $this->layoutTempstoreRepository->set($section_storage);

      // Build response - derive layout block UUID for correct DOM targeting.
      $context = $section_storage->getNestedContext($section_uuid);
      $layoutBlockUuid = $context['layoutBlockUuid'] ?? NULL;

      return $this->rebuildLayout($section_storage, $layoutBlockUuid);
    }
    catch (\Exception $e) {
      if (isset($transaction)) {
        $transaction->rollBack();
      }
      throw $e;
    }
  }

  /**
   * Add empty section.
   *
   * Creates a new empty section in the layout.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage (automatically wrapped as NestedSectionStorageInterface).
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   The layout builder UI with the new section.
   */
  public function addEmptySection(Request $request, SectionStorageInterface $section_storage) {
    // Get the section placement info from JS.
    $preceding_section = $request->request->get('preceding_section');
    $reference_section = $request->request->get('reference_section');
    $layout_block_uuid = $request->request->get('layout_block_uuid');

    // Build destination compatible with getOrCreateSection().
    $destination = [
      'type' => 'section',
      'preceding_section' => $preceding_section,
      'reference_section' => $reference_section,
      'layout_block_uuid' => $layout_block_uuid,
    ];

    [$section, $section_delta] = $this->dropzones->getOrCreateSection($section_storage, $destination);
    $this->layoutTempstoreRepository->set($section_storage);
    $response = $this->rebuildLayout($section_storage, $layout_block_uuid);

    $uuid = $section->getThirdPartySetting('lb_plus', 'uuid');
    $response->addCommand(new InvokeCommand('', 'LBPlusChangeLayout', [$uuid]));

    return $response;
  }

  /**
   * Place block.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request.
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage (automatically wrapped as NestedSectionStorageInterface).
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   The layout builder UI with the updated block placement.
   *
   * @throws \Drupal\Component\Plugin\Exception\ContextException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function placeBlock(Request $request, SectionStorageInterface $section_storage) {
    // Get the block information from JS.
    $block_info = $request->request->all('place_block');
    if (empty($block_info)) {
      throw new \InvalidArgumentException('Missing block placement info.');
    }

    $destination = $block_info['destination'];

    // Ensure we have a valid destination type.
    if (!in_array($destination['type'], ['region', 'section'])) {
      throw new \InvalidArgumentException('Invalid destination type.');
    }

    [$section, $section_delta] = $this->dropzones->getOrCreateSection($section_storage, $destination);

    // Set default region for section-type placements.
    if ($destination['type'] !== 'region') {
      $destination['region'] = $section->getDefaultRegion();
    }

    // Create and place the block.
    $block_plugin = $this->dropzones->createBlockPlugin($block_info['plugin_id'], $section_storage);
    $this->dropzones->createBlockContent($block_plugin);
    $component = $this->dropzones->insertBlock($destination, $block_plugin, $section);

    $this->layoutTempstoreRepository->set($section_storage);

    // Determine layout block UUID for response.
    // For 'region' type, get it from the section UUID.
    // For 'section' type, use the layout_block_uuid from destination.
    $layoutBlockUuid = $destination['layout_block_uuid'] ?? NULL;
    if (!$layoutBlockUuid && ($destination['type'] === 'region')) {
      $context = $section_storage->getNestedContext($destination['section']);
      $layoutBlockUuid = $context['layoutBlockUuid'] ?? NULL;
    }

    // Ensure that we resolve a layout block if we are actually in one.
    $nested_context = $section_storage->getNestedContext($component->getUuid());
    if (!empty($nested_context)) {
      $layoutBlockUuid = $nested_context['layoutBlockUuid'] ?? NULL;
    }

    // Build the response.
    $response = $this->rebuildLayout($section_storage, $layoutBlockUuid);

    // If placing a layout block, trigger edit mode for the new layout block.
    if ($section_storage->isLayoutBlockPlugin($block_plugin)) {
      $edit_url = Url::fromRoute('lb_plus.contextual_link.layout_block.edit', [
        'section_storage_type' => $section_storage->getStorageType(),
        'section_storage' => $section_storage->getStorageId(),
        'block_uuid' => $component->getUuid(),
      ])->toString();
      $response->addCommand(new InvokeCommand(NULL, 'LBPlusEditLayout', [$edit_url]));
    }

    return $response;
  }

  /**
   * Move block.
   *
   * Moves an existing block from one place on the page to another.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The current request containing:
   *   - block_uuid: UUID of the block being moved
   *   - dest_section_uuid: UUID of destination section (for region type)
   *   - dest_region: Destination region name
   *   - preceding_block_uuid: Block to insert after, or null/empty for first
   *   - preceding_section_uuid: Section to insert before, or 'last' (for section type)
   *   - reference_section_uuid: Section UUID to identify dest section list (for section type)
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage (automatically wrapped as NestedSectionStorageInterface).
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   The updated layout builder.
   */
  public function moveBlock(Request $request, SectionStorageInterface $section_storage) {
    try {
      $transaction = Database::getConnection()->startTransaction();

      // Get the block information from JS.
      $block_info = $request->request->all('place_block');
      if (empty($block_info)) {
        throw new \InvalidArgumentException('Missing block placement info.');
      }

      $destination = $block_info['destination'];

      // Ensure we have a valid destination type.
      if (!in_array($destination['type'], ['region', 'section'])) {
        throw new \InvalidArgumentException('Invalid block destination type');
      }

      $block_uuid = $destination['block_uuid'] ?? NULL;
      if (empty($block_uuid)) {
        throw new \InvalidArgumentException('Missing block_uuid.');
      }

      $component = $section_storage->getComponent($block_uuid);
      if (!$component) {
        throw new \InvalidArgumentException("Block $block_uuid not found.");
      }

      // Get source layout block UUID.
      $source_section = $section_storage->getSectionFor($block_uuid);
      $source_context = $section_storage->getNestedContext($block_uuid);
      $source_layout_block_uuid = $source_context['layoutBlockUuid'] ?? NULL;

      // Remove from source section.
      $source_section->removeComponent($block_uuid);

      // Determine destination section and layout block UUID.
      $dest_layout_block_uuid = NULL;
      if ($destination['type'] === 'section') {
        // Creating a new section for the block.
        [$dest_section, $dest_section_delta] = $this->dropzones->getOrCreateSection($section_storage, $destination);
        $component->setRegion($dest_section->getDefaultRegion());
        if (is_null($dest_section->getLayoutId())) {
          throw new \InvalidArgumentException('Please configure a default layout for this section.');
        }
        // For new section, get layout block UUID from destination.
        $dest_layout_block_uuid = $destination['layout_block_uuid'] ?? NULL;
      }
      else {
        // Moving to existing section.
        $dest_section_uuid = $destination['dest_section_uuid'] ?? NULL;
        if (empty($dest_section_uuid)) {
          throw new \InvalidArgumentException('Missing dest_section_uuid for region placement.');
        }

        $dest_section = $section_storage->getSectionByUuid($dest_section_uuid);
        if (!$dest_section) {
          throw new \InvalidArgumentException("Destination section $dest_section_uuid not found.");
        }

        $dest_region = $destination['dest_region'] ?? NULL;
        if (empty($dest_region)) {
          throw new \InvalidArgumentException('Missing dest_region for region placement.');
        }
        $component->setRegion($dest_region);

        // Get destination layout block UUID from section path.
        $dest_context = $section_storage->getNestedContext($dest_section_uuid);
        $dest_layout_block_uuid = $dest_context['layoutBlockUuid'] ?? NULL;
      }

      // Handle FieldBlock context remapping for cross-storage moves.
      $changing_storage = $source_layout_block_uuid !== $dest_layout_block_uuid;
      $block = $component->getPlugin();
      $configuration = $block->getConfiguration();

      if ($block instanceof FieldBlock && $changing_storage && !empty($configuration['context_mapping']['entity'])) {
        if (empty($dest_layout_block_uuid)) {
          // Moving from nested to root - map back to layout_builder.entity.
          $configuration['context_mapping']['entity'] = $section_storage->mapContextBackToLbEntity($configuration['context_mapping']['entity']);
        }
        else {
          // Moving to nested - map to parent entity context.
          $configuration['context_mapping']['entity'] = $section_storage->mapContextToParentEntity($configuration['context_mapping']['entity']);
        }
        $component = new SectionComponent($component->getUuid(), $component->getRegion(), $configuration);
      }

      // Place the block in its new location.
      $preceding_block_uuid = $destination['preceding_block_uuid'] ?? NULL;
      if (!empty($preceding_block_uuid) && $preceding_block_uuid !== 'null' && $preceding_block_uuid !== 'undefined') {
        $dest_section->insertAfterComponent($preceding_block_uuid, $component);
      }
      else {
        $dest_section->insertComponent(0, $component);
      }

      // Invalidate cache (structure changed).
      $section_storage->invalidateCache();
      $this->layoutTempstoreRepository->set($section_storage);

      $response = new AjaxResponse();
      $response->addCommand(new RemoveCommand('[data-drupal-messages]'));

      $layout = [
        '#type' => 'layout_builder_plus',
        '#section_storage' => $section_storage,
      ];

      $selector = '#layout-builder';
      if ($dest_layout_block_uuid) {
        $layout['#layout_block_uuid'] = $dest_layout_block_uuid;
        $selector = "[data-nested-storage-uuid='$dest_layout_block_uuid']";
        if ($changing_storage) {
          // Remove the moved block from DOM if it was moved from page to nested.
          $response->addCommand(new RemoveCommand("[data-block-uuid='$block_uuid']"));
        }
      }

      $response->addCommand(new ReplaceCommand($selector, $layout));
      return $response;
    }
    catch (\Exception $e) {
      if (isset($transaction)) {
        $transaction->rollBack();
      }
      throw $e;
    }
  }

}
