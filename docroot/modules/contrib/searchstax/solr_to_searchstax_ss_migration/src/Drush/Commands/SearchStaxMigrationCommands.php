<?php

namespace Drupal\solr_to_searchstax_ss_migration\Drush\Commands;

use Consolidation\AnnotatedCommand\CommandResult;
use Consolidation\AnnotatedCommand\OutputDataInterface;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Plugin\Exception\PluginException;
use Drupal\Core\Entity\EntityMalformedException;
use Drupal\Core\Entity\EntityTypeManager;
use Drupal\Core\Entity\Exception\UndefinedLinkTemplateException;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Drupal\Core\Utility\Error;
use Drupal\facets\FacetInterface;
use Drupal\search_api\Plugin\views\query\SearchApiQuery;
use Drupal\search_api\SearchApiException;
use Drupal\search_api\ServerInterface;
use Drupal\searchstax\Exception\SearchStaxException;
use Drupal\searchstax\Service\Api;
use Drupal\searchstax\Service\SearchStaxServiceInterface;
use Drupal\solr_to_searchstax_ss_migration\MigrationHelperInterface;
use Drupal\solr_to_searchstax_ss_migration\UtilityServiceInterface;
use Drupal\views\ViewExecutableFactory;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Drush\Drush;
use Drush\Exceptions\UserAbortException;
use Symfony\Component\Console\Question\ChoiceQuestion;

/**
 * Defines Drush commands for Solr to SearchStax Site Search Migration.
 */
final class SearchStaxMigrationCommands extends DrushCommands {

  /**
   * The SearchStax API service.
   */
  protected Api $api;

  /**
   * The migration utility service.
   */
  protected UtilityServiceInterface $utility;

  /**
   * The Migrate Server helper.
   */
  protected MigrationHelperInterface $migrationHelper;

  /**
   * The SearchStax utility service.
   */
  protected SearchStaxServiceInterface $searchstax;

  /**
   * The entity type manager.
   */
  protected EntityTypeManager $entityTypeManager;

  /**
   * The module handler.
   */
  protected ModuleHandlerInterface $moduleHandler;

  /**
   * The time service.
   */
  protected TimeInterface $time;

  /**
   * The expirable key-value store factory.
   */
  protected KeyValueExpirableFactoryInterface $keyValueExpirableFactory;

  /**
   * The Views executable factory.
   */
  protected ViewExecutableFactory $viewExecutableFactory;

  public function __construct(
    Api $api,
    UtilityServiceInterface $utility_service,
    MigrationHelperInterface $helper,
    SearchStaxServiceInterface $searchstax,
    EntityTypeManager $entityTypeManager,
    ModuleHandlerInterface $moduleHandler,
    TimeInterface $time,
    KeyValueExpirableFactoryInterface $key_value_expirable_factory,
    ViewExecutableFactory $view_executable_factory
  ) {
    $this->api = $api;
    $this->utility = $utility_service;
    $this->migrationHelper = $helper;
    $this->searchstax = $searchstax;
    $this->entityTypeManager = $entityTypeManager;
    $this->moduleHandler = $moduleHandler;
    $this->time = $time;
    $this->keyValueExpirableFactory = $key_value_expirable_factory;
    $this->viewExecutableFactory = $view_executable_factory;
  }

  /**
   * Set a currently valid SearchStax authentication token.
   *
   * @param string $token
   *   The authentication token. Must be a currently valid token, retrieved from
   *   the SearchStax "obtain-auth-token" API endpoint.
   * @param array $options
   *   (optional) An array of options.
   *
   * @command searchstax:set-auth-token
   *
   * @option expire
   *   The time to live for the token, in seconds. Defaults to 24 hours.
   *
   * @usage drush searchstax:set-auth-token 123abc
   *   Set the given authentication token.
   * @usage drush searchstax:set-auth-token --expire 3600 123abc
   *   Set the given authentication token for the next hour.
   */
  #[CLI\Command(name: 'searchstax:set-auth-token')]
  #[CLI\Help(description: 'Set a currently valid SearchStax authentication token.')]
  #[CLI\Argument(name: 'token', description: 'The authentication token to set. Must be a currently valid token, retrieved from the SearchStax "obtain-auth-token" API endpoint.')]
  #[CLI\Option(name: 'expire', description: 'The time to live for the token, in seconds. Defaults to 24 hours.')]
  #[CLI\Usage(name: 'drush searchstax:set-auth-token 123abc', description: 'Set the given authentication token.')]
  #[CLI\Usage(name: 'drush searchstax:set-auth-token --expire 3600 123abc', description: 'Set the given authentication token for the next hour.')]
  public function setSearchStaxAuthToken(
    string $token,
    array $options = [
      'expire' => 86400,
    ]
  ): OutputDataInterface {
    $io = $this->io();

    $expire = $options['expire'];
    if (
      !is_numeric($options['expire'])
      || (float) (int) $options['expire'] !== (float) $expire
      || $expire <= 0
    ) {
      $io->error(dt('The "--expire" option must be a positive integer'));
      return CommandResult::exitCode(1);
    }
    $expire = (int) $expire;

    $stored_data = [
      'token' => $token,
      'expire' => $this->time->getCurrentTime() + $expire,
    ];
    $this->keyValueExpirableFactory->get('searchstax')
      ->setWithExpire('api.auth_token', $stored_data, $expire);

    if (!$this->api->isLoggedIn()) {
      $io->error(dt('The given authentication token is not valid (anymore).'));
      return CommandResult::exitCode(2);
    }

    $io->success(dt('Login successful.'));
    return CommandResult::exitCode(0);
  }

