<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Services;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Service\AcquiaDamUploadService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Queue\QueueFactory;
use Drupal\Core\State\StateInterface;
use Psr\Log\LoggerInterface;

/**
 * Service for managing migration queue operations.
 */
class MigrationQueueService {

  /**
   * Constructs a MigrationQueueService object.
   *
   * @param \Drupal\Core\Queue\QueueFactory $queueFactory
   *   The queue factory service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory service.
   * @param \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService $migrationUtilityService
   *   The migration utility service.
   * @param \Drupal\acquia_dam\Service\AcquiaDamUploadService $uploadService
   *   The upload service.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $clientFactory
   *   The DAM client factory.
   * @param \Psr\Log\LoggerInterface $logger
   *   The logger service.
   */
  public function __construct(
    private readonly QueueFactory $queueFactory,
    private readonly StateInterface $state,
    private readonly Connection $database,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly AcquiaDamMigrationUtilityService $migrationUtilityService,
    private readonly AcquiaDamUploadService $uploadService,
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Gets the migration queue.
   *
   * @return \Drupal\Core\Queue\QueueInterface
   *   The queue object.
   */
  public function getQueue() {
    return $this->queueFactory->get($this->migrationUtilityService->getQueueName());
  }

  /**
   * Queues media items for migration.
   *
   * @param array $stored_values
   *   The stored migration configuration values.
   *
   * @return array
   *   Array containing queue statistics.
   */
  public function queueMediaForMigration(array $stored_values): array {
    $queue = $this->getQueue();
    $stats = [];

    if (empty($stored_values['core_media_types'])) {
      return $stats;
    }

    // Get already queued media IDs to avoid duplicates. When the queue has
    // fully drained, the dedup map may still hold entries for items that were
    // dropped after max retries, so reconcile by re-queueing every remaining
    // old-bundle, unmigrated media instead of trusting the map.
    if ($queue->numberOfItems() === 0) {
      $already_queued = [];
      $this->loggerFactory()->notice('Migration queue is empty; re-queuing remaining unmigrated media.');
    }
    else {
      $already_queued = $this->getQueuedMediaIds();
    }

    // Initialize migration queue state.
    $queue_state = $this->state->get($this->migrationUtilityService->getStateQueueKey(), []);
    if (empty($queue_state)) {
      $queue_state = [
        'started' => time(),
        'status' => 'queuing',
        'media_types' => [],
      ];
    }

    foreach ($stored_values['core_media_types'] as $media_type_id => $bundle_data) {
      // Skip types not included in the migration.
      if (empty($bundle_data['include']) || empty($bundle_data['target_media_type'])) {
        continue;
      }

      $source_field_name = $bundle_data['media_source_field'];
      $target_media_type = $bundle_data['target_media_type'];

      // Determine the target managed field name.
      $target_managed_field = $this->getManagedFieldName($bundle_data['target_source_type'] ?? '');

      // Query media entities of this type.
      $media_ids = $this->database->select('media', 'm')
        ->fields('m', ['mid'])
        ->condition('m.bundle', $media_type_id)
        ->execute()
        ->fetchCol();

      $queued_count = 0;
      $skipped_count = 0;

      foreach ($media_ids as $media_id) {
        // Skip if already in queue.
        if (in_array($media_id, $already_queued)) {
          $skipped_count++;
          continue;
        }

        $item_data = [
          'media_id' => $media_id,
          'media_type_id' => $media_type_id,
          'source_field_name' => $source_field_name,
          'target_media_type' => $target_media_type,
          'target_source_type' => $bundle_data['target_source_type'] ?? '',
          'target_managed_field' => $target_managed_field,
          'profile' => $bundle_data['profile'] ?? 'public',
          'sync_method' => $bundle_data['sync_method'],
        ];

        $queue->createItem($item_data);
        $queued_count++;

        // Track in dedup table.
        try {
          $this->database->merge($this->migrationUtilityService->getQueueMapTable())
            ->key('media_id', $media_id)
            ->fields(['media_id' => $media_id, 'queued_date' => time()])
            ->execute();
        }
        catch (\Exception $e) {
          // Table may not exist yet; dedup falls back to queue scan.
        }
      }

      $stats[$media_type_id] = [
        'media_type_label' => $bundle_data['media_type_label'],
        'total' => count($media_ids),
        'queued' => $queued_count,
        'skipped' => $skipped_count,
        'sync_method' => $bundle_data['sync_method'],
        'profile' => $bundle_data['profile'] ?? 'public',
        'target_media_type' => $target_media_type,
        'target_source_type' => $bundle_data['target_source_type'] ?? '',
      ];

      $queue_state['media_types'][$media_type_id] = $stats[$media_type_id];
    }

    $queue_state['status'] = 'queued';
    $queue_state['total_items'] = $queue->numberOfItems();
    $this->state->set($this->migrationUtilityService->getStateQueueKey(), $queue_state);

    // Initialize progress tracking.
    $progress = $this->state->get($this->migrationUtilityService->getStateProgressKey(), []);
    foreach ($stats as $media_type_id => $stat) {
      if (!isset($progress[$media_type_id])) {
        $progress[$media_type_id] = [
          'total' => $stat['total'],
          'queued' => $stat['queued'],
          'processed' => 0,
          'successful' => 0,
          'failed' => 0,
        ];
      }
      else {
        // Update queued count if more items added.
        $progress[$media_type_id]['queued'] += $stat['queued'];
      }
    }
    $this->state->set($this->migrationUtilityService->getStateProgressKey(), $progress);

    return $stats;
  }

  /**
   * Gets the current queue status.
   *
   * @return array
   *   Queue status information.
   */
  public function getQueueStatus(): array {
    $queue = $this->getQueue();
    $queue_state = $this->state->get($this->migrationUtilityService->getStateQueueKey(), []);
    $progress = $this->state->get($this->migrationUtilityService->getStateProgressKey(), []);

    $status = [
      'queue_count' => $queue->numberOfItems(),
      'state' => $queue_state,
      'progress' => $progress,
    ];

    return $status;
  }

  /**
   * Gets media IDs that are already in the queue.
   *
   * Queries the dedup tracking table instead of the full queue data,
   * avoiding memory blowup for large queues.
   *
   * @return array
   *   Array of media IDs.
   */
  protected function getQueuedMediaIds(): array {
    try {
      return $this->database->select($this->migrationUtilityService->getQueueMapTable(), 'm')
        ->fields('m', ['media_id'])
        ->execute()
        ->fetchCol();
    }
    catch (\Exception $e) {
      return [];
    }
  }

  /**
   * Determines the managed file field name for a target DAM source type.
   *
   * @param string $target_source_type
   *   The target DAM media source type (e.g. `acquia_dam_asset:image`).
   *
   * @return string
   *   The managed field name: `acquia_dam_managed_image` or
   *   `acquia_dam_managed_file`.
   */
  public function getManagedFieldName(string $target_source_type): string {
    return $target_source_type === 'acquia_dam_asset:image'
      ? 'acquia_dam_managed_image'
      : 'acquia_dam_managed_file';
  }

  /**
   * Determines whether a media entity is already migrated to a target bundle.
   *
   * @param int $media_id
   *   The media entity ID.
   * @param string $target_media_type
   *   The target media type bundle machine name.
   *
   * @return bool
   *   TRUE when the media entity already holds a DAM asset ID for the bundle.
   */
  public function isMediaMigrated(int $media_id, string $target_media_type): bool {
    try {
      return (bool) $this->database->select('media__acquia_dam_asset_id', 'm')
        ->fields('m', ['entity_id'])
        ->condition('m.entity_id', $media_id)
        ->condition('m.bundle', $target_media_type)
        ->execute()
        ->fetchField();
    }
    catch (\Exception $e) {
      // Table may not exist if no DAM media types are configured yet.
      return FALSE;
    }
  }

  /**
   * Gets the migration logger channel.
   *
   * @return \Psr\Log\LoggerInterface
   *   The logger channel for the migration tools module.
   */
  protected function loggerFactory(): LoggerInterface {
    return \Drupal::logger('acquia_dam_migration_tools');
  }

  /**
   * Clears the migration queue and dedup tracking table.
   */
  public function clearQueue(): void {
    $queue = $this->getQueue();
    $queue->deleteQueue();

    try {
      $this->database->truncate($this->migrationUtilityService->getQueueMapTable())->execute();
    }
    catch (\Exception $e) {
      // Table may not exist yet.
    }
  }

  /**
   * Resets migration state.
   */
  public function resetMigrationState(): void {
    $this->state->deleteMultiple($this->migrationUtilityService->getResetStateKeys());
  }

  /**
   * Resets the entire migration: queue, state, config and wizard progress.
   *
   * Clears the queue and dedup tracking, resets the stored migration state,
   * deletes all configuration, and returns the migration wizard to its
   * first page.
   */
  public function resetMigration(): void {
    $this->clearQueue();
    $this->resetMigrationState();

    // Clear entire stored_values configuration for complete reset.
    $this->configFactory->getEditable($this->migrationUtilityService->getModuleSettingsName())
      ->clear('stored_values')
      ->save();
  }

  /**
   * Stores the migrated media types mapping in configuration.
   *
   * Persists the configured media type mapping for every core media type that
   * is included in the migration.
   *
   * @param array $stored_values
   *   The stored migration configuration values.
   */
  public function performMediaTypeOperations(array $stored_values): void {
    foreach ($stored_values['core_media_types'] ?? [] as $media_type_id => $bundle_data) {
      if (empty($bundle_data['include']) || empty($bundle_data['target_media_type'])) {
        continue;
      }

      $this->configFactory->getEditable($this->migrationUtilityService->getModuleSettingsName())
        ->set('stored_values.migrated_media_types.' . $media_type_id, $bundle_data)
        ->save();
    }
  }

  /**
   * Syncs controlled vocabulary values from Drupal to DAM before migration.
   *
   * Iterates through all metadata mappings in the migration configuration,
   * identifies controlled vocabulary fields via getDisplayKeysV1(), collects
   * all Drupal field values, and pushes missing values to DAM vocabulary.
   *
   * This ensures that when assets are migrated with metadata, all vocabulary
   * values exist in DAM and won't be silently skipped.
   *
   * @param array $stored_values
   *   The stored migration configuration values containing metadata_mapping.
   *
   * @return array
   *   Summary of sync results with keys:
   *   - 'processed': Number of fields processed
   *   - 'added': Total values added across all fields
   *   - 'failed': Total values that failed to add
   *   - 'details': Array keyed by display_key with add/fail counts
   */
  public function syncControlledVocabularyValues(array $stored_values): array {
    $result = [
      'processed' => 0,
      'added' => 0,
      'failed' => 0,
      'details' => [],
    ];

    // Get DAM metadata fields to identify controlled vocabulary fields.
    try {
      $dam_fields = $this->clientFactory->getSiteClient()->getDisplayKeysV1();
    }
    catch (\Exception $e) {
      $this->logger->error('Failed to fetch DAM metadata fields: @message', [
        '@message' => $e->getMessage(),
      ]);
      return $result;
    }

    // Build a map of display_key => field_type for quick lookup.
    $field_types = [];
    foreach ($dam_fields['fields'] as $field) {
      if (!empty($field['display_key'])) {
        $field_types[$field['display_key']] = $field['field_type'] ?? '';
      }
    }

    // Controlled vocabulary field types per DAM API.
    $vocabulary_types = [
      'checkboxes',
      'selection_list',
      'selection_list_multi',
    ];

    // Collect all Drupal field values per DAM field.
    $dam_field_values = [];
    foreach ($stored_values['core_media_types'] ?? [] as $media_type_id => $bundle_data) {
      if (empty($bundle_data['include']) || empty($bundle_data['metadata_mapping'])) {
        continue;
      }

      foreach ($bundle_data['metadata_mapping'] as $drupal_field => $dam_field) {
        if (empty($drupal_field) || empty($dam_field)) {
          continue;
        }

        // Check if this DAM field is a controlled vocabulary type.
        if (!isset($field_types[$dam_field]) || !in_array($field_types[$dam_field], $vocabulary_types, TRUE)) {
          continue;
        }

        // Collect Drupal values for this field.
        $drupal_values = $this->uploadService->getDrupalFieldValues($media_type_id, $drupal_field, in_array($field_types[$dam_field], $vocabulary_types, TRUE));

        if (empty($drupal_values)) {
          continue;
        }

        // Accumulate values for this DAM field
        // (may be mapped from multiple Drupal fields).
        if (!isset($dam_field_values[$dam_field])) {
          $dam_field_values[$dam_field] = [];
        }

        $dam_field_values[$dam_field] = array_unique(array_merge(
          $dam_field_values[$dam_field],
          $drupal_values
        ));
      }
    }

    // Now sync each DAM field's vocabulary.
    foreach ($dam_field_values as $display_key => $desired_values) {
      try {
        $sync_result = $this->uploadService->updateVocabularyFieldValues($display_key, $desired_values);

        $added_count = count($sync_result['added']);
        $failed_count = count($sync_result['failed']);

        $result['processed']++;
        $result['added'] += $added_count;
        $result['failed'] += $failed_count;
        $result['details'][$display_key] = [
          'added' => $added_count,
          'failed' => $failed_count,
        ];

        if ($added_count > 0) {
          $this->logger->info('Added @count vocabulary values to DAM field "@field": @values', [
            '@count' => $added_count,
            '@field' => $display_key,
            '@values' => implode(', ', $sync_result['added']),
          ]);
        }

        if ($failed_count > 0) {
          $this->logger->warning('Failed to add @count vocabulary values to DAM field "@field"', [
            '@count' => $failed_count,
            '@field' => $display_key,
          ]);
        }
      }
      catch (\Exception $e) {
        $this->logger->error('Failed to sync vocabulary for DAM field "@field": @message', [
          '@field' => $display_key,
          '@message' => $e->getMessage(),
        ]);
        $result['failed'] += count($desired_values);
      }
    }

    return $result;
  }

}
