<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Form;

use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\acquia_dam_migration_tools\Batch\MigrationProcessBatch;
use Drupal\acquia_dam_migration_tools\Traits\MigrationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Acquia DAM integration from Drupal core media types to Acquia DAM.
 */
class AcquiaDamMigration extends ConfigFormBase {

  use MigrationTrait;

  /**
   * The module handler service.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The media source plugin manager service.
   *
   * @var \Drupal\Component\Plugin\PluginManagerInterface
   */
  protected $mediaSourcePluginManager;

  /**
   * The migration service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The database service.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The Drupal State Service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * The client factory service.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * The migration queue service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService
   */
  protected $migrationQueueService;

  /**
   * The logger channel.
   *
   * @var \Drupal\Core\Logger\LoggerChannelInterface
   */
  protected $logger;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->moduleHandler = $container->get('module_handler');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->mediaSourcePluginManager = $container->get('plugin.manager.media.source');
    $instance->configFactory = $container->get('config.factory');
    $instance->database = $container->get('database');
    $instance->state = $container->get('state');
    $instance->clientFactory = $container->get('acquia_dam.client.factory');
    $instance->migrationQueueService = $container->get('acquia_dam_migration_tools.migration_queue');
    $instance->logger = $container->get('logger.channel.acquia_dam_migration_tools');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'acquia_dam_migration';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      $this->getMigrationUtilityService()->getModuleSettingsName(),
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    // Bail out if there are no media types to migrate.
    if (empty($this->getCoreMediaTypes())) {
      $this->messenger()->addWarning($this->t('There are no existing Drupal core media types to migrate.'));
      unset($form['actions']);
      return $form;
    }

    // Set the appropriate page based on the stored values.
    $stored_values = $this->getMigrationConfig();
    if (!empty($stored_values['current_page'])) {
      $form_state->set('page', $stored_values['current_page']);
    }
    $page = (int) $form_state->get('page');

    $multistep_form = match ($page) {
      1 => new AcquiaDamMigrationMetadataForm(),
      2 => new AcquiaDamMigrationSummaryForm($this->clientFactory),
      default => new AcquiaDamMigrationMapForm($this->clientFactory),
    };

    $form = $multistep_form->buildForm($form, $form_state);

