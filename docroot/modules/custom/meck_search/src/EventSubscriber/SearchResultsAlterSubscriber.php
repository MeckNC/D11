<?php
/*
 * @file
 * Contains \Drupal\meck_search\EventSubscriber\SearchResultsAlterSubscriber.
 */

namespace Drupal\meck_search\EventSubscriber;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Plugin\Field\FieldType\AssetItem;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\image\Entity\ImageStyle;
use Drupal\media\MediaInterface;
use Drupal\node\NodeInterface;
use Drupal\search_api\Event\ProcessingResultsEvent;
use Drupal\search_api\Event\SearchApiEvents;
use Drupal\search_api\Utility\Utility;
use Drupal\search_api_solr\Event\PostCreateIndexDocumentsEvent;
use Drupal\search_api_solr\Event\PostFieldMappingEvent;
use Drupal\search_api_solr\Event\SearchApiSolrEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Mecklenburg Search event subscriber.
 */
class SearchResultsAlterSubscriber implements EventSubscriberInterface {

  /**
   * Drupal\Core\Entity\EntityTypeManagerInterface definition.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Drupal\Core\Render\RendererInterface definition.
   *
   * @var \Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * Constructs a new SearchResultsAlterSubscriber object.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, RendererInterface $renderer) {
    $this->entityTypeManager = $entity_type_manager;
    $this->renderer = $renderer;
  }

  /**
   * Processing results event handler.
   *
   * @param \Drupal\search_api\Event\ProcessingResultsEvent $event
   *   Response event.
   */
  public function departmentListingProcessingResults(ProcessingResultsEvent $event) {
    $results = $event->getResults();
    $resultItems = $results->getResultItems();

    $uuids = [];
    foreach ($resultItems as $key => $result) {
      $uuid = $result->getField('name')->getValues()[0] . ':' . $result->getField('field_department_url_1')->getValues()[0];
      if (in_array($uuid, $uuids)) {
        unset($resultItems[$key]);
      }
      else {
        $uuids[] = $uuid;
      }
    }

    $results->setResultItems($resultItems);
  }

  /**
   * Post field mapping event handler.
   *
   * @param \Drupal\search_api_solr\Event\PostFieldMappingEvent $event
   *   Response event.
   */
  public function solrSearchFieldMappingAlter(PostFieldMappingEvent $event) {
    $fields = $event->getFieldMapping();
    $fields['hash'] = 'hash';
    $event->setFieldMapping($fields);
  }

