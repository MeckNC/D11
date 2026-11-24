<?php

declare(strict_types=1);

namespace Drupal\job_listings;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Reads job openings from the RSS, Atom or JSON feed in the settings.
 *
 * The feed is fetched by the server, cached for the configured time, and the
 * last good copy is kept for when the feed is down. No API keys are used.
 */
class JobListingsFeed {

  /**
   * Largest response body read, in bytes.
   */
  const MAX_BYTES = 2097152;

  /**
   * Most jobs read from a feed.
   */
  const MAX_ITEMS = 500;

  /**
   * Cache tag on everything that shows the feed.
   */
  const TAG = 'job_listings:feed';

  /**
   * Job fields.
   */
  const FIELDS = ['title', 'url', 'department', 'salary', 'closes', 'type', 'description'];

  public function __construct(
    protected ClientInterface $httpClient,
    protected ConfigFactoryInterface $configFactory,
    protected CacheBackendInterface $cache,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Whether a feed URL is allowed: https, or http on this machine only.
   */
  public static function urlAllowed(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
      return FALSE;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    return $scheme === 'https' || ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], TRUE));
  }

  /**
   * Seconds the feed is kept before it is fetched again.
   */
  public function ttl(): int {
    return max(60, (int) ($this->configFactory->get('job_listings.settings')->get('cache_ttl') ?: 900));
  }

  /**
   * Returns the jobs.
   *
   * @return array
   *   'status' is ok, error or unset (no feed URL). 'jobs' is a list of
   *   arrays keyed by FIELDS. 'stale' is TRUE when the last good copy is used
   *   because the feed is down.
   */
  public function jobs(): array {
    $config = $this->configFactory->get('job_listings.settings');
    $url = trim((string) $config->get('feed_url'));
    if ($url === '') {
      return ['status' => 'unset', 'jobs' => [], 'stale' => FALSE];
    }
    $cid = $this->cid($url);
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }
    return $this->refresh();
  }

  /**
   * Fetches the feed now and caches the result.
   */
  public function refresh(): array {
    $config = $this->configFactory->get('job_listings.settings');
    $url = trim((string) $config->get('feed_url'));
    if ($url === '') {
      return ['status' => 'unset', 'jobs' => [], 'stale' => FALSE];
    }
    $cid = $this->cid($url);
    $last = $this->cache->get($cid . ':last');
    $result = $this->fetch($url, (int) ($config->get('timeout') ?: 5), (string) $config->get('json_items'), (array) ($config->get('fields') ?? []));
    $tags = ['config:job_listings.settings'];
    if ($result['status'] === 'ok') {
      $this->cache->set($cid, $result, time() + $this->ttl(), $tags);
      $this->cache->set($cid . ':last', $result, CacheBackendInterface::CACHE_PERMANENT, $tags);
      if (!$last || $last->data['jobs'] !== $result['jobs']) {
        Cache::invalidateTags([static::TAG]);
      }
      return $result;
    }
    // The feed is down: use the last good copy, and wait a minute before
    // trying again so visitors do not wait on a dead feed.
    $result = $last ? ['stale' => TRUE] + $last->data : $result;
    $result['stale'] = (bool) $last;
    $this->cache->set($cid, $result, time() + 60, $tags);
    return $result;
  }

  /**
   * Cache ID for a feed URL and its settings.
   */
  protected function cid(string $url): string {
    $config = $this->configFactory->get('job_listings.settings');
    return 'job_listings:' . hash('sha256', $url . '|' . $config->get('json_items') . '|' . json_encode($config->get('fields')));
  }

  /**
   * Calls the feed and parses it.
   */
  protected function fetch(string $url, int $timeout, string $json_items, array $fields): array {
    $error = ['status' => 'error', 'jobs' => [], 'stale' => FALSE];
    $logger = $this->loggerFactory->get('job_listings');
    if (!static::urlAllowed($url)) {
      $logger->error('The jobs feed URL is not allowed (https only, or http on localhost).');
      return $error;
    }
    try {
      $response = $this->httpClient->request('GET', $url, [
        'timeout' => max(1, min(30, $timeout)),
        'connect_timeout' => max(1, min(10, $timeout)),
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/rss+xml, application/atom+xml, application/json, application/xml;q=0.9, */*;q=0.5'],
        'stream' => TRUE,
      ]);
    }
    catch (GuzzleException $e) {
      $logger->error('The jobs feed could not be reached (@class).', ['@class' => get_class($e)]);
      return $error;
    }
    if ($response->getStatusCode() !== 200) {
      $logger->error('The jobs feed answered HTTP @code.', ['@code' => $response->getStatusCode()]);
      return $error;
    }
    $body = $response->getBody();
    $raw = '';
    while (!$body->eof() && strlen($raw) <= static::MAX_BYTES) {
      $raw .= $body->read(65536);
    }
    if (strlen($raw) > static::MAX_BYTES) {
      $logger->error('The jobs feed was larger than 2 MB.');
      return $error;
    }
    $jobs = static::parse($raw, $json_items, $fields);
    if ($jobs === NULL) {
      $logger->error('The jobs feed is not valid RSS, Atom or JSON, or has no list of jobs where the settings say.');
      return $error;
    }
    return ['status' => 'ok', 'jobs' => $jobs, 'stale' => FALSE];
  }

  /**
   * Parses RSS, Atom or JSON into jobs. NULL when it cannot be read.
   */
  public static function parse(string $raw, string $json_items, array $fields): ?array {
    $raw = ltrim($raw, "\xEF\xBB\xBF \t\r\n");
    $fields += array_fill_keys(static::FIELDS, '');
    $rows = str_starts_with($raw, '{') || str_starts_with($raw, '[')
      ? static::parseJson($raw, $json_items, $fields)
      : static::parseXml($raw, $fields);
    if ($rows === NULL) {
      return NULL;
    }
    $jobs = [];
    foreach (array_slice($rows, 0, static::MAX_ITEMS) as $row) {
      $job = static::clean($row);
      if ($job['title'] !== '') {
        $jobs[] = $job;
      }
    }
    return $jobs;
  }

  /**
   * Cleans one job: plain text, a safe link and an ISO closing date.
   */
  public static function clean(array $row): array {
    $job = [];
    foreach (static::FIELDS as $field) {
      $value = $row[$field] ?? '';
      // Drop script and style blocks with their content, then all other tags.
      $value = is_scalar($value) ? preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', (string) $value) ?? '' : '';
      $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $job[$field] = mb_substr(trim(preg_replace('/\s+/u', ' ', $value) ?? ''), 0, 300);
    }
    $url = $job['url'];
    $job['url'] = filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url) ? $url : '';
    $job['closes'] = static::isoDate($job['closes']);
    return $job;
  }

  /**
   * Converts a date string to Y-m-d in the site's time zone, or ''.
   */
  public static function isoDate(string $value): string {
    if ($value === '') {
      return '';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:$|[T ])/', $value, $m)) {
      return $m[1];
    }
    try {
      $date = new \DateTimeImmutable($value);
    }
    catch (\Exception $e) {
      return '';
    }
    return $date->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d');
  }

  /**
   * Reads jobs from JSON with dot paths.
   */
  protected static function parseJson(string $raw, string $items_path, array $fields): ?array {
    try {
      $json = json_decode($raw, TRUE, 64, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $e) {
      return NULL;
    }
    $items = trim($items_path) === '' ? $json : static::pick($json, trim($items_path));
    if (!is_array($items) || !array_is_list($items)) {
      return NULL;
    }
    $rows = [];
    foreach ($items as $item) {
      if (!is_array($item)) {
        continue;
      }
      $row = [];
      foreach (static::FIELDS as $field) {
        $path = trim((string) $fields[$field]);
        $row[$field] = $path === '' ? '' : static::pick($item, $path);
      }
      $rows[] = $row;
    }
    return $rows;
  }

  /**
   * Reads jobs from RSS or Atom.
   *
   * Element names may have a prefix, which is ignored
   * ("joblisting:department" reads any "department" element).
   */
  protected static function parseXml(string $raw, array $fields): ?array {
    // No DTDs: blocks entity expansion and external entities.
    if ($raw === '' || stripos($raw, '<!DOCTYPE') !== FALSE || stripos($raw, '<!ENTITY') !== FALSE) {
      return NULL;
    }
    $previous = libxml_use_internal_errors(TRUE);
    $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if ($xml === FALSE) {
      return NULL;
    }
    $root = strtolower($xml->getName());
    if (!in_array($root, ['rss', 'feed', 'rdf'], TRUE)) {
      return NULL;
    }
    $rows = [];
    foreach ($xml->xpath("//*[local-name()='item' or local-name()='entry']") ?: [] as $item) {
      $row = [];
      foreach (static::FIELDS as $field) {
        $name = trim((string) $fields[$field]);
        $fallback = ['title' => 'title', 'url' => 'link', 'department' => 'category'][$field] ?? '';
        $value = static::xmlValue($item, $name);
        if ($value === '' && $fallback !== '' && $fallback !== $name) {
          $value = static::xmlValue($item, $fallback);
        }
        $row[$field] = $value;
      }
      $rows[] = $row;
    }
    return $rows;
  }

  /**
   * Text of the first child element with this local name (link: its href).
   */
  protected static function xmlValue(\SimpleXMLElement $item, string $name): string {
    $local = preg_replace('/^.*:/', '', $name);
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_.\-]*$/', (string) $local)) {
      return '';
    }
    $found = $item->xpath("./*[local-name()='$local']");
    if (!$found) {
      return '';
    }
    $element = $found[0];
    $href = (string) ($element['href'] ?? '');
    if ($local === 'link' && $href !== '') {
      return $href;
    }
    // Atom categories keep the name in the term attribute.
    $term = (string) ($element['term'] ?? '');
    $text = trim((string) $element);
    return $text !== '' ? $text : $term;
  }

  /**
   * Reads a dot path such as "data.items".
   */
  public static function pick(mixed $json, string $path): mixed {
    $value = $json;
    foreach (explode('.', $path) as $part) {
      if (!is_array($value) || !array_key_exists($part, $value)) {
        return NULL;
      }
      $value = $value[$part];
    }
    return $value;
  }

}
