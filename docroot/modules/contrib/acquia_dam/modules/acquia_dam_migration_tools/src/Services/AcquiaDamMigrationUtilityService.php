<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Services;

/**
 * Centralizes module-wide constants for the Acquia DAM Migration Tools.
 *
 * All module constants are held privately and exposed through public getters
 * so dependent classes no longer need to import the classes that previously
 * owned them.
 */
class AcquiaDamMigrationUtilityService {

  /**
   * The migration preferences configuration object name.
   */
  private const MODULE_SETTINGS_NAME = 'acquia_dam_migration_tools.migration_preferences';

  /**
   * The queue name used for media migration items.
   */
  private const QUEUE_NAME = 'acquia_dam_media_migration';

  /**
   * The database table tracking queued media IDs for dedup.
   */
  private const QUEUE_MAP_TABLE = 'acquia_dam_migration_queue_map';

  /**
   * The lock name prefix for progress updates.
   */
  private const LOCK_NAME = 'acquia_dam_migration_progress';

  /**
   * The synthetic Drupal field for the media source's alt text.
   */
  private const ALT_TEXT_FIELD = 'alt_text';

  /**
   * The synthetic Drupal field for the media source's description.
   */
  private const DESCRIPTION_FIELD = 'description';

  /**
   * DAM metadata field types backed by a vocabulary.
   *
   * Values mapped to these field types must exist in the field vocabulary.
   *
   * @var string[]
   */
  private const VOCAB_FIELD_TYPES = [
    'selection_list',
    'selection_list_multi',
    'checkboxes',
  ];

  /**
   * The state key holding the migration queue state.
   */
  private const STATE_QUEUE = 'acquia_dam.migration_queue_state';

  /**
   * The state key holding the per-media-type migration progress.
   */
  private const STATE_PROGRESS = 'acquia_dam.migration_progress';

  /**
   * The state key holding the timestamp of the last completed migration.
   */
  private const STATE_PROCESS_FINISHED = 'acquia_dam.migration_process_finished';

  /**
   * The state key holding the aggregated migrated data summary.
   */
  private const STATE_MIGRATED_DATA = 'acquia_dam.migrated_data';

  /**
   * The state key holding the failed uploads summary.
   */
  private const STATE_FAILED_UPLOADS = 'acquia_dam.failed_uploads';

  /**
   * The state keys cleared when the migration is reset.
   *
   * @var string[]
   */
  private const RESET_STATE_KEYS = [
    self::STATE_QUEUE,
    self::STATE_PROGRESS,
    self::STATE_PROCESS_FINISHED,
    self::STATE_MIGRATED_DATA,
    self::STATE_FAILED_UPLOADS,
  ];

  /**
   * Gets the migration preferences configuration object name.
   *
   * @return string
   *   The configuration object name.
   */
  public function getModuleSettingsName(): string {
    return self::MODULE_SETTINGS_NAME;
  }

  /**
   * Gets the migration queue name.
   *
   * @return string
   *   The queue name.
   */
  public function getQueueName(): string {
    return self::QUEUE_NAME;
  }

  /**
   * Gets the queue dedup tracking table name.
   *
   * @return string
   *   The database table name.
   */
  public function getQueueMapTable(): string {
    return self::QUEUE_MAP_TABLE;
  }

  /**
   * Gets the lock name prefix for progress updates.
   *
   * @return string
   *   The lock name.
   */
  public function getLockName(): string {
    return self::LOCK_NAME;
  }

  /**
   * Gets the synthetic alt text field name.
   *
   * @return string
   *   The field name.
   */
  public function getAltTextField(): string {
    return self::ALT_TEXT_FIELD;
  }

  /**
   * Gets the synthetic description field name.
   *
   * @return string
   *   The field name.
   */
  public function getDescriptionField(): string {
    return self::DESCRIPTION_FIELD;
  }

  /**
   * Gets the DAM metadata field types backed by a vocabulary.
   *
   * @return string[]
   *   The field type machine names.
   */
  public function getVocabFieldTypes(): array {
    return self::VOCAB_FIELD_TYPES;
  }

  /**
   * Gets the state key holding the migration queue state.
   *
   * @return string
   *   The state key.
   */
  public function getStateQueueKey(): string {
    return self::STATE_QUEUE;
  }

  /**
   * Gets the state key holding the per-media-type migration progress.
   *
   * @return string
   *   The state key.
   */
  public function getStateProgressKey(): string {
    return self::STATE_PROGRESS;
  }

  /**
   * Gets the state key holding the last completed migration timestamp.
   *
   * @return string
   *   The state key.
   */
  public function getStateProcessFinishedKey(): string {
    return self::STATE_PROCESS_FINISHED;
  }

  /**
   * Gets the state key holding the aggregated migrated data summary.
   *
   * @return string
   *   The state key.
   */
  public function getStateMigratedDataKey(): string {
    return self::STATE_MIGRATED_DATA;
  }

  /**
   * Gets the state key holding the failed uploads summary.
   *
   * @return string
   *   The state key.
   */
  public function getStateFailedUploadsKey(): string {
    return self::STATE_FAILED_UPLOADS;
  }

  /**
   * Gets the state keys cleared when the migration is reset.
   *
   * @return string[]
   *   The state keys.
   */
  public function getResetStateKeys(): array {
    return self::RESET_STATE_KEYS;
  }

}
