<?php

namespace Drupal\solr_to_searchstax_ss_migration;

use Drupal\Component\Render\MarkupInterface;
use Drupal\search_api\IndexInterface;
use Drupal\search_api\ServerInterface;
use Drupal\views\ViewEntityInterface;
use Drupal\views\ViewExecutable;

/**
 * Provides an interface for the Migrate Server helper service.
 */
interface MigrationHelperInterface {

  /**
   * Retrieves the language types configured on the Solr server.
   *
   * @param \Drupal\search_api\ServerInterface $server
   *   The Solr server.
   * @param array<string, string> $available_languages
   *   The available languages as a map of language codes to labels.
   *
   * @return array{0: array, 1: array}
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
   * @throws \Drupal\search_api\SearchApiException
   *   Thrown in case of any errors.
   */
  public function getLanguageTypes(
    ServerInterface $server,
    array $available_languages
  ): array;

  /**
   * Retrieves the available search view displays for the given server.
   *
   * @param \Drupal\search_api\ServerInterface $server
   *   The search server.
   *
   * @return array<string, string|\Stringable>
   *   Associative array mapping display IDs (format: "VIEW_ID:DISPLAY_ID") to
   *   their labels.
   */
  public function getViewsDisplayOptions(ServerInterface $server): array;

  /**
   * Sets a batch for migrating the given server to SearchStax.
   *
   * @param \Drupal\search_api\ServerInterface $original_server
   *   The server to migrate.
   * @param string $account_name
   *   The SearchStax account name.
   * @param array $app
   *   The SearchStax app info, as retrieved from the Get Apps API endpoint.
   * @param string|null $app_password
   *   The app password, if needed.
   * @param list<array{'name': string, 'code': string, ?'stopwords': array, ?'synonyms': array}> $languages
   *   The list of languages to migrate.
   * @param string|null $view_and_display_id
   *   Optionally, a view display to copy settings from, with view ID and
   *   display ID separated by a colon; or NULL to not copy settings from any
   *   view.
   */
  public function setMigrateServerBatch(
    ServerInterface $original_server,
    string $account_name,
    array $app,
    ?string $app_password,
    array $languages,
    ?string $view_and_display_id
  ): void;

  /**
   * Copies a search index to a new server.
   *
   * @param IndexInterface $original_index
   *   The search index to copy.
   * @param string $new_server_id
   *   The ID of the SearchStax server to which the index should be copied.
   *
   * @return IndexInterface
   *   The newly created search index.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   *   Thrown if the "search_api_index" entity storage could not be retrieved.
   * @throws \Drupal\Core\Entity\EntityStorageException
   *   Thrown if the new index could not be saved.
   */
  public function createIndexCopy(
    IndexInterface $original_index,
    string $new_server_id
  ): IndexInterface;

  /**
   * Retrieves a list of all broken handlers on the given view.
   *
   * @param \Drupal\views\ViewExecutable $view
   *   The view.
   *
   * @return list<string>
   *   A list of broken handlers, in the format "DISPLAY_ID.TYPE.KEY".
   */
  public function getBrokenViewsHandlers(ViewExecutable $view): array;

  /**
   * Switches the given search view to use a new index.
   *
   * Will not save the modified view.
   *
   * @param \Drupal\views\ViewEntityInterface $view
   *   The search view.
   * @param string $old_index_id
   *   The ID of the index which the view currently uses.
   * @param string $new_index_id
   *   The ID of the index to which the view should be switched.
   */
  public function switchViewToNewIndex(ViewEntityInterface $view, string $old_index_id, string $new_index_id): void;

  /**
   * Saves all facets associated with the given view (unchanged).
   *
   * This will update their "dependencies" property to point to the correct
   * index.
   *
   * @param \Drupal\views\ViewEntityInterface $view
   *   The view that was just updated.
   *
   * @return list<\Drupal\facets\FacetInterface>
   *   The facets which could not be resaved.
   */
  public function viewsIndexSwitchResaveAffectedFacets(ViewEntityInterface $view): array;

  /**
   * Checks whether tracking and indexing have been completed for a given index.
   *
   * @param IndexInterface $index
   *   The search index.
   *
   * @return MarkupInterface|null
   *   If the check failed, an error message explaining the problem. NULL
   *   otherwise.
   *
   * @throws \Drupal\search_api\SearchApiException
   *   Thrown in case the index has invalid configuration.
   */
  public function checkIndexingComplete(IndexInterface $index): ?MarkupInterface;

}
