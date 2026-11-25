<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Batch;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Batch operations for processing migration queue.
 */
class MigrationProcessBatch {

  use StringTranslationTrait;

  /**
   * Processes queue items in batch.
   *
   * Claims and processes up to $batch_size items, tracking progress in the
   * batch context sandbox. Failed items are re-queued up to three times.
   *
   * @param int $batch_size
   *   The maximum number of items to process in this operation.
   * @param array $context
   *   The batch API context array, passed by reference.
   */
  public static function process(int $batch_size, &$context): void {
    $utility_service = \Drupal::service('acquia_dam_migration_tools.utility');
    $queue_factory = \Drupal::service('queue');
    $queue_worker_manager = \Drupal::service('plugin.manager.queue_worker');

    $queue = $queue_factory->get($utility_service->getQueueName());
    $queue_worker = $queue_worker_manager->createInstance($utility_service->getQueueName());

    if (empty($context['sandbox'])) {
      $context['sandbox']['progress'] = 0;
      $context['sandbox']['current_item'] = 0;
      $context['sandbox']['max'] = $queue->numberOfItems();
      $context['results']['processed'] = 0;
      $context['results']['successful'] = 0;
      $context['results']['failed'] = 0;
    }

    $logger = \Drupal::logger('acquia_dam_migration_tools');
    $processed_in_batch = 0;

    while ($processed_in_batch < $batch_size) {
      $item = $queue->claimItem();

      if (!$item) {
        $context['finished'] = 1;
        return;
      }

      try {
        $queue_worker->processItem($item->data);
        $queue->deleteItem($item);
        $context['results']['successful']++;
      }
      catch (\Exception $e) {
        $logger->error('Error processing queue item: @message', [
          '@message' => $e->getMessage(),
        ]);
        $context['results']['failed']++;

        $data = $item->data;
        $retry_count = ($data['retry_count'] ?? 0) + 1;
        if ($retry_count <= 3) {
          $data['retry_count'] = $retry_count;
          $queue->deleteItem($item);
          $queue->createItem($data);
          $logger->warning('Re-queued item for media @id (attempt @count)', [
            '@id' => $data['media_id'] ?? 'unknown',
            '@count' => $retry_count,
          ]);
        }
        else {
          $queue->deleteItem($item);
          $logger->error('Max retries exceeded for media @id, dropping item', [
            '@id' => $data['media_id'] ?? 'unknown',
          ]);
        }
      }

      $context['sandbox']['progress']++;
      $context['results']['processed']++;
      $processed_in_batch++;
    }

    if ($context['sandbox']['max'] > 0) {
      $context['finished'] = $context['sandbox']['progress'] / $context['sandbox']['max'];
    }
    else {
      $context['finished'] = 1;
    }

    $context['message'] = t('Processing queue: @current of @total', [
      '@current' => $context['sandbox']['progress'],
      '@total' => $context['sandbox']['max'],
    ]);
  }

