<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Traits;

use Drupal\acquia_dam\Service\MediaTypeFieldOptions;
use Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch;
use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\Component\Plugin\PluginManagerInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\State\StateInterface;

/**
 * The migration trait definition for core media types to Acquia DAM.
 */
trait MigrationTrait {

  /**
   * Drupal entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Drupal config service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The Logger Factory Service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * The database connection to use.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The media source plugin manager service.
   *
   * @var \Drupal\Component\Plugin\PluginManagerInterface
   */
  protected $mediaSourcePluginManager;

  /**
   * The media type field options service.
   *
   * @var \Drupal\acquia_dam\Service\MediaTypeFieldOptions
   */
  protected $mediaTypeFieldOptions;

  /**
   * The Drupal State Service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * The migration utility service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   */
  protected $migrationUtilityService;

  /**
   * Retrieves core media types for migration.
   *
   * @return array
   *   An array of core media types.
   */
  protected function getCoreMediaTypes(): array {
    $core_sources = ['file', 'image', 'video_file', 'audio_file'];
    $media_types = $this->getEntityTypeManager()->getStorage('media_type')
      ->loadByProperties(['source' => $core_sources]);
    $media_counts = MigrationProcessBatch::getMediaCounts(array_keys($media_types));

    // Find media types that have no media items and set their count to 0.
    $missing_media_types = array_diff_key($media_types, $media_counts);
    $default_counts = array_fill_keys(array_keys($missing_media_types), "0");

    // Combine the counts of media items with the default counts.
    $combined_counts = $media_counts + $default_counts;

    // Map the media types to an array with detailed information.
    $core_media_types = [];
    foreach (array_keys($combined_counts) as $bundle_id) {
      $core_media_types[$bundle_id] = [
        'machine_name' => $bundle_id,
        'media_source_type' => $media_types[$bundle_id]->getSource()->getPluginId(),
        'media_source_field' => $media_types[$bundle_id]->getSource()->getConfiguration()['source_field'],
        'label' => $media_types[$bundle_id]->label(),
        'count' => $combined_counts[$bundle_id],
      ];
    }
    return $core_media_types;
  }

  /**
   * Get migration config for DAM.
   *
   * @return array
   *   An array of config data.
   */
  protected function getMigrationConfig(): array {
    return $this->getConfigFactory()->get($this->getMigrationUtilityService()->getModuleSettingsName())->get('stored_values') ?? [];
  }

  /**
   * Gets the available Drupal fields for a media bundle as options.
   *
   * Base fields (other than the media label) and read-only fields are excluded
   * via the acquia_dam.media_type_field_options service, which also powers the
   * media type form field mapping UI. The media label, the source field and the
   * DAM managed fields are additionally excluded so only real content fields
   * can be mapped to DAM metadata.
   *
   * @param string $media_type_id
   *   The media type machine name.
   * @param string $source_field
   *   The media source field name to exclude, or '' for none.
   *
   * @return array
   *   An array keyed by field machine name with field labels as values.
   */
  protected function getDrupalMetadataFieldOptions(string $media_type_id, string $source_field = ''): array {
    $eligible = $this->getMediaTypeFieldOptions()->getEligibleFields($media_type_id, FALSE);

    $options = [];
    foreach ($eligible as $field_name => $definition) {
      $options[$field_name] = (string) $definition->getLabel();
    }
    unset($options[$source_field], $options['acquia_dam_asset_id'], $options['acquia_dam_managed_file'], $options['acquia_dam_managed_image']);

    // Core image media type carry the alt text and other media types
    // carry the description field as a sub-property of the source field,
    // so expose it as a synthetic option so it can be mapped to
    // the DAM alt text metadata field.
    if ($this->isImageSource($media_type_id)) {
      $options['alt_text'] = 'Alt text';
    }
    else {
      $options['description'] = 'Description';
    }

    asort($options);
    return $options;
  }

  /**
   * Determines whether a media type sources image assets.
   *
   * @param string $media_type_id
   *   The media type machine name.
   *
   * @return bool
   *   TRUE when the media type's source is the image asset type.
   */
  protected function isImageSource(string $media_type_id): bool {
    $media_type = $this->getEntityTypeManager()->getStorage('media_type')->load($media_type_id);
    if (!$media_type) {
      return FALSE;
    }

    $source = $media_type->getSource();
    // The derivative ID covers DAM sources (e.g. 'image' for
    // acquia_dam_asset:image); core sources have no derivative so fall back to
    // the plugin ID (e.g. 'image' for the core image source).
    $asset_type = $source->getDerivativeId() ?? $source->getPluginId();

    return $asset_type === 'image';
  }

  /**
   * Normalizes submitted metadata mapping form values for storage.
   *
   * Transforms the form structure (keyed by media type machine name and then
   * by Drupal field name) into a flat map per media type, dropping rows where
   * either side of the mapping is empty. The Drupal field is the row key, as
   * the Drupal field column is rendered as static text rather than an input.
   *
   * @param array $metadata_mapping
   *   The submitted metadata mapping form values.
   *
   * @return array
   *   The normalized metadata mapping for storage, keyed by media type
   *   machine name with a flat drupal_field => dam_field map as each value.
   */
  protected function normalizeMetadataMapping(array $metadata_mapping): array {
    $normalized = [];

    foreach ($metadata_mapping as $media_type_id => $rows) {
      if (!is_array($rows)) {
        continue;
      }

      $mappings = [];
      foreach ($rows as $drupal_field => $row) {
        if (!is_array($row) || $drupal_field === '' || empty($row['dam_field'])) {
          continue;
        }
        $mappings[(string) $drupal_field] = (string) $row['dam_field'];
      }

      if ($mappings !== []) {
        $normalized[(string) $media_type_id] = $mappings;
      }
    }

    return $normalized;
  }

