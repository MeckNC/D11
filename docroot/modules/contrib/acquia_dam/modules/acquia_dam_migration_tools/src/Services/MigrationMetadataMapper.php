<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Services;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\media\MediaInterface;

/**
 * Resolves Drupal media field values into Acquia DAM metadata fields.
 *
 * Reads the configured metadata mapping (stored under
 * stored_values.core_media_types.<media_type_id>.metadata_mapping) and
 * produces the fields structure expected by the DAM API upload metadata part:
 * @code
 * ['<dam_display_key>' => ['value', ...], ...]
 * @endcode
 */
class MigrationMetadataMapper {

  /**
   * Cached set of DAM display keys that are backed by a vocabulary.
   *
   * @var array|null
   */
  protected $vocabularyFields;

  /**
   * Cached DAM vocabularies keyed by display key.
   *
   * @var array
   */
  protected $vocabularyCache = [];

  /**
   * Constructs a new MigrationMetadataMapper.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager service.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $clientFactory
   *   The Acquia DAM client factory.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel service.
   * @param \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService $migrationUtilityService
   *   The migration utility service.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly LoggerChannelInterface $logger,
    private readonly AcquiaDamMigrationUtilityService $migrationUtilityService,
  ) {}

  /**
   * Builds the metadata fields array for a media entity.
   *
   * @param \Drupal\Core\Entity\EntityInterface $media
   *   The media entity.
   * @param string $media_type_id
   *   The source media type machine name.
   *
   * @return array
   *   An associative array keyed by DAM display key, each value being an
   *   array of string values. Empty when no mapping is configured or no
   *   mapped field has a value.
   */
  public function getMetadataFields(EntityInterface $media, string $media_type_id): array {
    $fields = [];

    foreach ($this->getMappingForMediaType($media_type_id) as $row) {
      $drupal_field = $row['drupal_field'] ?? '';
      $dam_field = $row['dam_field'] ?? '';

      if ($drupal_field === '' || $dam_field === '') {
        continue;
      }

      // The alt text is read from the media source field's 'alt' sub-property
      // instead of a dedicated field.
      if ($drupal_field === $this->migrationUtilityService->getAltTextField()) {
        $values = $this->filterToVocabulary($dam_field, $this->getAltTextDescriptionValues($media, 'alt'));
        if ($values !== []) {
          $fields[$dam_field] = $values;
        }
        continue;
      }

      // The description is read from the media source field's 'description'
      // sub-property instead of a dedicated field.
      if ($drupal_field === $this->migrationUtilityService->getDescriptionField()) {
        $values = $this->filterToVocabulary($dam_field, $this->getAltTextDescriptionValues($media, 'description'));
        if ($values !== []) {
          $fields[$dam_field] = $values;
        }
        continue;
      }

      if (!$media->hasField($drupal_field)) {
        continue;
      }

      $values = $this->filterToVocabulary($dam_field, $this->getFieldValues($media, $drupal_field));
      if ($values !== []) {
        $fields[$dam_field] = $values;
      }
    }

    return $fields;
  }

  /**
   * Reads the alt text of the media source field.
   *
   * @param \Drupal\Core\Entity\EntityInterface $media
   *   The media entity.
   * @param string $field_name
   *   The synthetic field name.
   *
   * @return array
   *   The alt text as a single-element string array, or an empty array when
   *   the media has no source field alt text.
   */
  protected function getAltTextDescriptionValues(EntityInterface $media, string $field_name): array {
    if (!$media instanceof MediaInterface) {
      return [];
    }

    $source_field_name = $media->getSource()->getConfiguration()['source_field'] ?? '';
    if ($source_field_name === '' || !$media->hasField($source_field_name)) {
      return [];
    }

    $source_field = $media->get($source_field_name);
    if ($source_field->isEmpty()) {
      return [];
    }

    $alt = $source_field->first()?->getValue()[$field_name] ?? '';
    return $alt === '' ? [] : [(string) $alt];
  }

  /**
   * Reads a media field's value(s) as an array of string values.
   *
   * Entity reference fields resolve to the referenced entity's label (e.g.
   * a user's name or a taxonomy term's name) rather than its target ID.
   * Scalar fields use the field's main property (e.g. 'value' for text
   * fields). Single-value fields yield a single-element array; multi-value
   * fields yield one entry per item.
   *
   * @param \Drupal\Core\Entity\EntityInterface $media
   *   The media entity.
   * @param string $field_name
   *   The field name.
   *
   * @return array
   *   The string values, or an empty array when the field has no value.
   */
  protected function getFieldValues(EntityInterface $media, string $field_name): array {
    $field = $media->get($field_name);
    $definition = $field->getFieldDefinition();

    // Entity reference fields resolve to the referenced entity's label
    // instead of the raw target ID.
    if ($definition->getType() === 'entity_reference') {
      return $this->getReferenceFieldValues($field, $definition);
    }

    $values = [];
    $main_property = $definition
      ->getFieldStorageDefinition()
      ->getMainPropertyName();

    foreach ($field->getValue() as $value) {
      $item_value = $main_property && isset($value[$main_property])
        ? $value[$main_property]
        : ($value['value'] ?? NULL);

      if ($item_value !== NULL && $item_value !== '') {
        $values[] = (string) $item_value;
      }
    }

    return $values;
  }