  /**
   * Batch API finish callback.
   *
   * Reports results, copies asset data to the managed tables and marks the
   * migration as completed when all items were processed successfully.
   *
   * @param bool $success
   *   Whether the batch finished without errors.
   * @param array $results
   *   The batch results array.
   * @param array $operations
   *   The batch operations array.
   */
  public static function finish(bool $success, array $results, array $operations): void {
    $messenger = \Drupal::messenger();
    $utility_service = \Drupal::service('acquia_dam_migration_tools.utility');
    $queue_factory = \Drupal::service('queue');
    $database = \Drupal::database();
    $config_factory = \Drupal::configFactory();
    $state = \Drupal::state();

    if ($success) {
      $messenger->addStatus(t('Processed @processed items: @successful successful, @failed failed', [
        '@processed' => $results['processed'] ?? 0,
        '@successful' => $results['successful'] ?? 0,
        '@failed' => $results['failed'] ?? 0,
      ]));

      $queue = $queue_factory->get($utility_service->getQueueName());

      $transaction = $database->startTransaction();
      try {
        static::copyAssetDataFromOldToNewTable();

        $migration_config = $config_factory->get($utility_service->getModuleSettingsName())->get('stored_values');
        if (empty($migration_config['migrated_media_types'])) {
          $migrated = [];
          foreach ($migration_config['core_media_types'] ?? [] as $media_type_id => $type) {
            if (!empty($type['include']) && !empty($type['target_source_type'])) {
              $migrated[$media_type_id] = $type;
            }
          }
          if (!empty($migrated)) {
            $config_factory->getEditable($utility_service->getModuleSettingsName())
              ->set('stored_values.migrated_media_types', $migrated)
              ->save();
          }
        }
      }
      catch (\Exception $e) {
        $transaction->rollBack();
        throw $e;
      }
      unset($transaction);

      if ($queue->numberOfItems() === 0) {
        $status = static::validateMigrationCompletion($results);
        if ($status === FALSE) {
          $messenger->addWarning(t('Some items failed or not migrated during migration. Please review the logs for details.'));
        }
        else {
          static::updateViewDisplays();
          $messenger->addStatus(t('All items processed successfully.'));
          $state->set($utility_service->getStateProcessFinishedKey(), time());

          $queue_state = $state->get($utility_service->getStateQueueKey(), []);
          $queue_state['status'] = 'completed';
          $queue_state['completed'] = time();
          $state->set($utility_service->getStateQueueKey(), $queue_state);

          static::populateMigratedDataState();
        }
      }
    }
    else {
      $messenger->addError(t('An error occurred during queue processing.'));
    }
  }

