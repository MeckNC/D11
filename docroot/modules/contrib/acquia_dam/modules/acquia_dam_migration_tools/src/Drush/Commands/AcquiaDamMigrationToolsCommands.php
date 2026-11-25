<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Drush\Commands;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\CommandError;
use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\acquia_dam_migration_tools\Services\MigrationQueueService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Drush commands for managing Acquia DAM media migrations.
 */
final class AcquiaDamMigrationToolsCommands extends DrushCommands {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaDamMigrationToolsCommands object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The configuration factory service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler service.
   * @param \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService $migrationQueueService
   *   The migration queue service.
   * @param \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService $migrationUtilityService
   *   The migration utility service.
   */
  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly MigrationQueueService $migrationQueueService,
    private readonly AcquiaDamMigrationUtilityService $migrationUtilityService,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new static(
      $container->get('config.factory'),
      $container->get('state'),
      $container->get('module_handler'),
      $container->get('acquia_dam_migration_tools.migration_queue'),
      $container->get('acquia_dam_migration_tools.utility'),
    );
  }

  /**
   * Syncs controlled vocabulary values from Drupal to DAM.
   *
   * Examines metadata field mappings, identifies controlled vocabulary fields
   * in DAM (SelectionList, CheckboxGroup, Palette), collects all Drupal values
   * and pushes missing values to DAM. Run this before migration to ensure
   * metadata values aren't silently dropped during asset upload.
   *
   * @command acquia-dam:sync-vocabulary
   * @aliases ad:sv
   *
   * @usage drush acquia-dam:sync-vocabulary
   *   Sync controlled vocabulary values to DAM.
   * @usage drush ad:sv
   *   Sync controlled vocabulary values (alias).
   */
  #[CLI\Command(name: 'acquia-dam:sync-vocabulary', aliases: ['ad:sv'])]
  #[CLI\Usage(name: 'acquia-dam:sync-vocabulary', description: 'Sync controlled vocabulary values to DAM.')]
  #[CLI\Usage(name: 'ad:sv', description: 'Sync controlled vocabulary values (alias).')]
  #[CLI\Help(description: 'Syncs controlled vocabulary values from Drupal to DAM to prevent metadata loss during migration.')]
  public function syncVocabulary(): void {
    $stored_values = $this->configFactory->get($this->migrationUtilityService->getModuleSettingsName())->get('stored_values');

    if (empty($stored_values)) {
      $this->logger()->error($this->t('Migration preferences are not configured. Please visit /admin/config/media/acquia-dam/migration to configure the migration first.'));
      return;
    }

    $this->logger()->notice($this->t('Syncing controlled vocabulary values to DAM...'));

    $vocab_result = $this->migrationQueueService->syncControlledVocabularyValues($stored_values);

    // Store sync timestamp and results in state.
    $this->state->set('acquia_dam.vocabulary_sync_last', [
      'timestamp' => time(),
      'result' => $vocab_result,
    ]);

    if ($vocab_result['processed'] > 0) {
      $this->logger()->info($this->t('Synced @fields fields, added @added values to DAM.', [
        '@fields' => $vocab_result['processed'],
        '@added' => $vocab_result['added'],
      ]));

      if ($vocab_result['failed'] > 0) {
        $this->logger()->warning($this->t('Failed to add @failed values. Check logs for details.', [
          '@failed' => $vocab_result['failed'],
        ]));
      }

      // Show per-field details if available.
      if (!empty($vocab_result['details'])) {
        $this->output()->writeln('');
        $this->output()->writeln('Details:');
        foreach ($vocab_result['details'] as $field => $counts) {
          if ($counts['added'] > 0 || $counts['failed'] > 0) {
            $this->output()->writeln(sprintf('  • field %s: added +%d values (%d failed)', $field, $counts['added'], $counts['failed']));
          }
        }
      }
    }
    else {
      $this->logger()->notice($this->t('No controlled vocabulary fields found in metadata mapping.'));
    }
  }

  /**
   * Queues media items for migration to Acquia DAM.
   *
   * Stores the migrated media types mapping and then queues every eligible
   * media entity for the migration queue worker to process.
   *
   * @command acquia-dam:queue-migration
   * @aliases ad:qm
   *
   * @usage drush acquia-dam:queue-migration
   *   Queue media items for migration.
   * @usage drush ad:qm
   *   Queue media items for migration (alias).
   */
  #[CLI\Command(name: 'acquia-dam:queue-migration', aliases: ['ad:qm'])]
  #[CLI\Usage(name: 'acquia-dam:queue-migration', description: 'Queue media items for migration.')]
  #[CLI\Usage(name: 'ad:qm', description: 'Queue media items for migration (alias).')]
  #[CLI\Help(description: 'Queues media items for migration to Acquia DAM after storing the migrated media types mapping.')]
  public function queueMigration(): void {
    $stored_values = $this->configFactory->get($this->migrationUtilityService->getModuleSettingsName())->get('stored_values');

    if (empty($stored_values)) {
      $this->logger()->error($this->t('Migration preferences are not configured. Please visit /admin/config/media/acquia-dam/migration to configure the migration first.'));
      return;
    }

    $this->logger()->notice($this->t('Starting migration queue process...'));

    // Step 1: Perform media type operations.
    $this->logger()->notice($this->t('Step 1: Performing media type operations...'));
    $this->migrationQueueService->performMediaTypeOperations($stored_values);

    // Step 2: Queue media items.
    $this->logger()->notice($this->t('Step 2: Queuing media items...'));
    $stats = $this->migrationQueueService->queueMediaForMigration($stored_values);

    $this->output()->writeln('');
    $this->output()->writeln('Media items queued for migration:');
    $this->output()->writeln('================================');

    $total_queued = 0;
    $total_skipped = 0;
    foreach ($stats as $stat) {
      $this->output()->writeln(sprintf('• %s: %d items queued, %d items already in queue or migrated.', $stat['media_type_label'], $stat['queued'], $stat['skipped']));
      $total_queued += $stat['queued'];
      $total_skipped += $stat['skipped'];
    }

    $this->output()->writeln('');
    $this->logger()->info($this->t('Queued @queued items (@skipped items already in queue or migrated.).', [
      '@queued' => $total_queued,
      '@skipped' => $total_skipped,
    ]));
  }

  /**
   * Processes the migration queue.
   *
   * Runs the batch queue processor over the pending migration items,
   * processing up to the configured batch size per operation.
   *
   * @param array $options
   *   An associative array of options whose values come from cli, aliases,
   *   config, etc.
   *
   * @command acquia-dam:process-migration
   * @aliases ad:pm
   *
   * @option batch-size
   *   Number of items to process per batch operation.
   *
   * @usage drush acquia-dam:process-migration
   *   Process the migration queue with the default batch size.
   * @usage drush acquia-dam:process-migration --batch-size=100
   *   Process the migration queue with a batch size of 100.
   * @usage drush ad:pm
   *   Process the migration queue (alias).
   */
  #[CLI\Command(name: 'acquia-dam:process-migration', aliases: ['ad:pm'])]
  #[CLI\Option(name: 'batch-size', description: 'Number of items to process per batch operation.')]
  #[CLI\Usage(name: 'acquia-dam:process-migration', description: 'Process the migration queue with the default batch size.')]
  #[CLI\Usage(name: 'acquia-dam:process-migration --batch-size=100', description: 'Process the migration queue with a batch size of 100.')]
  #[CLI\Usage(name: 'ad:pm', description: 'Process the migration queue (alias).')]
  #[CLI\Help(description: 'Runs the batch queue processor over the pending migration items, processing up to the configured batch size per operation.')]
  public function processMigration(array $options = ['batch-size' => 50]): void {
    $queue = $this->migrationQueueService->getQueue();
    $queue_size = $queue->numberOfItems();

    if ($queue_size === 0) {
      $this->logger()->warning($this->t('No items in the migration queue to process.'));
      $this->output()->writeln('Run "drush acquia-dam:queue-migration" first to queue items for migration.');
      return;
    }

    $this->logger()->notice($this->t('Processing migration queue (@count items)...', ['@count' => $queue_size]));

    $batch_size = (int) $options['batch-size'];

    // Create batch definition.
    $batch = [
      'title' => dt('Processing Migration Queue'),
      'init_message' => dt('Initializing queue processing...'),
      'progress_message' => dt('Processing batch @current out of @total.'),
      'error_message' => dt('An error occurred during queue processing.'),
      'operations' => [],
      'finished' => '\Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch::finish',
    ];

    // Calculate number of batch operations needed.
    $num_batches = ceil($queue_size / $batch_size);
    for ($i = 0; $i < $num_batches; $i++) {
      $batch['operations'][] = [
        '\Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch::process',
        [$batch_size],
      ];
    }

    // Set and process the batch.
    batch_set($batch);
    drush_backend_batch_process();

    $this->logger()->info($this->t('Queue processing completed.'));
  }

  /**
   * Runs the complete Acquia DAM migration.
   *
   * Queues all eligible media items and then processes the queue through the
   * batch processor. By default, syncs controlled vocabulary values before
   * queueing items.
   *
   * @param array $options
   *   An associative array of options whose values come from cli, aliases,
   *   config, etc.
   *
   * @command acquia-dam:migrate
   * @aliases ad:m
   *
   * @option batch-size
   *   Number of items to process per batch operation.
   * @option skip-vocabulary-sync
   *   Skip automatic vocabulary synchronization before migration.
   *
   * @usage drush acquia-dam:migrate
   *   Run the complete migration with vocabulary sync and default batch size.
   * @usage drush acquia-dam:migrate --batch-size=100
   *   Run the complete migration with a batch size of 100.
   * @usage drush acquia-dam:migrate --skip-vocabulary-sync
   *   Run the migration without syncing vocabularies first.
   * @usage drush ad:m
   *   Run the complete migration (alias).
   */
  #[CLI\Command(name: 'acquia-dam:migrate', aliases: ['ad:m'])]
  #[CLI\Option(name: 'batch-size', description: 'Number of items to process per batch operation.')]
  #[CLI\Option(name: 'skip-vocabulary-sync', description: 'Skip automatic vocabulary synchronization before migration.')]
  #[CLI\Usage(name: 'acquia-dam:migrate', description: 'Run the complete migration with vocabulary sync and default batch size.')]
  #[CLI\Usage(name: 'acquia-dam:migrate --batch-size=100', description: 'Run the complete migration with a batch size of 100.')]
  #[CLI\Usage(name: 'acquia-dam:migrate --skip-vocabulary-sync', description: 'Run the migration without syncing vocabularies first.')]
  #[CLI\Usage(name: 'ad:m', description: 'Run the complete migration (alias).')]
  #[CLI\Help(description: 'Runs the complete Acquia DAM migration by syncing vocabularies, queuing all eligible media items and then processing the queue through the batch processor.')]
  public function migrate(array $options = ['batch-size' => 50, 'skip-vocabulary-sync' => FALSE]): void {
    if ($this->state->get($this->migrationUtilityService->getStateProcessFinishedKey(), FALSE)) {
      $this->logger()->notice($this->t('Migration has already been completed.'));
      return;
    }

    $this->logger()->notice($this->t('Starting complete Acquia DAM migration...'));

    // Step 1: Sync vocabularies (unless skipped).
    if (empty($options['skip-vocabulary-sync'])) {
      $this->output()->writeln('');
      $this->output()->writeln('Phase 1: Sync Vocabularies');
      $this->output()->writeln('===========================');
      $this->syncVocabulary();
    }
    else {
      $this->logger()->notice($this->t('Skipping vocabulary synchronization (--skip-vocabulary-sync provided).'));
    }

    // Step 2: Queue migration (includes media type operations).
    $this->output()->writeln('');
    $this->output()->writeln('Phase 2: Queue Migration');
    $this->output()->writeln('========================');
    $this->queueMigration();

    // Step 3: Process the queue.
    $this->output()->writeln('');
    $this->output()->writeln('Phase 3: Process Queue');
    $this->output()->writeln('======================');
    $this->processMigration($options);

    $this->logger()->info($this->t('Complete migration process finished successfully.'));
  }

  /**
   * Validates the Acquia DAM module and migration configuration.
   *
   * Prevents the migration commands from running when the Acquia DAM module is
   * disabled or when no media types are configured for migration.
   *
   * @param \Consolidation\AnnotatedCommand\CommandData $commandData
   *   The command data provided by the annotation command.
   *
   * @hook validate acquia-dam:sync-vocabulary
   * @hook validate acquia-dam:queue-migration
   * @hook validate acquia-dam:migrate
   */
  public function validateMigrationCommands(CommandData $commandData): ?CommandError {
    if (!$this->moduleHandler->moduleExists('acquia_dam')) {
      return new CommandError($this->t('The Acquia DAM module must be enabled before running migration.'));
    }

    $stored_values = $this->configFactory->get($this->migrationUtilityService->getModuleSettingsName())->get('stored_values');
    if (empty($stored_values)) {
      return new CommandError($this->t('Migration preferences are not configured. Visit /admin/config/media/acquia-dam/migration to configure.'));
    }

    $core_media_types = $stored_values['core_media_types'] ?? [];
    $has_migrateable_types = FALSE;
    foreach ($core_media_types as $type) {
      if (!empty($type['include']) && !empty($type['target_media_type'])) {
        $has_migrateable_types = TRUE;
        break;
      }
    }

    if (!$has_migrateable_types) {
      return new CommandError($this->t('No core media types are configured for migration.'));
    }

    return NULL;
  }

  /**
   * Displays the current migration queue status and progress.
   *
   * Shows the overall queue state, per-media-type progress and totals without
   * modifying any data.
   *
   * @command acquia-dam:migration-status
   * @aliases ad:ms,acquia-dam-migration-status
   *
   * @usage drush acquia-dam:migration-status
   *   Display the migration queue status and progress.
   * @usage drush ad:ms
   *   Display the migration queue status and progress (alias).
   */
  #[CLI\Command(name: 'acquia-dam:migration-status', aliases: ['ad:ms', 'acquia-dam-migration-status'])]
  #[CLI\Usage(name: 'acquia-dam:migration-status', description: 'Display the migration queue status and progress.')]
  #[CLI\Usage(name: 'ad:ms', description: 'Display the migration queue status and progress (alias).')]
  #[CLI\Help(description: 'Displays the current migration queue state, per-media-type progress and totals without modifying any data.')]
  public function migrationStatus(): void {
    $queue_status = $this->migrationQueueService->getQueueStatus();
    $migration_finished = $this->state->get($this->migrationUtilityService->getStateProcessFinishedKey(), FALSE);

    $this->output()->writeln('');
    $this->output()->writeln('Migration Queue Status:');
    $this->output()->writeln('======================');

    if (!empty($queue_status['state'])) {
      $state = $queue_status['state'];
      $status_label = ucfirst($state['status'] ?? 'not started');
      $this->output()->writeln(sprintf('Status: %s', $status_label));

      if (isset($state['started'])) {
        $this->output()->writeln(sprintf('Queue created: %s', date('Y-m-d H:i:s', $state['started'])));
      }

      if ($migration_finished) {
        $this->output()->writeln(sprintf('Completed: %s', date('Y-m-d H:i:s', $migration_finished)));
      }

      $this->output()->writeln(sprintf('Items in queue: %d', $queue_status['queue_count']));
    }
    else {
      $this->output()->writeln('No migration has been queued yet.');
    }

    if (!empty($queue_status['progress'])) {
      $this->output()->writeln('');
      $this->output()->writeln('Progress by Media Type:');
      $this->output()->writeln('======================');

      $total_media = 0;
      $total_queued = 0;
      $total_processed = 0;
      $total_successful = 0;
      $total_failed = 0;

      foreach ($queue_status['progress'] as $media_type_id => $progress) {
        $media_type_label = $queue_status['state']['media_types'][$media_type_id]['media_type_label'] ?? $media_type_id;

        $this->output()->writeln(sprintf('• %s:', $media_type_label));
        $this->output()->writeln(sprintf('  Total: %d | Queued: %d | Processed: %d | Success: %d | Failed: %d', $progress['total'], $progress['queued'], $progress['processed'], $progress['successful'], $progress['failed']));

        $total_media += $progress['total'];
        $total_queued += $progress['queued'];
        $total_processed += $progress['processed'];
        $total_successful += $progress['successful'];
        $total_failed += $progress['failed'];
      }

      $this->output()->writeln('');
      $this->output()->writeln('Totals:');
      $this->output()->writeln('=======');
      $this->output()->writeln(sprintf('Total: %d | Queued: %d | Processed: %d | Success: %d | Failed: %d', $total_media, $total_queued, $total_processed, $total_successful, $total_failed));
    }

    $this->output()->writeln('');
    if ($queue_status['queue_count'] > 0 && !$migration_finished) {
      $this->logger()->notice($this->t('Run "drush acquia-dam:process-migration" to continue processing.'));
    }
    elseif ($migration_finished) {
      $this->logger()->info($this->t('Migration completed.'));
    }
    elseif (empty($queue_status['state'])) {
      $this->logger()->notice($this->t('Run "drush acquia-dam:queue-migration" to start.'));
    }
  }

  /**
   * Retries failed uploads from the migration.
   *
   * Retries are now handled automatically by the queue worker (up to 3
   * attempts per item). This command is retained as a no-op for backwards
   * compatibility.
   *
   * @command acquia-dam:retry-failed-uploads
   * @aliases ad:rfu,acquia-dam-retry-failed-uploads
   *
   * @usage drush acquia-dam:retry-failed-uploads
   *   Show how failed uploads are retried.
   * @usage drush ad:rfu
   *   Show how failed uploads are retried (alias).
   */
  #[CLI\Command(name: 'acquia-dam:retry-failed-uploads', aliases: ['ad:rfu', 'acquia-dam-retry-failed-uploads'])]
  #[CLI\Usage(name: 'acquia-dam:retry-failed-uploads', description: 'Show how failed uploads are retried.')]
  #[CLI\Usage(name: 'ad:rfu', description: 'Show how failed uploads are retried (alias).')]
  #[CLI\Help(description: 'Retries failed uploads from the migration. Retries are handled automatically by the queue worker (up to 3 attempts per item); retained as a no-op for backwards compatibility.')]
  public function retryFailedUploads(): void {
    $this->logger()->notice($this->t('Automatic retries are handled by the queue worker. Run "drush acquia-dam:process-migration" to process any remaining items.'));
  }

  /**
   * Resets the migration queue and progress.
   *
   * Clears the queue, resets the stored migration state and returns the
   * wizard to its first page after confirmation.
   *
   * @command acquia-dam:migration-reset
   * @aliases ad:mr,acquia-dam-migration-reset
   *
   * @usage drush acquia-dam:migration-reset
   *   Reset the migration queue and progress.
   * @usage drush ad:mr
   *   Reset the migration queue and progress (alias).
   */
  #[CLI\Command(name: 'acquia-dam:migration-reset', aliases: ['ad:mr', 'acquia-dam-migration-reset'])]
  #[CLI\Usage(name: 'acquia-dam:migration-reset', description: 'Reset the migration queue and progress.')]
  #[CLI\Usage(name: 'ad:mr', description: 'Reset the migration queue and progress (alias).')]
  #[CLI\Help(description: 'Clears the migration queue, resets the stored migration state and returns the wizard to its first page after confirmation.')]
  public function migrationReset(): void {
    $queue_status = $this->migrationQueueService->getQueueStatus();

    if (empty($queue_status['state']) && $queue_status['queue_count'] === 0) {
      $this->logger()->warning($this->t('No migration found to reset.'));
      return;
    }

    if (!$this->io()->confirm('Are you sure you want to reset the migration? This will clear the queue and all progress.')) {
      $this->logger()->notice($this->t('Reset cancelled.'));
      return;
    }

    $this->migrationQueueService->resetMigration();

    $this->logger()->info($this->t('Migration has been reset.'));
  }

  /**
   * Clears the migration configuration.
   *
   * Deletes all stored migration configuration values after confirmation,
   * requiring the migration to be reconfigured before it can run again.
   *
   * @command acquia-dam:migration-clear-config
   * @aliases ad:mcc,acquia-dam-migration-clear-config
   *
   * @usage drush acquia-dam:migration-clear-config
   *   Clear the stored migration configuration.
   * @usage drush ad:mcc
   *   Clear the stored migration configuration (alias).
   */
  #[CLI\Command(name: 'acquia-dam:migration-clear-config', aliases: ['ad:mcc', 'acquia-dam-migration-clear-config'])]
  #[CLI\Usage(name: 'acquia-dam:migration-clear-config', description: 'Clear the stored migration configuration.')]
  #[CLI\Usage(name: 'ad:mcc', description: 'Clear the stored migration configuration (alias).')]
  #[CLI\Help(description: 'Deletes all stored migration configuration values after confirmation, requiring the migration to be reconfigured before it can run again.')]
  public function migrationClearConfig(): void {
    $stored_values = $this->configFactory->get($this->migrationUtilityService->getModuleSettingsName())->get('stored_values');

    if (empty($stored_values)) {
      $this->logger()->warning($this->t('No configuration found to clear.'));
      return;
    }

    if (!$this->io()->confirm('Are you sure? You will need to reconfigure the migration.')) {
      $this->logger()->notice($this->t('Cancelled.'));
      return;
    }

    $this->configFactory->getEditable($this->migrationUtilityService->getModuleSettingsName())
      ->delete()
      ->save();

    $this->logger()->info($this->t('Configuration cleared.'));
  }

}