  /**
   * Migrate a Solr server to SearchStax.
   *
   * @param string $server_id
   *   The ID of the server that should be migrated.
   * @param array $options
   *   (optional) An array of options.
   *
   * @command searchstax:migrate-server
   *
   * @option account
   *   The name of the SearchStax account to which to migrate.
   * @option app-id
   *   The ID of the SearchStax app in that account to which to migrate.
   * @option languages
   *   Comma-separated list of language type names that should be migrated. Set
   *   to "" explicitly to migrate all supported language types.
   * @option copy-from-view
   *   A Views display in the format "VIEW_ID:DISPLAY_ID". If given, some
   *   settings will be copied from that Views display to the SearchStax app.
   *   Set to "" to explicitly not copy settings from any view; if the option is
   *   missing the command will ask interactively unless --no-interaction is
   *   specified.
   *
   * @usage drush searchstax:migrate-server solr_server
   *   Migrate settings from the existing Solr search server with ID
   *   "solr_server" interactively.
   * @usage drush searchstax:migrate-server solr_server --account MyAccount --app-id 1234 --languages text_en,text_fr --copy-from-view solr_search_view:page_1 --no-interaction
   *   Migrate settings from the existing Solr search server with ID
   *   "solr_server" to the specific SearchStax app. Will migrate configuration
   *   for English and French, also copy settings from the "page_1" display of
   *   the search view with ID "solr_search_view" and will fail instead of
   *   asking for any missing information interactively.
   */
  #[CLI\Command(name: 'searchstax:migrate-server')]
  #[CLI\Help(description: 'Migrate a Solr server to SearchStax.')]
  #[CLI\Argument(name: 'server_id', description: 'The ID of the server that should be migrated')]
  #[CLI\Option(name: 'account', description: 'The name of the SearchStax account to which to migrate.')]
  #[CLI\Option(name: 'app-id', description: 'The ID of the SearchStax app in that account to which to migrate.')]
  #[CLI\Option(name: 'languages', description: 'Comma-separated list of language codes that should be migrated. Defaults to migrating all available languages.')]
  #[CLI\Option(name: 'copy-from-view', description: 'A Views display in the format "VIEW_ID:DISPLAY_ID". If given, some settings will be copied from that Views display to the SearchStax app. Set to "" to explicitly not copy settings from any view; if the option is missing the command will ask interactively unless --no-interaction is specified.')]
  #[CLI\Usage(name: 'drush searchstax:migrate-server solr_server', description: 'Migrate settings from the existing Solr search server with ID "solr_server" interactively.')]
  #[CLI\Usage(name: 'drush searchstax:migrate-server solr_server --account MyAccount --app-id 1234 --languages text_en,text_fr --copy-from-view solr_search_view:page_1 --no-interaction', description: 'Migrates settings from the existing Solr search server with ID "solr_server" to the specific SearchStax app. Will migrate configuration for English and French, also copy settings from the "page_1" display of the search view with ID "solr_search_view" and will fail instead of asking for any missing information interactively.')]
  public function migrateServerCommand(
    string $server_id,
    array $options = [
      'account' => NULL,
      'app-id' => NULL,
      'languages' => NULL,
      'copy-from-view' => NULL,
    ]
  ): OutputDataInterface {
    $io = $this->io();

    try {
      $storage = $this->entityTypeManager->getStorage('search_api_server');
      /** @var \Drupal\search_api\ServerInterface $server */
      $server = $storage->load($server_id);
    }
    catch (PluginException $ignored) {
    }
    if (empty($storage) || empty($server)) {
      $io->error(dt('Search server with ID "@server_id" could not be found.', ['@server_id' => $server_id]));
      return CommandResult::exitCode(1);
    }
    if (!$this->utility->canServerBeMigrated($server, $storage->loadMultiple())) {
      $io->error(dt('Migration is not supported for this server.'));
      return CommandResult::exitCode(2);
    }

    try {
      $this->ensureActiveLogin($options);

      $account = $this->getOptionOrAsk('account', $options);
      $app_id = (int) $this->getOptionOrAsk('app-id', $options);
      $app = $this->api->getApp($account, $app_id);
    }
    catch (SearchStaxException | UserAbortException $e) {
      $io->error($e->getMessage());
      return CommandResult::exitCode(3);
    }

    if (empty($app['index_write_token'])) {
      if (!empty($options['no-interaction'])) {
        $io->error(dt('The selected app does not support token authentication. User interaction would be required but "@no_interaction_option" was specified.', ['@no_interaction_option' => 'no-interaction']));
        return CommandResult::exitCode(4);
      }
      $io->text(dt('The selected app does not support token authentication. Please provide the password from the “Read-Write Search API Credentials” section (found under “App settings” » “Search API”).'));
      $app_password = $io->askHidden(dt('SearchStax app read-write password'));
      if ("$app_password" === '') {
        $io->error(dt('The app read-write password cannot be empty.'));
        return CommandResult::exitCode(5);
      }
    }

    try {
      $languages = $this->getLanguagesToMigrate($server, $account, $app_id, $options);
      $view_and_display_id = $this->getViewsDisplayToCopyFrom($server, $options);
    }
    catch (SearchApiException | SearchStaxException $e) {
      $io->error($e->getMessage());
      return CommandResult::exitCode(6);
    }

    // Let the user confirm before proceeding.
    $summary = [];
    $summary[] = dt('Will perform the following migration:');
    $summary[] = '- ' . dt('Source server: @server', ['@server' => $server->label() ?: $server_id]);
    $summary[] = '- ' . dt('Target SearchStax account: @account', ['@account' => $account]);
    $summary[] = '- ' . dt('Target SearchStax app: @app', ['@app' => $app['name'] ?? $app_id]);
    $summary[] = '- ' . dt('Migrated language types: @types', ['@types' => implode(', ', array_keys($languages))]);
    if ($view_and_display_id) {
      [$view_id, $display_id] = explode(':', $view_and_display_id, 2);
      $summary[] = '- ' . dt('Copy config from view: @view_id, display: @display_id', [
        '@view_id' => $view_id,
        '@display_id' => $display_id,
      ]);
    }
    else {
      $summary[] = '- ' . dt('No search view config will be copied.');
    }
    $io->block($summary, 'INFO', 'fg=green', ' ', TRUE);
    if (!$io->confirm(dt('Are you sure you want to proceed?'))) {
      $io->error(dt('Cancelled.'));
      return CommandResult::exitCode(7);
    }

    // Set a batch for migrating the server, then process it right away.
    $this->migrationHelper->setMigrateServerBatch(
      $server,
      $account,
      $app,
      $app_password ?? NULL,
      $languages,
      $view_and_display_id,
    );

    // Work around a Drush bug that causes the batch processing command to
    // receive our own command line options.
    /* @see https://github.com/drush-ops/drush/issues/6567 */
    $old_options = Drush::config()->get('runtime.options');
    try {
      // Keep "--xdebug", if present.
      Drush::config()->set('runtime.options', array_intersect_key($old_options, ['xdebug' => 1]));
      drush_backend_batch_process();
      return CommandResult::exitCode(0);
    }
    finally {
      Drush::config()->set('runtime.options', $old_options);
    }
  }

