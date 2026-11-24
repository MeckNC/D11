<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads another site's budget feed for the Department budget block (1.6.0).
 *
 * One file per fiscal year: the all-departments feed
 * (/budget/api/newest/departments/all, /budget/api/fy2026/departments/all).
 * That single cached copy serves every Department budget block and the
 * block's Department list on this site; each block picks its department
 * out of it by slug.
 *
 * - Each feed address is fetched with a short timeout (3 seconds) and kept
 *   in the cache backend. A copy is fresh for 6 hours.
 * - A stale copy is served right away and refreshed after the page has been
 *   sent (shutdown), and cron refreshes every year's file, so visitors do
 *   not wait for the budget site.
 * - If a fetch fails, the last good copy keeps being served and a warning
 *   is logged. With no copy at all, the block shows nothing; that failure
 *   is remembered for 5 minutes so visitors do not each wait 3 seconds.
 * - When refreshed data differs, the render cache tag TAG is invalidated so
 *   pages show the new figures.
 */
class RemoteClient {

  /**
   * Render cache tag of every block built from remote data.
   */
  public const TAG = 'meck_budget_book_remote';

  /**
   * Seconds a fetched copy is fresh.
   */
  public const TTL = 21600;

  /**
   * Seconds a failed first fetch is not retried by visitors.
   */
  public const RETRY = 300;

  /**
   * Request timeout in seconds.
   */
  public const TIMEOUT = 3.0;

  /**
   * Feed paths to refresh after the response is sent.
   */
  private array $later = [];

  private LoggerInterface $logger;

  public function __construct(
    private readonly ClientInterface $http,
    private readonly CacheBackendInterface $cache,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly TimeInterface $time,
    LoggerChannelFactoryInterface $loggers,
  ) {
    $this->logger = $loggers->get('meck_budget_book');
  }

  /**
   * TRUE when the site shows remote budget data.
   */
  public function isRemote(): bool {
    $c = $this->configFactory->get('meck_budget_book.settings');
    return $c->get('source') === 'remote' && $this->base() !== '';
  }

  /**
   * The budget site address, without a trailing slash.
   */
  public function base(): string {
    return rtrim((string) $this->configFactory->get('meck_budget_book.settings')->get('remote_url'), '/');
  }

  /**
   * Full feed URL for a path such as "years" or "newest/departments".
   */
  public function url(string $path, ?string $base = NULL): string {
    return rtrim($base ?? $this->base(), '/') . '/budget/api/' . ltrim($path, '/');
  }

  /**
   * Cache ID for a feed path on the current budget site.
   */
  private function cid(string $path): string {
    return 'meck_budget_book:remote:' . hash('sha256', $this->url($path));
  }

  /**
   * Feed data for a path, from the cache when possible.
   *
   * @return array|null
   *   The decoded payload (schema 1), or NULL when none is available.
   */
  public function get(string $path): ?array {
    if (!$this->isRemote()) {
      return NULL;
    }
    $now = $this->time->getRequestTime();
    $hit = $this->cache->get($this->cid($path), TRUE);
    $entry = $hit ? $hit->data : NULL;
    if (is_array($entry) && isset($entry['data'])) {
      if ($now - (int) $entry['fetched'] >= self::TTL) {
        $this->refreshLater($path);
      }
      return $entry['data'];
    }
    if (is_array($entry) && isset($entry['failed']) && $now - (int) $entry['failed'] < self::RETRY) {
      return NULL;
    }
    return $this->fetch($path);
  }