  /**
   * Post create index documents event handler.
   *
   * @param \Drupal\search_api_solr\Event\PostCreateIndexDocumentsEvent $event
   *   Response event.
   */
  public function postCreateIndexDocuments(PostCreateIndexDocumentsEvent $event) {

    $documents = $event->getSolariumDocuments();
    foreach ($documents as $document_key => $document) {

      if (!is_object($document) || !method_exists($document, 'getFields')) {
        \Drupal::logger('meck_search_solr_debug')->error('Skipping invalid Solr document object in SearchResultsAlterSubscriber. Document key: @document_key.', [
          '@document_key' => (string) $document_key,
        ]);
        unset($documents[$document_key]);
        continue;
      }

      $fields = $document->getFields();

      // Skip documents that are not from the content index.
      if (($fields['index_id'] ?? NULL) !== 'content') {
        continue;
      }

      // \Drupal::logger('meck_search_solr_debug_fields')->info('id' .'<pre>'. print_r($fields['id'], TRUE) . '</pre> index id <pre>'. print_r($fields['index_id'], TRUE)  .'</pre>');
      if (empty($fields['id'])) {
        \Drupal::logger('meck_search_solr_debug')->error('Skipping Solr document in SearchResultsAlterSubscriber because required id field is missing. Document key: @document_key, fields: @fields', [
          '@document_key' => (string) $document_key,
          '@fields' => implode(', ', array_keys($fields)),
        ]);
        unset($documents[$document_key]);
        continue;
      }

      try {
        // Process MID → DAM embed URL mapping once per document,
        // regardless of whether the target url fields already exist.
        // ss_mid   = field_image:entity:mid (node image)
        // ss_mid_1 = field_department:entity:field_image:entity:mid (department term image)
        // ss_field_image_url_name = field_image:entity:name
        // ss_field_department_image_url_name = field_department:entity:field_image:entity:name
        $mid_to_url_field_map = [
          'ss_mid'   => 'ss_field_image_url_name',
          'ss_mid_1' => 'ss_field_department_image_url_name',
        ];

        $image_style_map = [
          'ss_mid' => '277x177',
          'ss_mid_1' => '1048x360'
        ];

        foreach ($mid_to_url_field_map as $mid_field => $url_field) {
          $mid = $fields[$mid_field] ?? NULL;
          if (is_array($mid)) {
            $mid = reset($mid);
          }
          if (empty($mid) || !is_numeric($mid)) {
            continue;
          }
          $embed_url = $this->buildDamEmbedUrlFromMid((int) $mid, $image_style_map[$mid_field]);
          if ($embed_url !== NULL) {
            $document->setField($url_field, $embed_url);
          }
        }
      }
      catch (\Exception $e){
        \Drupal::logger('meck_search_solr_debug')->error('Error processing Solr document in SearchResultsAlterSubscriber. Document key: @document_key, fields: @fields, error: @error', [
          '@document_key' => (string) $document_key,
          '@fields' => implode(', ', array_keys($fields)),
          '@error' => $e->getMessage(),
        ]);
      }
      // Load the node if it has an address field.
      $node = NULL;
      if (array_key_exists('ss_field_address', $fields) || array_key_exists('ss_field_event_address', $fields)) {
        $node = $this->loadNodeFromSolrDocumentId($fields['id']);
      }
      // Alter data for address fields and facility category fields.
      foreach ($fields as $field => $value) {
        try {
          if ($field === 'ss_field_address') {
            $this->alterAddressField($document, $node,'ss_field_address', 'field_address');
            continue;
          }
          if ($field === 'ss_field_event_address') {
            $this->alterAddressField($document,  $node,'ss_field_event_address', 'field_event_address');
            continue;
          }
          if ($field === 'its_field_facility_category') {
            $this->alterFacilityCategoryParentFields($document, $fields, $value);
          }
        }
        catch (\Exception $e) {
          \Drupal::logger('meck_search_solr_debug')->error('Failed altering Solr document field "@field". Document key: @document_key, Solr id: @id, error: @message', [
            '@field' => $field,
            '@document_key' => (string) $document_key,
            '@id' => (string) $fields['id'],
            '@message' => $e->getMessage(),
          ]);
          continue;
        }
      }
    }
    $event->setSolariumDocuments($documents);
  }


  /**
   * Builds a Acquia DAM embed URL by loading the media entity from a media ID.
   *
   * The embed URL format is:
   * https://{domain}/content/{external_id}/web/{filename}
   *
   * @param int $mid
   *   The media entity ID.
   * @param string $image_style
   *   The image style to use.
   *
   * @return string|null
   *   The embed URL or NULL if not available or not a DAM media type.
   */
  protected function buildDamEmbedUrlFromMid(int $mid, string $image_style): ?string {
    static $cache = [];
    if (array_key_exists($mid, $cache)) {
      return $cache[$mid];
    }
    $media = $this->entityTypeManager->getStorage('media')->load($mid);
    if (!$media instanceof MediaInterface) {
      return $cache[$mid] = NULL;
    }
    if ($media->bundle() != 'acquia_dam_image') {
      return $cache[$mid] = NULL;
    }
    try {
      $asset_field = $media->get(MediaSourceField::SOURCE_FIELD_NAME)->first();
      if (!$asset_field instanceof AssetItem) {
        return $cache[$mid] = NULL;
      }
      $asset_uri = "acquia-dam://{$asset_field->asset_id}/{$asset_field->version_id}";
      $image_style_data = ImageStyle::load($image_style);
      if (!$image_style_data) {
        return $cache[$mid] = NULL;
      }
      $styled_url = $image_style_data->buildUrl($asset_uri);
      \Drupal::logger('meck_search_media_url')->debug('[buildDamEmbedUrlFromMid] MID @mid: @url', [
        '@mid' => $mid,
        '@url' => $styled_url,
      ]);
      return $cache[$mid] = $styled_url;
    }
    catch (\Exception $e) {
      \Drupal::logger('meck_search')->error('[buildDamEmbedUrlFromMid] Error for MID @mid: @message', [
        '@mid'     => $mid,
        '@message' => $e->getMessage(),
      ]);
      return $cache[$mid] = NULL;
    }
  }


