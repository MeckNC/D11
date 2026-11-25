<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_migration_tools\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Acquia DAM migration completion form.
 */
class AcquiaDamMigrationComplete extends FormBase {

  /**
   * The state storage service.
   *
   * @var \Drupal\Core\State\State
   */
  protected $stateStorage;

  /**
   * The date formatter service.
   *
   * @var \Drupal\Core\Datetime\DateFormatterInterface
   */
  protected $dateFormatter;

  /**
   * The client factory service.
   *
   * @var \Drupal\acquia_dam\Client\AcquiaDamClientFactory
   */
  protected $clientFactory;

  /**
   * The media source plugin manager service.
   *
   * @var \Drupal\media\MediaSourceManager
   */
  protected $mediaPluginManager;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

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
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->stateStorage = $container->get('state');
    $instance->dateFormatter = $container->get('date.formatter');
    $instance->clientFactory = $container->get('acquia_dam.client.factory');
    $instance->mediaPluginManager = $container->get('plugin.manager.media.source');
    $instance->entityTypeManager = $container->get('entity_type.manager');
    $instance->migrationQueueService = $container->get('acquia_dam_migration_tools.migration_queue');
    $instance->migrationUtilityService = $container->get('acquia_dam_migration_tools.utility');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'acquia_dam_migration_complete';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $timestamp = $this->stateStorage->get($this->migrationUtilityService->getStateProcessFinishedKey());
    $this->messenger()->addStatus($this->t('The migration was last run @duration-since ago at @date-time. To migrate
      newly added media or additional media types, use the <strong>Start Migration Again</strong> button below.', [
        '@duration-since' => $this->dateFormatter->formatTimeDiffSince($timestamp),
        '@date-time' => $this->dateFormatter->format($timestamp),
      ]));

    // Get the migration information from state.
    $migrated_data = $this->stateStorage->get($this->migrationUtilityService->getStateMigratedDataKey());

    // Create a table to display the number of media items for each media type.
    $form['table'] = [
      '#type' => 'table',
      '#header' => [
        'media_type_label' => $this->t('Media type'),
        'profile' => $this->t('Profile'),
        'target_media_type' => $this->t('Target media type'),
        'migrated_asset_count' => $this->t('Successful uploads'),
        'failed_uploads' => $this->t('Failed uploads'),
      ],
      '#caption' => $this->t('This table shows the summary of media items migrated for each media type from Drupal core to Acquia DAM.'),
      '#empty' => $this->t('No assets migrated.'),
    ];

    // If no media items have been migrated,
    // display a message instead of the table.
    if (!empty($migrated_data)) {
      // Add the media types to the table.
      foreach ($migrated_data as $info) {
        $failed_count = $info['failed_uploads_count'] ?? 0;
        // Use successful_count from migration progress, not total DB count.
        $successful_count = $info['successful_count'] ?? 0;

        $form['table']['#rows'][] = [
          'media_type_label' => $info['media_type_label'],
          'profile' => $info['profile'],
          'target_media_type' => !empty($info['target_media_type'])
            ? $this->entityTypeManager->getStorage('media_type')->load($info['target_media_type'])->label()
            : $this->mediaPluginManager->createInstance($info['target_source_type'] ?? '')->getPluginDefinition()['label'],
          'migrated_asset_count' => $successful_count,
          'failed_uploads' => $failed_count,
        ];
      }
    }

    // Add the "Start Migration Again" action to clear the migration state so
    // the wizard can be run again for new media or additional media types.
    $form['actions'] = [
      '#type' => 'actions',
    ];
    $form['actions']['confirm_restart'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I understand this will clear the queue and progress so the migration can be run again.'),
      '#required' => TRUE,
    ];
    $form['actions']['restart'] = [
      '#type' => 'submit',
      '#value' => $this->t('Start Migration Again'),
      '#submit' => ['::restartMigration'],
      '#button_type' => 'primary',
      // Ensure validation runs for the confirm checkbox.
      '#limit_validation_errors' => [['confirm_restart']],
    ];

    return $form;
  }

  /**
   * Clears the migration state so the migration can be run again.
   *
   * @param array $form
   *   The form arrays.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public function restartMigration(array &$form, FormStateInterface $form_state): void {
    $this->migrationQueueService->resetMigration();

    $this->messenger()->addStatus($this->t('Migration state has been reset. You can now configure and run the migration again.'));
    $form_state->setRedirectUrl(Url::fromRoute('acquia_dam_migration_tools.configuration'));
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    // No-op: the restart action is handled by restartMigration().
  }

}
