<?php

declare(strict_types=1);

namespace Drupal\media_acquiadam\Batch;

use Drupal\Core\Config\Config;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\acquia_dam\Entity\ManagedFileField;
use Drupal\acquia_dam\Entity\ManagedImageField;
use Drupal\acquia_dam\Entity\MediaSourceField;
use Drupal\media\MediaTypeInterface;
use Drupal\media_acquiadam\Form\AcquiadamMigration;
use Psr\Log\LoggerInterface;

/**
 * Handles media types during the Acquia DAM migration process.
 *
 * @see \Drupal\media_acquiadam\Form\AcquiadamMigration
 */
class MediaTypeProcessBatch {

  /**
   * Legacy audio field name.
   */
  private const LEGACY_FIELD_AUDIO = 'field_acquiadam_asset_audio';

  /**
   * Legacy document field name.
   */
  private const LEGACY_FIELD_DOC = 'field_acquiadam_asset_doc';

  /**
   * Legacy file field name.
   */
  private const LEGACY_FIELD_FILE = 'field_acquiadam_asset_file';

  /**
   * Legacy image field name.
   */
  private const LEGACY_FIELD_IMAGE = 'field_acquiadam_asset_image';

  /**
   * Legacy video field name.
   */
  private const LEGACY_FIELD_VIDEO = 'field_acquiadam_asset_video';

  /**
   * Legacy asset ID field name.
   */
  private const LEGACY_FIELD_ID = 'field_acquiadam_asset_id';

  /**
   * Legacy description field name.
   */
  private const LEGACY_FIELD_DESCRIPTION = 'field_acquiadam_asset_descrip';

  /**
   * DAM asset ID field name.
   */
  private const DAM_FIELD_ID = 'acquia_dam_asset_id';

  /**
   * DAM alt text field name.
   */
  private const DAM_FIELD_ALT_TEXT = 'acquia_dam_alt_text';

  /**
   * DAM managed image field name.
   */
  private const MEDIA_IMAGE_FIELD = 'acquia_dam_managed_image';

  /**
   * DAM managed file field name.
   */
  private const MEDIA_FILE_FIELD = 'acquia_dam_managed_file';

  /**
   * Array of all legacy field names.
   */
  private const LEGACY_FIELD_NAMES = [
    self::LEGACY_FIELD_AUDIO,
    self::LEGACY_FIELD_DOC,
    self::LEGACY_FIELD_FILE,
    self::LEGACY_FIELD_IMAGE,
    self::LEGACY_FIELD_VIDEO,
  ];

  /**
   * Batch size for large database operations.
   */
  private const BATCH_SIZE_LARGE = 1000;

  /**
   * Batch size for file operations.
   */
  private const BATCH_SIZE_SMALL = 100;

  /**
   * Maximum length for description field.
   */
  private const DESCRIPTION_MAX_LENGTH = 512;

  /**
   * Sync method constant.
   */
  private const SYNC_METHOD = 'sync';

  /**
   * Embed method constant.
   */
  private const EMBED_METHOD = 'embed';

  /**
   * Progress logging interval (in batches).
   */
  private const PROGRESS_LOG_INTERVAL = 10;

  /**
   * Memory cleanup interval (in batches).
   */
  private const MEMORY_CLEANUP_INTERVAL = 5;

  /**
   * Output a message to CLI, logger, and/or store in batch context.
   *
   * @param string $message
   *   The message to output.
   * @param string $type
   *   Message type: 'status', 'warning', 'error', 'success'.
   * @param array|null $context
   *   Optional batch context array.
   */
  private static function outputMessage(string $message, string $type = 'status', ?array &$context = NULL): void {
    $logger = \Drupal::logger('media_acquiadam');

    // Log to watchdog/dblog for permanent record and Drush output.
    match ($type) {
      'error' => $logger->error($message),
      'warning' => $logger->warning($message),
      default => $logger->notice($message),
    };

    // Store in batch context if provided.
    if ($context !== NULL) {
      $context['results']['messages'][] = [
        'message' => $message,
        'type' => $type,
      ];
    }
  }

  /**
   * Update batch progress.
   *
   * @param array $context
   *   Batch context.
   * @param string $message
   *   Progress message.
   * @param int $current
   *   Current progress.
   * @param int $total
   *   Total items.
   */
  private static function updateBatchProgress(array &$context, string $message, int $current = 0, int $total = 0): void {
    if ($total > 0) {
      // Set finished percentage for progress bar.
      $context['finished'] = $current / $total;

      // Build and output progress message.
      $percentage = round(($current / $total) * 100);
      $progress_message = "{$message} ({$current}/{$total} - {$percentage}%)";

      self::outputMessage($progress_message);
    }
    else {
      self::outputMessage($message);
    }
  }

  /**
   * Handle unknown operation.
   *
   * @param string $operation
   *   Operation name.
   * @param string $media_type_id
   *   Media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function handleUnknownOperation(string $operation, string $media_type_id, array &$context): void {
    $message = "Unknown operation \"{$operation}\" for media type \"{$media_type_id}\"";
    self::outputMessage($message, 'warning', $context);
  }

  /**
   * Processes one media type at a time per the received requirements.
   *
   * @param string $operation
   *   One of: 'update', 'delete', or 'update_modern_media_label'.
   * @param string $media_type_id
   *   Machine name of the media type to work on.
   * @param array $config_data
   *   A package of settings to perform.
   * @param array $context
   *   The batch context.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public static function process(string $operation, string $media_type_id, array $config_data, array &$context): void {
    $entity_type_manager = \Drupal::entityTypeManager();

    /** @var \Drupal\media\MediaTypeInterface $media_type */
    $media_type = $entity_type_manager->getStorage('media_type')->load($media_type_id);

    if (!$media_type) {
      $message = "Media type '{$media_type_id}' cannot be loaded, skipping migration.";
      self::outputMessage($message, 'error', $context);
      $context['results']['errors'][] = $message;
      return;
    }

    $label = $media_type->label();