  /**
   * Ensures that there is an active login.
   *
   * Will prompt user for login credentials if necessary and allowed.
   *
   * @param array $options
   *   The Drush command line options.
   *
   * @throws \Drupal\searchstax\Exception\SearchStaxException
   *   Thrown in case no login could be found and logging in was not possible.
   */
  protected function ensureActiveLogin(array $options): void {
    $io = $this->io();
    if ($this->api->isLoggedIn()) {
      return;
    }
    if (!empty($options['no-interaction'])) {
      throw new SearchStaxException(dt('No active SearchStax login stored.'));
    }
    $io->text(dt('This command requires an active SearchStax login to continue.'));
    $username = $io->ask(dt('SearchStax username'));
    if ("$username" === '') {
      throw new SearchStaxException(dt('SearchStax username cannot be empty.'));
    }
    $password = $io->askHidden(dt('Password'));
    if ("$password" === '') {
      throw new SearchStaxException(dt('SearchStax password cannot be empty.'));
    }
    $tfa_token = $io->askHidden(dt('Two-factor authentication token (if needed)')) ?: NULL;
    $this->api->login($username, $password, $tfa_token);
  }

  /**
   * Retrieves the option with the given name, prompting if necessary.
   *
   * @param 'account'|'app-id' $name
   *   The name of the option.
   * @param array $options
   *   The Drush command line options.
   *
   * @return mixed
   *   The option's value, either as given on the command line or as entered by
   *   the user.
   *
   * @throws \Drupal\searchstax\Exception\SearchStaxException
   *   Thrown in case the option was not set and prompting for it was either not
   *   allowed or failed.
   * @throws \Drush\Exceptions\UserAbortException
   *   Thrown in case the user cancelled the select dialog.
   */
  protected function getOptionOrAsk(string $name, array &$options) {
    if (isset($options[$name])) {
      return $options[$name];
    }
    if (!empty($options['no-interaction'])) {
      throw new SearchStaxException(dt('Required option "@option" is missing.', ['@option' => $name]));
    }
    $io = $this->io();
    switch ($name) {
      case 'account':
        $accounts = $this->api->getAccounts();
        if (!$accounts) {
          throw new SearchStaxException(dt('There are no accounts set up for your SearchStax login.'));
        }
        $account_names = array_keys($accounts);
        $account_options = array_combine($account_names, $account_names);
        $options[$name] = $io->choice(dt('SearchStax account'), $account_options);
        if (!$options[$name]) {
          throw new UserAbortException();
        }
        return $options[$name];

      case 'app-id':
        $apps = $this->api->getApps($options['account']);
        if (!$apps) {
          throw new SearchStaxException(dt('There are no apps available for this SearchStax account.'));
        }
        // Unfortunately, choice() is broken in Drush 10 for associative
        // $options arrays with integer keys so we need to work around that.
        $app_options = [];
        foreach ($apps as $app_id => $app) {
          $app_options["#$app_id"] = $app['name'];
        }
        $choice = $io->choice(dt('SearchStax app'), $app_options);
        if (!$choice) {
          throw new UserAbortException();
        }
        $options[$name] = (int) substr($choice, 1);
        return $options[$name];

      default:
        assert(FALSE);
    }
  }

