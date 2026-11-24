<?php

namespace Drupal\media_acquiadam\Service;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelInterface;

/**
 * Service to cleanup legacy field storages.
 */
class FieldCleanupService {

  /**
   * Legacy field names.
   */
  private const LEGACY_FIELDS = [
    'field_acquiadam_asset_audio',
    'field_acquiadam_asset_doc',
    'field_acquiadam_asset_file',
    'field_acquiadam_asset_id',
    'field_acquiadam_asset_image',
    'field_acquiadam_asset_video',
  ];

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly Connection $database,
    private readonly LoggerChannelInterface $logger,
  ) {}

  /**
   * Removes legacy fields if their data tables are empty.
   */
  public function cleanupLegacyFields(): void {
    foreach (self::LEGACY_FIELDS as $field_name) {
      $this->removeOldFieldReference($field_name);
    }
    $this->entityTypeManager->clearCachedDefinitions();
  }

  /**
   * Remove the old field from a specific table after migration.
   */
  private function removeOldFieldReference(string $field_name): void {
    $schema = $this->database->schema();
    
    // Derive table name from field (media.field_name_data).
    $table_name = "media__{$field_name}";
    if (!$schema->tableExists($table_name)) {
      return;
    }
    $count = (int) $this->database->select($table_name, 't')
      ->countQuery()
      ->execute()
      ->fetchField();
    if ($count > 0) {
      return;
    }

    $field_storage = $this->entityTypeManager->getStorage('field_storage_config')->load('media.' . $field_name);

    if ($field_storage) {
      try {
        $field_storage->delete();
        field_purge_batch(10);
        $this->logger->notice("Removed legacy field @field", ['@field' => $field_name]);
      }
      catch (\Exception $e) {
        $this->logger->error("Failed to remove field @field: @message", [
          '@field' => $field_name,
          '@message' => $e->getMessage(),
        ]);
      }
    }
  }

}
