<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Service;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;

/**
 * Provides the media fields eligible for metadata mapping.
 *
 * The same eligibility rule is used by the media type form field mapping UI
 * and the Drupal-to-DAM migration wizard: base fields (other than the media
 * label) and read-only fields are never offered as mapping targets.
 */
final class MediaTypeFieldOptions {

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  private $entityFieldManager;

  /**
   * Constructs a new MediaTypeFieldOptions object.
   *
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager.
   */
  public function __construct(EntityFieldManagerInterface $entity_field_manager) {
    $this->entityFieldManager = $entity_field_manager;
  }

  /**
   * Gets the eligible field definitions for a media bundle.
   *
   * Excludes base fields (other than the media label) and read-only fields.
   *
   * @param string $media_type_id
   *   The media type machine name.
   * @param bool $include_name
   *   Whether to include the media label (name) base field.
   *
   * @return array
   *   An array keyed by field machine name with field definitions as values.
   */
  public function getEligibleFields(string $media_type_id, bool $include_name = FALSE): array {
    $eligible = [];
    foreach ($this->entityFieldManager->getFieldDefinitions('media', $media_type_id) as $field_name => $field) {
      if ($this->isExcluded($field, $field_name, $include_name)) {
        continue;
      }
      $eligible[$field_name] = $field;
    }
    return $eligible;
  }

  /**
   * Determines whether a field definition is excluded from mapping.
   *
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field
   *   The field definition.
   * @param string $field_name
   *   The field machine name.
   * @param bool $include_name
   *   Whether the media label (name) base field is included.
   *
   * @return bool
   *   TRUE when the field should be excluded, FALSE otherwise.
   */
  private function isExcluded(FieldDefinitionInterface $field, string $field_name, bool $include_name): bool {
    if (($field->getFieldStorageDefinition()->isBaseField() && $field_name !== 'name') || $field->isReadOnly()) {
      return TRUE;
    }
    return $field_name === 'name' && !$include_name;
  }

}
