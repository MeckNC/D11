<?php

declare(strict_types=1);

namespace Drupal\meck_search_suggest\Controller;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\meck_search_suggest\Env;
use Drupal\meck_search_suggest\SuggestSettings;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The search page's SearchStax calls, through this site (1.4.0).
 *
 * Mike, Dec. 8, 2026: the SearchStax search UI (meck_uswds mecknc-search*)
 * asks GET /meck-search/emselect and /meck-search/emsuggest with the same
 * query string it sent SearchStax; this site asks SearchStax with the Read
 * Only token kept in Meck keys and returns SearchStax's answer unchanged. No
 * SearchStax token reaches the browser.
 *
 * Open to everyone, GET only, never starts a session, noindex. Answers are
 * cached by their full query string (page cache, dynamic page cache,
 * Varnish), so only cache misses reach SearchStax; misses are flood limited
 * per client IP. Only Solr parameters a search page needs are passed on.
 *
 * 1.5.0 (Dec. 10, 2026): a search with no search words, or one that matches
 * everything (q=*, q=*:*), is asked as a blank search, at most once an hour
 * per site and language; every such call gets that answer (0 results, with
 * SearchStax's own metadata, so the search page still draws). Bots can no
 * longer run up SearchStax queries, or page through the whole index, without
 * search words. Suggestions are unchanged: the search page asks
 * /meck-search/emsuggest?q=* for its settings.
 */
final class SearchStaxProxy implements ContainerInjectionInterface {

  public const FLOOD_EVENT = 'meck_search_suggest.searchstax';

  /**
   * Cache misses allowed per window per IP (a search is 1 or 2 calls).
   */
  public const FLOOD_LIMIT = 40;

  public const FLOOD_WINDOW = 10;

  /**
   * Max-age of an answer, and of a failure.
   */
  public const MAX_AGE_OK = 300;

  public const MAX_AGE_FAILED = 30;

  /**
   * Most results one call may ask for.
   */
  public const MAX_ROWS = 100;

  /**
   * How long the blank search answer is kept (1.5.0).
   */
  public const MAX_AGE_BLANK = 3600;

  /**
   * Parameters never passed on (handlers, other cores, request bodies, debug).
   */
  public const BLOCKED = '/^(qt|shards(\..*)?|stream\..*|debug.*|echoParams|explainOther|collection|_route|wt|json\..*|indent|timeAllowed|cache|commit|update|df_override|q\.alt)$/i';

  public function __construct(
    protected SuggestSettings $settings,
    protected ClientInterface $httpClient,
    protected FloodInterface $flood,
    protected Env $env,
    protected TimeInterface $time,
    protected LoggerInterface $logger,
    protected ?CacheBackendInterface $cache = NULL,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('meck_search_suggest.settings'),
      $container->get('http_client'),
      $container->get('flood'),
      $container->get('meck_search_suggest.env'),
      $container->get('datetime.time'),
      $container->get('logger.factory')->get('meck_search_suggest'),
      $container->get('cache.default'),
    );
  }

  /**
   * GET /meck-search/emselect: search results (this environment's app).
   */
  public function select(Request $request): Response {
    $search = $this->settings->search();
    $url = $search['url'] ?? NULL;
    $blank = static::blankSearch((string) $request->server->get('QUERY_STRING', ''));
    if ($blank !== NULL && $url !== NULL) {
      return $this->pass($request, $url, $search['token'] ?? NULL, $blank, 'meck_search_suggest:emselect_blank:' . hash('sha256', $url . '?' . $blank));
    }
    return $this->pass($request, $url, $search['token'] ?? NULL);
  }

  /**
   * The blank search to ask instead, or NULL when there are search words.
   *
   * No q, a blank q, or a q of only "*", ":" and spaces (match everything)
   * becomes "q=&rows=0", with the language kept (1.5.0).
   */
  public static function blankSearch(string $raw): ?string {
    $q = NULL;
    $language = '';
    foreach (explode('&', $raw) as $pair) {
      [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
      $name = urldecode($key);
      if ($name === 'q' && $q === NULL) {
        $q = urldecode($value);
      }
      elseif ($name === 'language' && $language === '') {
        $language = urldecode($value);
      }
    }
    if ($q !== NULL && !preg_match('/^[\s\p{Z}*:]*$/u', $q)) {
      return NULL;
    }
    $blank = 'q=&rows=0';
    if (preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', $language)) {
      $blank .= '&language=' . $language;
    }
    return $blank;
  }

  /**
   * GET /meck-search/emsuggest: suggestions (the collection autosuggest reads).
   */
  public function suggest(Request $request): Response {
    return $this->pass($request, $this->settings->endpoint(), $this->settings->token());
  }

  /**
   * The query string with only allowed parameters, rows capped.
   */
  public static function query(string $raw): string {
    $out = [];
    foreach (explode('&', $raw) as $pair) {
      if ($pair === '') {
        continue;
      }
      [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
      $name = urldecode($key);
      if ($name === '' || preg_match(self::BLOCKED, $name) || preg_match('/[\x00-\x1f]/', $name)) {
        continue;
      }
      if ($name === 'rows') {
        $value = (string) min(self::MAX_ROWS, max(0, (int) urldecode($value)));
      }
      $out[] = rawurlencode($name) . '=' . rawurlencode(urldecode($value));
    }
    return implode('&', $out);
  }

  /**
   * Asks SearchStax and returns its answer, or an empty JSON error.
   */
  protected function pass(Request $request, ?string $url, ?string $token, ?string $query = NULL, ?string $cid = NULL): Response {
    if ($url === NULL || $token === NULL) {
      return $this->answer('{"error":"not configured"}', 503, self::MAX_AGE_FAILED);
    }
    // 1.5.0: the blank search answer, kept for an hour; no flood count.
    if ($cid !== NULL && $this->cache && ($cached = $this->cache->get($cid)) && is_string($cached->data)) {
      return $this->answer($cached->data, 200, self::MAX_AGE_OK);
    }
    if ($this->env->floodOn()) {
      $ip = (string) $request->getClientIp();
      if (!$this->flood->isAllowed(self::FLOOD_EVENT, self::FLOOD_LIMIT, self::FLOOD_WINDOW, $ip)) {
        $response = new Response('{"error":"too many requests"}', 429, ['Content-Type' => 'application/json']);
        $response->headers->set('Retry-After', (string) self::FLOOD_WINDOW);
        $response->headers->set('Cache-Control', 'no-store, max-age=0');
        $response->headers->set('X-Robots-Tag', 'noindex');
        return $response;
      }
      $this->flood->register(self::FLOOD_EVENT, self::FLOOD_WINDOW, $ip);
    }
    $query ??= static::query((string) $request->server->get('QUERY_STRING', ''));
    try {
      $upstream = $this->httpClient->request('GET', $url . ($query !== '' ? '?' . $query : ''), [
        'headers' => ['Authorization' => 'Token ' . $token, 'Accept' => 'application/json'],
        'timeout' => 10,
        'connect_timeout' => 5,
        'http_errors' => FALSE,
      ]);
    }
    catch (\Throwable $e) {
      // Never log the token or the address with it.
      $this->logger->warning('SearchStax search page call failed: @class.', ['@class' => get_class($e)]);
      return $this->answer('{"error":"upstream failed"}', 502, self::MAX_AGE_FAILED);
    }
    $status = $upstream->getStatusCode();
    if ($status !== 200) {
      $this->logger->warning('SearchStax search page call answered @status.', ['@status' => $status]);
      return $this->answer('{"error":"upstream ' . $status . '"}', 502, self::MAX_AGE_FAILED);
    }
    $body = (string) $upstream->getBody();
    if ($cid !== NULL && $this->cache) {
      $this->cache->set($cid, $body, $this->time->getRequestTime() + self::MAX_AGE_BLANK, [SuggestSettings::TAG_AUTOSUGGEST]);
    }
    return $this->answer($body, 200, self::MAX_AGE_OK);
  }

  /**
   * A cacheable JSON answer, cached by the full query string.
   */
  protected function answer(string $body, int $status, int $max_age): Response {
    $response = new CacheableResponse($body, $status, ['Content-Type' => 'application/json; charset=utf-8']);
    $response->addCacheableDependency((new CacheableMetadata())
      ->setCacheContexts(['url.query_args'])
      ->setCacheTags([SuggestSettings::TAG_AUTOSUGGEST])
      ->setCacheMaxAge($max_age));
    $response->setPublic();
    $response->setMaxAge($max_age);
    $response->setSharedMaxAge($max_age);
    $response->setExpires(new \DateTimeImmutable('@' . ($this->time->getRequestTime() + $max_age)));
    $response->headers->set('X-Robots-Tag', 'noindex');
    return $response;
  }

}