  /**
   * Gets the entity type manager service.
   *
   * @return \Drupal\Core\Entity\EntityTypeManagerInterface
   *   The entity type manager service.
   */
  protected function getEntityTypeManager(): EntityTypeManagerInterface {
    if (!$this->entityTypeManager) {
      $this->entityTypeManager = \Drupal::service('entity_type.manager');
    }

    return $this->entityTypeManager;
  }

  /**
   * Gets the config factory service.
   *
   * @return \Drupal\Core\Config\ConfigFactoryInterface
   *   The config factory service.
   */
  protected function getConfigFactory(): ConfigFactoryInterface {
    if (!$this->configFactory) {
      $this->configFactory = \Drupal::service('config.factory');
    }

    return $this->configFactory;
  }

  /**
   * Gets the logger factory service.
   *
   * @return \Drupal\Core\Logger\LoggerChannelInterface
   *   The logger service.
   */
  protected function getLoggerFactory(): LoggerChannelInterface {
    if (!$this->logger) {
      $this->logger = \Drupal::service('logger.factory')->get('acquia_dam_migration_tools');
    }

    return $this->logger;
  }

  /**
   * Gets the database service.
   *
   * @return \Drupal\Core\Database\Connection
   *   The database service.
   */
  protected function getDatabase(): Connection {
    if (!$this->database) {
      $this->database = \Drupal::service('database');
    }

    return $this->database;
  }

  /**
   * Gets the media source plugin manager service.
   *
   * @return \Drupal\Component\Plugin\PluginManagerInterface
   *   The media source plugin manager service.
   */
  protected function getMediaSourcePluginManager(): PluginManagerInterface {
    if (!$this->mediaSourcePluginManager) {
      $this->mediaSourcePluginManager = \Drupal::service('plugin.manager.media.source');
    }

    return $this->mediaSourcePluginManager;
  }

  /**
   * Gets the media type field options service.
   *
   * @return \Drupal\acquia_dam\Service\MediaTypeFieldOptions
   *   The media type field options service.
   */
  protected function getMediaTypeFieldOptions(): MediaTypeFieldOptions {
    if (!$this->mediaTypeFieldOptions) {
      $this->mediaTypeFieldOptions = \Drupal::service('acquia_dam.media_type_field_options');
    }

    return $this->mediaTypeFieldOptions;
  }

  /**
   * Gets the state service.
   *
   * @return \Drupal\Core\State\StateInterface
   *   The state service.
   */
  protected function getState(): StateInterface {
    if (!$this->state) {
      $this->state = \Drupal::service('state');
    }

    return $this->state;
  }

  /**
   * Gets the migration utility service.
   *
   * @return \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   *   The migration utility service.
   */
  protected function getMigrationUtilityService(): AcquiaDamMigrationUtilityService {
    if (!$this->migrationUtilityService) {
      $this->migrationUtilityService = \Drupal::service('acquia_dam_migration_tools.utility');
    }

    return $this->migrationUtilityService;
  }

  /**
   * Get the Acquia DAM plugin.
   *
   * @return array
   *   An array of Acquia DAM plugin definitions.
   */
  protected function getAcquiaDamPlugin(): array {
    $plugin = $this->getMediaSourcePluginManager()->getDefinitions();
    return array_filter($plugin, function ($plugin) {
      return $plugin['provider'] === 'acquia_dam';
    });
  }

  /**
   * Get Acquia DAM media types as options for bundle selection.
   *
   * @return array
   *   An array of media type options keyed by bundle machine name.
   */
  protected function getAcquiaDamMediaTypesAsOptions(): array {
    $plugin_ids = array_keys($this->getAcquiaDamPlugin());
    $media_types = $this->getEntityTypeManager()->getStorage('media_type')
      ->loadByProperties(['source' => $plugin_ids]);
    $options = [];
    foreach ($media_types as $machine_name => $media_type) {
      $options[$machine_name] = $media_type->label();
    }
    return $options;
  }

  /**
   * Get the source plugin ID for a given media type bundle.
   *
   * @param string $bundle_id
   *   The media type bundle machine name.
   *
   * @return string|null
   *   The source plugin ID, or NULL if not found.
   */
  protected function getSourcePluginIdFromBundle(string $bundle_id): ?string {
    $media_type = $this->getEntityTypeManager()->getStorage('media_type')->load($bundle_id);
    if ($media_type) {
      return $media_type->getSource()->getPluginId();
    }
    return NULL;
  }

  /**
   * Determines the sync method for a media type bundle from its config.
   *
   * @param string $bundle_id
   *   The media type bundle machine name.
   *
   * @return string
   *   The sync method ('sync' or 'embed').
   */
  protected function getSyncMethodFromBundle(string $bundle_id): string {
    $media_type = $this->getEntityTypeManager()->getStorage('media_type')->load($bundle_id);
    if ($media_type) {
      $source_config = $media_type->getSource()->getConfiguration();
      return !empty($source_config['download_assets']) ? 'sync' : 'embed';
    }
    return 'embed';
  }

}