  /**
   * Retrieves the languages that should be migrated.
   *
   * @param \Drupal\search_api\ServerInterface $server
   *   The migrated server.
   * @param string $account
   *   The SearchStax account name.
   * @param int $app_id
   *   The SearchStax app ID.
   * @param array $options
   *   The Drush command line options.
   *
   * @return list<array{'name': string, 'code': string, ?'stopwords': array, ?'synonyms': array}>
   *   The list of languages to migrate.
   *
   * @throws \Drupal\search_api\SearchApiException
   *   Thrown if the search server has invalid configuration or could not be
   *   reached.
   * @throws \Drupal\searchstax\Exception\SearchStaxException
   *   Thrown if any other error occurs.
   */
  protected function getLanguagesToMigrate(
    ServerInterface $server,
    string $account,
    int $app_id,
    array $options
  ): array {
    $io = $this->io();

    $available_languages = $this->api->getAvailableLanguages($account, $app_id);
    [$language_types, $unsupported_types] = $this->migrationHelper->getLanguageTypes($server, $available_languages);
    if (!isset($options['languages'])) {
      $io->text(dt('The listed language types were detected in the configuration of your existing Solr server. Please select those for which you want to migrate the configuration (stopwords and synonyms) to the SearchStax app.'));
      $language_options = [];
      $items = [];
      foreach ($language_types as $type_name => $language_info) {
        $label = dt('@language (Solr type %type)', [
          '@language' => $language_info['name'],
          '%type' => $type_name,
        ]);
        $language_options[$type_name] = $label;
        $items[] = " * $label";
        if (!empty($language_info['stopwords'])) {
          $items[] = '   * ' . dt('Stopwords file: %file', ['%file' => $language_info['stopwords']]);
        }
        if (!empty($language_info['synonyms'])) {
          $items[] = '   * ' . dt('Synonyms file: %file', ['%file' => $language_info['synonyms']]);
        }
      }
      $io->writeln($items);
      $io->newLine();
      if ($unsupported_types) {
        array_unshift($unsupported_types, dt('The following types look like they might be language-specific text types but do not correspond to languages supported by SearchStax Site Search:'));
        $io->warning($unsupported_types);
      }
      $question = new ChoiceQuestion(dt('Languages to migrate (comma-separated)'), $language_options);
      $question->setMultiselect(TRUE);
      while (empty($selected_languages)) {
        $selected_languages = $io->askQuestion($question);
      }
    }
    elseif (trim($options['languages']) === '') {
      $selected_languages = [];
    }
    else {
      $selected_languages = array_map('trim', explode(',', $options['languages']));
      $unknown_languages = array_diff($selected_languages, array_keys($language_types));
      if ($unknown_languages) {
        throw new SearchStaxException(dt('The following unknown language types were specified: @types.', [
          '@types' => implode(', ', $unknown_languages),
        ]));
      }
    }

    if (!$selected_languages) {
      $io->text(dt('Will migrate all supported language types.'));
      return $language_types;
    }
    return array_intersect_key($language_types, array_flip($selected_languages));
  }