  /**
   * Copies asset field data to the managed Acquia DAM field tables.
   *
   * Iterates over each configured core media type and inserts rows into the
   * target managed field tables (and their revision tables) for media that
   * still have no managed data.
   */
  public static function copyAssetDataFromOldToNewTable(): void {
    $utility_service = \Drupal::service('acquia_dam_migration_tools.utility');
    $migration_queue_service = \Drupal::service('acquia_dam_migration_tools.migration_queue');
    $config_factory = \Drupal::configFactory();
    $entity_type_manager = \Drupal::entityTypeManager();
    $database = \Drupal::database();

    $migration_config = $config_factory->get($utility_service->getModuleSettingsName())->get('stored_values');
    $media_storage = $entity_type_manager->getStorage('media');
    $table_mapping = $media_storage->getTableMapping();
    $same_field = ['bundle', 'deleted', 'entity_id', 'revision_id', 'langcode', 'delta'];
    $source_based_fields = [
      'audio_file' => [
        'field_media_audio_file_target_id',
        'field_media_audio_file_display',
        'field_media_audio_file_description',
      ],
      'file' => [
        'field_media_document_target_id',
        'field_media_document_display',
        'field_media_document_description',
      ],
      'image' => [
        'field_media_image_target_id',
        'field_media_image_alt',
        'field_media_image_title',
        'field_media_image_width',
        'field_media_image_height',
      ],
      'video_file' => [
        'field_media_video_file_target_id',
        'field_media_video_file_display',
        'field_media_video_file_description',
      ],
    ];
    $source_based_fields_target = [
      'acquia_dam_managed_image' => [
        'acquia_dam_managed_image_target_id',
        'acquia_dam_managed_image_alt',
        'acquia_dam_managed_image_title',
        'acquia_dam_managed_image_width',
        'acquia_dam_managed_image_height',
      ],
      'acquia_dam_managed_file' => [
        'acquia_dam_managed_file_target_id',
        'acquia_dam_managed_file_display',
        'acquia_dam_managed_file_description',
      ],
    ];

    foreach ($migration_config['core_media_types'] as $media_type_id => $bundle_data) {
      $target_media_type = $bundle_data['target_media_type'] ?? '';
      $target_source_type = $bundle_data['target_source_type'] ?? '';
      $target_managed_field = $bundle_data['target_managed_field'] ?? '';

      if (empty($target_media_type)) {
        continue;
      }

      if (empty($target_managed_field)) {
        $target_managed_field = $migration_queue_service->getManagedFieldName($target_source_type);
      }

      $batch_size = 1000;
      $source_field_name = $bundle_data['media_source_field'];
      $source_table = $table_mapping->getFieldTableName($source_field_name);
      $dest_table = $table_mapping->getFieldTableName($target_managed_field);
      $dest_revision_table = $media_storage->getRevisionTable() . '__' . $target_managed_field;

      $all_field = array_merge($same_field, $source_based_fields[$bundle_data['media_source_type']]);
      $target_table_fields = $source_based_fields_target[$target_managed_field];
      $asset_id_table = $table_mapping->getFieldTableName(MediaSourceField::SOURCE_FIELD_NAME);
      $migrated_asset_ids = static::getMediaIdsPostMigration($target_media_type, $asset_id_table);
      $migrated_managed_ids = static::getMediaIdsPostMigration($target_media_type, $dest_table);
      $remaining_media_ids = array_diff($migrated_asset_ids, $migrated_managed_ids);

      if (empty($remaining_media_ids)) {
        continue;
      }

      $total_query = $database->select($source_table, 's')
        ->condition('s.bundle', $media_type_id)
        ->condition('s.entity_id', array_values($remaining_media_ids), 'IN')
        ->countQuery();
      $total = $total_query->execute()->fetchField();

      $processed = 0;

      while ($processed < $total) {
        $source_data = $database->select($source_table, 's')
          ->fields('s', array_values($all_field))
          ->condition('s.bundle', $media_type_id)
          ->condition('s.entity_id', array_values($remaining_media_ids), 'IN')
          ->range($processed, $batch_size)
          ->execute()
          ->fetchAll();

        if (empty($source_data)) {
          break;
        }

        $transaction = $database->startTransaction();

        try {
          foreach ($source_data as $data) {
            $field_data = [
              'bundle' => $target_media_type,
              'deleted' => $data->deleted,
              'entity_id' => $data->entity_id,
              'revision_id' => $data->revision_id,
              'langcode' => $data->langcode,
              'delta' => $data->delta,
            ];

            foreach ($target_table_fields as $field) {
              if ($bundle_data['media_source_type'] == 'file') {
                $source_table_field = str_replace('acquia_dam_managed_file', 'field_media_document', $field);
              }
              elseif ($bundle_data['media_source_type'] == 'image') {
                $source_table_field = str_replace('acquia_dam_managed', 'field_media', $field);
              }
              else {
                $source_table_field = str_replace('acquia_dam_managed_file', 'field_media_' . $bundle_data['media_source_type'], $field);
              }
              $field_data[$field] = $data->{$source_table_field};
            }

            $database->insert($dest_table)
              ->fields($field_data)
              ->execute();

            if ($database->schema()->tableExists($dest_revision_table)) {
              $database->insert($dest_revision_table)
                ->fields($field_data)
                ->execute();
            }
          }

          $processed += count($source_data);
        }
        catch (\Exception $e) {
          $transaction->rollBack();
          throw $e;
        }
      }
    }
  }

  /**
   * Checks whether every processed item was successful.
   *
   * @param array $results
   *   The batch results array.
   *
   * @return bool
   *   TRUE if successful and processed counts match, FALSE otherwise.
   */
  protected static function validateMigrationCompletion(array $results): bool {
    return ($results['successful'] ?? 0) === ($results['processed'] ?? 0);
  }

  /**
   * Gets the number of media entities per bundle.
   *
   * @param array $bundle_ids
   *   The media type (bundle) machine names to count.
   *
   * @return array
   *   An array keyed by bundle with the media count as the value.
   */
  public static function getMediaCounts(array $bundle_ids): array {
    $media_counts = [];
    $database = \Drupal::database();
    $logger = \Drupal::logger('acquia_dam_migration_tools');

    if (!empty($bundle_ids)) {
      try {
        $query = $database->select('media_field_data', 'm');
        $query->addField('m', 'bundle');
        $query->addExpression('COUNT(m.mid)', 'media_count');
        $query->condition('m.bundle', $bundle_ids, 'IN');
        $query->groupBy('m.bundle');
        $query->orderBy('media_count', 'DESC');

        $media_counts = $query->execute()->fetchAllKeyed();
      }
      catch (\Exception $e) {
        $logger->error('Failed to load media counts: @message', ['@message' => $e->getMessage()]);
      }
    }

    return $media_counts;
  }

