<?php

declare(strict_types=1);

namespace Drupal\lb_plus;

use Drupal\Core\Render\Element;
use Drupal\layout_builder\Section;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\lb_plus\Event\PlaceBlockEvent;
use Drupal\layout_builder\SectionComponent;
use Drupal\Core\Block\BlockManagerInterface;
use Drupal\layout_builder\SectionListInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\Core\Plugin\ContextAwarePluginAssignmentTrait;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\layout_builder\Context\LayoutBuilderContextTrait;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Common functionality for LB based dropzones.
 */
final class Dropzones {

  use LbPlusSettingsTrait;
  use StringTranslationTrait;
  use LayoutBuilderContextTrait;
  use ContextAwarePluginAssignmentTrait;

  /**
   * Constructs a Dropzones object.
   */
  public function __construct(
    protected UuidInterface $uuid,
    protected BlockManagerInterface $blockManager,
    protected ModuleHandlerInterface $moduleHandler,
    protected EventDispatcherInterface $eventDispatcher,
    protected LayoutPluginManagerInterface $layoutManager,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Create block plugin.
   *
   * @param string $block_plugin_id
   *   The inline block plugin ID.
   * @param \Drupal\layout_builder\SectionStorageInterface $current_section_storage
   *   The current section storage.
   *
   * @return object
   *   The block plugin instance.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  public function createBlockPlugin(string $block_plugin_id, SectionStorageInterface $current_section_storage) {
    // Ensure we have a valid block plugin ID.
    $block_definitions = $this->blockManager->getDefinitions();
    if (empty($block_definitions[$block_plugin_id])) {
      throw new \InvalidArgumentException('Invalid block_plugin_id');
    }

    // Create a block to place.
    $block_plugin = $this->blockManager->createInstance($block_plugin_id);

    // Add context mapping to the configuration. Field blocks especially expect
    // context mapping.
    $configuration = $block_plugin->getConfiguration();
    $contexts = $this->getPopulatedContexts($current_section_storage);
    $assigned_context_element = $this->addContextAssignmentElement($block_plugin, $contexts);
    foreach (Element::children($assigned_context_element) as $key) {
      $configuration['context_mapping'][$key] = $assigned_context_element[$key]['#value'];
    }
    if (!empty($configuration['context_mapping']) && empty($configuration['context_mapping']['entity']) && array_key_exists('entity', $configuration['context_mapping'])) {
      // Multiple context options are available, but I think we always want the
      // layout_builder.entity context here if there's no default set.
      $configuration['context_mapping']['entity'] = 'layout_builder.entity';
    }
    $block_plugin->setConfiguration($configuration);

    return $block_plugin;
  }

  /**
   * Create block content.
   *
   * @param object $block_plugin
   *   The inline block plugin instance.
   *
   * @return \Drupal\Core\Entity\EntityInterface
   *   The block plugin entity instance.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function createBlockContent($block_plugin) {

    [$block_plugin_id, $bundle] = explode(':', $block_plugin->getPluginId());
    $configuration = $block_plugin->getConfiguration();

    if ($block_plugin_id === 'inline_block') {
      // Create a block content entity with placeholder content.
      $block_content = $this->entityTypeManager->getStorage('block_content')->create([
        'type' => $bundle,
        'reusable' => FALSE,
      ]);
      foreach ($block_content as $field) {
        if ($field->getFieldDefinition()->getFieldStorageDefinition()->isBaseField()) {
          continue;
        }
        if ($this->moduleHandler->moduleExists('field_sample_value')) {
          \Drupal::service('field_sample_value.generator')->populateWithSampleValue($field);
        }
        else {
          $field->generateSampleItems();
        }
      }
      $configuration['block_serialized'] = serialize($block_content);

      // @todo File a core patch to change InlineBlock's view_mode to default.
      $configuration['view_mode'] = _navigation_plus_get_view_mode($block_content, $configuration['view_mode']);
    }

    $configuration['label_display'] = 0;
    $block_plugin->setConfiguration($configuration);
    $this->eventDispatcher->dispatch(new PlaceBlockEvent($block_plugin), PlaceBlockEvent::class);

    return $block_content;
  }

  /**
   * Insert block.
   *
   * Inserts a block into section storage.
   *
   * @param array $destination
   *   An array of block destination parameters.
   * @param object $block_plugin
   *   The block plugin instance.
   * @param mixed $section
   *   The section.
   *
   * @return \Drupal\layout_builder\SectionComponent
   *   The inserted component.
   */
  public function insertBlock(array $destination, object $block_plugin, mixed $section): SectionComponent {
    // Ensure we have a valid region.
    if ($destination['type'] === 'region' && empty($section->getLayout()->getPluginDefinition()->getRegions()[$destination['region']])) {
      throw new \InvalidArgumentException($destination['region'] . ' is an invalid region to place block.');
    }
    // Add the new block to the section.
    $component = new SectionComponent($this->uuid->generate(), $destination['region'], ['id' => $block_plugin->getPluginId()]);
    $component->setConfiguration($block_plugin->getConfiguration());

    if (!empty($destination['preceding_block_uuid']) && $destination['preceding_block_uuid'] !== 'undefined') {
      $section->insertAfterComponent($destination['preceding_block_uuid'], $component);
    }
    else {
      // Insert to first place.
      $section->insertComponent(0, $component);
    }
    return $component;
  }

  /**
   * Gets an existing section or creates a new one using NestedSectionStorageInterface.
   *
   * This method uses the TreeIndex-based approach for O(1) section lookups,
   * working at any nesting level without requiring nested_storage_path.
   *
   * @param \Drupal\lb_plus\NestedSectionStorageInterface $storage
   *   The nested-aware section storage.
   * @param array $destination
   *   The destination array from JS containing:
   *   - type: 'region' or 'section'
   *   - section: Section UUID (for 'region' type)
   *   - preceding_section: Section UUID to insert before, or 'last' (for 'section' type)
   *   - reference_section: A valid section UUID to determine the section list (for 'section' type)
   *   - layout_block_uuid: The parent layout block UUID (for empty nested layouts)
   *
   * @return array
   *   [$section, $sectionDelta] - The section and its delta within its section list.
   *
   * @throws \InvalidArgumentException
   *   If section cannot be found or created.
   */
  public function getOrCreateSection(NestedSectionStorageInterface $storage, array $destination): array {
    if ($destination['type'] === 'region') {
      // Placing in existing section - look up by UUID.
      $section_uuid = $destination['section'];
      $section = $storage->getSectionByUuid($section_uuid);
      if (!$section) {
        throw new \InvalidArgumentException("Section with UUID $section_uuid not found.");
      }

      // Get the section delta from the section's path.
      $section_path = $storage->getPath($section_uuid);
      $section_delta = end($section_path);

      return [$section, $section_delta];
    }

    // Type === 'section': Creating a new section.
    // Use reference_section to determine which section list we're operating on.
    $reference_uuid = $destination['reference_section'] ?? '';
    $layout_block_uuid = $destination['layout_block_uuid'] ?? '';

    // Handle empty section list case.
    if (empty($reference_uuid)) {
      if (!empty($layout_block_uuid)) {
        // Empty nested layout - use layout block UUID to get the section list.
        $section_list = $storage->getSectionsFor($layout_block_uuid);
        if (!$section_list) {
          throw new \InvalidArgumentException("Could not find section list for layout block $layout_block_uuid.");
        }
        $delta = 0;
      }
      elseif (($destination['preceding_section'] ?? '') === 'last') {
        // Blank page at root level - use root storage directly.
        $section_list = $storage;
        $delta = 0;
      }
      else {
        throw new \InvalidArgumentException("Missing reference_section for section placement.");
      }
    }
    else {
      $section_list = $storage->getSectionsFor($reference_uuid);
      if (!$section_list) {
        throw new \InvalidArgumentException("Could not find section list for reference section $reference_uuid.");
      }

      // Determine insertion delta.
      if (($destination['preceding_section'] ?? '') === 'last') {
        $delta = count($section_list->getSections());
      }
      else {
        // Find the delta of the preceding section.
        $preceding_uuid = $destination['preceding_section'];
        $delta = $this->findSectionDeltaInList($section_list, $preceding_uuid);
      }
    }

    // Create and insert new section.
    $layout_settings = $this->getLbPlusSetting($storage, 'default_section');
    $section = new Section($layout_settings['layout_plugin'], $layout_settings);
    $section->setThirdPartySetting('lb_plus', 'uuid', $this->uuid->generate());
    $section_list->insertSection($delta, $section);

    // Invalidate tree index since structure changed.
    $storage->invalidateCache();

    return [$section, $delta];
  }

  /**
   * Finds the delta of a section by UUID within a section list.
   *
   * @param \Drupal\layout_builder\SectionListInterface $section_list
   *   The section list to search.
   * @param string $uuid
   *   The section UUID to find.
   *
   * @return int
   *   The section delta.
   *
   * @throws \InvalidArgumentException
   *   If the section is not found.
   */
  public function findSectionDeltaInList(SectionListInterface $section_list, string $uuid): int {
    foreach ($section_list->getSections() as $delta => $section) {
      if ($section->getThirdPartySetting('lb_plus', 'uuid') === $uuid) {
        return (int) $delta;
      }
    }
    throw new \InvalidArgumentException("Section with UUID $uuid not found in section list.");
  }

}