  /**
   * Retrieves the Views display from which settings should be copied.
   *
   * @param \Drupal\search_api\ServerInterface $server
   *   The search server being migrated.
   * @param array $options
   *   The Drush command line options.
   *
   * @return string|null
   *   The Views display ID (format: "VIEW_ID:DISPLAY_ID") from which settings
   *   should be copied, either as given in a command line option or specified
   *   interactively; or NULL if no settings should be copied from a view.
   */
  protected function getViewsDisplayToCopyFrom(
    ServerInterface $server,
    array $options
  ): ?string {
    if (!$this->moduleHandler->moduleExists('views')) {
      return NULL;
    }

    if (isset($options['copy-from-view'])) {
      return $options['copy-from-view'] === '' ? NULL : $options['copy-from-view'];
    }
    if (!empty($options['no-interaction'])) {
      return NULL;
    }

    $io = $this->io();

    $options = $this->migrationHelper->getViewsDisplayOptions($server);
    if (!$options) {
      $io->warning(dt('There were no search views found for this server. Searched fields, display fields and sorts will not be migrated.'));
      return NULL;
    }

    $options = ['' => '- ' . dt('None') . ' -'] + $options;
    $io->text(dt('Some SearchStax settings (in particular the searched fields, displayed fields and sorting) are not part of the search server but configured on a per-view base. If you want these settings migrated to the SearchStax app, select the search view and display from which they should be migrated.'));
    try {
      $selected = $io->choice(dt('Search view and display from which to migrate settings'), $options);
      return $selected === '' ? NULL : $selected;
    }
    catch (UserAbortException $e) {
      return NULL;
    }
  }

  /**
   * Copy a search index to a newly migrated server.
   *
   * @param string $index_id
   *   The ID of the search index to copy.
   *
   * @command searchstax:copy-index
   *
   * @usage drush searchstax:copy-index default_index
   *   Creates a copy of the "default_index" search index. The "default_index"
   *   index has to be attached to a server that was migrated to a new
   *   SearchStax server. The newly copied index will be attached to that
   *   SearchStax server.
   */
  #[CLI\Command(name: 'searchstax:copy-index')]
  #[CLI\Help(description: 'Copy a search index to a newly migrated server.')]
  #[CLI\Argument(name: 'index_id', description: 'The ID of the search index to copy')]
  #[CLI\Usage(name: 'drush searchstax:copy-index default_index', description: 'Creates a copy of the "default_index" search index. The "default_index" index has to be attached to a server that was migrated to a new SearchStax server. The newly copied index will be attached to that SearchStax server.')]
  public function copyIndex(
    string $index_id
  ): OutputDataInterface {
    $io = $this->io();

    try {
      /** @var \Drupal\search_api\IndexInterface $index */
      $index = $this->entityTypeManager->getStorage('search_api_index')
        ->load($index_id);
      $all_servers = $this->entityTypeManager->getStorage('search_api_server')
        ->loadMultiple();
    }
    catch (PluginException $ignored) {
    }
    if (empty($index)) {
      $io->error(dt('Search index with ID "@index_id" could not be found.', ['@index_id' => $index_id]));
      return CommandResult::exitCode(1);
    }
    if (empty($all_servers)) {
      $io->error(dt('Failed to retrieve list of search servers.'));
      return CommandResult::exitCode(2);
    }
    $new_server = $this->utility->getMigratedServer($index->getServerId(), $all_servers);
    if (!$new_server) {
      $io->error(dt('Migration is not supported for this index.'));
      return CommandResult::exitCode(3);
    }

    try {
      $new_index = $this->migrationHelper->createIndexCopy($index, $new_server->id());
      $io->success(dt('Successfully created index @name (ID: @id).', [
        '@name' => $new_index->label(),
        '@id' => $new_index->id(),
      ]));
      return CommandResult::exitCode(0);
    }
    catch (\Exception $e) {
      $variables = Error::decodeException($e);
      $io->error(dt('%type while saving new index: @message in %function (line %line of %file).', $variables));
      return CommandResult::exitCode(4);
    }
  }

