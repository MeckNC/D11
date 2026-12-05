<?php

declare(strict_types=1);

namespace Drupal\meck_optimize;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\meck_keys\KeyStore;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads (and, with the Admin key, adds) domains in Acquia Optimize.
 *
 * Uses the shared service account (meck_optimize.api_key) for reading and
 * the separate Admin API user (meck_optimize.admin_api_key) only to add a
 * domain. Keys are never logged or shown.
 */
final class Monsido {

  /**
   * How long site summaries are kept (Monsido scans weekly).
   */
  public const SUMMARY_TTL = 21600;

  public function __construct(
    private readonly ClientInterface $http,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly KeyStore $keys,
    private readonly CacheBackendInterface $cache,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * TRUE when the shared service account is set.
   */
  public function ready(): bool {
    return (string) $this->configFactory->get('acquia_optimize.settings')->get('api_key') !== ''
      && (string) $this->configFactory->get('acquia_optimize.settings')->get('api_url') !== '';
  }

  /**
   * A GET (or, with $admin, any method) to the API.
   *
   * @return array{0: int, 1: mixed, 2: array<string, string[]>}
   *   Status code, decoded body, headers. Status 0 when not reachable.
   */
  public function request(string $method, string $path, array $body = [], bool $admin = FALSE): array {
    $settings = $this->configFactory->get('acquia_optimize.settings');
    $key = $admin ? trim((string) $this->keys->get('meck_optimize.admin_api_key')) : (string) $settings->get('api_key');
    $url = rtrim((string) $settings->get('api_url'), '/');
    if ($key === '' || $url === '') {
      return [0, NULL, []];
    }
    $options = [
      'headers' => ['Authorization' => 'Bearer ' . $key, 'Accept' => 'application/json'],
      'http_errors' => FALSE,
      'timeout' => 30,
    ];
    if ($body) {
      $options['json'] = $body;
    }
    try {
      $response = $this->http->request($method, $url . $path, $options);
      return [$response->getStatusCode(), json_decode((string) $response->getBody(), TRUE), $response->getHeaders()];
    }
    catch (\Throwable $e) {
      $this->logger->warning('Acquia Optimize could not be reached (@class).', ['@class' => get_class($e)]);
      return [0, NULL, []];
    }
  }

  /**
   * Every domain in the account.
   *
   * @return array<int, array<string, mixed>>
   *   NULL-safe: an empty list when the API cannot be read.
   */
  public function domains(): array {
    $all = [];
    for ($page = 1; $page <= 20; $page++) {
      [$status, $list] = $this->request('GET', '/domains?page_size=100&page=' . $page);
      if ($status !== 200 || !is_array($list) || !$list) {
        break;
      }
      $all = array_merge($all, $list);
      if (count($list) < 100) {
        break;
      }
    }
    return $all;
  }

  /**
   * Host name of a Monsido domain URL, without www.
   */
  public static function hostOf(string $url): string {
    $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
    return preg_replace('/^www\./', '', $host);
  }

  /**
   * The domain for a live host name, or NULL.
   */
  public function domainFor(string $live_host): ?array {
    $cid = 'meck_optimize:domain:' . $live_host;
    if ($hit = $this->cache->get($cid)) {
      return $hit->data ?: NULL;
    }
    $want = preg_replace('/^www\./', '', strtolower($live_host));
    $found = NULL;
    foreach ($this->domains() as $domain) {
      if (self::hostOf((string) ($domain['url'] ?? '')) === $want) {
        $found = $domain;
        break;
      }
    }
    $this->cache->set($cid, $found ?? [], time() + self::SUMMARY_TTL);
    return $found;
  }

  /**
   * Site health numbers for a live host, or NULL when not in Monsido.
   *
   * @return array<string, mixed>|null
   *   domain (title, url, last_scan, pages), accessibility, seo,
   *   broken_links, spelling, top_pages.
   */
  public function summary(string $live_host): ?array {
    $cid = 'meck_optimize:summary:' . $live_host;
    if ($hit = $this->cache->get($cid)) {
      return $hit->data ?: NULL;
    }
    $domain = $this->domainFor($live_host);
    if (!$domain) {
      return NULL;
    }
    $id = (int) $domain['id'];
    [, $acc] = $this->request('GET', "/domains/$id/accessibility/summary");
    [, $seo] = $this->request('GET', "/domains/$id/seo/summary");
    [, $spell] = $this->request('GET', "/domains/$id/spelling/summary");
    [$s, , $headers] = $this->request('GET', "/domains/$id/links?page_size=1&status=dead");
    [, $pages] = $this->request('GET', "/domains/$id/pages?page_size=5&sort_by=priority_score&sort_dir=desc");
    $total = static fn(array $h): ?int => isset($h['X-Total'][0]) ? (int) $h['X-Total'][0] : (isset($h['x-total'][0]) ? (int) $h['x-total'][0] : NULL);
    $data = [
      'domain' => [
        'id' => $id,
        'title' => (string) ($domain['title'] ?? ''),
        'url' => (string) ($domain['url'] ?? ''),
        'last_scan' => (string) ($domain['last_scan'] ?? ($domain['crawl_history']['date'] ?? '')),
        'pages' => (int) ($domain['crawled_pages'] ?? ($domain['crawl_history']['page_count'] ?? 0)),
        'standard' => (string) ($domain['features']['accessibility'] ?? ''),
      ],
      'accessibility' => is_array($acc) ? [
        'errors' => $acc['compliance_percentages']['error'] ?? NULL,
        'errors_warnings' => $acc['compliance_percentages']['error_and_warning'] ?? NULL,
        'checks_failing' => $acc['checks_with_issues_by_result_type']['error'] ?? NULL,
        'pdfs' => $acc['internal_pdf'] ?? NULL,
      ] : NULL,
      'seo' => is_array($seo) ? [
        'compliance' => $seo['compliance_percentage'] ?? NULL,
        'errors' => $seo['seo_errors'] ?? NULL,
      ] : NULL,
      'broken_links' => $s === 200 ? $total($headers) : NULL,
      'spelling' => is_array($spell) ? [
        'confirmed' => $spell['confirmed_misspellings'] ?? NULL,
        'potential' => $spell['potential_misspellings'] ?? NULL,
      ] : NULL,
      'top_pages' => array_map(static fn(array $p): array => [
        'title' => trim(preg_replace('/[\x{200B}\s]+/u', ' ', (string) ($p['title'] ?? ''))),
        'url' => (string) ($p['url'] ?? ''),
        'broken_links' => (int) ($p['dead_links_count'] ?? 0),
      ], is_array($pages) ? array_slice($pages, 0, 5) : []),
    ];
    $this->cache->set($cid, $data, time() + self::SUMMARY_TTL);
    return $data;
  }

  /**
   * Adds a domain with the Admin API user, copying an existing site's setup.
   *
   * @return array{0: bool, 1: string}
   *   Added or not, and a plain-words result (never quoting a key).
   */
  public function addDomain(string $live_host, string $title, ?array $template): array {
    if (trim((string) $this->keys->get('meck_optimize.admin_api_key')) === '') {
      return [FALSE, 'no Admin API key in Keys and settings'];
    }
    $body = [
      'title' => $title,
      'url' => 'https://' . $live_host,
      'cms' => 'drupal',
      'language' => 'en_US',
    ];
    foreach (['features', 'scan', 'additional_internal_urls'] as $copy) {
      if (!empty($template[$copy])) {
        $body[$copy] = $template[$copy];
      }
    }
    if (!empty($template['labels'])) {
      $body['labels'] = array_values(array_filter(array_map(static fn($l) => $l['id'] ?? NULL, $template['labels'])));
    }
    [$status, $result] = $this->request('POST', '/domains', $body, TRUE);
    if ($status >= 200 && $status < 300) {
      $this->cache->delete('meck_optimize:domain:' . $live_host);
      return [TRUE, 'added as domain ' . ($result['id'] ?? '?')];
    }
    $why = is_array($result) ? (string) ($result['message'] ?? $result['error'] ?? '') : '';
    return [FALSE, 'Monsido answered ' . $status . ($why !== '' ? ' (' . mb_substr(strip_tags($why), 0, 120) . ')' : '')];
  }

  /**
   * Live sites missing from Monsido, and a domain to copy settings from.
   *
   * @return array{0: array<string, string>, 1: ?array, 2: int}
   *   Missing live host => request host; template domain; domains read.
   */
  public function missing(): array {
    $domains = $this->domains();
    $have = [];
    $template = NULL;
    foreach ($domains as $d) {
      $have[self::hostOf((string) ($d['url'] ?? ''))] = TRUE;
      if (!$template && str_contains((string) ($d['title'] ?? ''), '- MeckNC') && !empty($d['features'])) {
        $template = $d;
      }
    }
    $missing = [];
    foreach (LiveSite::all() as $live => $request_host) {
      if (!isset($have[preg_replace('/^www\./', '', $live)])) {
        $missing[$live] = $request_host;
      }
    }
    return [$missing, $template, count($domains)];
  }

  /**
   * The title new domains get, like the existing ones ("HLT - MeckNC").
   */
  public static function titleFor(string $live_host): string {
    return strtoupper(explode('.', $live_host)[0]) . ' - MeckNC';
  }

}
