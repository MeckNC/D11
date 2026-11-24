<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\Core\State\StateInterface;
use Drupal\meck_fontawesome\AllowedList;
use GuzzleHttp\ClientInterface;

/**
 * Which component types editors may put in a Meck Tabbed tab (1.3.0).
 *
 * The meck_fontawesome method (Mike's lock, Nov 19 2026, Q1/Q2/Q8):
 * www.mecknc.gov keeps the list in State (meck_tabs.allowed) and publishes
 * it at the public, anonymous, read-only feed /meck-tabs/allowed.json. Every
 * other site reads that feed (cron, the settings page, the tab form, and the
 * "Load list" button), checks it, and keeps the last good copy in State
 * (meck_tabs.remote). A failed or bad read changes nothing. No key, token or
 * login exists anywhere in this, and State is never configuration, so a
 * config import never touches the list.
 *
 * Which site is www, its address, the cache time and the box-only http
 * switch all come from meck_fontawesome (one place to set them, Q8).
 *
 * The list is saved as the component types that are NOT allowed (Q6), so
 * nothing saved, or a type turned on later, means allowed. A site that has
 * never read www's list allows everything (Q7).
 *
 * Type keys (Q3/Q4: one per listing and one per component type, the same
 * on every site): views:<view id>, block_content:<block type>,
 * block:<block plugin id without the derivative part>.
 */
class AllowedComponents {

  public const STATE_SOURCE = 'meck_tabs.allowed';
  public const STATE_REMOTE = 'meck_tabs.remote';
  public const STATE_STATUS = 'meck_tabs.remote_status';
  public const FORMAT = 'meck_tabs.allowed/1';
  public const FEED_PATH = '/meck-tabs/allowed.json';
  public const CACHE_TAG = 'meck_tabs:allowed';
  public const KEY_PATTERN = '/^(views|block_content|block):[a-z0-9_]{1,128}$/';
  public const MAX_KEYS = 2000;
  public const MAX_BYTES = 262144;