  /**
   * Resolves an entity reference field to its referenced entities' labels.
   *
   * Referenced entities that no longer exist are skipped.
   *
   * @param \Drupal\Core\Field\FieldItemListInterface $field
   *   The reference field.
   * @param \Drupal\Core\Field\FieldDefinitionInterface $definition
   *   The field definition.
   *
   * @return array
   *   The referenced entity labels, or an empty array when nothing resolves.
   */
  protected function getReferenceFieldValues(FieldItemListInterface $field, FieldDefinitionInterface $definition): array {
    $target_type = $definition->getSetting('target_type');
    if ($target_type === NULL || $target_type === '') {
      return [];
    }

    $storage = $this->entityTypeManager->getStorage($target_type);
    $labels = [];

    foreach ($field->getValue() as $value) {
      $target_id = $value['target_id'] ?? NULL;
      if ($target_id === NULL || $target_id === '') {
        continue;
      }

      $entity = $storage->load($target_id);
      if ($entity) {
        $labels[] = (string) $entity->label();
      }
    }

    return $labels;
  }

  /**
   * Filters metadata values down to those present in the DAM field vocabulary.
   *
   * Only fields whose DAM field type is backed by a vocabulary are filtered;
   * free-text fields pass through untouched. Values not in the vocabulary are
   * dropped and logged, because the DAM upload API rejects the whole request
   * when a single value is invalid. When the vocabulary cannot be determined
   * (e.g. the API is unreachable) the values are passed through unchanged so
   * an upload is never blocked by this validation.
   *
   * @param string $dam_field
   *   The DAM display key.
   * @param array $values
   *   The resolved metadata values.
   *
   * @return array
   *   The values limited to the field vocabulary.
   */
  protected function filterToVocabulary(string $dam_field, array $values): array {
    if (!isset($this->getVocabularyFields()[$dam_field]) || $values === []) {
      return $values;
    }

    if (!array_key_exists($dam_field, $this->vocabularyCache)) {
      $this->vocabularyCache[$dam_field] = $this->fetchVocabulary($dam_field);
    }
    $vocabulary = $this->vocabularyCache[$dam_field];

    if ($vocabulary === NULL) {
      return $values;
    }

    $filtered = array_values(array_intersect($values, $vocabulary));
    $dropped = array_values(array_diff($values, $vocabulary));

    if ($dropped !== []) {
      $this->logger->warning('Dropped DAM metadata value(s) for field @field not present in the field vocabulary: @values', [
        '@field' => $dam_field,
        '@values' => implode(', ', $dropped),
      ]);
    }

    return $filtered;
  }

  /**
   * Returns the DAM display keys that are backed by a vocabulary.
   *
   * The metadata field definitions are fetched once per request and cached.
   *
   * @return array
   *   An array keyed by display key, or an empty array when the definitions
   *   cannot be fetched.
   */
  protected function getVocabularyFields(): array {
    if ($this->vocabularyFields !== NULL) {
      return $this->vocabularyFields;
    }

    $this->vocabularyFields = [];
    try {
      $definitions = $this->clientFactory->getSiteClient()->getDisplayKeysV1();
      foreach ($definitions['fields'] ?? [] as $field) {
        if (in_array($field['field_type'] ?? '', $this->migrationUtilityService->getVocabFieldTypes(), TRUE)) {
          $this->vocabularyFields[$field['display_key']] = TRUE;
        }
      }
    }
    catch (\Exception $e) {
      $this->logger->warning('Unable to fetch DAM metadata field definitions; skipping vocabulary validation. @message', [
        '@message' => $e->getMessage(),
      ]);
    }

    return $this->vocabularyFields;
  }

  /**
   * Fetches the vocabulary items for a DAM display key.
   *
   * @param string $dam_field
   *   The DAM display key.
   *
   * @return array|null
   *   The vocabulary item names, or NULL when the field has no vocabulary or
   *   the vocabulary cannot be fetched.
   */
  protected function fetchVocabulary(string $dam_field): ?array {
    try {
      $data = $this->clientFactory->getSiteClient()->getDisplayKeyVocabulary($dam_field);
      $vocabulary = $data['vocabulary'] ?? [];
      if (is_array($vocabulary)) {
        return array_values(array_map('strval', $vocabulary));
      }
    }
    catch (\Exception $e) {
      $this->logger->warning('Unable to fetch vocabulary for DAM metadata field @field: @message', [
        '@field' => $dam_field,
        '@message' => $e->getMessage(),
      ]);
    }

    return NULL;
  }

  /**
   * Returns the configured mappings for a media type.
   *
   * @param string $media_type_id
   *   The media type machine name.
   *
   * @return array
   *   An array of mapping rows, each with 'drupal_field' and 'dam_field' keys.
   */
  protected function getMappingForMediaType(string $media_type_id): array {
    $stored_values = $this->configFactory
      ->get($this->migrationUtilityService->getModuleSettingsName())
      ->get('stored_values') ?? [];

    $mapping = $stored_values['core_media_types'][$media_type_id]['metadata_mapping'] ?? [];

    $rows = [];
    foreach ($mapping as $drupal_field => $dam_field) {
      if ($drupal_field !== '' && $dam_field !== '') {
        $rows[] = [
          'drupal_field' => $drupal_field,
          'dam_field' => $dam_field,
        ];
      }
    }

    return $rows;
  }

}