    // Add the actions' container.
    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => ['style' => 'text-align: center; display: block;'],
    ];

    // Add the "Previous" button if not on the first page.
    if ($page > 0) {
      $form['actions']['previous'] = [
        '#type' => 'submit',
        '#value' => $this->t('Previous'),
        '#submit' => ['::goPrevious'],
        '#button_type' => 'secondary',
      ];
    }

    // Add the "Next" button if not on the last page.
    if ($page < 2) {
      $form['actions']['next'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save & Next'),
        '#submit' => ['::goNext'],
        '#button_type' => 'primary',
      ];
    }
    else {
      // Display vocabulary sync status.
      $vocab_sync = $this->state->get('acquia_dam.vocabulary_sync_last', NULL);
      $vocab_status_markup = '';
      if ($vocab_sync) {
        $time_ago = $this->formatTimeAgo($vocab_sync['timestamp']);
        $result = $vocab_sync['result'];
        $vocab_status_markup = $this->t('<strong>Vocabulary Status:</strong> ✅ Synced @time_ago<br>
          @fields fields processed, @added values added to DAM', [
            '@time_ago' => $time_ago,
            '@fields' => $result['processed'] ?? 0,
            '@added' => $result['added'] ?? 0,
          ]);
        if (!empty($result['failed'])) {
          $vocab_status_markup .= $this->t(', @failed failed', ['@failed' => $result['failed']]);
        }
      }
      else {
        $vocab_status_markup = $this->t('<strong>Vocabulary Status:</strong> ⚠️ Not yet synced<br>
          <em>Vocabularies will be automatically synced when you click "Migrate". Use "Sync Vocabularies" button to preview changes in DAM first.</em>');
      }

      $form['wrapper']['vocabulary-status'] = [
        '#type' => 'html_tag',
        '#tag' => 'div',
        '#value' => $vocab_status_markup,
        '#attributes' => [
          'style' => 'padding: 10px; margin: 15px 0; background: #f5f5f5; border-left: 4px solid ' . ($vocab_sync ? '#28a745' : '#ffc107') . ';',
        ],
      ];

      $form['wrapper']['info-command'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('The migration preferences have been configured as described above.
        <br><br>
        <strong>Note:</strong> You can use the <em>"Sync Vocabularies"</em> button to preview vocabulary changes in DAM before starting the full migration.
        <br><br>
        Clicking the <strong>Migrate</strong> button will automatically:
        <ol>
          <li>Sync controlled vocabulary values to DAM (to prevent metadata loss)</li>
          <li>Add all media items to the migration queue (if not already queued)</li>
          <li>Process the queue with a progress bar showing real-time migration status</li>
        </ol>
        <p>Alternatively, you can start the migration process from the command line:</p>
        <ul>
          <li><code>drush acquia-dam:sync-vocabulary</code> - Sync controlled vocabulary values to DAM</li>
          <li><code>drush acquia-dam:queue-migration</code> - Queue items for processing later</li>
          <li><code>drush acquia-dam:process-migration</code> - Process queued items</li>
          <li><code>drush acquia-dam:migrate</code> - Sync vocabularies, queue and process in one command</li>
        </ul>'),
      ];

      // Check current queue status.
      $queue_status = $this->migrationQueueService->getQueueStatus();
      if ($queue_status['queue_count'] > 0) {
        $this->messenger()->addWarning($this->t('There are currently @count items already in the migration queue. These will be included in the migration.', [
          '@count' => $queue_status['queue_count'],
        ]));
      }

      // Sync vocabulary button.
      $form['actions']['sync_vocabulary'] = [
        '#type' => 'submit',
        '#value' => $this->t('Sync Vocabularies'),
        '#submit' => ['::syncVocabularies'],
        '#button_type' => 'secondary',
        '#attributes' => [
          'class' => ['button--secondary'],
        ],
      ];

      // Add the single "Migrate" button.
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Migrate'),
        '#button_type' => 'primary',
      ];

      // Save the configuration button.
      $form['actions']['save'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save Configuration'),
        '#submit' => ['::doSave'],
        '#button_type' => 'secondary',
      ];
    }

    return $form;
  }

  /**
   * Submit handler for the "Previous" button.
   *
   * @param array $form
   *   The form arrays.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function goPrevious(array &$form, FormStateInterface $form_state) {
    $page = $form_state->get('page');
    $current_page = $page - 1;
    $stored_values = $this->getMigrationConfig();
    if (!empty($stored_values['current_page'])) {
      $form_state->set('page', $current_page);
      $this->getConfigFactory()
        ->getEditable($this->getMigrationUtilityService()->getModuleSettingsName())
        ->set('stored_values.current_page', $current_page)
        ->save();
    }
    $form_state->cleanValues();
    $form_state->setRebuild();
  }

  /**
   * Submit handler for the "Next" button.
   *
   * @param array $form
   *   The form arrays.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function goNext(array &$form, FormStateInterface $form_state) {
    $page = (int) $form_state->get('page');
    $current_page = $page + 1;
    $form_state->set('page', $current_page);
    $form_state->cleanValues();
    $this->storeFormState($form_state, $current_page);
    $form_state->setRebuild();
  }

  /**
   * Store form state value in custom variable.
   *
   * Only known top-level keys are persisted so unrelated submitted values
   * (e.g. the metadata mapping table or empty form keys) never leak into the
   * stored configuration.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   * @param int $current_page
   *   The current page number.
   */
  protected function storeFormState(FormStateInterface $form_state, int $current_page) {
    $form_state->cleanValues();
    $current_page_values = $form_state->getValues();
    $stored_values = $this->getMigrationConfig();

    // Resolve target source type and sync method from the selected target.
    if ($current_page === 1 && !empty($current_page_values['core_media_types'])) {
      foreach ($current_page_values['core_media_types'] as $key => $bundle_data) {
        if (empty($bundle_data['include'])) {
          $current_page_values['core_media_types'][$key]['sync_method'] = '';
          $current_page_values['core_media_types'][$key]['profile'] = '';
          $current_page_values['core_media_types'][$key]['target_media_type'] = '';
          $current_page_values['core_media_types'][$key]['target_source_type'] = '';
        }
        elseif (!empty($bundle_data['target_media_type'])) {
          $current_page_values['core_media_types'][$key]['target_source_type'] = $this->getSourcePluginIdFromBundle($bundle_data['target_media_type']);
          $current_page_values['core_media_types'][$key]['sync_method'] = $this->getSyncMethodFromBundle($bundle_data['target_media_type']);
        }
      }
    }

    // Persist the metadata mapping when leaving the metadata step, nesting it
    // under the matching core media type entry.
    if ($current_page === 2 && !empty($current_page_values['metadata_mapping'])) {
      $core_media_types = $stored_values['core_media_types'] ?? [];
      foreach ($this->normalizeMetadataMapping($current_page_values['metadata_mapping']) as $media_type_id => $mapping) {
        $core_media_types[$media_type_id]['metadata_mapping'] = $mapping;
      }
      $stored_values['core_media_types'] = $core_media_types;
    }
    elseif ($current_page === 1 && isset($current_page_values['core_media_types'])) {
      $stored_values['core_media_types'] = $current_page_values['core_media_types'];
    }

    $stored_values['current_page'] = $current_page;

    $this->configFactory->getEditable($this->getMigrationUtilityService()->getModuleSettingsName())
      ->set('stored_values', $stored_values)
      ->save();
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $stored_values = $this->getMigrationConfig();

    // Create batch builder.
    $batch_builder = new BatchBuilder();
    $batch_builder
      ->setTitle($this->t('Acquia DAM Migration'))
      ->setInitMessage($this->t('Initializing migration...'))
      ->setProgressMessage($this->t('Processing batch @current out of @total.'))
      ->setErrorMessage($this->t('An error occurred during migration.'))
      ->setFinishCallback([MigrationProcessBatch::class, 'finish']);

    // Step 1: Sync controlled vocabulary values from Drupal to DAM.
    // Always sync before migration to ensure metadata values exist in DAM,
    // preventing silent data loss during asset upload. This is safe to run
    // multiple times (idempotent) and typically completes in 1-3 seconds.
    $vocab_result = $this->migrationQueueService->syncControlledVocabularyValues($stored_values);

    // Store sync timestamp and results in state.
    $this->state->set('acquia_dam.vocabulary_sync_last', [
      'timestamp' => time(),
      'result' => $vocab_result,
    ]);

    if ($vocab_result['processed'] > 0) {
      if ($vocab_result['added'] > 0) {
        $this->messenger()->addStatus($this->t('Synced @fields vocabulary fields, added @added values to DAM.', [
          '@fields' => $vocab_result['processed'],
          '@added' => $vocab_result['added'],
        ]));
      }
      else {
        $this->messenger()->addStatus($this->t('Verified @fields vocabulary fields - all values already present in DAM.', [
          '@fields' => $vocab_result['processed'],
        ]));
      }

      if ($vocab_result['failed'] > 0) {
        $this->messenger()->addWarning($this->t('Failed to add @failed vocabulary values. Check logs for details.', [
          '@failed' => $vocab_result['failed'],
        ]));
      }
    }

    // Step 2: Queue media items.
    $stats = $this->migrationQueueService->queueMediaForMigration($stored_values);
    $total_queued = array_sum(array_column($stats, 'queued'));
    $total_skipped = array_sum(array_column($stats, 'skipped'));

    if ($total_queued > 0) {
      $this->messenger()->addStatus($this->t('Queued @queued new items for migration (@skipped already queued).', [
        '@queued' => $total_queued,
        '@skipped' => $total_skipped,
      ]));
    }

    // Step 3: Perform media type operations (immediate, not batched).
    $this->migrationQueueService->performMediaTypeOperations($stored_values);
    $this->messenger()->addStatus($this->t('Media type operations completed.'));

    // Step 4: Add batch operations to process queue.
    $queue = $this->migrationQueueService->getQueue();
    $queue_size = $queue->numberOfItems();

    if ($queue_size > 0) {
      // Process in batches of 50 items.
      $batch_size = 50;
      $num_batches = ceil($queue_size / $batch_size);

      for ($i = 0; $i < $num_batches; $i++) {
        $batch_builder->addOperation([MigrationProcessBatch::class, 'process'], [$batch_size]);
      }

      batch_set($batch_builder->toArray());
    }
    else {
      $this->messenger()->addWarning($this->t('No items to migrate.'));
    }

    $form_state->setRedirectUrl(Url::fromRoute('acquia_dam_migration_tools.configuration'));
  }

  /**
   * Submit handler for the "Save" button.
   *
   * @param array $form
   *   The form arrays.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function doSave(array &$form, FormStateInterface $form_state) {
    $current_page = (int) $form_state->get('page');
    $form_state->cleanValues();
    $this->storeFormState($form_state, $current_page);
    $this->messenger()->addStatus($this->t('Migration preferences have been saved.'));
  }

  /**
   * Submit handler for the "Sync Vocabularies" button.
   *
   * @param array $form
   *   The form arrays.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function syncVocabularies(array &$form, FormStateInterface $form_state) {
    $stored_values = $this->getMigrationConfig();

    $vocab_result = $this->migrationQueueService->syncControlledVocabularyValues($stored_values);

    // Store sync timestamp and results in state.
    $this->state->set('acquia_dam.vocabulary_sync_last', [
      'timestamp' => time(),
      'result' => $vocab_result,
    ]);

    if ($vocab_result['processed'] > 0) {
      $this->messenger()->addStatus($this->t('Synced @fields fields, added @added values to DAM.', [
        '@fields' => $vocab_result['processed'],
        '@added' => $vocab_result['added'],
      ]));

      if ($vocab_result['failed'] > 0) {
        $this->messenger()->addWarning($this->t('Failed to add @failed values. Check logs for details.', [
          '@failed' => $vocab_result['failed'],
        ]));
      }
    }
    else {
      $this->messenger()->addStatus($this->t('No controlled vocabulary fields found in metadata mapping.'));
    }

    $form_state->setRebuild();
  }

  /**
   * Formats a Unix timestamp as a relative time string.
   *
   * @param int $timestamp
   *   The Unix timestamp.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup
   *   The formatted time string (e.g., "2 hours ago", "just now").
   */
  protected function formatTimeAgo(int $timestamp): TranslatableMarkup {
    $diff = time() - $timestamp;

    if ($diff < 60) {
      return $this->t('just now');
    }
    elseif ($diff < 3600) {
      $minutes = floor($diff / 60);
      return $this->formatPlural($minutes, '1 minute ago', '@count minutes ago');
    }
    elseif ($diff < 86400) {
      $hours = floor($diff / 3600);
      return $this->formatPlural($hours, '1 hour ago', '@count hours ago');
    }
    else {
      $days = floor($diff / 86400);
      return $this->formatPlural($days, '1 day ago', '@count days ago');
    }
  }

}
