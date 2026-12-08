<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_keys\KeyStore;

/**
 * The Keys and settings entries of this module (lock section 4).
 *
 * Values are read from the Meck keys store (meck_keys.store) only, for the
 * current environment's suffix (Env). Nothing here logs, prints or returns a
 * secret except to the service that sends it upstream. The searchstax server
 * update_token is never read.
 */
class SuggestSettings {

  /**
   * Group title on the Keys and settings page before 1.2.0.
   *
   * @deprecated 1.2.0: the entries are on one tab per environment
   *   (ENV_GROUPS).
   */
  public const GROUP = 'Site search (SearchStax)';

  /**
   * Cache tag of everything that depends on the autosuggest entries.
   */
  public const TAG_AUTOSUGGEST = 'meck_search_suggest:autosuggest';

  /**
   * Cache tag of everything that depends on the popular terms.
   */
  public const TAG_POPULAR = 'meck_search_suggest:popular';

  /**
   * Per-env entries: base id => [label, secret].
   *
   * 1.2.0: labels as SearchStax shows them (All APIs tabs), in the order
   * they appear there, so each environment can be filled from one app.
   */
  public const PER_ENV = [
    'autosuggest_endpoint' => ['Auto-Suggest API', FALSE],
    'autosuggest_token' => ['Read Only token', TRUE],
    // 1.1.0: the token Drupal indexes with (applied to this environment's
    // Search API server by Config\IndexTokenOverride).
    'index_token' => ['Read & Write token', TRUE],
    'tracking_key' => ['Tracking Key', TRUE],
    // 1.4.0: the search address the search page (SearchStax UI) uses through
    // this site (/meck-search/emselect), with this environment's Read Only
    // token.
    'search_endpoint' => ['Search API', FALSE],
  ];

  /**
   * Environment suffixes and their labels.
   */
  public const ENVS = ['dev' => 'Dev', 'stage' => 'Stage', 'prod' => 'Prod'];

  /**
   * 1.2.0: one Keys and settings tab per environment, named with its app.
   * Numbered because the page sorts tabs by name.
   */
  public const ENV_GROUPS = [
    'dev' => 'SearchStax 1: Dev (mecklenburgmeo_dev)',
    'stage' => 'SearchStax 2: Stage (mecklenburgmeo_stage)',
    'prod' => 'SearchStax 3: Production (mecklenburgmeo_prod)',
  ];

  /**
   * Where each entry is on SearchStax (All APIs tab).
   */
  public const WHERE = [
    'autosuggest_endpoint' => 'Search & Indexing',
    'autosuggest_token' => 'Search & Indexing > Tokens',
    'index_token' => 'Search & Indexing > Tokens',
    'tracking_key' => 'Analytics',
    'search_endpoint' => 'Search & Indexing',
  ];

