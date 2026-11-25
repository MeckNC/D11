<?php

declare(strict_types=1);

namespace Drupal\meck_news_listing;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;

/**
 * News Category names from the county news site (news.mecknc.gov).
 *
 * News from another county site reaches the shared search index with only
 * its News Category term UUIDs (field sm_uuid_6), and those terms exist only
 * on the site that published the news. The news site publishes its terms on
 * its public JSON:API, so this reads the whole vocabulary once (names only),
 * keeps a UUID => name map in the cache for 6 hours and matches UUIDs
 * against it. When the site cannot be reached the map is empty for 10
 * minutes and cards show no tag; pages never wait more than a few seconds.
 *
 * The source address is the setting
 * $settings['meck_news_listing.categories_source'] (default
 * https://news.mecknc.gov); an empty string turns the lookup off.
 */
class RemoteCategories {

  /**
   * The default source site.
   */
  public const DEFAULT_SOURCE = 'https://news.mecknc.gov';

  /**
   * The JSON:API collection of News Category terms (names only).
   */
  public const PATH = '/jsonapi/taxonomy_term/news_category?fields%5Btaxonomy_term--news_category%5D=name&page%5Blimit%5D=50';

  /**
   * Cache id, lifetimes and request limits.
   */
  public const CID = 'meck_news_listing:remote_categories';
  public const TTL = 21600;
  public const FAILURE_TTL = 600;
  public const TIMEOUT = 4;
  public const MAX_PAGES = 20;

  /**
   * The map for this request (after the first lookup).
   */
  protected ?array $map = NULL;

  public function __construct(
    protected ClientInterface $httpClient,
    protected CacheBackendInterface $cache,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * The source site address, or '' when the lookup is off.
   */
  public function source(): string {
    $source = Settings::get('meck_news_listing.categories_source', self::DEFAULT_SOURCE);
    return is_string($source) ? rtrim(trim($source), '/') : '';
  }

  /**
   * Names for the given term UUIDs, in order; unknown UUIDs are skipped.
   *
   * @param string[] $uuids
   *   News Category term UUIDs.
   *
   * @return string[]
   *   The names.
   */
  public function names(array $uuids): array {
    $uuids = array_filter(array_map(static fn($u): string => strtolower(trim((string) $u)), $uuids));
    if ($uuids === []) {
      return [];
    }
    $map = $this->map();
    $out = [];
    foreach ($uuids as $uuid) {
      if (isset($map[$uuid])) {
        $out[] = $map[$uuid];
      }
    }
    return array_values(array_unique($out));
  }

  /**
   * The UUID => name map (cached).
   */
  public function map(): array {
    if ($this->map !== NULL) {
      return $this->map;
    }
    $cached = $this->cache->get(self::CID);
    if ($cached && is_array($cached->data)) {
      return $this->map = $cached->data;
    }
    $source = $this->source();
    $map = $source !== '' ? $this->fetch($source) : [];
    $this->cache->set(self::CID, $map ?? [], time() + ($map ? self::TTL : self::FAILURE_TTL));
    return $this->map = $map ?? [];
  }

  /**
   * Reads every page of the vocabulary; NULL on any failure.
   */
  protected function fetch(string $source): ?array {
    $map = [];
    $url = $source . self::PATH;
    $host = parse_url($source, PHP_URL_HOST);
    try {
      for ($page = 0; $url && $page < self::MAX_PAGES; $page++) {
        // Follow "next" links on the same site only.
        if (parse_url($url, PHP_URL_HOST) !== $host) {
          break;
        }
        $response = $this->httpClient->request('GET', $url, [
          'timeout' => self::TIMEOUT,
          'connect_timeout' => self::TIMEOUT,
          'headers' => ['Accept' => 'application/vnd.api+json'],
          'allow_redirects' => FALSE,
        ]);
        $data = json_decode((string) $response->getBody(), TRUE);
        if (!is_array($data) || !is_array($data['data'] ?? NULL)) {
          throw new \RuntimeException('not a JSON:API collection');
        }
        foreach ($data['data'] as $term) {
          $id = (string) ($term['id'] ?? '');
          $name = trim((string) ($term['attributes']['name'] ?? ''));
          if (preg_match('/^[0-9a-f-]{36}$/i', $id) && $name !== '') {
            $map[strtolower($id)] = $name;
          }
        }
        $next = $data['links']['next']['href'] ?? NULL;
        $url = is_string($next) ? $next : '';
      }
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('meck_news_listing')->warning('Could not read News Category names from @source: @m', [
        '@source' => $source,
        '@m' => $e->getMessage(),
      ]);
      return NULL;
    }
    return $map;
  }

}
