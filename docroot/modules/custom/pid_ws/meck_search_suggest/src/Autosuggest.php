<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Drupal\search_api_solr\SolrBackendInterface;
use Drupal\search_api_solr\SolrConnectorInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;

/**
 * SearchStax auto-suggest, called on the server only (lock 3.2).
 *
 * The browser only ever calls the Drupal route; the endpoint and the read
 * token never leave the server. Fails silent: any problem is an empty list.
 * Warnings are logged at most once an hour and name only the environment
 * and the HTTP status (never the endpoint, the query string or a token).
 */
class Autosuggest {

  /**
   * Most suggestions returned.
   */
  public const MAX = 8;

  /**
   * Longest input (same as the hero input maxlength).
   */
  public const MAX_INPUT = 128;

  /**
   * Shortest input that is sent upstream.
   */
  public const MIN_INPUT = 2;

  /**
   * Longest suggestion term.
   */
  public const MAX_TERM = 100;

  /**
   * Upstream connect + read timeout in seconds.
   */
  public const TIMEOUT = 2;

  /**
   * State key: when a warning was last logged.
   */
  public const WARNED = 'meck_search_suggest.autosuggest_warned';

  public function __construct(
    protected SuggestSettings $settings,
    protected ClientInterface $httpClient,
    protected StateInterface $state,
    protected TimeInterface $time,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Cleans visitor input: no control characters, spaces collapsed, trimmed.
   *
   * Longer input is cut to MAX_INPUT characters.
   */
  public static function clean(string $q): string {
    if (!mb_check_encoding($q, 'UTF-8')) {
      return '';
    }
    $q = (string) preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $q);
    $q = trim((string) preg_replace('/\s+/u', ' ', $q));
    return mb_substr($q, 0, self::MAX_INPUT);
  }

