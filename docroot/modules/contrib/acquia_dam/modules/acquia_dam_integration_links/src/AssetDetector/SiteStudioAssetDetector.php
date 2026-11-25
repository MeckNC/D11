<?php

namespace Drupal\acquia_dam_integration_links\AssetDetector;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Detects DAM asset usage in Site Studio layout canvas fields.
 *
 * DAM media reaches a canvas in two shapes: a '[media-reference:media:<uuid>]'
 * token, and the '<drupal-media data-entity-uuid="...">' markup written by the
 * DAM CKEditor plugins. Both are read from the referenced 'cohesion_layout'
 * entity's 'json_values' field. Nested reusable Components are followed via
 * their own 'layout_canvas' field.
 *
 * Assets removed by an in-place canvas edit are unlinked by
 * EnhancedIntegrationLinkRegister::retrackCohesionLayoutHosts(): the reference
 * lives in the layout entity, not the host, so the host's field value cannot
 * reveal the change, and storage clears the layout's original after save.
 *
 * @see \Drupal\acquia_dam_integration_links\EnhancedIntegrationLinkRegister::retrackCohesionLayoutHosts()
 */
final class SiteStudioAssetDetector extends AssetDetectorBase {

  use MediaEmbedExtractionTrait;
  use DamAssetResolverTrait;

  /**
   * List of field types supported by this detector.
   *
   * @var string[]
   */
  protected $supportedFieldTypes = [
    'cohesion_entity_reference_revisions',
  ];

  /**
   * Regex matching DAM/media entities embedded via Site Studio.
   *
   * @var string
   */
  protected $mediaReferenceRegex = '/\[media-reference:media:([a-z0-9-]+)\]/i';

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * SiteStudioAssetDetector constructor.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   Entity type manager service.
   */
  public function __construct(EntityTypeManagerInterface $entityTypeManager) {
    $this->entityTypeManager = $entityTypeManager;
  }

  /**
   * {@inheritdoc}
   */
  public function discoverAsset(ContentEntityInterface $entity, array $field_definitions, bool $is_title_changed): array {
    $supported_fields = $this->filterSupportedFields($field_definitions, $this->supportedFieldTypes);
    // Keep current value even without changes, so we don't drop links still
    // referenced elsewhere.
    $has_relevant_updates = $this->hasRelevantUpdates($supported_fields, $entity);

    // Separate cycle guards: old and new canvases may diverge.
    $new_visited = [];
    $old_visited = [];
    $new_asset_ids = [];
    $old_asset_ids = [];
    foreach ($supported_fields as $field) {
      foreach ($entity->get($field->getName())->referencedEntities() as $layout_entity) {
        $new_asset_ids = array_merge($new_asset_ids, $this->getAssetIdsFromLayout($layout_entity, $new_visited));
      }

      if (isset($entity->original) && $has_relevant_updates) {
        foreach ($entity->original->get($field->getName())->referencedEntities() as $layout_entity) {
          $old_asset_ids = array_merge($old_asset_ids, $this->getAssetIdsFromLayout($layout_entity, $old_visited));
        }
      }
    }

    // It can have duplicates, asset tracker will take care of those.
    return [
      'asset_to_register' => $new_asset_ids,
      'assets_to_remove' => $old_asset_ids,
    ];
  }

  /**
   * Extracts DAM asset ids from a layout canvas entity.
   *
   * Recurses into embedded Components.
   *
   * @param \Drupal\Core\Entity\EntityInterface $layout_entity
   *   The 'cohesion_layout' entity holding the canvas JSON.
   * @param array $visited
   *   Map of component content uuids already visited, keyed by uuid. Guards
   *   against cycles. Passed by reference.
   *
   * @return array
   *   Referenced DAM asset ids.
   */
  protected function getAssetIdsFromLayout(EntityInterface $layout_entity, array &$visited): array {
    if (!$layout_entity->hasField('json_values')) {
      return [];
    }

    $json_values = (string) $layout_entity->get('json_values')->value;
    if ($json_values === '') {
      return [];
    }

    $asset_ids = $this->getAssetIdsFromJson($json_values);

    foreach ($this->findComponentContentUuids($json_values) as $component_content_uuid) {
      if (isset($visited[$component_content_uuid])) {
        continue;
      }
      $visited[$component_content_uuid] = TRUE;

      $component_content_entity = $this->loadComponentContentByUuid($component_content_uuid);
      if (!$component_content_entity instanceof EntityInterface || !$component_content_entity->hasField('layout_canvas')) {
        continue;
      }

      $nested_layout = $component_content_entity->get('layout_canvas')->entity;
      if ($nested_layout instanceof EntityInterface) {
        $asset_ids = array_merge($asset_ids, $this->getAssetIdsFromLayout($nested_layout, $visited));
      }
    }

    return $asset_ids;
  }

