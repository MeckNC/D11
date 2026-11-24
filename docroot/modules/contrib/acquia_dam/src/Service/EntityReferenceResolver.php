<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Service;

use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Logger\LoggerChannelInterface;

/**
 * Resolves metadata values to entity reference target IDs.
 *
 * Supports any entity reference target type. For taxonomy_term, missing
 * entities are auto-created. For other types, only existing entities are
 * matched and a warning is logged when no match is found.
 */
final class EntityReferenceResolver {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  private $entityTypeManager;

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  private $entityFieldManager;

  /**
   * The logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  private $logger;

  /**
   * Constructs a new EntityReferenceResolver object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   The logger channel.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager, EntityFieldManagerInterface $entity_field_manager, LoggerChannelInterface $logger) {
    $this->entityTypeManager = $entity_type_manager;
    $this->entityFieldManager = $entity_field_manager;
    $this->logger = $logger;
  }

  /**
   * Resolves metadata values to entity reference target IDs.
   *
   * @param array $values
   *   The metadata values (array of entity labels/names).
   * @param \Drupal\Core\Field\FieldDefinitionInterface $field_definition
   *   The field definition of the entity reference field.
   *
   * @return array
   *   An array of ['target_id' => int] suitable for an entity reference field.
   */
  public function resolve(array $values, FieldDefinitionInterface $field_definition): array {
    $target_type = $field_definition->getSetting('target_type');
    if (!$target_type) {
      return [];
    }

    $handler_settings = $field_definition->getSetting('handler_settings') ?: [];
    $target_bundles = $handler_settings['target_bundles'] ?? [];

    $result = [];
    $storage = $this->entityTypeManager->getStorage($target_type);
    $entity_type = $storage->getEntityType();
    $label_field = $entity_type->getKey('label');

    // Some entity types (e.g., User) do not define a 'label' key.
    // Fall back to common label field names.
    if (!$label_field) {
      $field_definitions = $this->entityFieldManager->getBaseFieldDefinitions($target_type);
      $label_candidates = ['name', 'title', 'label'];
      foreach ($label_candidates as $candidate) {
        if (isset($field_definitions[$candidate]) && $field_definitions[$candidate]->getType() === 'string') {
          $label_field = $candidate;
          break;
        }
      }
    }

    foreach ($values as $item) {
      if ($item === NULL || $item === '') {
        continue;
      }

      $query = $storage->getQuery()
        ->accessCheck(FALSE);

      if ($label_field) {
        $query->condition($label_field, $item);
      }

      if (!empty($target_bundles)) {
        $bundle_key = $storage->getEntityType()->getKey('bundle');
        if ($bundle_key) {
          $query->condition($bundle_key, array_values($target_bundles), 'IN');
        }
      }

      $ids = $query->execute();

      if (!empty($ids)) {
        $result[] = ['target_id' => (int) reset($ids)];
        continue;
      }

      // Create taxonomy term if does not exist.
      if ($target_type === 'taxonomy_term' && !empty($target_bundles)) {
        $term = $storage->create([
          'vid' => reset($target_bundles),
          'name' => $item,
        ]);
        $term->save();
        $result[] = ['target_id' => (int) $term->id()];
      }
      else {
        $this->logger->warning('Could not find existing @type entity matching "@label".', [
          '@type' => $target_type,
          '@label' => (string) $item,
        ]);
      }
    }

    return $result;
  }

}
