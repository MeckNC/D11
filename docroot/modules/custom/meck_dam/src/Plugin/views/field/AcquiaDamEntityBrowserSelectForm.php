<?php

declare(strict_types=1);

namespace Drupal\meck_dam\Plugin\views\field;

use Drupal\acquia_dam\AssetRepository;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\KeyValueStore\KeyValueStoreExpirableInterface;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\Render\ViewsRenderPipelineMarkup;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
/**
 * Entity browser select field for Acquia DAM remote assets.
 *
 * @ViewsField("meck_dam_entity_browser_select")
 */
class AcquiaDamEntityBrowserSelectForm extends FieldPluginBase {

  /**
   * The request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The entity browser selection storage.
   *
   * @var \Drupal\Core\KeyValueStore\KeyValueStoreExpirableInterface
   */
  protected $selectionStorage;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Acquia DAM asset repository.
   *
   * @var \Drupal\acquia_dam\AssetRepository
   */
  protected $assetRepository;
  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    $instance = parent::create($container, $configuration, $plugin_id, $plugin_definition);
    $instance->requestStack = $container->get('request_stack');
    $instance->selectionStorage = $container->get('entity_browser.selection_storage');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->assetRepository = $container->get('acquia_dam.asset_repository');
    return $instance;
  }

  /**
   * Returns the row ID for checkboxes.
   *
   * @param \Drupal\views\ResultRow $row
   *   The current row.
   *
   * @return string
   *   The row ID in format "acquia_dam_asset_id:ASSET_ID".
   */
  public function getRowId(ResultRow $row): string {
    $entity = $row->_entity ?? NULL;
    if (!$entity) {
      return '';
    }

    $asset_id = $entity->id();
    if ($asset_id === '') {
      return '';
    }
    try {
      $media_ids = $this->assetRepository->find([$asset_id]);

      if (empty($media_ids)) {
        $media_ids = $this->assetRepository->import([$asset_id]);
      }

      $mid = (int) reset($media_ids);
      if ($mid <= 0) {
        return '';
      }

      return 'media:' . $mid;
    }
    catch (\Throwable $e) {
      \Drupal::logger('meck_dam')->error('Failed to resolve DAM asset @asset_id to media for Entity Browser. @message', [
        '@asset_id' => $asset_id,
        '@message' => $e->getMessage(),
      ]);
      return '';
    }
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $row_id = $this->getRowId($values);
    if (empty($row_id)) {
      return ViewsRenderPipelineMarkup::create('');
    }
    return ViewsRenderPipelineMarkup::create(
      '<!--form-item-' . $this->options['id'] . '--' . $row_id . '-->'
    );
  }

  /**
   * {@inheritdoc}
   */
  public function viewsForm(&$render) {
    if (empty($this->view->result)) {
      return;
    }

    $render[$this->options['id']]['#tree'] = TRUE;
    $render[$this->options['id']]['#printed'] = TRUE;

    $cardinality = $this->getCardinality();

    foreach ($this->view->result as $row) {
      $row_id = $this->getRowId($row);
      if (empty($row_id)) {
        continue;
      }

      $render[$this->options['id']][$row_id] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Select item'),
        '#title_display' => 'invisible',
        '#return_value' => $row_id,
        '#attributes' => ['name' => "entity_browser_select[$row_id]"],
        '#default_value' => NULL,
      ];

      if ($cardinality === 1) {
        $render[$this->options['id']][$row_id]['#type'] = 'radio';
        $render[$this->options['id']][$row_id]['#attributes'] = ['name' => 'entity_browser_select'];
        $render[$this->options['id']][$row_id]['#parents'] = ['entity_browser_select'];
        $render[$this->options['id']][$row_id]['#value'] = FALSE;
      }
    }

    $render['entity_browser_select_form_metadata'] = [
      'cardinality' => ['#type' => 'hidden', '#value' => $cardinality],
      'use_field_cardinality' => ['#type' => 'hidden', '#value' => 0],
      '#tree' => TRUE,
    ];

    $render['view']['#cache']['tags'][] = 'config:entity_browser.settings';
  }

  /**
   * Gets cardinality from entity browser widget context.
   */
  protected function getCardinality(): ?int {
    $currentRequest = $this->requestStack->getCurrentRequest();
    if ($currentRequest && $currentRequest->query->has('uuid')) {
      $uuid = $currentRequest->query->get('uuid');
      if ($storage = $this->selectionStorage->get($uuid)) {
        return $storage['widget_context']['cardinality'] ?? NULL;
      }
    }
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function query() {}

  /**
   * {@inheritdoc}
   */
  public function clickSortable() {
    return FALSE;
  }

}