  public function __construct(
    protected AllowedList $fontawesome,
    protected ConfigFactoryInterface $configFactory,
    protected StateInterface $state,
    protected ClientInterface $httpClient,
    protected TimeInterface $time,
    protected CacheTagsInvalidatorInterface $invalidator,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * TRUE on www (meck_fontawesome's setting).
   */
  public function isSource(): bool {
    return $this->fontawesome->isSource();
  }

  /**
   * The role: ['source' or 'subscriber', why] (meck_fontawesome's setting).
   */
  public function role(): array {
    return $this->fontawesome->role();
  }

  /**
   * The www host, for the note on other sites (www.mecknc.gov).
   */
  public function sourceHost(): string {
    $host = AllowedList::hostOf($this->fontawesome->sourceUrl());
    return $host !== '' ? $host : 'www.mecknc.gov';
  }

  /**
   * The feed address on www.
   */
  public function feedUrl(): string {
    return $this->fontawesome->sourceUrl() . self::FEED_PATH;
  }

  /**
   * The list in force on this site.
   *
   * @return array{disallowed: string[], origin: string, updated: int}
   *   origin: 'www' (www's own list, or nothing saved yet on www), 'feed'
   *   (last good copy from www) or 'none' (not read from www yet: every
   *   component is allowed).
   */
  public function current(bool $refresh = FALSE): array {
    if ($this->isSource()) {
      $list = $this->state->get(self::STATE_SOURCE);
      return (is_array($list) ? $list : ['disallowed' => [], 'updated' => 0]) + ['origin' => 'www'];
    }
    if ($refresh) {
      $this->refreshIfStale();
    }
    $list = $this->state->get(self::STATE_REMOTE);
    return is_array($list) ? $list + ['origin' => 'feed'] : ['disallowed' => [], 'updated' => 0, 'origin' => 'none'];
  }

  /**
   * The type keys that are not allowed here.
   */
  public function disallowed(bool $refresh = FALSE): array {
    return array_values((array) ($this->current($refresh)['disallowed'] ?? []));
  }

  /**
   * TRUE when the component type may be put in a tab.
   */
  public function isAllowed(string $key): bool {
    return !in_array($key, $this->disallowed(), TRUE);
  }

  /**
   * Saves www's list of NOT allowed types (www only).
   */
  public function save(array $disallowed): bool {
    if (!$this->isSource()) {
      return FALSE;
    }
    $this->state->set(self::STATE_SOURCE, [
      'disallowed' => static::clean($disallowed),
      'updated' => $this->time->getCurrentTime(),
    ]);
    $this->invalidator->invalidateTags([self::CACHE_TAG]);
    return TRUE;
  }

  /**
   * Unique, valid, sorted keys; never more than MAX_KEYS.
   */
  public static function clean(array $keys): array {
    $out = [];
    foreach ($keys as $key) {
      if (is_string($key) && preg_match(self::KEY_PATTERN, $key)) {
        $out[$key] = $key;
      }
    }
    sort($out, SORT_STRING);
    return array_slice($out, 0, self::MAX_KEYS);
  }

  /**
   * Checks a decoded feed. Returns the clean list or NULL (reject it all).
   */
  public static function validateFeed(mixed $data): ?array {
    if (!is_array($data) || ($data['format'] ?? NULL) !== self::FORMAT) {
      return NULL;
    }
    if (!isset($data['disallowed']) || !is_array($data['disallowed']) || !array_is_list($data['disallowed']) || count($data['disallowed']) > self::MAX_KEYS) {
      return NULL;
    }
    foreach ($data['disallowed'] as $key) {
      if (!is_string($key) || !preg_match(self::KEY_PATTERN, $key)) {
        return NULL;
      }
    }
    return [
      'disallowed' => static::clean($data['disallowed']),
      'updated' => is_int($data['updated'] ?? NULL) && $data['updated'] >= 0 ? $data['updated'] : 0,
    ];
  }

  /**
   * The public feed body (www only; NULL elsewhere).
   */
  public function feed(): ?array {
    if (!$this->isSource()) {
      return NULL;
    }
    $list = $this->current();
    return [
      'format' => self::FORMAT,
      'source' => $this->fontawesome->ownHost(),
      'updated' => (int) ($list['updated'] ?? 0),
      'disallowed' => array_values($list['disallowed']),
    ];
  }

  /**
   * Last read of www's feed: [checked, ok, message, url].
   */
  public function status(): array {
    $defaults = ['checked' => 0, 'ok' => NULL, 'message' => '', 'url' => ''];
    return (array) $this->state->get(self::STATE_STATUS, []) + $defaults;
  }

  /**
   * Reads www's feed when the last read is older than the cache time.
   *
   * The cache time is meck_fontawesome's cache_ttl (10 minutes).
   */
  public function refreshIfStale(): void {
    if ($this->isSource()) {
      return;
    }
    $ttl = max(60, (int) ($this->configFactory->get('meck_fontawesome.settings')->get('cache_ttl') ?? 600));
    if ($this->time->getCurrentTime() - (int) $this->status()['checked'] >= $ttl) {
      $this->refresh();
    }
  }

  /**
   * Reads www's feed now ("Load list"). Any failure keeps the last good list.
   *
   * @return bool
   *   TRUE when a good list was read (changed or not).
   */
  public function refresh(): bool {
    if ($this->isSource()) {
      return FALSE;
    }
    $url = $this->feedUrl();
    $ok = FALSE;
    $message = '';
    try {
      $scheme = parse_url($url, PHP_URL_SCHEME);
      if (AllowedList::hostOf($url) === '' || ($scheme !== 'https' && !($scheme === 'http' && Settings::get('meck_fontawesome_allow_http', FALSE)))) {
        throw new \RuntimeException('the www address must start with https://');
      }
      $response = $this->httpClient->request('GET', $url, [
        'timeout' => 5,
        'connect_timeout' => 3,
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
      $code = $response->getStatusCode();
      if ($code !== 200) {
        throw new \RuntimeException('www answered HTTP ' . $code);
      }
      if (!str_contains(strtolower($response->getHeaderLine('Content-Type')), 'json')) {
        throw new \RuntimeException('www did not answer with JSON');
      }
      $body = (string) $response->getBody()->read(self::MAX_BYTES + 1);
      if (strlen($body) > self::MAX_BYTES) {
        throw new \RuntimeException('the list is larger than 256 KB');
      }
      $list = static::validateFeed(json_decode($body, TRUE, 8));
      if ($list === NULL) {
        throw new \RuntimeException('the list was not in the expected format');
      }
      $old = $this->state->get(self::STATE_REMOTE);
      $this->state->set(self::STATE_REMOTE, $list + ['fetched' => $this->time->getCurrentTime()]);
      if (!is_array($old) || ($old['disallowed'] ?? NULL) !== $list['disallowed']) {
        $this->invalidator->invalidateTags([self::CACHE_TAG]);
      }
      $ok = TRUE;
      $message = (string) count($list['disallowed']) . ' not allowed';
    }
    catch (\Throwable $e) {
      $message = $e->getMessage();
      $this->loggerFactory->get('meck_tabs')->warning('Could not read the allowed Meck Tabs components from www (@url): @m. The last good list is kept.', [
        '@url' => $url,
        '@m' => $message,
      ]);
    }
    $this->state->set(self::STATE_STATUS, [
      'checked' => $this->time->getCurrentTime(),
      'ok' => $ok,
      'message' => $message,
      'url' => $url,
    ]);
    return $ok;
  }

}
