<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Plugin\QueueWorker;

use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\acquia_dam\Service\AcquiaDamUploadService;
use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\acquia_dam_migration_tools\Services\MigrationMetadataMapper;
use Drupal\acquia_dam_migration_tools\Services\MigrationQueueService;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Lock\LockBackendInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Processes media migration queue items.
 *
 * @QueueWorker(
 *   id = "acquia_dam_media_migration",
 *   title = @Translation("Acquia DAM Media Migration"),
 *   cron = {"time" = 60}
 * )
 */
#[QueueWorker(
  id: "acquia_dam_media_migration",
  title: new TranslatableMarkup("Acquia DAM Media Migration"),
  cron: ["time" => 60],
)]
class MediaMigrationQueueWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /**
   * The Acquia DAM upload service.
   *
   * @var \Drupal\acquia_dam\Service\AcquiaDamUploadService
   */
  protected $uploadService;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * The logger service.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The file system service.
   *
   * @var \Drupal\Core\File\FileSystemInterface
   */
  protected $fileSystem;

  /**
   * The lock service.
   *
   * @var \Drupal\Core\Lock\LockBackendInterface
   */
  protected $lock;

  /**
   * The metadata mapper service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\MigrationMetadataMapper
   */
  protected $metadataMapper;

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The migration queue service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService
   */
  protected $migrationQueueService;

  /**
   * The migration utility service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   */
  protected $migrationUtilityService;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    AcquiaDamUploadService $upload_service,
    EntityTypeManagerInterface $entity_type_manager,
    StateInterface $state,
    LoggerInterface $logger,
    FileSystemInterface $file_system,
    LockBackendInterface $lock,
    Connection $database,
    MigrationQueueService $migration_queue_service,
    MigrationMetadataMapper $metadata_mapper,
    AcquiaDamMigrationUtilityService $migration_utility_service,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->uploadService = $upload_service;
    $this->entityTypeManager = $entity_type_manager;
    $this->state = $state;
    $this->logger = $logger;
    $this->fileSystem = $file_system;
    $this->lock = $lock;
    $this->database = $database;
    $this->migrationQueueService = $migration_queue_service;
    $this->metadataMapper = $metadata_mapper;
    $this->migrationUtilityService = $migration_utility_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('acquia_dam.upload_service'),
      $container->get('entity_type.manager'),
      $container->get('state'),
      $container->get('logger.factory')->get('acquia_dam_migration_tools'),
      $container->get('file_system'),
      $container->get('lock'),
      $container->get('database'),
      $container->get('acquia_dam_migration_tools.migration_queue'),
      $container->get('acquia_dam_migration_tools.metadata_mapper'),
      $container->get('acquia_dam_migration_tools.utility'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data) {
    if (!isset($data['media_id']) || !isset($data['media_type_id'])) {
      $this->logger->error('Invalid queue item data: missing media_id or media_type_id');
      throw new \InvalidArgumentException('Invalid queue item data: missing media_id or media_type_id');
    }

    $media_id = (int) $data['media_id'];
    $target_media_type = $data['target_media_type'] ?? '';
    $target_managed_field = $data['target_managed_field'] ?? 'acquia_dam_managed_file';

    if (empty($target_media_type)) {
      $this->logger->error('Invalid queue item data: missing target_media_type for media @id', ['@id' => $media_id]);
      throw new \InvalidArgumentException('Invalid queue item data: missing target_media_type');
    }

    try {
      $media_storage = $this->entityTypeManager->getStorage('media');
      $media = $media_storage->load($media_id);

      if (!$media) {
        $this->logger->warning('Media entity @id not found', ['@id' => $media_id]);
        throw new \Exception('Media entity not found: ' . $media_id);
      }

      // Skip if the media is already migrated to the target bundle.
      $already_migrated = $this->migrationQueueService->isMediaMigrated($media_id, $target_media_type);

      if ($already_migrated) {
        $this->logger->info('Media @id already migrated, skipping', ['@id' => $media_id]);
        $this->updateSuccessCount($data['media_type_id']);
        return;
      }

      // Read source file info BEFORE bundle change.
      $source_field_name = $data['source_field_name'];
      $file = NULL;
      $alt_text = '';
      $title_text = '';

      if ($media->hasField($source_field_name)) {
        $field_value = $media->get($source_field_name)->getValue();
        if (!empty($field_value[0]['target_id'])) {
          $file = $this->entityTypeManager->getStorage('file')->load($field_value[0]['target_id']);
        }
        // Read alt/title for image fields.
        if ($source_field_name === 'field_media_image') {
          $alt_text = $field_value[0]['alt'] ?? '';
          $title_text = $field_value[0]['title'] ?? '';
        }
      }

      if (!$file) {
        $this->logger->warning('File not found for media @id', ['@id' => $media_id]);
        throw new \Exception('File not found for media: ' . $media_id);
      }

      // Prepare metadata for upload.
      $metadata = [
        'filename' => $file->getFilename(),
        'title' => $media->label(),
        'description' => $media->get('name')->value ?? '',
        'profile' => $data['profile'] ?? 'public',
      ];

      if ($alt_text) {
        $metadata['alt'] = $alt_text;
      }

      // Resolve configured metadata field mappings for the source media type.
      $metadata['fields'] = $this->metadataMapper->getMetadataFields($media, $data['media_type_id']);

      // Upload to DAM.
      $file_uri = $file->getFileUri();
      $file_path = $this->fileSystem->realpath($file_uri);

      if (!$file_path || !file_exists($file_path)) {
        throw new \Exception('File path not accessible: ' . $file_uri . ' for media: ' . $media_id);
      }

      $upload_result = $this->uploadService->uploadToDam($file_path, $metadata);

      if (!$upload_result || !isset($upload_result['id'])) {
        throw new \Exception('Upload to DAM failed for media: ' . $media_id);
      }

      // Upload succeeded. Now change the entity bundle.
      $this->changeMediaBundle($media_id, $data['media_type_id'], $target_media_type);

      // Clear entity cache and reload as the new bundle.
      $media_storage->resetCache([$media_id]);
      $media = $media_storage->load($media_id);

      if (!$media) {
        throw new \Exception('Failed to reload media entity @id after bundle change', ['@id' => $media_id]);
      }

      // Set the DAM asset ID field.
      $media->set(MediaSourceField::SOURCE_FIELD_NAME, [
        'asset_id' => $upload_result['id'],
        'version_id' => $upload_result['version_id'] ?? 1,
        'external_id' => $upload_result['external_id'] ?? $upload_result['id'],
      ]);

      // Copy managed file data to the target managed field.
      if ($media->hasField($target_managed_field)) {
        $file_info = [
          'target_id' => $file->id(),
          'display' => $data['sync_method'] === 'sync' ? 1 : 0,
          'description' => $media->label(),
        ];
        if ($target_managed_field === 'acquia_dam_managed_image') {
          $file_info['alt'] = $alt_text;
          $file_info['title'] = $title_text;
        }
        $media->set($target_managed_field, $file_info);
      }

      $media->save();

      // Remove the media from the dedup tracking table now that the
      // migration completed successfully.
      try {
        $this->database->delete($this->migrationUtilityService->getQueueMapTable())
          ->condition('media_id', $media_id)
          ->execute();
      }
      catch (\Exception $e) {
        // Table may not exist yet; harmless.
      }

      $this->updateSuccessCount($data['media_type_id']);
    }
    catch (\Exception $e) {
      $this->logger->error('Error processing media @id: @message', [
        '@id' => $media_id ?? 'unknown',
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Changes a media entity's bundle via direct database update.
   *
   * @param int $entity_id
   *   The media entity ID.
   * @param string $old_bundle
   *   The current bundle machine name.
   * @param string $new_bundle
   *   The target bundle machine name.
   *
   * @throws \Exception
   *   If the database update fails.
   */
  protected function changeMediaBundle(int $entity_id, string $old_bundle, string $new_bundle): void {
    $transaction = $this->database->startTransaction();
    try {
      // Update the base table.
      $this->database->update('media')
        ->fields(['bundle' => $new_bundle])
        ->condition('mid', $entity_id)
        ->condition('bundle', $old_bundle)
        ->execute();

      // Update the field data table.
      $this->database->update('media_field_data')
        ->fields(['bundle' => $new_bundle])
        ->condition('mid', $entity_id)
        ->condition('bundle', $old_bundle)
        ->execute();

    }
    catch (\Exception $e) {
      $transaction->rollBack();
      $this->logger->error('Failed to change bundle for media @id: @message', [
        '@id' => $entity_id,
        '@message' => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * Updates progress state with lock-based atomicity.
   *
   * @param string $media_type_id
   *   The source media type ID being updated.
   * @param bool $is_success
   *   TRUE when the item was processed successfully, FALSE otherwise.
   */
  protected function updateProgress(string $media_type_id, bool $is_success): void {
    $lock_name = $this->migrationUtilityService->getLockName() . '.' . $media_type_id;
    $lock_acquired = $this->lock->acquire($lock_name, 15.0);

    try {
      $progress = $this->state->get($this->migrationUtilityService->getStateProgressKey(), []);
      if (!isset($progress[$media_type_id])) {
        $progress[$media_type_id] = [
          'processed' => 0,
          'successful' => 0,
          'failed' => 0,
        ];
      }

      $progress[$media_type_id]['processed']++;
      if ($is_success) {
        $progress[$media_type_id]['successful']++;
      }
      else {
        $progress[$media_type_id]['failed']++;
      }

      $this->state->set($this->migrationUtilityService->getStateProgressKey(), $progress);
    }
    finally {
      if ($lock_acquired) {
        $this->lock->release($lock_name);
      }
    }
  }

  /**
   * Updates the success count for a media type.
   *
   * @param string $media_type_id
   *   The media type ID.
   */
  protected function updateSuccessCount(string $media_type_id): void {
    $this->updateProgress($media_type_id, TRUE);
  }

  /**
   * Updates the failure count for a media type.
   *
   * @param string $media_type_id
   *   The media type ID.
   */
  protected function updateFailureCount(string $media_type_id): void {
    $this->updateProgress($media_type_id, FALSE);
  }

}