  /**
   * Fetches a feed path now and caches it.
   *
   * @return array|null
   *   The new payload; on failure the last good copy, or NULL.
   */
  public function fetch(string $path): ?array {
    $cid = $this->cid($path);
    $hit = $this->cache->get($cid, TRUE);
    $old = $hit && is_array($hit->data) ? $hit->data : [];
    $now = $this->time->getRequestTime();
    $url = $this->url($path);
    try {
      $data = $this->request($url);
    }
    catch (\Throwable $e) {
      $this->logger->warning('Budget feed @url could not be read: @msg. @what', [
        '@url' => $url,
        '@msg' => $e->getMessage(),
        '@what' => isset($old['data']) ? 'Showing the copy from ' . Format::apDate((int) $old['fetched']) . '.' : 'Nothing to show yet.',
      ]);
      if (isset($old['data'])) {
        // Try again in RETRY seconds, not on every page view.
        $old['fetched'] = max((int) $old['fetched'], $now - self::TTL + self::RETRY);
        $this->cache->set($cid, $old);
        return $old['data'];
      }
      $this->cache->set($cid, ['failed' => $now]);
      return NULL;
    }
    if ($data === NULL) {
      // 404: the year or department is not published there (any more).
      if (isset($old['data'])) {
        Cache::invalidateTags([self::TAG]);
      }
      $this->cache->set($cid, ['failed' => $now]);
      return NULL;
    }
    $hash = hash('sha256', serialize($data));
    $this->cache->set($cid, ['data' => $data, 'fetched' => $now, 'hash' => $hash]);
    if (($old['hash'] ?? '') !== $hash && isset($old['data'])) {
      Cache::invalidateTags([self::TAG]);
    }
    return $data;
  }

  /**
   * One HTTP GET. NULL on 404; throws on any other problem.
   */
  public function request(string $url): ?array {
    $res = $this->http->request('GET', $url, [
      'timeout' => self::TIMEOUT,
      'connect_timeout' => 2.0,
      'http_errors' => FALSE,
      'allow_redirects' => ['max' => 3, 'track_redirects' => TRUE],
      'headers' => ['Accept' => 'application/json'],
    ]);
    $code = $res->getStatusCode();
    if ($code === 404) {
      return NULL;
    }
    if ($code !== 200) {
      throw new \RuntimeException('HTTP ' . $code . ($code === 302 || $code === 403 ? ' (is the budget site behind a sign-in?)' : ''));
    }
    $data = json_decode((string) $res->getBody(), TRUE);
    if (!is_array($data)) {
      // Acquia/IDE sign-in walls answer 302 to a login page (HTML).
      $via = $res->getHeader('X-Guzzle-Redirect-History');
      throw new \RuntimeException($via ? 'redirected to ' . end($via) . ' (is the budget site behind a sign-in?)' : 'the answer is not JSON');
    }
    if ((int) ($data['schema'] ?? 0) !== Feed::SCHEMA) {
      throw new \RuntimeException('unsupported feed schema ' . var_export($data['schema'] ?? NULL, TRUE) . ' (this site reads schema ' . Feed::SCHEMA . ')');
    }
    return $data;
  }

  /**
   * Queues a refresh for after the response is sent.
   */
  private function refreshLater(string $path): void {
    if (!$this->later) {
      drupal_register_shutdown_function([$this, 'refreshQueued']);
    }
    $this->later[$path] = TRUE;
  }

  /**
   * Shutdown: refreshes stale copies served during this request.
   */
  public function refreshQueued(): void {
    if (function_exists('fastcgi_finish_request')) {
      // The response is normally already sent by now; make sure.
      @fastcgi_finish_request();
    }
    foreach (array_keys($this->later) as $path) {
      $this->fetch((string) $path);
    }
    $this->later = [];
  }

  /**
   * Departments list of the newest year: slug => name, or NULL.
   */
  public function departments(): ?array {
    $p = $this->get('newest/departments/all');
    if (!$p) {
      return NULL;
    }
    $out = [];
    foreach ((array) ($p['departments'] ?? []) as $d) {
      // Full payloads in the all-departments file; {slug, name} in the list.
      $d = isset($d['department']) && is_array($d['department']) ? $d['department'] : $d;
      if (isset($d['slug'], $d['name']) && preg_match('/^[a-z0-9-]+$/', (string) $d['slug'])) {
        $out[(string) $d['slug']] = (string) $d['name'];
      }
    }
    asort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
  }