  /**
   * Builds a formatted address string from a node address field and sets it
   * on the Solr document.
   *
   * @param object $document
   *   The Solarium document.
   * @param \Drupal\node\NodeInterface|null $node
   *   The pre-loaded node entity, or NULL if it could not be loaded.
   * @param string $solr_field
   *   The Solr field to update (e.g. 'ss_field_address').
   * @param string $node_field
   *   The Drupal node field to read from (e.g. 'field_address').
   */
  protected function alterAddressField(object $document, ?NodeInterface $node, string $solr_field, string $node_field): void {


    if (!$node || !$node->hasField($node_field) || $node->get($node_field)->isEmpty()) {
      return;
    }

    $addressField = $node->get($node_field)->first();
    $parts = [
      $addressField->get('address_line1')->getValue(),
      $addressField->get('address_line2')->getValue(),
      $addressField->get('locality')->getValue(),
      $addressField->get('administrative_area')->getValue(),
      $addressField->get('postal_code')->getValue(),
    ];
    $address = implode(', ', array_filter($parts));
    if ($address !== '') {
      $document->setField($solr_field, $address);
    }
  }


  /**
   * Adds facility category parent metadata to the Solr document.
   *
   * @param object $document
   *   The Solarium document.
   * @param array $fields
   *   Current Solr document fields.
   * @param mixed $value
   *   Facility category term id value.
   */
  protected function alterFacilityCategoryParentFields(object $document, array $fields, $value): void {
    $tid = is_array($value) ? reset($value) : $value;
    if (empty($tid) || !is_numeric($tid)) {
      return;
    }

    $uuid = $this->normalizeSolrSingleValue($fields['ss_uuid_5'] ?? '');
    $name = $this->normalizeSolrSingleValue($fields['ss_name_1'] ?? '');
    $highlight = $this->normalizeSolrSingleValue($fields['ss_field_meck_highlight_1'] ?? '');

    $parents = $this->entityTypeManager->getStorage('taxonomy_term')->loadParents((int) $tid);
    $term = reset($parents);

    if ($term) {
      $uuid = $term->uuid();
      $name = $term->label();

      if ($term->hasField('field_meck_highlight') && !$term->get('field_meck_highlight')->isEmpty()) {
        $highlight = (string) ($term->get('field_meck_highlight')->value ?? '');
      }
    }

    // Avoid pushing NULL or arrays into Solr string/sort fields.
    $uuid = (string) $uuid;
    $name = (string) $name;
    $highlight = (string) $highlight;

    $document->setField('ss_parent_uuid', $uuid);
    $document->setField('sort_X3b_en_parent_uuid', $uuid);
    $document->setField('sort_X3b_und_parent_uuid', $uuid);

    $document->setField('ss_parent_name_2', $name);
    $document->setField('sort_X3b_en_parent_name', $name);
    $document->setField('sort_X3b_und_parent_name', $name);

    $document->setField('ss_parent_field_meck_highlight', $highlight);
    $document->setField('sort_X3b_en_parent_field_meck_highlight', $highlight);
    $document->setField('sort_X3b_und_parent_field_meck_highlight', $highlight);
  }

  /**
   * Loads a node from a Search API Solr document id.
   *
   * @param string $solr_document_id
   *   The Solr document id.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The node, or NULL if it cannot be loaded.
   */
  protected function loadNodeFromSolrDocumentId(string $solr_document_id): ?\Drupal\node\NodeInterface {
    try {
      [, $drupal_id] = Utility::splitCombinedId($solr_document_id);
      [$entity_id] = explode(':', $drupal_id, 2);
    }
    catch (\Throwable $exception) {
      \Drupal::logger('meck_search_solr_debug')->error('Unable to parse Solr document id "@id". Error: @message', [
        '@id' => $solr_document_id,
        '@message' => $exception->getMessage(),
      ]);

      return NULL;
    }

    if (empty($entity_id) || !is_numeric($entity_id)) {
      return NULL;
    }

    $node = $this->entityTypeManager->getStorage('node')->load((int) $entity_id);

    return $node instanceof \Drupal\node\NodeInterface ? $node : NULL;
  }

  /**
   * Normalizes a Solr field value to a single scalar value.
   *
   * @param mixed $value
   *   Solr field value.
   *
   * @return string
   *   Normalized scalar string.
   */
  protected function normalizeSolrSingleValue($value): string {
    if (is_array($value)) {
      $value = reset($value);
    }

    if (is_array($value)) {
      return json_encode($value) ?: '';
    }

    return is_scalar($value) || $value === NULL ? (string) $value : '';
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      SearchApiEvents::PROCESSING_RESULTS . '.views_department_listing' => ['departmentListingProcessingResults'],
      SearchApiSolrEvents::POST_CREATE_INDEX_DOCUMENTS => ['postCreateIndexDocuments'],
      SearchApiSolrEvents::POST_FIELD_MAPPING => ['solrSearchFieldMappingAlter'],
    ];
  }

}