  public function __construct(
    protected KeyStore $store,
    protected Env $env,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * The store id of a per-env entry for an env suffix.
   */
  public static function id(string $base, string $suffix): string {
    return 'meck_search_suggest.' . $base . '_' . $suffix;
  }

  /**
   * The 15 entries for hook_meck_keys_info() (names only, never values).
   *
   * @return array<string, array<string, mixed>>
   *   Definitions keyed by store id.
   */
  public static function definitions(): array {
    $help = [
      'autosuggest_endpoint' => new TranslatableMarkup('The address that ends in /emsuggest. Leave empty to turn off autosuggest on this environment.'),
      'autosuggest_token' => new TranslatableMarkup('Optional. A token with the Read role, for the Auto-Suggest endpoint. Needed when this environment\'s SearchStax server is turned off (for example the Acquia IDE).'),
      'index_token' => new TranslatableMarkup('The token with the Read, Write role. Drupal uses it to index content into SearchStax. A token in the environment\'s secrets.settings.php wins over this one. The Acquia IDE uses the Prod token to search the live collection read-only, and never indexes with it.'),
      'tracking_key' => new TranslatableMarkup('Turns on SearchStax search tracking on search results pages for every visitor. Leave empty to keep tracking off on this environment.'),
      'search_endpoint' => new TranslatableMarkup('The address that ends in /emselect. The search page asks this site, and this site asks this address with the Read Only token above, so no token reaches the browser. Leave empty to turn the search page\'s results off on this environment.'),
    ];
    $out = [];
    $weight = 0;
    // 1.2.0: grouped by environment, then in SearchStax's own order.
    foreach (self::ENVS as $suffix => $env_label) {
      $group = new TranslatableMarkup(self::ENV_GROUPS[$suffix]);
      foreach (self::PER_ENV as $base => [$label, $secret]) {
        $where = new TranslatableMarkup('SearchStax: All APIs > @where.', ['@where' => self::WHERE[$base]]);
        $definition = [
          // The label goes in as text, not a placeholder, so "&" in
          // "Read & Write token" is not escaped.
          // phpcs:ignore Drupal.Semantics.FunctionT.NotLiteralString
          'title' => new TranslatableMarkup($label . ' (@env)', ['@env' => $env_label]),
          'description' => str_starts_with($base, 'autosuggest_')
            ? new TranslatableMarkup('@where @help Read on @env. Until cutover, stage, local and the Acquia IDE search the production collection, so they read the Prod auto-suggest entries.', [
              '@where' => $where,
              '@help' => $help[$base],
              '@env' => $env_label,
            ])
            : new TranslatableMarkup('@where @help Read on @env only (local and the Acquia IDE read the Dev entries).', [
              '@where' => $where,
              '@help' => $help[$base],
              '@env' => $env_label,
            ]),
          'secret' => $secret,
          'group' => $group,
          'weight' => $weight++,
        ];
        if ($base === 'autosuggest_endpoint') {
          $definition['validate'] = [self::class, 'validateEndpoint'];
        }
        if ($base === 'search_endpoint') {
          $definition['validate'] = [self::class, 'validateSearchEndpoint'];
        }
        $out[self::id($base, $suffix)] = $definition;
      }
    }
    // Popular searches: production's app only, so on the Production tab.
    $group = new TranslatableMarkup(self::ENV_GROUPS['prod']);
    $out['meck_search_suggest.popular_api_url'] = [
      'title' => new TranslatableMarkup('Popular Searches Endpoint'),
      'description' => new TranslatableMarkup('SearchStax: All APIs > Discovery. Paste the whole address. Shared by all environments. Used for the SearchStax list of Hero search pill suggestions.'),
      'secret' => FALSE,
      'group' => $group,
      'weight' => $weight++,
      'validate' => [self::class, 'validatePopularUrl'],
    ];
    $out['meck_search_suggest.popular_app_id'] = [
      'title' => new TranslatableMarkup('App ID'),
      'description' => new TranslatableMarkup('The number in the Popular Searches Endpoint (…/api/v1/<em>8118</em>/popular-search/). Can be left empty when the endpoint above has it. Digits only. Shared by all environments.'),
      'secret' => FALSE,
      'group' => $group,
      'weight' => $weight++,
      'validate' => [self::class, 'validateAppId'],
    ];
    $out['meck_search_suggest.popular_api_key'] = [
      'title' => new TranslatableMarkup('Discovery API Key'),
      'description' => new TranslatableMarkup('SearchStax: All APIs > Discovery. Shared by all environments.'),
      'secret' => TRUE,
      'group' => $group,
      'weight' => $weight,
    ];
    return $out;
  }

  /**
   * Validate callback: https, host on searchstax.com, path ends /emsuggest.
   */
  public static function validateEndpoint(string $value): ?string {
    $parts = parse_url(trim($value));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = (string) ($parts['path'] ?? '');
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || !str_ends_with($host, '.searchstax.com')
      || !str_ends_with(rtrim($path, '/'), '/emsuggest') || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
      return (string) new TranslatableMarkup('Use an https address on searchstax.com that ends in /emsuggest.');
    }
    return NULL;
  }