  /**
   * Switch a search view to a newly copied SearchStax index.
   *
   * @param string $view_id
   *   The ID of the view which should be switched.
   * @param array $options
   *   The Drush command line options.
   *
   * @throws \Exception
   *   Thrown in case an error occurs.
   *
   * @command searchstax:switch-view-index
   *
   * @option rollback
   *   Switch an already migrated view back to use the index for which it was
   *   originally created.
   *
   * @usage drush searchstax:switch-view-index search_view
   *   Modifies the view with ID "search_view", which was created for a Solr
   *   index that was already copied to a new SearchStax index, to use that
   *   newly created SearchStax index instead.
   * @usage drush searchstax:switch-view-index --rollback search_view
   *   Modifies the view with ID "search_view", which was previously already
   *   migrated to use a new SearchStax index, to use its original index again.
   */
  #[CLI\Command(name: 'searchstax:switch-view-index')]
  #[CLI\Help(description: 'Switch a search view to a newly copied SearchStax index.')]
  #[CLI\Argument(name: 'view_id', description: 'The ID of the view which should be switched')]
  #[CLI\Option(name: 'rollback', description: 'Switch an already migrated view back to use the index for which it was originally created')]
  #[CLI\Usage(name: 'drush searchstax:switch-view-index search_view', description: 'Modifies the view with ID "search_view", which was created for a Solr index that was already copied to a new SearchStax index, to use that newly created SearchStax index instead.')]
  #[CLI\Usage(name: 'drush searchstax:switch-view-index --rollback search_view', description: 'Modifies the view with ID "search_view", which was previously already migrated to use a new SearchStax index, to use its original index again.')]
  public function switchViewIndex(
    string $view_id,
    array $options = [
      'rollback' => FALSE,
    ]
  ): OutputDataInterface {
    $io = $this->io();

    try {
      /** @var \Drupal\views\ViewEntityInterface $view */
      $view = $this->entityTypeManager->getStorage('view')->load($view_id);
    }
    catch (PluginException $ignored) {
    }
    if (empty($view)) {
      $io->error(dt('The view with ID "@view_id" could not be found.', ['@view_id' => $view_id]));
      return CommandResult::exitCode(1);
    }

    $view_label = $view->label() ?: $view_id;
    $old_base_table = $view->get('base_table');
    $old_index = SearchApiQuery::getIndexFromTable($old_base_table, $this->entityTypeManager);
    if (!$old_index) {
      $io->error(dt('Could not determine search index for view "@view".', [
        '@view' => $view_label,
      ]));
      return CommandResult::exitCode(2);
    }
    $old_index_id = $old_index->id();

    $view_executable = $this->viewExecutableFactory->get($view);
    $old_broken_handlers = $this->migrationHelper->getBrokenViewsHandlers($view_executable);
    $original_base_table = $this->utility->getOriginalBaseTables()[$view_id] ?? NULL;

    if ($options['rollback']) {
      if (!$original_base_table) {
        $io->error(dt('View "@view" was not migrated yet and therefore cannot be rolled back.', [
          '@view' => $view_label,
        ]));
        return CommandResult::exitCode(3);
      }
      if ($original_base_table === $old_base_table) {
        $io->error(dt('View "@view" was already rolled back.', [
          '@view' => $view_label,
        ]));
        return CommandResult::exitCode(4);
      }
      $new_index = SearchApiQuery::getIndexFromTable($original_base_table, $this->entityTypeManager);
      $new_index_id = $new_index->id();
      $confirm_message = dt('Will roll back view @view to use index @index again. Proceed?', [
        '@view' => $view_label,
        '@index' => $new_index->label() ?: $new_index_id,
      ]);
    }
    else {
      if ($original_base_table && $old_base_table !== $original_base_table) {
        throw new \Exception(dt('View "@view" was already switched to index "@index". Did you mean to specify --rollback?', [
          '@view' => $view_label,
          '@index' => $old_index->label() ?: $old_index_id,
        ]));
      }
      $new_index_id = $this->utility->getCopiedIndexes()[$old_index_id] ?? NULL;
      if ($new_index_id) {
        $new_index = $this->entityTypeManager->getStorage('search_api_index')->load($new_index_id);
      }
      if (empty($new_index)) {
        throw new \Exception(dt('View "@view" uses index "@index" which has not been copied yet.', [
          '@view' => $view_label,
          '@index' => $old_index->label() ?: $old_index_id,
        ]));
      }
      if ($old_broken_handlers) {
        $messages = [dt('View "@view" has broken handlers:', ['@view' => $view_label])];
        $messages[] = '- ' . implode("\n- ", $old_broken_handlers);
        $messages[] = dt('It is advised to fix the view before switching its index.');
        $io->warning($messages);
        if (!$io->confirm(dt('Do you still want to proceed?', FALSE))) {
          throw new \Exception('Cancelled.');
        }
      }
      $confirm_message = dt('Will switch view @view to use index @index. Proceed?', [
        '@view' => $view_label,
        '@index' => $new_index->label() ?: $new_index_id,
      ]);
    }

    $this->migrationHelper->switchViewToNewIndex($view, $old_index_id, $new_index_id);
    $view_executable = $this->viewExecutableFactory->get($view);
    $new_broken_handlers = $this->migrationHelper->getBrokenViewsHandlers($view_executable);
    $newly_broken_handlers = array_diff($new_broken_handlers, $old_broken_handlers);
    if ($newly_broken_handlers) {
      $message = dt('Switching view "@view" to index "@index" would break the following handlers:', [
        '@view' => $view_label,
        '@index' => $new_index->label() ?: $new_index_id,
      ]);
      $message .= "\n\n- " . implode("\n- ", $newly_broken_handlers);
      throw new \Exception($message);
    }

    $confirm_default = TRUE;
    $indexing_warning = $this->migrationHelper->checkIndexingComplete($new_index);
    if ($indexing_warning) {
      $io->warning($indexing_warning);
      $confirm_default = FALSE;
    }

    if (!$io->confirm($confirm_message, $confirm_default)) {
      throw new \Exception('Cancelled.');
    }

    $view->save();
    if (!$original_base_table) {
      $this->utility->addOriginalBaseTable($view->id(), $old_base_table);
    }
    $io->success(dt('The index of the @view search view was successfully switched.', [
      '@view' => $view_label,
    ]));

    $failed_facets = $this->migrationHelper->viewsIndexSwitchResaveAffectedFacets($view);
    if ($failed_facets) {
      $items = array_map(function (FacetInterface $facet): string {
        $item = $facet->label() ?: $facet->id();
        try {
          $url = $facet->toUrl('edit-form', [
            'fragment' => 'edit-actions-submit',
          ])->toString();
          $item .= " ($url)";
        }
        catch (EntityMalformedException | UndefinedLinkTemplateException $ignored) {
        }
        return $item;
      }, $failed_facets);
      $messages = [dt('Failed to save some facets attached to this search view:')];
      $messages[] = '- ' . implode("\n- ", $items);
      $messages[] = dt('Re-save them manually to make sure they point to the correct search index.');
      $io->warning($messages);
    }

    try {
      $this->migrationHelper->viewsIndexSwitchAdaptAffectedAutocompleteSearches($view, $new_index_id);
    }
    catch (\Exception $e) {
      $variables = Error::decodeException($e);
      $io->warning([
        dt('%type while adapting autocomplete searches: @message in %function (line %line of %file).', $variables),
        dt('You might need to change the "index" value of the autocomplete search(es) defined for the view manually via the config system.'),
      ]);
    }

    return CommandResult::exitCode(0);
  }

