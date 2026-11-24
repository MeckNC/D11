<?php

declare(strict_types=1);

namespace Drupal\solr_to_searchstax_ss_migration\Form;

use Drupal\Component\Render\FormattableMarkup;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element;
use Drupal\Core\Utility\Error;
use Drupal\searchstax\Exception\NotLoggedInException;
use Drupal\searchstax\Exception\SearchStaxException;
use Drupal\searchstax\Form\ApiLoginFormTrait;
use Drupal\searchstax\Service\ApiInterface;
use Drupal\solr_to_searchstax_ss_migration\MigrationHelperInterface;
use Drupal\solr_to_searchstax_ss_migration\UtilityServiceInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Provides a form for migrating from Solr to SearchStax Site Search.
 */
class MigrateServerForm extends FormBase {

  use ApiLoginFormTrait;

  /**
   * The Migrate Server helper.
   */
  protected MigrationHelperInterface $migrationHelper;

  /**
   * The module's utility service.
   */
  protected UtilityServiceInterface $utility;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The module handler.
   */
  protected ModuleHandlerInterface $moduleHandler;

  public function __construct(
    MigrationHelperInterface $migration_helper,
    UtilityServiceInterface $utility,
    ApiInterface $searchstax_api,
    EntityTypeManagerInterface $entity_type_manager,
    ModuleHandlerInterface $module_handler
  ) {
    $this->migrationHelper = $migration_helper;
    $this->utility = $utility;
    $this->searchStaxApi = $searchstax_api;
    $this->entityTypeManager = $entity_type_manager;
    $this->moduleHandler = $module_handler;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    $form = new static(
      $container->get('solr_to_searchstax_ss_migration.migration_helper'),
      $container->get('solr_to_searchstax_ss_migration.utility'),
      $container->get('searchstax.api'),
      $container->get('entity_type.manager'),
      $container->get('module_handler'),
    );
    $form->setMessenger($container->get('messenger'));
    $form->setStringTranslation($container->get('string_translation'));
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'solr_to_searchstax_migrate_server';
  }

  /**
   * Form constructor.
   *
   * @param array $form
   *   An associative array containing the structure of the form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   * @param string|null $server_id
   *   The ID of the search server to migrate.
   *
   * @return array
   *   The form structure.
   */
  public function buildForm(array $form, FormStateInterface $form_state, ?string $server_id = NULL): array {
    try {
      /** @var \Drupal\search_api\ServerInterface $server */
      $server = $form_state->get('server');
      $all_servers = $this->entityTypeManager->getStorage('search_api_server')
        ->loadMultiple();
      if (!$server) {
        $server = $all_servers["$server_id"] ?? NULL;
        if (!$server) {
          throw new NotFoundHttpException("Unknown server \"$server_id\".");
        }
        $form_state->set('server', $server);
      }
      $form['#title'] = $this->t('Migrate server %server', ['%server' => $server->label() ?? $server_id]);
      if (!$this->utility->canServerBeMigrated($server, $all_servers)) {
        $this->messenger()->addError($this->t('Migration is not supported for this server.'));
        return $form;
      }

      if (!$this->searchStaxApi->isLoggedIn()) {
        return $this->showLogInForm($form, $form_state);
      }

      $this->formAddAccountSelect($form, $form_state);
      $selected_account = $form_state->getValue('searchstax_account');
      if (!$selected_account) {
        // If the user clicked the "Refresh apps" button, we want to restore the
        // account from storage.
        $storage = $form_state->getStorage();
        $selected_account = $storage['searchstax_account'] ?? NULL;
        if (!$selected_account) {
          return $form;
        }
        unset($storage['searchstax_account']);
        $form_state->setStorage($storage);
      }
      $this->formAddAppSelect($form['account_specific'], $form_state, $selected_account);
      $disabled = !Element::children($form['account_specific']);
      $this->formAddRefreshAppsButton($form['account_specific'], $form_state);
      if ($this->moduleHandler->moduleExists('views')) {
        $this->formAddViewSelect($form['account_specific'], $form_state);
      }
      $this->formAddDetectedLanguages($form['account_specific'], $form_state);

      $form['account_specific']['actions'] = ['#type' => 'actions'];
      $form['account_specific']['actions']['submit'] = [
        '#type' => 'submit',
        '#value' => $this->t('Migrate server now'),
        '#disabled' => $disabled,
      ];

      return $form;
    }
    catch (\Exception $e) {
      if ($e instanceof HttpExceptionInterface) {
        throw $e;
      }
      if ($e instanceof NotLoggedInException) {
        return $this->showLogInForm($form, $form_state);
      }
      $variables = Error::decodeException($e);
      $this->messenger()->addError($this->t('%type: @message in %function (line %line of %file).', $variables));
      return $form;
    }
  }

