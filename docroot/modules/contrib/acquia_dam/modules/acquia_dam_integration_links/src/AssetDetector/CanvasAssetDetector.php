<?php

namespace Drupal\acquia_dam_integration_links\AssetDetector;

use Drupal\canvas\Entity\ComponentTreeEntityInterface;
use Drupal\canvas\Plugin\Field\FieldType\ComponentTreeItemList;
use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;

/**
 * Detects DAM asset usage in Drupal Canvas component trees.
 *
 * Only handles component_tree fields, leaving Canvas an optional dependency.
 */
final class CanvasAssetDetector extends AssetDetectorBase {

  use MediaEmbedExtractionTrait;
  use DamAssetResolverTrait;

  /**
   * List of field types supported by this detector.
   *
   * @var string[]
   */
  protected $supportedFieldTypes = [
    'component_tree',
  ];

  /**
   * Entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * CanvasAssetDetector constructor.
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
    $has_relevant_updates = $this->hasRelevantUpdates($supported_fields, $entity);

    $new_asset_ids = [];
    $old_asset_ids = [];

    foreach ($supported_fields as $field) {
      $field_name = $field->getName();

      // Scan current tree for assets to register.
      $new_asset_ids = array_merge($new_asset_ids, $this->getComponentTreeAssetIds($entity, $field_name));

      // If field has relevant updates, scan original for assets to remove.
      if (isset($entity->original) && $has_relevant_updates) {
        $old_asset_ids = array_merge($old_asset_ids, $this->getComponentTreeAssetIds($entity->original, $field_name));
      }
    }

    return [
      'asset_to_register' => $new_asset_ids,
      'assets_to_remove' => $old_asset_ids,
    ];
  }

  /**
   * Discovers DAM asset usage in a Canvas config entity.
   *
   * Config entities such as content templates keep their component tree in
   * configuration, not in a field, so they cannot go through discoverAsset().
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The config entity.
   *
   * @return array
   *   Same format as discoverAsset().
   */
  public function discoverConfigEntityAssets(EntityInterface $entity): array {
    $discovered = ['asset_to_register' => [], 'assets_to_remove' => []];
    if (!$entity instanceof ComponentTreeEntityInterface) {
      return $discovered;
    }

    $discovered['asset_to_register'] = $this->collectReferences($entity->getComponentTree());

    // EntityInterface::getOriginal() only exists from Drupal 11.2.
    $original = method_exists($entity, 'getOriginal') ? $entity->getOriginal() : ($entity->original ?? NULL);
    if ($original instanceof ComponentTreeEntityInterface) {
      $discovered['assets_to_remove'] = $this->collectReferences($original->getComponentTree());
    }

    return $discovered;
  }

  /**
   * Collects DAM asset IDs referenced by a component_tree field.
   *
   * @param \Drupal\Core\Entity\ContentEntityInterface $entity
   *   Entity to read the field from.
   * @param string $field_name
   *   Name of the component_tree field.
   *
   * @return array
   *   Referenced DAM asset IDs.
   */
  private function getComponentTreeAssetIds(ContentEntityInterface $entity, string $field_name): array {
    $component_tree = $entity->get($field_name);
    if (!$component_tree instanceof ComponentTreeItemList) {
      return [];
    }

    return $this->collectReferences($component_tree);
  }

  /**
   * Collects DAM asset IDs from a component tree.
   *
   * Reads each item's getInputs() via a flat componentTreeItemsIterator(),
   * skipping instances without resolvable inputs so tracking never breaks
   * an entity save.
   *
   * @param \Drupal\canvas\Plugin\Field\FieldType\ComponentTreeItemList $component_tree
   *   The component tree.
   *
   * @return array
   *   Referenced DAM asset IDs.
   */
  private function collectReferences(ComponentTreeItemList $component_tree): array {
    $media_ids = [];

    foreach ($component_tree->componentTreeItemsIterator() as $item) {
      try {
        $inputs = $item->getInputs();
      }
      catch (\OutOfRangeException | \UnexpectedValueException) {
        // The instance has no resolvable inputs: its Component is gone or it
        // has none yet. Neither can reference an asset; never break the save.
        continue;
      }

      foreach ($inputs ?? [] as $prop_source) {
        $media_ids = array_merge($media_ids, $this->extractFromPropSource($prop_source));
      }
    }

    return $this->resolveAssetIds($this->entityTypeManager, $media_ids);
  }