  /**
   * Extracts DAM asset ids from a raw Site Studio canvas JSON blob.
   *
   * @param string $json_values
   *   Raw layout canvas JSON.
   *
   * @return array
   *   Referenced DAM asset ids.
   */
  protected function getAssetIdsFromJson(string $json_values): array {
    preg_match_all($this->mediaReferenceRegex, $json_values, $matches, PREG_SET_ORDER);
    $uuids = array_column($matches, 1);

    preg_match_all($this->mediaEmbedRegex, $json_values, $embeds, PREG_SET_ORDER);
    foreach ($embeds as $embed) {
      $uuid = $this->extractEmbedUuid($embed[0]);
      if ($uuid !== NULL) {
        $uuids[] = $uuid;
      }
    }

    return $this->resolveAssetIds($this->entityTypeManager, $uuids);
  }

  /**
   * Finds uuids of reusable Components embedded on a layout canvas.
   *
   * @param string $json_values
   *   Raw layout canvas JSON.
   *
   * @return string[]
   *   Unique 'component_content' entity uuids.
   */
  protected function findComponentContentUuids(string $json_values): array {
    $decoded = Json::decode($json_values);
    if (!is_array($decoded)) {
      return [];
    }

    $uuids = [];

    // Component content placed directly on the canvas.
    if (isset($decoded['canvas']) && is_array($decoded['canvas'])) {
      $iterator = new \RecursiveIteratorIterator(new \RecursiveArrayIterator($decoded['canvas']));
      foreach ($iterator as $key => $value) {
        if ($key === 'componentContentId' && !empty($value)) {
          // Anchor to the start: str_replace() would strip 'cc_' anywhere.
          $uuids[] = preg_replace('/^cc_/', '', (string) $value);
        }
      }
    }

    // Component content picked via a component form field. Scanned across the
    // whole payload: Site Studio nests these under canvas element models and
    // leaves the top-level 'model' key empty.
    $this->collectComponentContentReferences($decoded, $uuids);

    return array_values(array_unique(array_filter($uuids)));
  }

  /**
   * Recursively collects 'component_content' entity references from a model.
   *
   * @param array $data
   *   Decoded model data.
   * @param string[] $uuids
   *   Collected uuids, passed by reference.
   */
  protected function collectComponentContentReferences(array $data, array &$uuids): void {
    foreach ($data as $key => $item) {
      if ($key === 'entity'
        && is_array($item)
        && isset($item['entityType'], $item['entityUUID'])
        && $item['entityType'] === 'component_content') {
        $uuids[] = (string) $item['entityUUID'];
      }

      if (is_array($item)) {
        $this->collectComponentContentReferences($item, $uuids);
      }
    }
  }

  /**
   * Loads a component content entity by uuid.
   *
   * @param string $uuid
   *   Component content entity uuid.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   The entity, or NULL if not found or unavailable.
   */
  protected function loadComponentContentByUuid(string $uuid): ?EntityInterface {
    if (!$this->entityTypeManager->hasDefinition('component_content')) {
      return NULL;
    }

    $component_content_entities = $this->entityTypeManager->getStorage('component_content')->loadByProperties(['uuid' => $uuid]);
    $component_content = reset($component_content_entities);
    return $component_content instanceof EntityInterface ? $component_content : NULL;
  }

  /**
   * {@inheritdoc}
   */
  protected function filterSupportedFields(array $field_definitions, array $supported_field_types): array {
    $supported_fields = [];

    foreach (parent::filterSupportedFields($field_definitions, $supported_field_types) as $field) {
      $storage = $field->getFieldStorageDefinition();
      $settings = $storage->getSettings();
      if (!isset($settings['target_type']) || $settings['target_type'] !== 'cohesion_layout') {
        continue;
      }

      $supported_fields[] = $field;
    }

    return $supported_fields;
  }

}