  /**
   * Adds the "Select account" section to the form.
   *
   * @param array $form
   *   An associative array containing the structure of the form. Passed by
   *   reference.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   *
   * @throws \Drupal\searchstax\Exception\SearchStaxException
   *   Thrown in case of API request errors.
   */
  protected function formAddAccountSelect(array &$form, FormStateInterface $form_state): void {
    $form['searchstax_account'] = [];
    $form['account_specific'] = [
      '#type' => 'container',
      '#attributes' => [
        'id' => 'searchstax-account-specific-form',
      ],
    ];

    // Get the available accounts to determine whether we need to display a
    // select box at all, and in which way.
    $accounts = $this->searchStaxApi->getAccounts();
    if (!$accounts) {
      throw new SearchStaxException('There are no accounts set up for your SearchStax login.');
    }
    $account_names = array_keys($accounts);
    if (count($accounts) === 1) {
      $account = reset($account_names);
      $form['searchstax_account'] = [
        '#type' => 'value',
        '#value' => $account,
      ];
      $form_state->setValue('searchstax_account', $account);
      return;
    }
    $form['searchstax_account'] = [
      '#type' => 'select',
      '#title' => $this->t('SearchStax account'),
      '#description' => $this->t('Select the SearchStax account for which to list the available apps.'),
      '#options' => array_combine($account_names, $account_names),
      '#required' => TRUE,
      '#ajax' => [
        'trigger_as' => ['name' => 'account_confirm'],
        'callback' => '::buildFormAfterAccountSelect',
        'wrapper' => 'searchstax-account-specific-form',
        'method' => 'replaceWith',
        'effect' => 'fade',
      ],
    ];
    $form['account_confirm_button'] = [
      '#type' => 'submit',
      '#name' => 'account_confirm',
      '#value' => $this->t('Confirm account'),
      '#limit_validation_errors' => [['searchstax_account']],
      '#submit' => ['::submitAccountConfirmButton'],
      '#ajax' => [
        'callback' => '::buildFormAfterAccountSelect',
        'wrapper' => 'searchstax-account-specific-form',
      ],
      '#attributes' => ['class' => ['js-hide']],
    ];
  }

  /**
   * Form submission handler for the account select.
   *
   * Takes care of changes in the selected account.
   *
   * @param array $form
   *   The current form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function submitAccountConfirmButton(array $form, FormStateInterface $form_state): void {
    $form_state->setRebuild();
  }

  /**
   * Handles changes to the selected account.
   *
   * @param array $form
   *   The current form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   *
   * @return array
   *   The part of the form to return as AJAX.
   */
  public function buildFormAfterAccountSelect(array $form, FormStateInterface $form_state): array {
    return $form['account_specific'];
  }

  /**
   * Adds the "Select app" section to the form.
   *
   * @param array $form
   *   An associative array containing the structure of the form. Passed by
   *   reference.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   * @param string $account_name
   *   The name of the selected SearchStax account for which to list apps.
   *
   * @throws \Drupal\searchstax\Exception\SearchStaxException
   *   Thrown in case of API request errors.
   */
  protected function formAddAppSelect(
    array &$form,
    FormStateInterface $form_state,
    string $account_name
  ): void {
    $options = [];
    $non_token_apps = [];
    $apps = $this->searchStaxApi->getApps($account_name);
    if (!$apps) {
      $this->messenger()->addError($this->t('There are no apps available for this SearchStax account.'));
      return;
    }
    foreach ($apps as $app_id => $app) {
      // Use the first valid app ID we find to retrieve the available
      // languages.
      if (!$form_state->has('available_languages')) {
        $form_state->set('available_languages', $this->searchStaxApi->getAvailableLanguages($account_name, $app_id));
      }
      $options[$app_id] = $app['name'];

      // Check whether this app would need a password or uses token auth.
      if (empty($app['index_write_token'])) {
        $non_token_apps[] = ['value' => $app_id];
      }
    }

    $form['searchstax_app'] = [
      '#type' => 'select',
      '#title' => $this->t('SearchStax app to which to migrate'),
      '#description' => $this->t('Select the SearchStax app to which the Solr server should be migrated. This should be an unused app, not yet associated with any Search API server.'),
      '#options' => $options,
      '#required' => TRUE,
    ];
    $form['searchstax_app_password'] = [
      '#type' => 'password',
      '#title' => $this->t('SearchStax app read-write password'),
      '#description' => $this->t('If the selected app does not support token authentication, provide the password from the “Read-Write Search API Credentials” section of your SearchStax app (found under “App settings” » “Search API”) here.'),
      '#attributes' => [
        'autocomplete' => 'off',
      ],
      '#states' => [
        'visible' => [
          ':input[name="searchstax_app"]' => $non_token_apps,
        ],
      ],
      '#access' => (bool) $non_token_apps,
    ];
  }