  /**
   * Gets the number of migrated Acquia DAM assets per bundle.
   *
   * Counts media entities that have a value in the Acquia DAM asset source
   * field table.
   *
   * @param array $bundle_ids
   *   The media type (bundle) machine names to count.
   *
   * @return array
   *   An array keyed by bundle with the migrated asset count as the value.
   */
  protected static function getMediaCountsPostMigration(array $bundle_ids): array {
    $media_counts = [];
    $database = \Drupal::database();
    $entity_type_manager = \Drupal::entityTypeManager();
    $logger = \Drupal::logger('acquia_dam_migration_tools');

    if (!empty($bundle_ids)) {
      try {
        $table_mapping = $entity_type_manager->getStorage('media')->getTableMapping();
        $asset_id_table = $table_mapping->getFieldTableName(MediaSourceField::SOURCE_FIELD_NAME);

        $query = $database->select($asset_id_table, 'm');
        $query->addField('m', 'bundle');
        $query->addExpression('COUNT(m.entity_id)', 'media_count');
        $query->condition('m.bundle', $bundle_ids, 'IN');
        $query->groupBy('m.bundle');
        $query->orderBy('media_count', 'DESC');

        $media_counts = $query->execute()->fetchAllKeyed();
      }
      catch (\Exception $e) {
        $logger->error('Failed to load media counts: @message', ['@message' => $e->getMessage()]);
      }
    }

    return $media_counts;
  }

  /**
   * Gets the entity IDs that reference a bundle in a given field table.
   *
   * @param string $bundle_id
   *   The media type (bundle) machine name to match.
   * @param string $table
   *   The database field table to query.
   *
   * @return array
   *   An array of entity IDs.
   */
  protected static function getMediaIdsPostMigration(string $bundle_id, string $table): array {
    $entity_ids = [];
    $database = \Drupal::database();
    $logger = \Drupal::logger('acquia_dam_migration_tools');

    if (!empty($bundle_id)) {
      try {
        $query = $database->select($table, 'm');
        $query->addField('m', 'entity_id');
        $query->condition('m.bundle', $bundle_id);
        $media_ids = $query->execute()->fetchAll();
        $entity_ids = array_map(function ($row) {
          return $row->entity_id;
        }, $media_ids);
      }
      catch (\Exception $e) {
        $logger->error('Failed to load media counts: @message', ['@message' => $e->getMessage()]);
      }
    }

    return $entity_ids;
  }