  /**
   * Validate callback (1.4.0): https, host on searchstax.com, ends /emselect.
   */
  public static function validateSearchEndpoint(string $value): ?string {
    $parts = parse_url(trim($value));
    $host = strtolower((string) ($parts['host'] ?? ''));
    $path = (string) ($parts['path'] ?? '');
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || !str_ends_with($host, '.searchstax.com')
      || !str_ends_with(rtrim($path, '/'), '/emselect') || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
      return (string) new TranslatableMarkup('Use an https address on searchstax.com that ends in /emselect.');
    }
    return NULL;
  }

  /**
   * Validate callback: https on searchstax.com.
   */
  public static function validatePopularUrl(string $value): ?string {
    $parts = parse_url(trim($value));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || ($host !== 'searchstax.com' && !str_ends_with($host, '.searchstax.com'))
      || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
      return (string) new TranslatableMarkup('Use an https address on searchstax.com.');
    }
    return NULL;
  }

  /**
   * The app ID in a Popular Searches Endpoint (…/api/v1/8118/…), or NULL.
   */
  public static function appIdFromUrl(string $url): ?string {
    return preg_match('#/api/v\d+/(\d{1,20})/#', $url, $m) === 1 ? $m[1] : NULL;
  }

  /**
   * Validate callback: digits only.
   */
  public static function validateAppId(string $value): ?string {
    return preg_match('/^\d{1,20}$/', trim($value)) === 1 ? NULL : (string) new TranslatableMarkup('Use digits only.');
  }

  /**
   * A per-env value for the current environment, or NULL.
   */
  protected function current(string $base): ?string {
    return $this->store->get(self::id($base, $this->env->suffix()));
  }

  /**
   * The env's auto-suggest endpoint when it passes validation, or NULL.
   */
  public function endpoint(): ?string {
    $value = $this->searched('autosuggest_endpoint');
    return $value !== NULL && static::validateEndpoint($value) === NULL ? trim($value) : NULL;
  }

  /**
   * The env's read-only search token, or NULL (only for the upstream call).
   */
  public function token(): ?string {
    return $this->searched('autosuggest_token');
  }

  /**
   * An auto-suggest entry for the collection this environment searches.
   *
   * See Env::SEARCH_SUFFIX: local, the Acquia IDE and stage read the _prod
   * entries until cutover.
   */
  protected function searched(string $base): ?string {
    return $this->store->get(self::id($base, $this->env->searchSuffix()));
  }

  /**
   * 1.4.0: this environment's own search address and Read Only token, for
   * the search page's results through /meck-search/emselect, or NULL.
   *
   * Unlike autosuggest (searched()), this uses the environment's own entries:
   * the search page on Stage searches the Stage collection.
   *
   * @return array{url: string, token: string}|null
   *   For the upstream call only.
   */
  public function search(): ?array {
    $url = $this->current('search_endpoint');
    // Not entered: built from this environment's SearchStax server in Search
    // API (https://host/context/core/emselect), the collection it indexes.
    if ($url === NULL || trim($url) === '') {
      $url = $this->serverSearchUrl();
    }
    $token = $this->current('autosuggest_token');
    if ($url === NULL || $token === NULL || trim($token) === '' || static::validateSearchEndpoint($url) !== NULL) {
      return NULL;
    }
    return ['url' => rtrim(trim($url), '/'), 'token' => trim($token)];
  }

  /**
   * The emselect address of this environment's SearchStax server, or NULL.
   */
  protected function serverSearchUrl(): ?string {
    $server = $this->server();
    if (!$server) {
      return NULL;
    }
    $config = (array) ($server->getBackendConfig()['connector_config'] ?? []);
    $host = trim((string) ($config['host'] ?? ''));
    $core = trim((string) ($config['core'] ?? ''), '/');
    $context = trim((string) ($config['context'] ?? ''), '/');
    if ($host === '' || $core === '') {
      return NULL;
    }
    return 'https://' . $host . '/' . ($context !== '' ? $context . '/' : '') . $core . '/emselect';
  }

  /**
   * 1.4.0: this environment's tracking key, for the search page's tracking.
   *
   * SearchStax's tracking runs in the visitor's browser, so this key is put
   * on the search page (Mike, Dec. 8, 2026). It can only record searches and
   * clicks. Never log it.
   */
  public function trackingKey(): ?string {
    $key = $this->current('tracking_key');
    return $key !== NULL && trim($key) !== '' ? trim($key) : NULL;
  }

  /**
   * TRUE when the env has a tracking key (the value is not returned here).
   */
  public function hasTrackingKey(): bool {
    return $this->current('tracking_key') !== NULL;
  }

  /**
   * The popular-search entries when all three are set and valid, or NULL.
   *
   * @return array{url: string, app_id: string, key: string}|null
   *   For the upstream call only.
   */
  public function popular(): ?array {
    $url = $this->store->get('meck_search_suggest.popular_api_url');
    $app = $this->store->get('meck_search_suggest.popular_app_id');
    $key = $this->store->get('meck_search_suggest.popular_api_key');
    // 1.2.0: the app ID can come from the endpoint (…/api/v1/8118/…).
    if (($app === NULL || trim($app) === '') && $url !== NULL) {
      $app = static::appIdFromUrl($url);
    }
    if ($url === NULL || $app === NULL || $key === NULL || static::validatePopularUrl($url) !== NULL || static::validateAppId($app) !== NULL) {
      return NULL;
    }
    return ['url' => trim($url), 'app_id' => trim($app), 'key' => $key];
  }

  /**
   * The env's search server when it is on and uses the SearchStax connector.
   *
   * @return \Drupal\search_api\ServerInterface|null
   *   The server, or NULL.
   */
  public function server(): ?object {
    try {
      if (!$this->entityTypeManager->hasDefinition('search_api_server')) {
        return NULL;
      }
      $server = $this->entityTypeManager->getStorage('search_api_server')->load($this->env->serverId());
      if (!$server || !$server->status()) {
        return NULL;
      }
      $config = $server->getBackendConfig();
      return ($config['connector'] ?? '') === 'searchstax' ? $server : NULL;
    }
    catch (\Throwable) {
      return NULL;
    }
  }

  /**
   * How autosuggest can reach SearchStax: "token", "connector" or NULL.
   *
   * NULL ("no endpoint"): no valid endpoint entry for this env, or no read
   * token and the env's server is off. The library is then not attached.
   */
  public function mode(): ?string {
    if ($this->endpoint() === NULL) {
      return NULL;
    }
    if ($this->token() !== NULL) {
      return 'token';
    }
    return $this->server() !== NULL ? 'connector' : NULL;
  }

  /**
   * TRUE when the combobox should be attached on this environment.
   */
  public function usable(): bool {
    return $this->mode() !== NULL;
  }

  /**
   * Cache tags of anything that depends on usable().
   *
   * @return string[]
   *   Tags.
   */
  public function usableTags(): array {
    return [self::TAG_AUTOSUGGEST, 'config:search_api.server.' . $this->env->serverId()];
  }

  /**
   * The environment name (for log messages: no values).
   */
  public function envName(): string {
    return $this->env->name();
  }

}
