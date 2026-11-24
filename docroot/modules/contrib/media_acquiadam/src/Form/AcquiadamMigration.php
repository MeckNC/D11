<?php

declare(strict_types=1);

namespace Drupal\media_acquiadam\Form;

use Drupal\Core\Batch\BatchBuilder;
use Drupal\Core\Entity\EntityStorageException;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\media_acquiadam\Batch\MediaTypeProcessBatch;
use Drupal\media_acquiadam\Traits\MigrationTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Acquia DAM integration from a legacy to a more modern solution.
 */
class AcquiadamMigration extends ConfigFormBase {

  use MigrationTrait;

  /**
   * Store module-wide used constant as class attribute.
   *
   * @var string
   */
  public const MODULE_SETTINGS_NAME = 'media_acquiadam.migration_preferences';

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
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'media_acquiadam_migration';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      self::MODULE_SETTINGS_NAME,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    // Bail out if there are no media types to migrate.
    if (empty($this->getLegacyDamMediaTypes())) {
      $this->messenger()->addWarning($this->t('There are no existing media types to migrate. You can safely uninstall Media: Acquia DAM.'));
      unset($form['actions']);
      return $form;
    }
    // Bail out if the `acquia_dam` module is not installed.
    if (!$this->moduleHandler->moduleExists('acquia_dam')) {
      $this->messenger()->addError($this->t('The migration process requires that both the source
        <em>Media: Acquia DAM</em> (<code>media_acquiadam</code>) and the target <em>Acquia DAM</em>
        (<code>acquia_dam</code>) modules be installed on the website. <a href=":url">Enable the missing module.</a>', [
          ':url' => Url::fromRoute('system.modules_list')->toString(),
        ]));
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
      1 => new AcquiadamMigrationListForm(),
      2 => new AcquiadamMigrationSummaryForm(),
      default => new AcquiadamMigrationMapForm(),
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
      $form['wrapper']['info-command'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $this->t('The migration preferences have been configured as described above. Clicking the
        <em>\'Migrate\'</em> button initiates a batch process that handles the affected media types. Upon completion,
        the results are reported in the logs, and the migration status is displayed.
        Alternatively, you can start the migration process from the command line by running
        the <code>$ drush acquiadam:migrate</code> command.'),
      ];
      // Add the "Submit" button on the last page.
      $form['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Migrate'),
        '#button_type' => 'primary',
      ];
      // Save the configuration button.
      $form['actions']['save'] = [
        '#type' => 'submit',
        '#value' => $this->t('Save'),
        '#submit' => ['::doSave'],
        '#button_type' => 'primary',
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
        ->getEditable(self::MODULE_SETTINGS_NAME)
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
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   * @param int $current_page
   *   The current page number.
   */
  protected function storeFormState(FormStateInterface $form_state, int $current_page) {
    $form_state->cleanValues();
    $current_page_values = $form_state->getValues();
    $stored_values = $this->getMigrationConfig();

    $legacy_dam_media_types = $current_page_values['legacy_dam_media_types'] ?? [];
    if (!empty($legacy_dam_media_types)) {
      // Clear the 'delete' value from stored_values for modern_dam_media_types.
      // This ensures that when user updates the target source plugin on the
      // first page and revisits the second page, the 'delete' checkbox is again
      // auto-selected based on the updated target media source plugin.
      $stored_values['modern_dam_media_types'] = $this->clearDeleteFlag($stored_values['modern_dam_media_types'] ?? []);
    }

    $stored_values['current_page'] = $current_page;
    $this->configFactory->getEditable(self::MODULE_SETTINGS_NAME)
      ->set('stored_values', $current_page_values + $stored_values)
      ->save();
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Set and run the batch.
    batch_set($this->prepareMigrationBatch());
    $form_state->setRedirectUrl(Url::fromRoute('media_acquiadam.migration_config'));
  }

  /**
   * Prepare batch operations for the migration process.
   *
   * @param bool $combined
   *   A boolean value indicating whether to combine media type updates and
   *   data migration into a single batch operation per media type.
   *   Defaults to TRUE.
   *   If set to FALSE, media type updates and data migration will be handled
   *   in separate batch operations, which may result in more granular progress
   *   tracking but could increase the total number of batch operations.
   * @return array
   *   An array representing the batch definition for the migration process.
   */
  public static function prepareMigrationBatch(bool $combined = TRUE): array {
    $stored_values = \Drupal::config(self::MODULE_SETTINGS_NAME)->get('stored_values');

    // Create and setup batch builder.
    $batch_builder = new BatchBuilder();
    $batch_builder
      ->setTitle(t("Acquia DAM queue assets for migration is in progress"))
      ->setInitMessage(t("Preparing for processing media types and items"))
      ->setProgressMessage(t('Processing batch @current out of @total.'))
      ->setErrorMessage(t('An error happened during Acquia DAM queue assets for migration while processing media types and items.'))
      ->setFinishCallback([MediaTypeProcessBatch::class, 'finish']);

    if ($combined) {
      // Get media type to be deleted.
      $bundle_to_delete = self::getMediaTypeDeletionList($stored_values);
      // Update Linkit profiles to remove deleted media bundles and
      // update substitution type.
      if (\Drupal::moduleHandler()->moduleExists('linkit')) {
        self::updateLinkitProfiles($bundle_to_delete);
      }

      // Migrate entity embed button configurations.
      if (\Drupal::moduleHandler()->moduleExists('entity_embed')) {
        self::entityEmbedButtonMigration($bundle_to_delete);
      }

      // Delete media types batch action.
      foreach ($bundle_to_delete as $media_type_id => $media_type_name) {
        // Add operation to batch.
        $batch_builder->addOperation([
          MediaTypeProcessBatch::class, 'process',
        ], ['delete', $media_type_id, ['media_type_label' => $media_type_name]]);
      }

      // Update label for new media types.
      foreach ($stored_values['modern_dam_media_types'] as $bundle_data) {
        if ($bundle_data['delete']) {
          continue;
        }
        $batch_builder->addOperation([
          MediaTypeProcessBatch::class, 'process',
        ], ['update_modern_media_label', $bundle_data['media_type_id'], $bundle_data]);
      }

      // Update media types batch action.
      foreach ($stored_values['legacy_dam_media_types'] as $bundle_data) {
        if (!isset($bundle_data['sync_method'])) {
          continue;
        }

        // Add operation to batch to update media type.
        $batch_builder->addOperation([
          MediaTypeProcessBatch::class, 'process',
        ], ['update', $bundle_data['media_type_id'], $bundle_data]);

        // Add operation to batch to migrate related data.
        $batch_builder->addOperation([
          MediaTypeProcessBatch::class, 'process',
        ], ['data_migration', $bundle_data['media_type_id'], $bundle_data]);
      }
    }
    else {
      // Migrate data from legacy table to new table.
      foreach ($stored_values['legacy_dam_media_types'] as $bundle_data) {
        if (!isset($bundle_data['sync_method'])) {
          continue;
        }
        if (empty($stored_values['media_type_migration'][$bundle_data['media_type_id']])) {
          // Skip data migration if media type is not yet migrated.
          \Drupal::messenger()->addStatus(t('Media type %media_type is not migrated, data migration skipped.', [
            '%media_type' => $bundle_data['media_type_id']
          ]));
          continue;
        }
        // Add operation to batch.
        $batch_builder->addOperation([
          MediaTypeProcessBatch::class, 'process',
        ], ['data_migration', $bundle_data['media_type_id'], $bundle_data]);
      }
    }

    return $batch_builder->toArray();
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
   * Removes the delete key from user selected modern media types.
   *
   * @param array $modern_media_dam_types
   *   An array of user selected modern media types.
   */
  private function clearDeleteFlag(array $modern_media_dam_types): array {
    // Remove the 'delete' key from each modern media DAM type.
    return array_map(function (array $modern_media_dam_type): array {
      unset($modern_media_dam_type['delete']);
      return $modern_media_dam_type;
    }, $modern_media_dam_types);
  }

  /**
   * Updates Linkit profiles to remove media bundles that will be deleted.
   *
   * @param array $bundle_to_delete
   *   An array of media bundle IDs to be deleted.
   */
  private static function updateLinkitProfiles(array $bundle_to_delete): void {
    // Load all Linkit profiles.
    $linkit_profiles = \Drupal::entityTypeManager()->getStorage('linkit_profile')->loadMultiple();

    foreach ($linkit_profiles as $profile) {
      if ($matchers = $profile->getMatcherByEntityType('media')) {
        // Get the configuration.
        $matcher_config = $matchers->getConfiguration();
        $matcher_bundles = $matcher_config['settings']['bundles'];
        // Remove bundles that are deleted.
        $matcher_bundles = array_diff(array_values($matcher_bundles), array_keys($bundle_to_delete));
        // Set the new bundles.
        $matcher_config['settings']['bundles'] = array_values($matcher_bundles);
        // Update the substitution type if needed.
        if ($matcher_config['settings']['substitution_type'] == 'dam_asset') {
          $matcher_config['settings']['substitution_type'] = 'acquia_dam_asset';
        }
        $matchers->setConfiguration($matcher_config);
        $profile->setMatcherConfig($matcher_config['uuid'], $matcher_config);
        $profile->save();

        \Drupal::logger('media_acquiadam')->notice('Updated Linkit profile: @profile_id changed substitution_type from dam_asset to acquia_dam_asset.', [
          '@profile_id' => $profile->id(),
        ]);
      }
    }

    // Also update CKEditor Linkit configurations.
    self::updateCKEditorLinkitConfigs();
  }

  /**
   * Update CKEditor filter format configurations for Linkit URL converter.
   */
  private static function updateCKEditorLinkitConfigs(): void {
    $config_factory = \Drupal::configFactory();
    $filter_format_configs = $config_factory->listAll('filter.format.');

    foreach ($filter_format_configs as $config_name) {
      $filter_format_config = $config_factory->getEditable($config_name);
      $filters = $filter_format_config->get('filters');

      // Skip if Linkit filter is not present.
      if (empty($filters['linkit']['settings']['media_substitution'])) {
        continue;
      }

      $media_substitution = $filters['linkit']['settings']['media_substitution'];

      // Only update if the value needs to be changed.
      if ($media_substitution === 'dam_asset') {
        $filters['linkit']['settings']['media_substitution'] = 'acquia_dam_asset';
        $filter_format_config->set('filters', $filters)->save();

        \Drupal::logger('media_acquiadam')->notice('Updated CKEditor filter format @format: changed media_substitution from dam_asset to acquia_dam_asset.', [
          '@format' => str_replace('filter.format.', '', $config_name),
        ]);
      }
    }
  }

  /**
   * Migrate entity embed button configurations.
   *
   * @param array $bundles_to_delete
   *   Array of media type IDs to delete associated entity embed buttons.
   */
  private static function entityEmbedButtonMigration(array $bundles_to_delete): void {
    // Load all entity embed buttons.
    $entity_type_manager = \Drupal::entityTypeManager();
    $button_storage = $entity_type_manager->getStorage('embed_button');
    $buttons = $button_storage->loadMultiple();
    foreach ($buttons as $button) {
      // Skip non-media entity embed buttons.
      if ($button->get('type_settings')['entity_type'] !== 'media') {
        continue;
      }

      // Get current dependencies.
      $dependencies = $button->get('dependencies') ?: [];
      // Remove media_acquiadam module from dependencies
      if (isset($dependencies['module'])) {
        $dependencies['module'] = array_values(array_filter($dependencies['module'], function($module) {
          return $module !== 'media_acquiadam';
        }));
      }
      $button->set('dependencies', $dependencies);

      // Get current type settings.
      $type_settings = $button->get('type_settings') ?: [];
      // Get current bundles from button type settings.
      $bundles = $type_settings['bundles'] ?? [];
      $updated_bundles = array_diff(array_values($bundles), array_keys($bundles_to_delete));
      $type_settings['bundles'] = $updated_bundles;
      $button->set('type_settings', $type_settings);
      try {
        $button->save();
        \Drupal::messenger()->addStatus(sprintf('Updated entity embed button %s to remove deleted bundles.', $button->label()));
      }
      catch (EntityStorageException $e) {
        \Drupal::messenger()->addError(sprintf('Error updating entity embed button %s: %s', $button->label(), $e->getMessage()));
      }
    }
  }

}