    // Build and execute operation.
    switch ($operation) {
      case 'delete':
        self::outputMessage("Processing delete operation for: {$label}", 'status', $context);
        self::deleteMediaType($media_type, $media_type_id, $context);
        break;

      case 'update':
        self::outputMessage("Processing update operation for: {$label}", 'status', $context);
        self::processUpdateOperation($media_type, $config_data, $media_type_id, $context);
        break;

      case 'update_modern_media_label':
        self::outputMessage("Processing label update for: {$label}", 'status', $context);
        self::updateMediaTypeLabel($media_type, $config_data, $media_type_id, $context);
        break;

      case 'data_migration':
        self::outputMessage("Processing data migration for: {$label}", 'status', $context);
        self::processDataMigration($config_data, $media_type_id, $context);
        break;

      default:
        self::outputMessage("Processing {$operation} for: {$label}", 'status', $context);
        self::handleUnknownOperation($operation, $media_type_id, $context);
        break;
    }
  }

  /**
   * Process the update operation for a media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type to update.
   * @param array $config_data
   *   Configuration data for the update.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function processUpdateOperation(MediaTypeInterface $media_type, array $config_data, string $media_type_id, array &$context): void {
    // Each method outputs its own message immediately.
    self::updateMediaType($media_type, $config_data, $media_type_id, $context);
    self::updateMediaLibraryViewMode($media_type_id, $context);
    self::updateViewDisplays($media_type, $config_data, $media_type_id, $context);

    // Mark the migration as completed for this media type in configuration.
    $config = \Drupal::configFactory()->getEditable(AcquiadamMigration::MODULE_SETTINGS_NAME);
    $stored_values = $config->get('stored_values') ?? [];
    $stored_values['media_type_migration'][$media_type_id] = TRUE;
    $config->set('stored_values', $stored_values)->save();
  }

  /**
   * Update the media type label.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type to update.
   * @param array $config_data
   *   Configuration data containing the new label.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function updateMediaTypeLabel(MediaTypeInterface $media_type, array $config_data, string $media_type_id, array &$context): void {
    if (empty($config_data['media_type_label'])) {
      return;
    }

    $old_label = $media_type->label();
    $new_label = $config_data['media_type_label'];
    $media_type->set('label', $new_label);

    try {
      $media_type->save();
      $message = "✓ Updated label: '{$old_label}' → '{$new_label}' for '{$media_type_id}'";
      self::outputMessage($message, 'success', $context);
    }
    catch (EntityStorageException $e) {
      $message = "✗ Error updating label for {$media_type_id}: {$e->getMessage()}";
      self::outputMessage($message, 'error', $context);
    }
  }

  /**
   * Delete media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function deleteMediaType(MediaTypeInterface $media_type, string $media_type_id, array &$context): void {
    try {
      $label = $media_type->label();
      $media_type->delete();

      // Store deleted type label for summary.
      $deleted_media_types = \Drupal::state()->get('media_acquiadam.delete_media_type', []);
      $deleted_media_types[$media_type_id] = $label;
      \Drupal::state()->set('media_acquiadam.delete_media_type', $deleted_media_types);

      // Output success message immediately.
      self::outputMessage("✓ Deleted legacy media type: {$label} ({$media_type_id})", 'success', $context);
    }
    catch (EntityStorageException $e) {
      $message = "✗ Failed to delete media type {$media_type_id}: {$e->getMessage()}";
      self::outputMessage($message, 'error', $context);
    }
  }

  /**
   * Update the media type with given configuration.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   * @param array $config_data
   *   The config data.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function updateMediaType(MediaTypeInterface $media_type, array $config_data, string $media_type_id, array &$context): void {
    $media_type->setSyncing(TRUE);
    $changes = [];

    // Update the label if it has changed.
    if (isset($config_data['media_type_label'])) {
      $new_label = $config_data['media_type_label'];
      $changes[] = "renamed to '{$new_label}'";
      $media_type->set('label', $new_label);
    }

    // Configure sync method (download or embed).
    if (isset($config_data['sync_method'])) {
      $changes[] = "sync method: {$config_data['sync_method']}";
      $source_configuration = $media_type->get('source_configuration');
      $source_configuration['download_assets'] = $config_data['sync_method'] === self::SYNC_METHOD;
      $source_configuration['source_field'] = MediaSourceField::SOURCE_FIELD_NAME;
      $source_configuration['uri_scheme'] = self::getMediaTypeUriScheme($media_type);
      $source_configuration['file_extensions'] = self::getMediaTypeFileExtensions($media_type);
      $media_type->set('source_configuration', $source_configuration);
    }

    // Update the source plugin.
    if (isset($config_data['target_source_type'])) {
      $new_source_plugin = $config_data['target_source_type'];
      $changes[] = "source: {$new_source_plugin}";
      $media_type->set('source', $new_source_plugin);
    }

    try {
      $media_type->calculateDependencies();
      $media_type->save();

      // Output success message immediately with specific changes.
      if (!empty($changes)) {
        $message = "✓ Configured media type '{$media_type_id}': " . implode(', ', $changes);
        self::outputMessage($message, 'success', $context);
      }
    }
    catch (EntityStorageException $e) {
      $message = "✗ Error configuring media type {$media_type_id}: {$e->getMessage()}";
      self::outputMessage($message, 'error', $context);
    }
  }

  /**
   * Get the appropriate URI scheme for the media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   *
   * @return string
   *   The URI scheme.
   */
  private static function getMediaTypeUriScheme(MediaTypeInterface $media_type): string {
    $fields = $media_type->get('field_map');

    // Fallback to default if no file field is mapped.
    if (!isset($fields['file'])) {
      return self::getDefaultUriScheme();
    }

    // Load field storage configuration to get URI scheme.
    $field_storage = \Drupal::entityTypeManager()->getStorage('field_storage_config')->load("media.{$fields['file']}");

    // Return the configured URI scheme or default.
    return ($field_storage && $field_storage->getSettings()['uri_scheme']) ? $field_storage->getSettings()['uri_scheme'] : self::getDefaultUriScheme();
  }

  /**
   * Get the default URI scheme from system configuration.
   */
  private static function getDefaultUriScheme(): string {
    return \Drupal::service('config.factory')->get('file.settings')->get('default_scheme') ?? 'public';
  }

  /**
   * Get appropriate file extensions for the media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   *
   * @return string
   *   Comma-separated list of file extensions.
   */
  private static function getMediaTypeFileExtensions(MediaTypeInterface $media_type): string {
    $fields = $media_type->get('field_map');
    // Fallback to default if no file field is mapped.
    if (!isset($fields['file'])) {
      return '';
    }

    // Load field storage configuration to get URI scheme.
    $field_config = \Drupal::entityTypeManager()->getStorage('field_config')->load("media.{$media_type->id()}.{$fields['file']}");

    // Return the configured file extensions.
    return $field_config->getSettings()['file_extensions'] ?? '';
  }

  /**
   * Update the media_library view display for the media type.
   *
   * Ensures that the Media Library view display is set up correctly to
   * prevent distorted media thumbnail displays after migration.
   * If the display configuration is missing for any media type, this method
   * will create it.
   *
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   */
  private static function updateMediaLibraryViewMode(string $media_type_id, array &$context): void {
    $view_display = EntityViewDisplay::load("media.{$media_type_id}.media_library");

    if (!$view_display) {
      $view_display = EntityViewDisplay::create([
        'targetEntityType' => 'media',
        'bundle' => $media_type_id,
        'mode' => 'media_library',
        'status' => TRUE,
      ]);
    }

    // Remove all existing components.
    foreach (array_keys($view_display->getComponents()) as $field_name) {
      $view_display->removeComponent($field_name);
    }

    // Set the DAM asset field component.
    $view_display->setComponent(self::DAM_FIELD_ID, [
      'type' => 'acquia_dam_embed_code',
      'label' => 'hidden',
      'settings' => [
        'embed_style' => 'remotely_referenced_thumbnail_image',
        'thumbnail_width' => 300,
      ],
      'third_party_settings' => [],
      'weight' => 0,
      'region' => 'content',
    ]);

    try {
      $view_display->save();
      self::outputMessage("✓ Updated media library view mode for '{$media_type_id}'", 'success', $context);
    }
    catch (EntityStorageException $e) {
      $message = "✗ Error updating view mode for {$media_type_id}: {$e->getMessage()}";
      self::outputMessage($message, 'error', $context);
    }
  }

  /**
   * Update all view displays except media_library for the media type.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   * @param array $config_data
   *   The config data.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function updateViewDisplays(MediaTypeInterface $media_type, array $config_data, string $media_type_id, array &$context): void {
    $config_factory = \Drupal::service('config.factory');

    // Get all view displays except media_library.
    $view_displays = array_filter(
      $config_factory->listAll("core.entity_view_display.media.{$media_type_id}"),
      fn($view_display) => !str_ends_with($view_display, '.media_library')
    );

    $fields = self::determineFieldNameToDisplay($media_type, $config_data);
    $field_name_to_display = $fields['display'];
    $field_name_to_hide = $fields['hide'];
    $updated_count = 0;

    foreach ($view_displays as $view_display) {
      $view_display_config = $config_factory->getEditable($view_display);
      $field = self::findFieldToReplace($view_display_config);

      if (!$field) {
        continue;
      }

      $field_settings = $view_display_config->get("content.{$field}");

      // Update embed style if set.
      if (isset($fields['embed_style'])) {
        $field_settings['settings']['embed_style'] = $fields['embed_style'];
      }

      // Handle image media type with embed.
      if ($media_type->get('source') === 'acquia_dam_asset:image' && $config_data['sync_method'] !== self::SYNC_METHOD) {
        $field_settings['type'] = 'acquia_dam_embed_code';
        $field_settings['settings']['embed_style'] = $field_settings['settings']['image_style'] ?? 'original';
      }

      // Update the view display configuration.
      $view_display_config
        ->clear("content.{$field}")
        ->set("hidden.{$field}", TRUE)
        ->clear("content.{$field_name_to_hide}")
        ->set("hidden.{$field_name_to_hide}", TRUE)
        ->clear("hidden.{$field_name_to_display}")
        ->set("content.{$field_name_to_display}", $field_settings)
        ->save();

      $updated_count++;
    }

    // Output success message with count.
    if ($updated_count > 0) {
      self::outputMessage("✓ Updated {$updated_count} view display(s) for '{$media_type_id}'", 'success', $context);
    }
  }

  /**
   * Determine the field name to display based on sync method.
   *
   * @param \Drupal\media\MediaTypeInterface $media_type
   *   The media type.
   * @param array $config_data
   *   The config data.
   * @param bool $modern_display
   *   Whether to use modern local storage or not (unused).
   *
   * @return array
   *   Array with 'display', 'hide', and optionally 'embed_style' keys.
   */
  private static function determineFieldNameToDisplay(MediaTypeInterface $media_type, array $config_data, bool $modern_display = FALSE): array {
    $reference_field = MediaSourceField::SOURCE_FIELD_NAME;
    $download_field = $media_type->get('source') === 'acquia_dam_asset:image'
      ? ManagedImageField::MANAGED_IMAGE_FIELD_NAME
      : ManagedFileField::MANAGED_FILE_FIELD_NAME;

    if ($config_data['sync_method'] === self::SYNC_METHOD) {
      return [
        'hide' => $reference_field,
        'display' => $download_field,
      ];
    }

    $field = [
      'hide' => $download_field,
      'display' => $reference_field,
    ];

    // Set embed style based on media type source.
    $field['embed_style'] = match ($media_type->get('source')) {
      'acquia_dam_asset:audio' => 'remote_streaming',
      'acquia_dam_asset:documents' => 'original',
      'acquia_dam_asset:generic' => 'link_download',
      'acquia_dam_asset:pdf' => 'link_thumbnail_download',
      'acquia_dam_asset:spinset' => 'link_text',
      'acquia_dam_asset:video' => 'inline_view',
      default => NULL,
    };

    return $field;
  }

  /**
   * Find the legacy field to replace in view mode configuration.
   *
   * @param \Drupal\Core\Config\Config $view_mode_config
   *   The view mode configuration.
   *
   * @return string
   *   The field name to replace, or empty string if not found.
   */
  private static function findFieldToReplace(Config $view_mode_config): string {
    foreach ($view_mode_config->get('content') ?? [] as $field_name => $field_config) {
      if (in_array($field_name, self::LEGACY_FIELD_NAMES, TRUE)) {
        return $field_name;
      }
    }

    return '';
  }

  /**
   * Get total count of media items for a type.
   *
   * @param \Drupal\core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param string $media_type_id
   *   The media type ID.
   *
   * @return int
   *   The count of media items.
   */
  public static function getMediaTypeCount(EntityTypeManagerInterface $entity_type_manager, string $media_type_id): int {
    return (int) $entity_type_manager->getStorage('media')->getQuery()
      ->condition('bundle', $media_type_id)
      ->accessCheck(FALSE)
      ->count()
      ->execute();
  }

  /**
   * Process the data migration for a media type.
   *
   * @param array $config_data
   *   Configuration data for the update.
   * @param string $media_type_id
   *   The media type ID.
   * @param array $context
   *   Batch context.
   */
  private static function processDataMigration(array $config_data, string $media_type_id, array &$context): void {
    // Migrate asset IDs and data.
    self::copyAssetIdFromOldToNewTable($config_data, $context);

    // Copy descriptions only for image types.
    if (isset($config_data['target_source_type']) && $config_data['target_source_type'] === 'acquia_dam_asset:image') {
      self::copyAssetDescriptionFromOldToNewTable($media_type_id, $context);
    }
  }

  /**
   * Copy asset ID from the legacy to the modern table.
   *
   * @param array $bundle_data
   *   The media migration information.
   * @param array $context
   *   Batch context.
   */
  public static function copyAssetIdFromOldToNewTable(array $bundle_data, array &$context = []): void {
    $media_type_id = $bundle_data['media_type_id'];
    $sync_method = $bundle_data['sync_method'];
    $database = \Drupal::service('database');
    $logger = \Drupal::logger('media_acquiadam');

    $source_table = 'media__' . self::LEGACY_FIELD_ID;
    $dest_table = 'media__' . self::DAM_FIELD_ID;
    $dest_revision_table = 'media_revision__' . self::DAM_FIELD_ID;

    if (!self::validateTablesExist($database, [$source_table, $dest_table])) {
      return;
    }

    $total = self::getTableRecordCount($database, $source_table, $media_type_id);
    if ($total === 0) {
      self::outputMessage("ℹ No asset IDs to migrate for '{$media_type_id}'", 'status', $context);
      return;
    }

    self::outputMessage("→ Migrating {$total} asset ID(s) for '{$media_type_id}'...", 'status', $context);

    $stats = self::migrateAssetIds($database, $source_table, $dest_table, $dest_revision_table, $media_type_id, $total, $logger, $context);

    self::outputMessage("✓ Migrated {$stats['updated']} asset ID(s) for '{$media_type_id}'", 'success', $context);

    // Handle asset data based on sync method.
    $fields = \Drupal::entityTypeManager()->getStorage('media_type')->load($media_type_id)->get('field_map');
    $media_field = $fields['file'];
    $source_data_table = 'media__' . $media_field;

    if ($sync_method === self::SYNC_METHOD) {
      self::copyAssetDataFromOldToNewTable($media_type_id, $media_field, $source_data_table, $context);
    }
    else {
      self::removeOldFiles($media_type_id, $media_field . '_target_id', $source_data_table, $context);
    }

    self::storeMigrationStats($media_type_id, $bundle_data, $stats['updated']);
  }

  /**
   * Migrate asset IDs from source to destination tables.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param string $source_table
   *   Source table name.
   * @param string $dest_table
   *   Destination table name.
   * @param string $dest_revision_table
   *   Destination revision table name.
   * @param string $media_type_id
   *   Media type ID.
   * @param int $total
   *   Total records to migrate.
   * @param \Psr\Log\LoggerInterface $logger
   *   Logger instance.
   * @param array $context
   *   Batch context.
   *
   * @return array
   *   Statistics array with 'processed' and 'updated' counts.
   */
  private static function migrateAssetIds(Connection $database, string $source_table, string $dest_table, string $dest_revision_table, string $media_type_id, int $total, LoggerInterface $logger, array &$context = []): array {
    $processed = $updated = 0;
    $schema = $database->schema();
    $revision_table_exists = $schema->tableExists($dest_revision_table);

    while ($processed < $total) {
      $remaining = self::getTableRecordCount($database, $source_table, $media_type_id);
      if ($remaining === 0) {
        $message = "No more records to process for {$media_type_id}";
        $logger->notice($message);
        self::outputMessage($message, 'status', $context);
        break;
      }

      $source_data = self::fetchBatchData($database, $source_table, $media_type_id, self::BATCH_SIZE_LARGE, [
        'bundle',
        'deleted',
        'entity_id',
        'revision_id',
        'langcode',
        'delta',
        self::LEGACY_FIELD_ID . '_value',
      ]);

      if (empty($source_data)) {
        break;
      }

      $batch_count = count($source_data);

      $transaction = $database->startTransaction();

      try {
        $insert_data = self::prepareAssetIdInsertData($source_data);
        $entity_ids = array_unique(array_column($insert_data, 'entity_id'));

        self::bulkInsertAssetIds($database, $dest_table, $insert_data);

        if ($revision_table_exists) {
          self::bulkInsertAssetIds($database, $dest_revision_table, $insert_data);
        }

        self::bulkDeleteProcessedRecords($database, $source_table, $media_type_id, $entity_ids);

        unset($transaction);

        $updated += count($insert_data);
        $processed += count($source_data);

        // Show progress after processing this batch.
        self::updateBatchProgress($context, "Migrating asset IDs for {$media_type_id}", $processed, $total);
      }
      catch (\Exception $e) {
        $transaction->rollBack();
        $message = "Error processing batch for {$media_type_id}: {$e->getMessage()}";
        self::outputMessage($message, 'error', $context);
        throw $e;
      }
    }

    return ['processed' => $processed, 'updated' => $updated];
  }

  /**
   * Prepare insert data for asset IDs.
   *
   * @param array $source_data
   *   Source data array.
   *
   * @return array
   *   Prepared insert data.
   */
  private static function prepareAssetIdInsertData(array $source_data): array {
    $insert_data = [];

    foreach ($source_data as $data) {
      $insert_data[] = [
        'bundle' => $data->bundle,
        'deleted' => $data->deleted,
        'entity_id' => $data->entity_id,
        'revision_id' => $data->revision_id,
        'langcode' => $data->langcode,
        'delta' => $data->delta,
        self::DAM_FIELD_ID . '_asset_id' => $data->field_acquiadam_asset_id_value,
      ];
    }

    return $insert_data;
  }

  /**
   * Bulk insert asset IDs into destination table.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param array $insert_data
   *   Data to insert.
   */
  private static function bulkInsertAssetIds(Connection $database, string $table, array $insert_data): void {
    $insert_query = $database->insert($table)->fields([
      'bundle',
      'deleted',
      'entity_id',
      'revision_id',
      'langcode',
      'delta',
      self::DAM_FIELD_ID . '_asset_id',
    ]);

    $has_records = FALSE;
    foreach ($insert_data as $row) {
      // Check if record already exists based on primary key.
      if (!self::checkRecordExists($database, $table, $row)) {
        $insert_query->values($row);
        $has_records = TRUE;
      }
    }

    // Only execute if we have records to insert.
    if ($has_records) {
      $insert_query->execute();
    }
  }

  /**
   * Copy asset data from the legacy to the modern table.
   *
   * @param string $media_type_id
   *   The media type ID.
   * @param string $media_field
   *   The media field name.
   * @param string $source_table
   *   The source table name.
   * @param array $context
   *   Batch context.
   */
  public static function copyAssetDataFromOldToNewTable(string $media_type_id, string $media_field, string $source_table, array &$context = []): void {
    $database = \Drupal::service('database');
    $schema = $database->schema();

    if (!$schema->tableExists($source_table)) {
      return;
    }

    $total = self::getTableRecordCount($database, $source_table, $media_type_id);
    if ($total === 0) {
      return;
    }

    $field_config = self::getFieldConfiguration($media_field);
    if (!$field_config) {
      return;
    }

    if (!$schema->tableExists($field_config['dest_table'])) {
      return;
    }

    self::outputMessage("→ Copying asset data for '{$media_type_id}' ({$total} records)...", 'status', $context);

    $processed = 0;
    $updated = 0;
    $revision_table_exists = $schema->tableExists($field_config['dest_revision_table']);

    while ($processed < $total) {
      $source_data = self::fetchBatchData($database, $source_table, $media_type_id, self::BATCH_SIZE_LARGE, $field_config['source_fields']);

      if (empty($source_data)) {
        break;
      }

      $transaction = $database->startTransaction();

      try {
        $insert_data = self::prepareAssetDataInsertData($source_data, $media_field, $field_config);
        $entity_ids = array_unique(array_column($insert_data, 'entity_id'));

        self::bulkInsertAssetData($database, $field_config['dest_table'], $field_config['insert_fields'], $insert_data);

        if ($revision_table_exists) {
          self::bulkInsertAssetData($database, $field_config['dest_revision_table'], $field_config['insert_fields'], $insert_data);
        }

        self::bulkDeleteProcessedRecords($database, $source_table, $media_type_id, $entity_ids);

        unset($transaction);

        $updated += count($insert_data);
        $processed += count($source_data);

        // Show progress after processing this batch.
        self::updateBatchProgress($context, "Copying asset data for {$media_type_id}", $processed, $total);
      }
      catch (\Exception $e) {
        $transaction->rollBack();
        $message = "✗ Error copying asset data for {$media_type_id}: {$e->getMessage()}";
        self::outputMessage($message, 'error', $context);
        throw $e;
      }
    }

    self::outputMessage("✓ Copied asset data: {$updated} records for '{$media_type_id}'", 'success', $context);
  }

  /**
   * Get field configuration for asset data migration.
   *
   * @param string $media_field
   *   Media field name.
   *
   * @return array|null
   *   Field configuration array or NULL.
   */
  private static function getFieldConfiguration(string $media_field): ?array {
    $base_fields = ['bundle', 'deleted', 'entity_id', 'revision_id', 'langcode', 'delta'];

    $config = match ($media_field) {
      self::LEGACY_FIELD_AUDIO, self::LEGACY_FIELD_DOC, self::LEGACY_FIELD_FILE, self::LEGACY_FIELD_VIDEO => [
        'dest_table' => 'media__' . self::MEDIA_FILE_FIELD,
        'dest_revision_table' => 'media_revision__' . self::MEDIA_FILE_FIELD,
        'source_fields' => array_merge($base_fields, [
          $media_field . '_target_id',
          $media_field . '_display',
          $media_field . '_description',
        ]),
        'insert_fields' => array_merge($base_fields, [self::MEDIA_FILE_FIELD . '_target_id']),
      ],
      self::LEGACY_FIELD_IMAGE => [
        'dest_table' => 'media__' . self::MEDIA_IMAGE_FIELD,
        'dest_revision_table' => 'media_revision__' . self::MEDIA_IMAGE_FIELD,
        'source_fields' => array_merge($base_fields, [
          self::LEGACY_FIELD_IMAGE . '_target_id',
          self::LEGACY_FIELD_IMAGE . '_alt',
          self::LEGACY_FIELD_IMAGE . '_title',
          self::LEGACY_FIELD_IMAGE . '_width',
          self::LEGACY_FIELD_IMAGE . '_height',
        ]),
        'insert_fields' => array_merge($base_fields, [
          self::MEDIA_IMAGE_FIELD . '_target_id',
          self::MEDIA_IMAGE_FIELD . '_alt',
          self::MEDIA_IMAGE_FIELD . '_title',
          self::MEDIA_IMAGE_FIELD . '_width',
          self::MEDIA_IMAGE_FIELD . '_height',
        ]),
      ],
      default => NULL,
    };

    return $config;
  }

  /**
   * Prepare insert data for asset data migration.
   *
   * @param array $source_data
   *   Source data.
   * @param string $media_field
   *   Media field name.
   * @param array $field_config
   *   Field configuration.
   *
   * @return array
   *   Prepared insert data.
   */
  private static function prepareAssetDataInsertData(array $source_data, string $media_field, array $field_config): array {
    $insert_data = [];

    foreach ($source_data as $data) {
      $field_data = [
        'bundle' => $data->bundle,
        'deleted' => $data->deleted,
        'entity_id' => $data->entity_id,
        'revision_id' => $data->revision_id,
        'langcode' => $data->langcode,
        'delta' => $data->delta,
      ];

      if ($media_field === self::LEGACY_FIELD_IMAGE) {
        $field_data[self::MEDIA_IMAGE_FIELD . '_target_id'] = $data->field_acquiadam_asset_image_target_id;
        $field_data[self::MEDIA_IMAGE_FIELD . '_alt'] = $data->field_acquiadam_asset_image_alt;
        $field_data[self::MEDIA_IMAGE_FIELD . '_title'] = $data->field_acquiadam_asset_image_title;
        $field_data[self::MEDIA_IMAGE_FIELD . '_width'] = $data->field_acquiadam_asset_image_width;
        $field_data[self::MEDIA_IMAGE_FIELD . '_height'] = $data->field_acquiadam_asset_image_height;
      }
      else {
        $field_data[self::MEDIA_FILE_FIELD . '_target_id'] = $data->{$media_field . '_target_id'};
      }

      $insert_data[] = $field_data;
    }

    return $insert_data;
  }

  /**
   * Bulk insert asset data.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param array $fields
   *   Field names.
   * @param array $insert_data
   *   Data to insert.
   */
  private static function bulkInsertAssetData(Connection $database, string $table, array $fields, array $insert_data): void {
    $insert_query = $database->insert($table)->fields($fields);

    $has_records = FALSE;
    foreach ($insert_data as $row) {
      // Check if record already exists based on primary key.
      if (!self::checkRecordExists($database, $table, $row)) {
        $insert_query->values($row);
        $has_records = TRUE;
      }
    }

    // Only execute if we have records to insert.
    if ($has_records) {
      $insert_query->execute();
    }
  }

  /**
   * Remove old files for the given media type id.
   *
   * @param string $media_type_id
   *   The media type id.
   * @param string $media_field
   *   The media field name.
   * @param string $source_table
   *   The source data table.
   * @param array $context
   *   Batch context.
   */
  public static function removeOldFiles(string $media_type_id, string $media_field, string $source_table, array &$context = []): void {
    $database = \Drupal::service('database');
    $logger = \Drupal::logger('media_acquiadam');
    $schema = $database->schema();

    if (!$schema->tableExists($source_table)) {
      $message = "Source table {$source_table} does not exist";
      $logger->warning($message);
      self::outputMessage($message, 'warning', $context);
      return;
    }

    $total = self::getTableRecordCount($database, $source_table, $media_type_id);
    if ($total === 0) {
      $message = "No files found for media type {$media_type_id}";
      $logger->info($message);
      self::outputMessage($message, 'status', $context);
      return;
    }

    $message = "Starting deletion of {$total} files for media type {$media_type_id}";
    $logger->info($message);
    self::outputMessage($message, 'status', $context);

    $file_storage = \Drupal::entityTypeManager()->getStorage('file');
    $stats = self::processFileDelete($database, $source_table, $media_type_id, $media_field, $file_storage, $total, $logger, $context);

    $message = "Completed deletion: {$stats['deleted']} files deleted, {$stats['errors']} errors from {$total} total files";
    $logger->info($message);
    self::outputMessage($message, 'success', $context);
  }

  /**
   * Process file deletion in batches.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $source_table
   *   Source table name.
   * @param string $media_type_id
   *   Media type ID.
   * @param string $media_field
   *   Media field name.
   * @param mixed $file_storage
   *   File storage service.
   * @param int $total
   *   Total files to process.
   * @param \Psr\Log\LoggerInterface $logger
   *   Logger instance.
   * @param array $context
   *   Batch context.
   *
   * @return array
   *   Statistics with 'deleted' and 'errors' counts.
   */
  private static function processFileDelete(Connection $database, string $source_table, string $media_type_id, string $media_field, $file_storage, int $total, LoggerInterface $logger, array &$context = []): array {
    $processed = $deleted = $errors = 0;

    while ($processed < $total) {
      $source_data = self::fetchBatchData($database, $source_table, $media_type_id, self::BATCH_SIZE_SMALL, [
        'entity_id',
        'revision_id',
        'langcode',
        'delta',
        $media_field,
      ]);

      if (empty($source_data)) {
        break;
      }

      self::updateBatchProgress($context, "Deleting files for {$media_type_id}", $processed, $total);

      $entity_ids_to_delete = [];

      foreach ($source_data as $data) {
        $file_id = $data->{$media_field};

        if (empty($file_id)) {
          $entity_ids_to_delete[] = $data->entity_id;
          continue;
        }

        try {
          $file = $file_storage->load($file_id);
          if ($file) {
            $file->delete();
            $deleted++;
          }
        }
        catch (\Exception $e) {
          $errors++;
          $logger->error("Failed to delete file with FID {$file_id}: {$e->getMessage()}");
        }

        $entity_ids_to_delete[] = $data->entity_id;
      }

      if (!empty($entity_ids_to_delete)) {
        self::bulkDeleteProcessedRecords($database, $source_table, $media_type_id, array_unique($entity_ids_to_delete));
      }

      $processed += count($source_data);

      // Progress logging for CLI.
      if ($processed % (self::BATCH_SIZE_SMALL * self::PROGRESS_LOG_INTERVAL) === 0) {
        $message = "Progress: {$processed}/{$total} files processed, {$deleted} deleted, {$errors} errors";
        self::outputMessage($message, 'status', $context);
      }

      // Memory cleanup.
      if ($processed % (self::BATCH_SIZE_SMALL * self::MEMORY_CLEANUP_INTERVAL) === 0) {
        gc_collect_cycles();
      }
    }

    return ['deleted' => $deleted, 'errors' => $errors];
  }

  /**
   * Copy asset description from the legacy to the modern alt text table.
   *
   * @param string $media_type_id
   *   The media type id.
   * @param array $context
   *   Batch context.
   */
  public static function copyAssetDescriptionFromOldToNewTable(string $media_type_id, array &$context = []): void {
    $database = \Drupal::service('database');

    $source_table = 'media__' . self::LEGACY_FIELD_DESCRIPTION;
    $dest_table = 'media__' . self::DAM_FIELD_ALT_TEXT;
    $dest_revision_table = 'media_revision__' . self::DAM_FIELD_ALT_TEXT;

    if (!self::validateTablesExist($database, [$source_table, $dest_table])) {
      return;
    }

    $total = self::getTableRecordCount($database, $source_table, $media_type_id);
    if ($total === 0) {
      // Silently skip if no descriptions.
      return;
    }

    self::outputMessage("→ Migrating {$total} description(s) for '{$media_type_id}'...", 'status', $context);

    $processed = 0;
    $updated = 0;
    $offset = 0;
    $schema = $database->schema();
    $revision_table_exists = $schema->tableExists($dest_revision_table);

    while ($offset < $total) {
      $source_data = $database->select($source_table, 's')
        ->fields('s', [
          'bundle',
          'deleted',
          'entity_id',
          'revision_id',
          'langcode',
          'delta',
          self::LEGACY_FIELD_DESCRIPTION . '_value',
        ])
        ->condition('bundle', $media_type_id)
        ->range($offset, self::BATCH_SIZE_LARGE)
        ->execute()
        ->fetchAll();

      if (empty($source_data)) {
        break;
      }

      $transaction = $database->startTransaction();

      try {
        $insert_data = self::prepareDescriptionInsertData($source_data);

        self::bulkInsertDescriptions($database, $dest_table, $insert_data);

        if ($revision_table_exists) {
          self::bulkInsertDescriptions($database, $dest_revision_table, $insert_data);
        }

        unset($transaction);

        $updated += count($insert_data);
        $processed += count($source_data);
        $offset += self::BATCH_SIZE_LARGE;
      }
      catch (\Exception $e) {
        $transaction->rollBack();
        $message = "✗ Error migrating descriptions for {$media_type_id}: {$e->getMessage()}";
        self::outputMessage($message, 'error', $context);
        throw $e;
      }
    }

    self::outputMessage("✓ Migrated {$updated} description(s) for '{$media_type_id}'", 'success', $context);
  }

  /**
   * Prepare insert data for descriptions.
   *
   * @param array $source_data
   *   Source data.
   *
   * @return array
   *   Prepared insert data.
   */
  private static function prepareDescriptionInsertData(array $source_data): array {
    $insert_data = [];

    foreach ($source_data as $data) {
      $description_value = $data->field_acquiadam_asset_descrip_value;

      // Truncate description to fit varchar limit.
      if (strlen($description_value) > self::DESCRIPTION_MAX_LENGTH) {
        $description_value = substr($description_value, 0, self::DESCRIPTION_MAX_LENGTH);
      }

      $insert_data[] = [
        'bundle' => $data->bundle,
        'deleted' => $data->deleted,
        'entity_id' => $data->entity_id,
        'revision_id' => $data->revision_id,
        'langcode' => $data->langcode,
        'delta' => $data->delta,
        self::DAM_FIELD_ALT_TEXT . '_value' => $description_value,
      ];
    }

    return $insert_data;
  }

  /**
   * Bulk insert descriptions.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param array $insert_data
   *   Data to insert.
   */
  private static function bulkInsertDescriptions(Connection $database, string $table, array $insert_data): void {
    $insert_query = $database->insert($table)->fields([
      'bundle',
      'deleted',
      'entity_id',
      'revision_id',
      'langcode',
      'delta',
      self::DAM_FIELD_ALT_TEXT . '_value',
    ]);

    $has_records = FALSE;
    foreach ($insert_data as $row) {
      // Check if record already exists based on primary key.
      if (!self::checkRecordExists($database, $table, $row)) {
        $insert_query->values($row);
        $has_records = TRUE;
      }
    }

    // Only execute if we have records to insert.
    if ($has_records) {
      $insert_query->execute();
    }
  }

  /**
   * Check if a record exists in the table based on primary key fields.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param array $row
   *   Row data containing primary key fields.
   *
   * @return bool
   *   TRUE if record exists, FALSE otherwise.
   */
  private static function checkRecordExists(Connection $database, string $table, array $row): bool {
    $exists = $database->select($table, 't')
      ->fields('t', ['entity_id'])
      ->condition('entity_id', $row['entity_id'])
      ->condition('revision_id', $row['revision_id'])
      ->condition('langcode', $row['langcode'])
      ->condition('delta', $row['delta'])
      ->condition('bundle', $row['bundle'])
      ->countQuery()
      ->execute()
      ->fetchField();

    return (bool) $exists;
  }

  /**
   * Validate that required tables exist.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param array $tables
   *   Array of table names to check.
   *
   * @return bool
   *   TRUE if all tables exist, FALSE otherwise.
   */
  private static function validateTablesExist(Connection $database, array $tables): bool {
    $schema = $database->schema();

    foreach ($tables as $table) {
      if (!$schema->tableExists($table)) {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Get record count for a table filtered by media type.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param string $media_type_id
   *   Media type ID.
   *
   * @return int
   *   Record count.
   */
  private static function getTableRecordCount(Connection $database, string $table, string $media_type_id): int {
    return (int) $database->select($table, 's')
      ->condition('s.bundle', $media_type_id)
      ->countQuery()
      ->execute()
      ->fetchField();
  }

  /**
   * Fetch batch data from source table.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param string $media_type_id
   *   Media type ID.
   * @param int $batch_size
   *   Batch size.
   * @param array $fields
   *   Fields to fetch.
   *
   * @return array
   *   Fetched data.
   */
  private static function fetchBatchData(Connection $database, string $table, string $media_type_id, int $batch_size, array $fields): array {
    return $database->select($table, 's')
      ->fields('s', $fields)
      ->condition('s.bundle', $media_type_id)
      ->orderBy('s.entity_id')
      ->orderBy('s.delta')
      ->range(0, $batch_size)
      ->execute()
      ->fetchAll();
  }

  /**
   * Bulk delete processed records from source table.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Database connection.
   * @param string $table
   *   Table name.
   * @param string $media_type_id
   *   Media type ID.
   * @param array $entity_ids
   *   Array of entity IDs to delete.
   */
  private static function bulkDeleteProcessedRecords(Connection $database, string $table, string $media_type_id, array $entity_ids): void {
    foreach (array_chunk($entity_ids, 100) as $chunk) {
      $database->delete($table)
        ->condition('bundle', $media_type_id)
        ->condition('entity_id', $chunk, 'IN')
        ->execute();
    }
  }

  /**
   * Store migration statistics.
   *
   * @param string $media_type_id
   *   Media type ID.
   * @param array $bundle_data
   *   Bundle data.
   * @param int $migrated_count
   *   Count of migrated assets.
   */
  private static function storeMigrationStats(string $media_type_id, array $bundle_data, int $migrated_count): void {
    $migrated_data = \Drupal::state()->get('media_acquiadam.migrated_data', []);

    $migrated_data[$media_type_id] = [
      'media_type_label' => $bundle_data['media_type_label'],
      'sync_method' => $bundle_data['sync_method'],
      'target_source_type' => $bundle_data['target_source_type'],
      'migrated_assets_count' => $migrated_count,
    ];

    \Drupal::state()->set('media_acquiadam.migrated_data', $migrated_data);
  }

  /**
   * Finish the migration process.
   *
   * @param bool $success
   *   TRUE if batch completed successfully.
   * @param array $results
   *   Batch results.
   */
  public static function finish(bool $success, array $results): void {
    if ($success) {
      self::outputMessage("\n" . str_repeat('=', 60), 'status');
      self::outputMessage("Migration Process Completed Successfully", 'success');
      self::outputMessage(str_repeat('=', 60), 'status');

      // Update entity form display for DAM media tyles to media library widget.
      self::switchToMediaLibrary();

      // Show summary counts.
      $deleted_types = \Drupal::state()->get('media_acquiadam.delete_media_type', []);
      $updated_types = \Drupal::state()->get('media_acquiadam.migrated_data', []);

      if (!empty($deleted_types)) {
        self::outputMessage("\nDeleted " . count($deleted_types) . " legacy media type(s)", 'status');
      }

      if (!empty($updated_types)) {
        self::outputMessage("\nMigration Summary:", 'status');
        foreach ($updated_types as $media_type_id => $data) {
          $message = "  • {$data['media_type_label']}: {$data['migrated_assets_count']} assets using '{$data['sync_method']}'";
          self::outputMessage($message, 'status');
        }
      }

      self::outputMessage("\n" . str_repeat('=', 60) . "\n", 'status');

      \Drupal::state()->set('media_acquiadam.migration_process_finished', time());

      // Display any error messages from batch context.
      if (!empty($results['errors'])) {
        self::outputMessage("\n=== Errors Encountered ===", 'error');
        foreach ($results['errors'] as $error) {
          self::outputMessage("  • {$error}", 'error');
        }
      }
    }
    else {
      self::outputMessage('Migration process finished with errors.', 'error');

      if (!empty($results['errors'])) {
        self::outputMessage("\n=== Errors ===", 'error');
        foreach ($results['errors'] as $error) {
          self::outputMessage("  • {$error}", 'error');
        }
      }
    }
  }

  /**
   * Update from entity browser to media library.
   */
  private static function switchToMediaLibrary(): void {
    $entity_type_manager = \Drupal::entityTypeManager();

    // Use the new DAM field ID since this runs after migration.
    $dam_bundles_all = $entity_type_manager->getStorage('media_type')
      ->loadByProperties(['source_configuration.source_field' => self::DAM_FIELD_ID]);
    $dam_bundles = array_map(fn($bundle) => $bundle->id(), $dam_bundles_all);

    $form_displays = $entity_type_manager->getStorage('entity_form_display')->loadByProperties();
    $entity_field_config = $entity_type_manager->getStorage('field_config');

    foreach ($form_displays as $key => $form_display) {
      foreach ($form_display->getComponents() as $field_name => $component) {
        [$entity_type, $bundle] = explode('.', $key);
        $field_config = $entity_field_config->load("{$entity_type}.{$bundle}.{$field_name}");

        if (!$field_config || $field_config->getType() !== 'entity_reference') {
          continue;
        }

        $target_bundles = $field_config->getSettings()['handler_settings']['target_bundles'] ?? [];
        if (!array_intersect($target_bundles, $dam_bundles)) {
          continue;
        }

        $form_display->setSyncing(TRUE);

        // Always switch to media library widget,
        // regardless of the current component type.
        $component['type'] = 'media_library_widget';
        $component['settings'] = ['media_types' => $target_bundles];
        $form_display->setComponent($field_name, $component)->save();
      }
    }
  }

}