  /**
   * The all-departments payload of the newest year or a fiscal year.
   */
  public function year(?int $fy = NULL): ?array {
    $p = $this->get(($fy ? 'fy' . $fy : 'newest') . '/departments/all');
    return $p && isset($p['fy']) && is_array($p['departments'] ?? NULL) && (!$fy || (int) $p['fy'] === $fy) ? $p : NULL;
  }

  /**
   * One department's payload, picked by slug out of a year's file.
   */
  public function department(string $slug, ?int $fy = NULL): ?array {
    return self::pick($this->year($fy), $slug);
  }

  /**
   * The department with this slug in an all-departments payload.
   */
  public static function pick(?array $all, string $slug): ?array {
    foreach ((array) ($all['departments'] ?? []) as $p) {
      if (($p['department']['slug'] ?? NULL) === $slug && isset($p['fy'], $p['tables'], $p['record'])) {
        return $p;
      }
    }
    return NULL;
  }

  /**
   * The department's payloads as a store the Builder can render.
   *
   * Picks the department out of the newest year's file and out of the file
   * of every other year the budget site lists for it (cached; cron keeps
   * them fresh). A year that cannot be read is left out of the picker.
   *
   * @param string $slug
   *   Department slug.
   */
  public function snapshot(string $slug): ?SnapshotStore {
    if (!$this->isRemote() || !preg_match('/^[a-z0-9-]+$/', $slug)) {
      return NULL;
    }
    $newest = $this->department($slug);
    if (!$newest) {
      // Not in the newest year: its newest year that has it.
      foreach ((array) ($this->get('years')['years'] ?? []) as $y) {
        if (!empty($y['fy']) && ($newest = $this->department($slug, (int) $y['fy']))) {
          break;
        }
      }
    }
    if (!$newest) {
      return NULL;
    }
    $payloads = [(int) $newest['fy'] => $newest];
    foreach ((array) ($newest['years'] ?? []) as $y) {
      $fy = (int) ($y['fy'] ?? 0);
      if ($fy && !isset($payloads[$fy]) && ($p = $this->department($slug, $fy))) {
        $payloads[$fy] = $p;
      }
    }
    return new SnapshotStore($payloads);
  }

  /**
   * Cron, saving the settings and "Refresh now": fetches the years list
   * and one all-departments file per published year.
   *
   * @return array
   *   ['ok' => fetched, 'failed' => failed] counts.
   */
  public function refreshAll(): array {
    $n = ['ok' => 0, 'failed' => 0];
    if (!$this->isRemote()) {
      return $n;
    }
    $years = $this->fetchCounted('years', $n) ?? $this->get('years');
    $newest = $this->fetchCounted('newest/departments/all', $n);
    foreach ((array) ($years['years'] ?? []) as $y) {
      $fy = (int) ($y['fy'] ?? 0);
      if ($fy && (!$newest || $fy !== (int) $newest['fy'])) {
        $this->fetchCounted('fy' . $fy . '/departments/all', $n);
      }
    }
    $this->state->set('meck_budget_book.remote_refreshed', $this->time->getCurrentTime());
    return $n;
  }

  /**
   * fetch() with a tally; a failed fetch that fell back to a copy counts as
   * failed too.
   */
  private function fetchCounted(string $path, array &$n): ?array {
    $p = $this->fetch($path);
    $after = $this->cache->get($this->cid($path), TRUE);
    $fresh = $after && is_array($after->data) && isset($after->data['hash']) && (int) $after->data['fetched'] === $this->time->getRequestTime();
    $n[$fresh ? 'ok' : 'failed']++;
    return $fresh ? $p : NULL;
  }

  /**
   * Tries an address (for the settings form): years payload or an error.
   *
   * @return array
   *   ['data' => payload] or ['error' => message].
   */
  public function test(string $base): array {
    try {
      $data = $this->request($this->url('years', $base));
      return $data === NULL ? ['error' => 'No budget feed at that address (404). Is meck_budget_book 1.6.0 or later enabled there?'] : ['data' => $data];
    }
    catch (\Throwable $e) {
      return ['error' => $e->getMessage()];
    }
  }

}
