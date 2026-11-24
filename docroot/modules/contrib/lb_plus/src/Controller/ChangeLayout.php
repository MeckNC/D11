<?php

namespace Drupal\lb_plus\Controller;

use Drupal\Core\Url;
use Drupal\lb_plus\Dropzones;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\layout_builder\Section;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Ajax\AjaxHelperTrait;
use Drupal\lb_plus\LbPlusRebuildTrait;
use Drupal\Core\Ajax\CloseDialogCommand;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\Core\Layout\LayoutPluginManagerInterface;
use Drupal\layout_builder\LayoutBuilderHighlightTrait;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\layout_builder\Context\LayoutBuilderContextTrait;
use Drupal\layout_builder\LayoutTempstoreRepositoryInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Controller for changing section layouts in Layout Builder.
 */
class ChangeLayout implements ContainerInjectionInterface {

  use AjaxHelperTrait;
  use LbPlusRebuildTrait;
  use StringTranslationTrait;
  use LayoutBuilderContextTrait;
  use LayoutBuilderHighlightTrait;

  /**
   * Constructs a ChangeLayout controller.
   *
   * @param \Drupal\layout_builder\LayoutTempstoreRepositoryInterface $layoutTempstoreRepository
   *   The layout tempstore repository.
   * @param \Drupal\Core\Layout\LayoutPluginManagerInterface $layoutManager
   *   The layout plugin manager.
   * @param \Drupal\lb_plus\Dropzones $dropzones
   *   The dropzones service.
   */
  public function __construct(
    protected Dropzones $dropzones,
    protected LayoutPluginManagerInterface $layoutManager,
    protected LayoutTempstoreRepositoryInterface $layoutTempstoreRepository,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('lb_plus.dropzones'),
      $container->get('plugin.manager.core.layout'),
      $container->get('layout_builder.tempstore_repository'),
    );
  }

  /**
   * Choose a layout plugin for this section.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   * @param string $section_uuid
   *   The UUID of the section to change layout for.
   *
   * @return array
   *   A render array of layout options.
   */
  public function chooseLayout(SectionStorageInterface $section_storage, string $section_uuid): array {

    $section = $section_storage->getSectionByUuid($section_uuid);
    if (!$section) {
      throw new NotFoundHttpException("Section with UUID $section_uuid not found.");
    }

    $items = [];
    $definitions = $this->layoutManager->getFilteredDefinitions('layout_builder', $this->getPopulatedContexts($section_storage), ['section_storage' => $section_storage]);
    foreach ($definitions as $plugin_id => $definition) {
      $item = [
        '#type' => 'link',
        '#title' => [
          'icon' => $definition->getIcon(60, 80, 1, 3),
          'label' => [
            '#type' => 'container',
            '#children' => $definition->getLabel(),
          ],
        ],
        '#url' => Url::fromRoute('lb_plus.js.configure_changed_layout', [
          'section_storage_type' => $section_storage->getStorageType(),
          'section_storage' => $section_storage->getStorageId(),
          'section_uuid' => $section_uuid,
          'plugin_id' => $plugin_id,
        ]),
      ];
      if ($this->isAjax()) {
        $item['#attributes']['class'][] = 'use-ajax';
        $item['#attributes']['data-dialog-type'][] = 'dialog';
        $item['#attributes']['data-dialog-renderer'][] = 'off_canvas';
      }
      $items[$plugin_id] = $item;
    }

    // Get the section delta for the highlight ID.
    $section_path = $section_storage->getPath($section_uuid);
    $section_delta = end($section_path);

    $output['layouts'] = [
      '#theme' => 'item_list__layouts',
      '#items' => $items,
      '#attributes' => [
        'class' => [
          'layout-selection',
        ],
        'data-layout-builder-target-highlight-id' => $this->sectionAddHighlightId($section_delta),
      ],
    ];

    return $output;
  }

  /**
   * Change and configure new layout.
   *
   * @param \Drupal\layout_builder\SectionStorageInterface $section_storage
   *   The section storage.
   * @param string $section_uuid
   *   The UUID of the section to change layout for.
   * @param string $plugin_id
   *   The layout plugin ID to change to.
   *
   * @return \Drupal\Core\Ajax\AjaxResponse
   *   Saves and displays the section in the new layout, closes the layout
   *   options dialog, and then opens the section configuration modal.
   */
  public function changeAndConfigureNewLayout(SectionStorageInterface $section_storage, string $section_uuid, string $plugin_id): AjaxResponse {
    $section = $section_storage->getSectionByUuid($section_uuid);
    if (!$section) {
      throw new NotFoundHttpException("Section with UUID $section_uuid not found.");
    }

    // Get the section list containing this section.
    $section_list = $section_storage->getSectionsFor($section_uuid);
    if (!$section_list) {
      throw new NotFoundHttpException("Section list for section $section_uuid not found.");
    }

    // Find the section delta within the section list.
    $section_delta = $this->dropzones->findSectionDeltaInList($section_list, $section_uuid);

    // Recreate the section with the new layout.
    $layout_plugin = $this->layoutManager->createInstance($plugin_id);
    $third_party_settings = [];
    foreach ($section->getThirdPartyProviders() as $provider) {
      $third_party_settings[$provider] = $section->getThirdPartySettings($provider);
    }

    // Place the blocks in the main region of the new layout.
    $default_region = $layout_plugin->getPluginDefinition()->getDefaultRegion();
    $components = $section->getComponents();
    foreach ($components as $component) {
      $component->setRegion($default_region);
    }

    $new_section = new Section($plugin_id, $layout_plugin->getConfiguration(), $components, $third_party_settings);
    $section_list->insertSection($section_delta, $new_section);
    $section_list->removeSection($section_delta + 1);

    $this->layoutTempstoreRepository->set($section_storage);

    // Derive layout block UUID for the response (for proper DOM targeting).
    $context = $section_storage->getNestedContext($section_uuid);
    $layoutBlockUuid = $context['layoutBlockUuid'] ?? NULL;

    $response = $this->rebuildLayout($section_storage, $layoutBlockUuid);
    $response->addCommand(new CloseDialogCommand('.ui-dialog-content'));
    $new_uuid = $new_section->getThirdPartySetting('lb_plus', 'uuid');
    $response->addCommand(new InvokeCommand('', 'LBPlusConfigureSection', [$new_uuid]));

    return $response;
  }

}