  /**
   * Extracts media IDs/UUIDs from a single component prop source.
   *
   * Handles expanded entity_reference prop sources, bare
   * ['target_id' => N] / ['target_uuid' => '...'] references, collapsed
   * scalars, and strings/formatted text holding <drupal-media> embed markup.
   *
   * @param mixed $prop_source
   *   A single entry from a component's inputs array.
   *
   * @return array
   *   Media entity IDs (numeric IDs) and/or UUIDs.
   */
  private function extractFromPropSource($prop_source): array {
    // A collapsed scalar is a numeric media id, or a string holding
    // <drupal-media> embed markup.
    if (is_string($prop_source)) {
      if (is_numeric($prop_source)) {
        return [(int) $prop_source];
      }
      return $this->parseEmbedUuids($prop_source);
    }

    if (is_int($prop_source)) {
      return [$prop_source];
    }

    if (!is_array($prop_source)) {
      return [];
    }

    // Optimized bare reference: ['target_id' => N], with no sourceType key.
    if (!isset($prop_source['sourceType']) && (isset($prop_source['target_id']) || isset($prop_source['target_uuid']))) {
      $id = $this->normalizeReferenceId($prop_source);
      return $id === NULL ? [] : [$id];
    }

    // Collapsed static prop value holding embed markup.
    if (isset($prop_source['value']) && is_string($prop_source['value'])) {
      return $this->parseEmbedUuids($prop_source['value']);
    }

    // Expanded static:entity_reference prop source targeting media.
    if (isset($prop_source['sourceType']) && $prop_source['sourceType'] === 'static:field_item:entity_reference') {
      $storage_settings = $prop_source['sourceTypeSettings']['storage'] ?? [];
      $is_media_target = is_array($storage_settings) && ($storage_settings['target_type'] ?? '') === 'media';
      $has_media_expression = str_contains($prop_source['expression'] ?? '', 'entity:media:');

      if ($is_media_target || $has_media_expression) {
        return $this->extractReferenceIds($prop_source['value'] ?? NULL);
      }
    }

    return [];
  }

  /**
   * Normalizes a static:entity_reference value into media IDs/UUIDs.
   *
   * @param mixed $value
   *   Single reference or array of references, each either a scalar id or an
   *   array with 'target_id'/'target_uuid'.
   *
   * @return array
   *   Media entity IDs (numeric IDs) and/or UUIDs.
   */
  private function extractReferenceIds($value): array {
    if ($value === NULL) {
      return [];
    }

    // A single associative ['target_id' => N] / ['target_uuid' => '...']
    // array is one reference, not a list of references.
    $references = (is_array($value) && !array_is_list($value) && (isset($value['target_id']) || isset($value['target_uuid'])))
      ? [$value]
      : (is_array($value) ? $value : [$value]);

    $media_ids = [];
    foreach ($references as $ref) {
      $id = $this->normalizeReferenceId($ref);
      if ($id !== NULL) {
        $media_ids[] = $id;
      }
    }

    return $media_ids;
  }

  /**
   * Normalizes a single reference into a media ID or UUID.
   *
   * @param mixed $ref
   *   A scalar id, or an array with 'target_id'/'target_uuid'.
   *
   * @return int|string|null
   *   The numeric media ID or UUID, or NULL if $ref is not a reference.
   */
  private function normalizeReferenceId($ref) {
    if (is_array($ref)) {
      if (isset($ref['target_uuid'])) {
        return $ref['target_uuid'];
      }
      if (isset($ref['target_id'])) {
        return (int) $ref['target_id'];
      }
      return NULL;
    }

    if (is_int($ref) || (is_string($ref) && is_numeric($ref))) {
      return (int) $ref;
    }

    return NULL;
  }

  /**
   * Parses <drupal-media> tags from HTML text to extract media UUIDs.
   *
   * @param string $text
   *   Text potentially containing embed tags.
   *
   * @return array
   *   Array of media UUIDs.
   */
  private function parseEmbedUuids(string $text): array {
    $uuids = [];

    if (stristr($text, '<drupal-media') === FALSE) {
      return $uuids;
    }

    preg_match_all($this->mediaEmbedRegex, $text, $embeds, PREG_SET_ORDER);
    foreach ($embeds as $embed) {
      $uuid = $this->extractEmbedUuid($embed[0]);
      if ($uuid !== NULL) {
        $uuids[] = $uuid;
      }
    }

    return $uuids;
  }

}