  /**
   * Plain-text, de-duplicated terms (at most MAX, each at most MAX_TERM).
   *
   * @param mixed[] $raw
   *   Terms as SearchStax sends them (may hold <b> highlight tags).
   *
   * @return string[]
   *   Terms.
   */
  public static function terms(array $raw): array {
    $out = [];
    foreach ($raw as $term) {
      if (!is_string($term)) {
        continue;
      }
      $term = html_entity_decode(strip_tags($term), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $term = static::clean(strip_tags($term));
      $term = mb_substr($term, 0, self::MAX_TERM);
      if ($term === '') {
        continue;
      }
      $key = mb_strtolower($term);
      if (!isset($out[$key])) {
        $out[$key] = $term;
      }
      if (count($out) >= self::MAX) {
        break;
      }
    }
    return array_values($out);
  }

  /**
   * Reads the term strings out of an emsuggest answer.
   *
   * The data sits a few levels down (suggest.<suggester>.<input>); like the
   * contrib SearchstaxSuggester, only "suggest" is named.
   *
   * @return mixed[]
   *   Raw terms.
   */
  public static function extract(mixed $data): array {
    if (!is_array($data)) {
      return [];
    }
    if (isset($data['suggest']) && is_array($data['suggest'])) {
      $data = $data['suggest'];
    }
    // 1.2.2: stop at the level that holds the suggestions, even when that is
    // its only key (unwrapping it too lost every term).
    while (count($data) === 1 && !isset($data['suggestions'])) {
      $next = reset($data);
      if (!is_array($next)) {
        break;
      }
      $data = $next;
    }
    $out = [];
    foreach ((array) ($data['suggestions'] ?? []) as $row) {
      if (is_array($row) && isset($row['term'])) {
        $out[] = $row['term'];
      }
    }
    return $out;
  }

  /**
   * TRUE when this environment can call SearchStax auto-suggest.
   */
  public function usable(): bool {
    return $this->settings->usable();
  }

  /**
   * What a host render array needs for the combobox.
   *
   * A host merges "attached" into its #attached and "tags" into its #cache
   * tags, and marks its input with data-meck-suggest. When autosuggest is
   * unavailable, only the cache tags are returned.
   *
   * @return array{attached?: array, tags: string[]}
   *   Attachments and the cache tags of the decision.
   */
  public function attachments(): array {
    $out = ['tags' => $this->settings->usableTags()];
    if ($this->usable()) {
      $out['attached'] = [
        'library' => ['meck_search_suggest/combobox'],
        'drupalSettings' => [
          'meckSearchSuggest' => [
            'url' => Url::fromRoute('meck_search_suggest.suggest')->toString(TRUE)->getGeneratedUrl(),
          ],
        ],
      ];
    }
    return $out;
  }

  /**
   * Suggestions for a cleaned query.
   *
   * @return array{status: string, suggestions: string[]}
   *   status: "short" (under MIN_INPUT, no call), "off" (no usable endpoint,
   *   no call), "ok" (at least one term), "empty" (upstream had none) or
   *   "failed" (upstream error or timeout).
   */
  public function suggest(string $q): array {
    if (mb_strlen($q) < self::MIN_INPUT) {
      return ['status' => 'short', 'suggestions' => []];
    }
    $mode = $this->settings->mode();
    if ($mode === NULL) {
      return ['status' => 'off', 'suggestions' => []];
    }
    try {
      $raw = $mode === 'token' ? $this->viaToken($q) : $this->viaConnector($q);
    }
    catch (\Throwable $e) {
      $this->warn($e);
      return ['status' => 'failed', 'suggestions' => []];
    }
    $terms = static::terms($raw);
    return ['status' => $terms === [] ? 'empty' : 'ok', 'suggestions' => $terms];
  }

  /**
   * GET the endpoint with the read-only token header.
   */
  protected function viaToken(string $q): array {
    $response = $this->httpClient->request('GET', (string) $this->settings->endpoint(), [
      RequestOptions::QUERY => ['q' => $q, 'language' => 'en'],
      RequestOptions::HEADERS => [
        'Authorization' => 'Token ' . $this->settings->token(),
        'Accept' => 'application/json',
      ],
      RequestOptions::CONNECT_TIMEOUT => self::TIMEOUT,
      RequestOptions::TIMEOUT => self::TIMEOUT,
      RequestOptions::ALLOW_REDIRECTS => FALSE,
      RequestOptions::HTTP_ERRORS => TRUE,
    ]);
    $data = json_decode((string) $response->getBody(), TRUE);
    if (!is_array($data)) {
      throw new \UnexpectedValueException('Not JSON.');
    }
    return static::extract($data);
  }

  /**
   * Through the env's SearchStax server connector (as the contrib does).
   */
  protected function viaConnector(string $q): array {
    $server = $this->settings->server();
    if ($server === NULL) {
      return [];
    }
    $backend = $server->getBackend();
    if (!$backend instanceof SolrBackendInterface) {
      return [];
    }
    $connector = $backend->getSolrConnector();
    $parts = parse_url((string) $this->settings->endpoint());
    $path = explode('/', trim((string) ($parts['path'] ?? ''), '/'));
    if (empty($parts['host']) || count($path) < 3) {
      return [];
    }
    $endpoint = clone $connector->getEndpoint();
    $endpoint->setHost($parts['host'])->setContext($path[0])->setCore($path[1]);
    $connector->adjustTimeout(self::TIMEOUT, SolrConnectorInterface::QUERY_TIMEOUT, $endpoint);
    $query = $connector->getSuggesterQuery();
    $query->setHandler('emsuggest');
    $query->addParam('q', $q);
    $query->addParam('language', 'en');
    return static::extract($connector->execute($query, $endpoint)->getData());
  }

  /**
   * Logs one warning an hour at most: environment and HTTP status only.
   */
  protected function warn(\Throwable $e): void {
    $now = $this->time->getRequestTime();
    if ($now - (int) $this->state->get(self::WARNED, 0) < 3600) {
      return;
    }
    $this->state->set(self::WARNED, $now);
    $status = 'none';
    if ($e instanceof RequestException && $e->getResponse()) {
      $status = (string) $e->getResponse()->getStatusCode();
    }
    elseif (method_exists($e, 'getCode') && (int) $e->getCode() >= 100 && (int) $e->getCode() < 600) {
      $status = (string) $e->getCode();
    }
    $this->loggerFactory->get('meck_search_suggest')->warning('SearchStax auto-suggest failed on @env (HTTP status @status). Visitors see no suggestions until it answers; search still works.', [
      '@env' => $this->settings->envName(),
      '@status' => $status,
    ]);
  }

}