  /**
   * Adds the "Refresh app list" section to the form.
   *
   * @param array $form
   *   An associative array containing the structure of the form. Passed by
   *   reference.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  protected function formAddRefreshAppsButton(array &$form, FormStateInterface $form_state): void {
    $form['refresh'] = [
      '#type' => 'details',
      '#title' => $this->t('Refresh app list'),
      '#description' => $this->t('Retrieve the list of apps again from the server.'),
    ];
    $form['refresh']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Refresh'),
      '#submit' => [
        '::submitRefreshApps',
      ],
      '#limit_validation_errors' => [['searchstax_account']],
    ];
  }

  /**
   * Submit handler for the login form.
   *
   * @param array $form
   *   The form structure.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state.
   */
  public function submitRefreshApps(array &$form, FormStateInterface $form_state): void {
    $this->searchStaxApi->clearCache();
    $this->messenger()->addStatus($this->t('The list of apps was refreshed from the SearchStax server.'));
    $form_state->set('searchstax_account', $form_state->getValue('searchstax_account'));
    $form_state->setRebuild();
  }

  /**
   * Adds the "Select search view" section to the form.
   *
   * @param array $form
   *   An associative array containing the structure of the form. Passed by
   *   reference.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state. Needs to contain a "server" property with the
   *   search server entity.
   *
   * @throws \Exception
   *   Thrown in case of any problems or errors.
   */
  protected function formAddViewSelect(array &$form, FormStateInterface $form_state): void {
    /** @var \Drupal\search_api\ServerInterface $server */
    $server = $form_state->get('server');
    $options = $this->migrationHelper->getViewsDisplayOptions($server);

    if (!$options) {
      $this->messenger()->addWarning($this->t('There were no search views found for this server. Searched fields, display fields and sorts will not be migrated.'));
      return;
    }

    $options = ['' => '- ' . $this->t('None') . ' -'] + $options;
    $form['search_view'] = [
      '#type' => 'radios',
      '#title' => $this->t('Search view and display from which to migrate settings'),
      '#description' => $this->t('Some SearchStax settings (in particular the searched fields, displayed fields and sorting) are not part of the search server but configured on a per-view base. If you want these settings migrated to the SearchStax app, select the search view and display from which they should be migrated.'),
      '#options' => $options,
      '#default_value' => '',
    ];
  }

  /**
   * Adds the "Detected languages" section to the form.
   *
   * @param array $form
   *   An associative array containing the structure of the form. Passed by
   *   reference.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state. Needs to contain a "server" property with the
   *   search server entity.
   *
   * @throws \Exception
   *   Thrown in case of any errors.
   */
  protected function formAddDetectedLanguages(array &$form, FormStateInterface $form_state): void {
    [$language_types, $unsupported_types] = $this->getLanguageTypes($form_state);
    $languages_label = $this->t('Languages to migrate');
    if ($language_types) {
      $form['languages']['#tree'] = TRUE;
      $form['languages']['list'] = [
        '#type' => 'checkboxes',
        '#title' => $languages_label,
        '#description' => $this->t('The listed languages were detected in the configuration of your existing Solr server. Please select those for which you want to migrate the configuration (stopwords and synonyms) to the SearchStax app.'),
        '#options' => [],
        '#default_value' => [],
        '#required' => TRUE,
      ];
      foreach ($language_types as $type_name => $language_info) {
        $form['languages']['list']['#options'][$type_name] = $this->t('@language (Solr type %type)', [
          '@language' => $language_info['name'],
          '%type' => $type_name,
        ]);
        $form['languages']['list']['#default_value'][$type_name] = $type_name;
        $sub_items = [];
        if (!empty($language_info['stopwords'])) {
          $sub_items[] = $this->t('Stopwords file: %file', ['%file' => $language_info['stopwords']]);
        }
        if (!empty($language_info['synonyms'])) {
          $sub_items[] = $this->t('Synonyms file: %file', ['%file' => $language_info['synonyms']]);
        }
        if ($sub_items) {
          $form['languages']['list'][$type_name]['#description'] = [
            '#theme' => 'item_list',
            '#items' => $sub_items,
          ];
        }
      }
    }
    else {
      $form['languages'] = [
        'heading' => [
          '#type' => 'html_tag',
          '#tag' => 'h3',
          '#value' => $languages_label,
        ],
        'message' => [
          '#markup' => new FormattableMarkup('<p>@message</p>', [
            '@message' => $this->t('No (supported) languages were detected on the Solr server.'),
          ]),
        ],
      ];
    }

    if ($unsupported_types) {
      $form['languages']['unsupported'] = [
        '#prefix' => new FormattableMarkup('<p>@title</p>', [
          '@title' => $this->t('The following types look like they might be language-specific text types but do not correspond to languages supported by SearchStax Site Search:'),
        ]),
        '#theme' => 'item_list',
        '#items' => $unsupported_types,
      ];
    }
  }