  /**
   * Updates the entity view displays of migrated media types.
   *
   * Shows the managed field (or the embed field for sync/embed) and hides the
   * Acquia DAM asset field according to the configured sync method.
   */
  protected static function updateViewDisplays(): void {
    $utility_service = \Drupal::service('acquia_dam_migration_tools.utility');
    $migration_queue_service = \Drupal::service('acquia_dam_migration_tools.migration_queue');
    $config_factory = \Drupal::configFactory();
    $entity_type_manager = \Drupal::entityTypeManager();

    $migration_config = $config_factory->get($utility_service->getModuleSettingsName())->get('stored_values');
    $embed_style = [
      'acquia_dam_asset:audio' => 'remote_streaming',
      'acquia_dam_asset:archive' => 'link_download',
      'acquia_dam_asset:documents' => 'original',
      'acquia_dam_asset:generic' => 'link_download',
      'acquia_dam_asset:pdf' => 'link_thumbnail_download',
      'acquia_dam_asset:spinset' => 'link_text',
      'acquia_dam_asset:video' => 'inline_view',
    ];

    $display_updates = [];

    foreach ($migration_config['migrated_media_types'] as $bundle_data) {
      $target_bundle = $bundle_data['target_media_type'] ?? '';
      $target_source_type = $bundle_data['target_source_type'] ?? '';

      if (empty($target_bundle) || empty($target_source_type)) {
        continue;
      }

      $media_type = $entity_type_manager->getStorage('media_type')->load($target_bundle);
      if (!$media_type) {
        continue;
      }

      $view_displays = array_filter(
        $config_factory->listAll('core.entity_view_display.media.' . $target_bundle),
        fn($name) => !str_ends_with($name, '.media_library')
      );

      $managed_field = $migration_queue_service->getManagedFieldName($target_source_type);
      $is_image = $managed_field === 'acquia_dam_managed_image';
      $field_name_to_display = $bundle_data['sync_method'] == 'sync'
        ? $managed_field
        : 'acquia_dam_asset_id';
      $field_name_to_hide = $bundle_data['sync_method'] == 'sync'
        ? 'acquia_dam_asset_id'
        : $managed_field;

      // Resolved once per media type rather than once per view display.
      $embed_style_setting = NULL;
      if ($bundle_data['sync_method'] === 'embed' && !$is_image) {
        $embed_style_setting = $embed_style[$target_source_type] ?? 'original';
      }

      foreach ($view_displays as $view_display) {
        $view_display_config = $config_factory->getEditable($view_display);
        $field_settings = $view_display_config->get("content.$field_name_to_display") ?? [];

        if ($bundle_data['sync_method'] == 'embed') {
          $field_settings['type'] = 'acquia_dam_embed_code';
          if ($is_image) {
            $field_settings['settings']['embed_style'] = $field_settings['settings']['image_style'] ?? 'original';
            unset($field_settings['settings']['image_link'], $field_settings['settings']['image_style']);
          }
          else {
            $field_settings['settings']['embed_style'] = $embed_style_setting;
          }
        }

        $display_updates[$view_display] = [
          'field_name_to_display' => $field_name_to_display,
          'field_name_to_hide' => $field_name_to_hide,
          'field_settings' => $field_settings,
        ];
      }
    }

    foreach ($display_updates as $view_display => $update) {
      $config = $config_factory->getEditable($view_display);
      $config
        ->clear("content.{$update['field_name_to_hide']}")
        ->set("hidden.{$update['field_name_to_hide']}", TRUE)
        ->clear("hidden.{$update['field_name_to_display']}")
        ->set("content.{$update['field_name_to_display']}", $update['field_settings'])
        ->save();
    }
  }

  /**
   * Stores per-bundle migration results in the migraded_data state.
   *
   * Aggregates progress and migrated asset counts for each configured media
   * type into a single state entry consumed by the summary UI.
   */
  protected static function populateMigratedDataState(): void {
    $utility_service = \Drupal::service('acquia_dam_migration_tools.utility');
    $config_factory = \Drupal::configFactory();
    $state = \Drupal::state();

    $migration_config = $config_factory->get($utility_service->getModuleSettingsName())->get('stored_values');
    $progress = $state->get($utility_service->getStateProgressKey(), []);
    $migrated_data = [];

    foreach ($migration_config['migrated_media_types'] as $bundle_id => $bundle_data) {
      if (empty($bundle_data['target_media_type'])) {
        continue;
      }

      $target_bundle = $bundle_data['target_media_type'];
      $migrated_assets_count = static::getMediaCountsPostMigration([$target_bundle])[$target_bundle] ?? 0;
      $bundle_progress = $progress[$bundle_id] ?? [];

      $migrated_data[$bundle_id] = [
        'media_type_label' => $bundle_data['media_type_label'],
        'profile' => $bundle_data['profile'] ?? 'public',
        'target_media_type' => $target_bundle,
        'target_source_type' => $bundle_data['target_source_type'] ?? '',
        'migrated_assets_count' => $migrated_assets_count,
        'successful_count' => $bundle_progress['successful'] ?? 0,
        'failed_uploads_count' => $bundle_progress['failed'] ?? 0,
      ];
    }

    $state->set($utility_service->getStateMigratedDataKey(), $migrated_data);
  }

}
