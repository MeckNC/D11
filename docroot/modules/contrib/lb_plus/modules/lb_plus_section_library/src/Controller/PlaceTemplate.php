<?php

declare(strict_types=1);

namespace Drupal\lb_plus_section_library\Controller;

use Drupal\layout_builder\Section;
use Drupal\lb_plus\LbPlusRebuildTrait;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\section_library\DeepCloningTrait;
use Symfony\Component\HttpFoundation\Request;
use Drupal\lb_plus\NestedSectionStorageInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\lb_plus\SectionStorage\NestedAwareSectionStorage;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\section_library\Entity\SectionLibraryTemplateInterface;

/**
 * Place Template.
 */
final class PlaceTemplate extends ControllerBase {

  use DeepCloningTrait;
  use LbPlusRebuildTrait;

  /**
   * The nested-aware section storage wrapper.
   *
   * Set during __invoke() for use in cloneNestedSections().
   */
  protected NestedSectionStorageInterface $storage;

  public function __construct(
    protected UuidInterface $uuidGenerator,
    protected LayoutTempstoreRepositoryInterface $tempstoreRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('uuid'),
      $container->get('layout_builder.tempstore_repository'),
    );
  }

  /**
   * Places a section library template into the layout.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object containing query parameters:
   *   - referenceSection: UUID of a section to determine the section list.
   *   - precedingSection: UUID of section to insert before, or 'last'.
   *   - layoutBlockUuid: (optional) UUID of layout block for empty nested layouts.
   * @param \Drupal\section_library\Entity\SectionLibraryTemplateInterface $section_library_template
   *   The section library template to place.
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   An AJAX response to rebuild the layout.
   */
  public function __invoke(Request $request, SectionLibraryTemplateInterface $section_library_template, SectionStorageInterface $section_storage) {
    // Wrap the storage to get nested-aware capabilities.
    $this->storage = NestedAwareSectionStorage::wrap($section_storage);

    $parameters = $request->query->all();
    $reference_section = $parameters['section'] ?? '';
    $preceding_section = $parameters['precedingSection'] ?? 'last';
    $layout_block_uuid = $parameters['layoutBlockUuid'] ?? '';

    // Get the section list at the correct level.
    $section_list = $this->getSectionList($reference_section, $layout_block_uuid);

    // Find the section delta.
    if ($preceding_section === 'last') {
      $section_delta = count($section_list->getSections());
    }
    else {
      $section_delta = $this->findSectionDelta($section_list, $preceding_section);
    }

    // Clone the Section Library Section(s).
    $sections = $section_library_template->get('layout_section')->getValue();
    $reversed_sections = array_reverse($sections);
    foreach ($reversed_sections as $section) {
      $current_section = $section['section'];
      $cloned_section = $this->cloneNestedSections($current_section);
      $section_list->insertSection($section_delta, $cloned_section);
    }

    // Bubble changes and save to tempstore.
    $this->storage->bubbleChangesToRoot();
    $this->tempstoreRepository->set($this->storage);

    // Get the layout block UUID for proper DOM targeting.
    $layoutBlockUuid = NULL;
    if (!empty($reference_section)) {
      $context = $this->storage->getNestedContext($reference_section);
      $layoutBlockUuid = $context['layoutBlockUuid'] ?? NULL;
    }
    elseif (!empty($layout_block_uuid)) {
      $layoutBlockUuid = $layout_block_uuid;
    }

    return $this->rebuildLayout($this->storage, $layoutBlockUuid);
  }

  /**
   * Gets the section list at the appropriate level.
   *
   * @param string $reference_section
   *   UUID of a section to determine the section list.
   * @param string $layout_block_uuid
   *   UUID of a layout block (for empty nested layouts).
   *
   * @return \Drupal\layout_builder\SectionListInterface
   *   The section list.
   */
  protected function getSectionList(string $reference_section, string $layout_block_uuid) {
    // If we have a reference section, use it to find the section list.
    if (!empty($reference_section)) {
      $section_list = $this->storage->getSectionsFor($reference_section);
      if ($section_list) {
        return $section_list;
      }
    }

    // If we have a layout block UUID (empty nested layout), get its sections.
    if (!empty($layout_block_uuid)) {
      $section_list = $this->storage->getSectionsFor($layout_block_uuid);
      if ($section_list) {
        return $section_list;
      }
    }

    // Fall back to root storage.
    return $this->storage;
  }

  /**
   * Finds the delta of a section by UUID.
   *
   * @param \Drupal\layout_builder\SectionListInterface $section_list
   *   The section list to search.
   * @param string $uuid
   *   The section UUID to find.
   *
   * @return int
   *   The section delta.
   */
  protected function findSectionDelta($section_list, string $uuid): int {
    foreach ($section_list->getSections() as $delta => $section) {
      if ($section->getThirdPartySetting('lb_plus', 'uuid') === $uuid) {
        return (int) $delta;
      }
    }
    // If not found, append at the end.
    return count($section_list->getSections());
  }

  /**
   * Clone nested sections.
   *
   * Recursively clones a section and all its components, including any
   * nested layout blocks and their sections.
   *
   * @param \Drupal\layout_builder\Section $current_section
   *   The current section.
   *
   * @return \Drupal\layout_builder\Section
   *   The cloned section with new UUIDs.
   */
  protected function cloneNestedSections(Section $current_section): Section {
    foreach ($current_section->getComponents() as $uuid => $component) {
      $block_plugin = $component->getPlugin();
      if ($this->storage->isLayoutBlockPlugin($block_plugin)) {
        $block_content = $this->storage->getBlockContentFromPlugin($block_plugin);
        if ($block_content && $block_content->hasField('layout_builder__layout')) {
          // Get nested sections from the block_content's layout field.
          $layout_field = $block_content->get('layout_builder__layout');
          $nested_sections = $layout_field->getSections();

          // Clone each nested section.
          $cloned_nested_sections = [];
          foreach ($nested_sections as $delta => $nested_section) {
            $cloned_nested_sections[$delta] = $this->cloneNestedSections($nested_section);
          }

          // Update the layout field with cloned sections.
          $layout_field->setValue($cloned_nested_sections);

          // Serialize the updated block_content back into the configuration.
          $configuration = $block_plugin->getConfiguration();
          $configuration['block_serialized'] = serialize($block_content);
          $component->setConfiguration($configuration);
        }
      }
    }

    $current_section_array = $current_section->toArray();
    $cloned_section = new Section(
      $current_section->getLayoutId(),
      $current_section->getLayoutSettings(),
      $current_section->getComponents(),
      $current_section_array['third_party_settings']
    );

    $deep_cloned_section = $this->cloneAndReplaceSectionComponents($cloned_section);
    $section_uuid = $this->uuidGenerator->generate();
    $deep_cloned_section->setThirdPartySetting('lb_plus', 'uuid', $section_uuid);

    return $deep_cloned_section;
  }

}