  /**
   * Retrieves the language types configured on the Solr server.
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current form state. Needs to contain a "server" property with the
   *   search server entity.
   *
   * @return array[]
   *   A list with the following entries:
   *   - 0: An associative array, keyed by type name and containing as values
   *     associative arrays of language information with the following keys:
   *     - name: The (English) name of the language.
   *     - code: The language code.
   *     - stopwords: (optional) The stopwords file for this language on the
   *       Solr server.
   *     - synonyms: (optional) The synonyms file for this language on the Solr
   *       server.
   *   - 1: A list of Solr field types that looked like they might be
   *     language-specific but didn't match any language supported by
   *     SearchStax.
   *
   * @throws \Exception
   *   Thrown in case of any errors.
   */
  protected function getLanguageTypes(FormStateInterface $form_state): array {
    // Maybe we have this stored already, in which case we don't need to compute
    // it again.
    $language_types = $form_state->get('language_types');
    $unsupported_types = $form_state->get('unsupported_types');
    if (isset($language_types, $unsupported_types)) {
      return [$language_types, $unsupported_types];
    }

    /** @var \Drupal\search_api\ServerInterface $server */
    $server = $form_state->get('server');
    $available_languages = $form_state->get('available_languages');
    [$language_types, $unsupported_types] = $this->migrationHelper->getLanguageTypes($server, $available_languages);

    $form_state->set('language_types', $language_types);
    $form_state->set('unsupported_types', $unsupported_types);

    return [$language_types, $unsupported_types];
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    // Do not validate if this was a click on the "Refresh app list" button.
    if (($form_state->getTriggeringElement()['#limit_validation_errors'] ?? NULL) === []) {
      return;
    }

    $account_name = $form_state->getValue('searchstax_account');
    $app_id = $form_state->getValue('searchstax_app');
    try {
      $app = $this->searchStaxApi->getApp($account_name, (int) $app_id);
      $form_state->set('app', $app);
    }
    catch (SearchStaxException $e) {
      $variables = Error::decodeException($e);
      $message = $this->t('%type while retrieving list of SearchStax apps: @message in %function (line %line of %file).', $variables);
      $form_state->setErrorByName('searchstax_app', $message);
      return;
    }

    if (
      empty($app['index_write_token'])
      && ((string) $form_state->getValue('searchstax_app_password')) === ''
    ) {
      $message = $this->t('A password is required for SearchStax app %app_name.', [
        '%app_name' => $app['name'] ?? $app_id,
      ]);
      $form_state->setErrorByName('searchstax_app_password', $message);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try {
      [$language_types] = $this->getLanguageTypes($form_state);
      $selected_languages = array_filter($form_state->getValue(['languages', 'list'], []));
      $language_types = array_intersect_key($language_types, $selected_languages);

      $app_password = $form_state->getValue('searchstax_app_password');
      $view_and_display_id = $form_state->getValue('search_view');
      $this->migrationHelper->setMigrateServerBatch(
        $form_state->get('server'),
        $form_state->getValue('searchstax_account'),
        $form_state->get('app'),
        $app_password,
        $language_types,
        $view_and_display_id,
      );
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('Migration failed: @message', ['@message' => $e->getMessage()]));
      $form_state->setRebuild();
      return;
    }

    $form_state->setRedirect('solr_to_searchstax_ss_migration.overview');
  }

}
