<?php

declare(strict_types=1);

namespace Drupal\lb_plus_section_library\Plugin\Sidebar;

use Drupal\Core\Url;
use Drupal\lb_plus\LbPlusToolTrait;
use Drupal\Component\Serialization\Json;
use Drupal\Core\Routing\CurrentRouteMatch;
use Drupal\navigation_plus\Attribute\Sidebar;
use Drupal\lb_plus\LbPlusEntityHelperTrait;
use Drupal\navigation_plus\NavigationPlusUi;
use Drupal\navigation_plus\SidebarPluginBase;
use http\Exception\InvalidArgumentException;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\layout_builder\SectionStorageInterface;
use Drupal\Core\Routing\RedirectDestinationInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\section_library\Entity\SectionLibraryTemplate;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The Section Library palette.
 *
 * The left-rail list of saved section-library templates for the Section
 * Library tool: each template is a draggable block with an optional
 * edit/delete context menu. Bound to Edit Mode and the section_library tool, so
 * it is present whenever Layout Builder editing applies to the routed entity
 * and visible while the Section Library tool is the active tool.
 */
#[Sidebar(
  id: 'section_library',
  label: new TranslatableMarkup('Section Library'),
  side: 'left',
  weight: 0,
  mode: 'edit',
  tool: 'section_library',
)]
final class SectionLibrary extends SidebarPluginBase implements ContainerFactoryPluginInterface {

  use LbPlusToolTrait;
  use StringTranslationTrait;
  use LbPlusEntityHelperTrait;

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected NavigationPlusUi $navigationPlusUi,
    protected CurrentRouteMatch $currentRouteMatch,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected RedirectDestinationInterface $destination,
    protected ModuleHandlerInterface $moduleHandler,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('navigation_plus.ui'),
      $container->get('current_route_match'),
      $container->get('entity_type.manager'),
      $container->get('redirect.destination'),
      $container->get('module_handler'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function applies(): bool {
    $entity = $this->navigationPlusUi->deriveEntityFromRoute();
    return $entity && $this->lbPlusToolApplies($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $section_storage = $this->getSectionStorage();
    $templates = SectionLibraryTemplate::loadMultiple();
    $templates_options = [
      'title' => ['#markup' => $this->t('<h4>Saved Sections</h4>')],
    ];
    foreach ($templates as $template_id => $template) {

      // Default library image.
      $img_path = $this->moduleHandler->getModule('section_library')->getPath() . '/images/default.png';
      if ($fid = $template->get('image')->target_id) {
        $file = $this->entityTypeManager->getStorage('file')->load($fid);
        $img_path = $file->getFileUri();
      }

      $icon_path = \Drupal::service('file_url_generator')->generateString($img_path);
      $templates_options[$template_id] = [
        '#type' => 'container',
        '#attributes' => [
          'id' => "$template_id",
          'class' => ['draggable-block'],
          'draggable' => 'true',
        ],
        'icon' => [
          '#type' => 'container',
          '#attributes' => [
            'class' => ['draggable-block-image'],
            'style' => ["background-image: url('$icon_path');"],
            'data-section-type' => strtolower($template->get('type')->value),
            'section_library_id' => $template_id,
          ],
        ],
        'label' => ['#markup' => "<div class='draggable-block-label'>{$template->label()}</div>"],
      ];

      $context_menu_links = [];
      if ($template->access('update')) {
        $context_menu_links['edit'] = [
          '#type' => 'link',
          '#title' => $this->t('Edit'),
          '#url' => Url::fromRoute('entity.section_library_template.edit_form', ['section_library_template' => $template_id], [
            'attributes' => [
              'class' => ['use-ajax'],
              'data-dialog-type' => 'modal',
              'data-dialog-options' => Json::encode([
                'width' => 600,
                'title' => $this->t('Edit template @label?', ['@label' => $template->label()]),
              ]),
            ],
            'query' => [
              'destination' => $this->destination->get(),
              'section_storage_type' => $section_storage->getStorageType(),
              'section_storage' => $section_storage->getStorageId(),
            ],
          ]),
        ];
      }
      if ($template->access('delete')) {
        $context_menu_links['delete'] = [
          'delete' => [
            '#type' => 'link',
            '#title' => $this->t('Delete'),
            '#url' => Url::fromRoute('entity.section_library_template.delete_form', ['section_library_template' => $template_id], [
              'attributes' => [
                'class' => ['use-ajax'],
                'data-dialog-type' => 'modal',
                'data-dialog-options' => Json::encode([
                  'width' => 600,
                  'title' => $this->t('Delete template @label?', ['@label' => $template->label()]),
                ]),
              ],
              'query' => [
                'destination' => $this->destination->get(),
                'section_storage_type' => $section_storage->getStorageType(),
                'section_storage' => $section_storage->getStorageId(),
              ],
            ]),
          ],
        ];
      }
      if (!empty($context_menu_links)) {
        $templates_options[$template_id]['context_menu'] = [
          '#theme' => 'item_list',
          '#attributes' => [
            'class' => ['np-context-menu'],
          ],
          '#items' => $context_menu_links,
        ];
      }
    }
    if (count($templates_options) === 1) {
      $templates_options['help']['#markup'] = $this->t("Save a section by hovering over the section ant then click the books icon. Save an entire page by clicking the Save to Section Library button.");
    }

    return $templates_options;
  }

  /**
   * Gets the section storage from route or entity.
   *
   * @return \Drupal\layout_builder\SectionStorageInterface
   *   The section storage.
   */
  protected function getSectionStorage(): SectionStorageInterface {
    $parameters = $this->currentRouteMatch->getParameters();
    $section_storage = $parameters->get('section_storage');
    if ($section_storage instanceof SectionStorageInterface) {
      return $section_storage;
    }

    $query_params = \Drupal::requestStack()->getCurrentRequest()->query->all();
    if (!empty($query_params['section_storage'])) {
      // The delete form passes the section storage in the query.
      [$entity_type, $entity_id] = explode('.', $query_params['section_storage'], 2);
      $entity_types = $this->entityTypeManager->getDefinitions();
      if (empty($entity_types[$entity_type])) {
        throw new InvalidArgumentException('Invalid section storage type.');
      }
      $entity = $this->entityTypeManager->getStorage($entity_type)->load($entity_id);
      // @todo Ugh, hidden dependency on edit+. The tempstore needs to be moved out of LB and Edit+.
      $entity = \Drupal::service('edit_plus.tempstore_repository')->get($entity);
    }
    else {
      $entity = $this->navigationPlusUi->deriveEntityFromRoute();
    }

    return $this->getSectionStorageForEntity($entity);
  }

}