  /**
   * Validate that server migrations worked correctly.
   *
   * @throws \Exception
   *   Thrown in case an error occurs.
   *
   * @command searchstax:validate-migrations
   *
   * @usage drush searchstax:validate-migrations
   *   Goes through all migrated servers, indexes and views and checks for any
   *   problems.
   */
  #[CLI\Command(name: 'searchstax:validate-migrations')]
  #[CLI\Help(description: 'Validate that server migrations worked correctly.')]
  #[CLI\Usage(name: 'drush searchstax:validate-migrations', description: 'Goes through all migrated servers, indexes and views and checks for any problems.')]
  public function validateMigrations(): OutputDataInterface {
    $io = $this->io();
    $exit_code = 0;

    /** @var ServerInterface[] $all_servers */
    $all_servers = $this->entityTypeManager->getStorage('search_api_server')->loadMultiple();
    /** @var \Drupal\search_api\IndexInterface[] $all_indexes */
    $all_indexes = $this->entityTypeManager->getStorage('search_api_index')->loadMultiple();
    $view_storage = $this->entityTypeManager->getStorage('view');
    $migrated_servers = $this->utility->getMigratedServers();
    foreach ($migrated_servers as $old_server_id => $new_server_id) {
      $server = $all_servers[$new_server_id] ?? NULL;
      if (!$server) {
        $old_server_label = $old_server_id;
        if (isset($all_servers[$old_server_id])) {
          $old_server_label = $all_servers[$old_server_id]->label() ?: $old_server_id;
        }
        $io->error(dt('Search server @old_server is logged as having been migrated to a new server with ID @new_server_id, but that server could not be found.', [
          '@old_server' => $old_server_label,
          '@new_server_id' => $new_server_id,
        ]));
        $exit_code = 1;
        continue;
      }

      if (!$this->searchstax->isSearchStaxSolrServer($server)) {
        $io->error(dt('The migrated search server @server is not a SearchStax Solr server.', [
          '@server' => $server->label() ?: $new_server_id,
        ]));
        $exit_code = 1;
      }

      if (!$server->isAvailable()) {
        $io->error(dt('The migrated search server @server could not be reached.', [
          '@server' => $server->label() ?: $new_server_id,
        ]));
        $exit_code = 1;
      }
    }

    foreach ($this->utility->getCopiedIndexes() as $old_index_id => $new_index_id) {
      $index = $all_indexes[$new_index_id] ?? NULL;
      if (!$index) {
        $old_index_label = $old_index_id;
        if (isset($all_indexes[$old_index_id])) {
          $old_index_label = $all_indexes[$old_index_id]->label() ?: $old_index_id;
        }
        $io->error(dt('Search index @old_index is logged as having been copied to a new index with ID @new_index_id, but that index could not be found.', [
          '@old_index' => $old_index_label,
          '@new_index_id' => $new_index_id,
        ]));
        $exit_code = 1;
        continue;
      }

      if (!$index->status()) {
        $io->error(dt('Migrated search index @index is disabled.', [
          '@index' => $index->label() ?: $new_index_id,
        ]));
        $exit_code = 1;
        continue;
      }

      if (!$this->searchstax->isSearchStaxSolrServer($index->getServerInstance())) {
        $io->error(dt('Migrated search index @index is not attached to a SearchStax server.', [
          '@index' => $index->label() ?: $new_index_id,
        ]));
        $exit_code = 1;
        continue;
      }

      if (!empty($all_indexes[$old_index_id])) {
        $old_server_id = $all_indexes[$old_index_id]->getServerId();
        if (
          $old_server_id
          && !empty($migrated_servers[$old_server_id])
          && $migrated_servers[$old_server_id] !== $index->getServerId()
        ) {
          $io->error(dt('Migrated search index @index is not attached to migrated search server @server.', [
            '@index' => $index->label() ?: $new_index_id,
            '@server' => $index->getServerInstance()->label() ?: $index->getServerId(),
          ]));
          $exit_code = 1;
        }
      }
    }

    foreach ($this->utility->getOriginalBaseTables() as $view_id => $original_base_table) {
      /** @var \Drupal\views\ViewEntityInterface $view */
      $view = $view_storage->load($view_id);
      if ($view->get('base_table') === $original_base_table) {
        continue;
      }

      $executable_view = $view->getExecutable();
      $broken_handlers = $this->migrationHelper->getBrokenViewsHandlers($executable_view);
      $view_label = $view->label() ?: $view_id;
      if ($broken_handlers) {
        $messages = [dt('Migrated view "@view" has broken handlers:', ['@view' => $view_label])];
        $messages[] = '- ' . implode("\n- ", $broken_handlers);
        $io->error($messages);
        $exit_code = 1;
      }
    }

    if (!$exit_code) {
      $io->success(dt('No problems were found.'));
    }

    return CommandResult::exitCode($exit_code);
  }

}
