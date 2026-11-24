<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Component\Utility\Crypt;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\PrivateKey;
use Drupal\Core\Site\Settings;
use Symfony\Component\HttpFoundation\Request;

/**
 * Decides whether a 404 is saved, cleans it, saves it and signs it.
 *
 * Saved per hit: the broken path and query (tracking parameters and
 * personal information removed), the linking page (scheme, host and path
 * only), whether that page is internal, external or missing, and the time.
 * Never saved: IP address, user ID, cookies, user agent.
 */
class HitRecorder {

  /**
   * Flood event names (core flood keeps the visitor's IP for one hour).
   */
  public const FLOOD_HIT = 'meck_not_found_feedback.hit';
  public const FLOOD_COMMENT = 'meck_not_found_feedback.comment';

  /**
   * Comments are accepted for this long after the hit.
   */
  public const COMMENT_WINDOW = 3600;

  /**
   * A browser confirms a server hit within this many seconds.
   */
  public const CONFIRM_WINDOW = 120;

  /**
   * Query parameters that are dropped (tracking, not part of the address).
   */
  public const TRACKING = '/^(utm_[a-z_]+|fbclid|gclid|gbraid|wbraid|dclid|msclkid|mc_cid|mc_eid|_ga|_gl|igshid|yclid|_hsenc|_hsmi|mkt_tok|s_kwcid|ref_src)$/i';

  /**
   * Query parameters whose values are replaced (they can hold secrets).
   */
  public const SECRET_PARAMS = '/(pass|token|secret|session|sid|auth|key|code|email|e-mail|mail|ssn|phone|account|card|otp)/i';

  /**
   * User agents of known bots, crawlers, monitors and scripts.
   *
   * Headless browsers (HeadlessChrome) are not matched: they are used for
   * accessibility and QA checks that should behave like people.
   */
  public const BOTS = '/bot\b|bot\/|crawl|spider|slurp|mediapartners|facebookexternalhit|embedly|quora link|pinterest|bingpreview|ia_archiver|archive\.org|curl\/|wget|python-requests|python-urllib|aiohttp|httpx|go-http-client|java\/|okhttp|libwww|lwp::|scrapy|httpclient|guzzle|axios\/|node-fetch|postmanruntime|insomnia|uptime|pingdom|statuscake|site24x7|newrelicpinger|datadog|monitor|nagios|zabbix|check_http|siteimprove|semrush|ahrefs|mj12|dotbot|petalbot|yandex|baiduspider|sogou|exabot|seznam|applebot|gptbot|chatgpt|claudebot|anthropic|ccbot|bytespider|amazonbot|perplexity|dataforseo|screaming frog|sitebulb|nikto|sqlmap|nmap|masscan|zgrab|nuclei|wpscan|acunetix|netsparker|qualys|nessus|openvas/i';

  /**
   * Cached ignore pattern regex and internal domain regex.
   */
  protected ?string $ignoreRegex = NULL;
  protected ?string $internalRegex = NULL;

  public function __construct(
    protected HitStorage $storage,
    protected ConfigFactoryInterface $configFactory,
    protected FloodInterface $flood,
    protected PrivateKey $privateKey,
    protected TimeInterface $time,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Forgets the cached patterns (after the settings change).
   */
  public function resetPatterns(): void {
    $this->ignoreRegex = NULL;
    $this->internalRegex = NULL;
  }

  /**
   * Module settings.
   */
  public function settings(): \Drupal\Core\Config\ImmutableConfig {
    return $this->configFactory->get('meck_not_found_feedback.settings');
  }

  /**
   * Saves a 404 the server just answered. Returns [id, created] or NULL.
   *
   * Never throws: logging must not break the page.
   */
  public function recordServerHit(Request $request): ?array {
    try {
      if ($request->getMethod() !== 'GET' || !self::isPageRequest($request)) {
        return NULL;
      }
      [$path, $query] = $this->normalize($request->getPathInfo(), (string) $request->getQueryString());
      if (!$this->shouldRecord($path, (string) $request->headers->get('User-Agent', ''))) {
        return NULL;
      }
      if (!$this->floodAllows(self::FLOOD_HIT, $request)) {
        return NULL;
      }
      [$referrer, $host, $type] = $this->referrer((string) $request->headers->get('Referer', ''), $request->getHost());
      $now = $this->time->getRequestTime();
      $id = $this->storage->insert([
        'url_hash' => self::hash($path, $query),
        'path' => $path,
        'query' => $query,
        'referrer' => $referrer,
        'ref_host' => $host,
        'ref_type' => $type,
        'source' => HitStorage::SOURCE_SERVER,
        'created' => $now,
      ]);
      return [$id, $now];
    }
    catch (\Throwable $e) {
      $this->loggerFactory->get('meck_not_found_feedback')->warning('Could not save a 404 hit: @m', ['@m' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * The browser's "the page not found block loaded" call.
   *
   * Confirms the server's row for this page view when the browser has its
   * signed marker (Server-Timing header). With no usable marker (the 404
   * came from a CDN cache, or a proxy removed the header) it confirms the
   * newest unconfirmed server row for the same address from the last two
   * minutes, or else saves a new hit itself.
   *
   * @return array{id: int, created: int}|null
   *   The hit, or NULL when it is not saved (ignored, bot, flood).
   */
  public function recordBrowserHit(string $marker, string $raw_path, string $raw_referrer, Request $request): ?array {
    $now = $this->time->getRequestTime();
    [$path, $query] = $this->normalize(...$this->splitPath($raw_path));
    $hash = self::hash($path, $query);
    $parsed = $this->parseToken($marker);
    if ($parsed && $parsed['created'] >= $now - self::CONFIRM_WINDOW) {
      $row = $this->storage->load($parsed['id']);
      if ($row && $row->url_hash === $hash) {
        // A fresh marker confirms its own row once. A replayed one (already
        // confirmed) gets nothing: no new row, no new comment token.
        return $this->storage->confirm((int) $row->id) ? ['id' => (int) $row->id, 'created' => (int) $row->created] : NULL;
      }
    }
    if (!$this->shouldRecord($path, (string) $request->headers->get('User-Agent', ''))) {
      return NULL;
    }
    if (!$parsed) {
      $id = $this->storage->findUnconfirmed($hash, $now - self::CONFIRM_WINDOW);
      if ($id && $this->storage->confirm($id)) {
        $row = $this->storage->load($id);
        return ['id' => $id, 'created' => (int) $row->created];
      }
    }
    if (!$this->floodAllows(self::FLOOD_HIT, $request)) {
      return NULL;
    }
    [$referrer, $host, $type] = $this->referrer($raw_referrer, $request->getHost());
    $id = $this->storage->insert([
      'url_hash' => $hash,
      'path' => $path,
      'query' => $query,
      'referrer' => $referrer,
      'ref_host' => $host,
      'ref_type' => $type,
      'source' => HitStorage::SOURCE_BROWSER,
      'confirmed' => 1,
      'created' => $now,
    ]);
    return ['id' => $id, 'created' => $now];
  }

  /**
   * A hit saved together with a comment, when the page had no token.
   *
   * Used when the "hit" call got no token (hit flood limit reached, e.g.
   * many visitors behind one proxy IP, or the call failed) or the token is
   * older than the comment window. Confirms the newest unconfirmed server
   * row for the address from the last two minutes, or saves a new hit. Not
   * counted against the hit flood limit: the caller has already counted
   * the comment flood limit.
   *
   * @return array{id: int, created: int}|null
   *   The hit, or NULL for ignored addresses and bots.
   */
  public function recordCommentHit(string $raw_path, string $raw_referrer, Request $request): ?array {
    $now = $this->time->getRequestTime();
    [$path, $query] = $this->normalize(...$this->splitPath($raw_path));
    if (!$this->shouldRecord($path, (string) $request->headers->get('User-Agent', ''))) {
      return NULL;
    }
    $hash = self::hash($path, $query);
    $id = $this->storage->findUnconfirmed($hash, $now - self::CONFIRM_WINDOW);
    if ($id && $this->storage->confirm($id)) {
      return ['id' => $id, 'created' => (int) $this->storage->load($id)->created];
    }
    [$referrer, $host, $type] = $this->referrer($raw_referrer, $request->getHost());
    $id = $this->storage->insert([
      'url_hash' => $hash,
      'path' => $path,
      'query' => $query,
      'referrer' => $referrer,
      'ref_host' => $host,
      'ref_type' => $type,
      'source' => HitStorage::SOURCE_BROWSER,
      'confirmed' => 1,
      'created' => $now,
    ]);
    return ['id' => $id, 'created' => $now];
  }

  /**
   * Whether the request is a page view, not a missing image, font or script.
   *
   * Browsers say what a request is for in Sec-Fetch-Dest; older ones send an
   * Accept header without text/html for images and fonts.
   */
  public static function isPageRequest(Request $request): bool {
    $dest = strtolower((string) $request->headers->get('Sec-Fetch-Dest', ''));
    if ($dest !== '' && !in_array($dest, ['document', 'iframe', 'frame'], TRUE)) {
      return FALSE;
    }
    $accept = strtolower((string) $request->headers->get('Accept', ''));
    return $accept === '' || str_contains($accept, 'text/html') || str_contains($accept, '*/*') && !preg_match('#^(image|font|text/css|application/(javascript|json))#', $accept);
  }

  /**
   * Whether a hit for this path and user agent is saved at all.
   */
  public function shouldRecord(string $path, string $user_agent): bool {
    if ($path === '' || str_starts_with($path, '/meck-404/')) {
      return FALSE;
    }
    if ($this->isIgnored($path)) {
      return FALSE;
    }
    if ($this->settings()->get('skip_bots') && self::isBot($user_agent)) {
      return FALSE;
    }
    return TRUE;
  }

  /**
   * Flood control: at most flood_limit saved hits or comments per hour.
   */
  public function floodAllows(string $event, ?Request $request = NULL): bool {
    $limit = max(1, (int) ($this->settings()->get('flood_limit') ?: 60));
    // Pass the IP: for page cache hits the request is not on the request
    // stack, where the flood service would otherwise look for it.
    $identifier = $request?->getClientIp();
    if (!$this->flood->isAllowed($event, $limit, 3600, $identifier)) {
      return FALSE;
    }
    $this->flood->register($event, 3600, $identifier);
    return TRUE;
  }

  /**
   * Whether a user agent is a known bot. An empty user agent counts.
   */
  public static function isBot(string $user_agent): bool {
    $user_agent = trim($user_agent);
    return $user_agent === '' || (bool) preg_match(self::BOTS, $user_agent);
  }

  /**
   * Whether a path matches the ignore list.
   */
  public function isIgnored(string $path): bool {
    if ($this->ignoreRegex === NULL) {
      $this->ignoreRegex = self::globRegex((string) $this->settings()->get('ignore_patterns'));
    }
    return $this->ignoreRegex !== '' && (bool) preg_match($this->ignoreRegex, $path);
  }

  /**
   * Whether a host is internal: the site's own host or a listed domain.
   */
  public function isInternalHost(string $host, string $own_host): bool {
    $host = strtolower(rtrim($host, '.'));
    if ($host === '') {
      return FALSE;
    }
    if ($host === strtolower($own_host)) {
      return TRUE;
    }
    if ($this->internalRegex === NULL) {
      $this->internalRegex = self::globRegex((string) $this->settings()->get('internal_domains'), FALSE);
    }
    return $this->internalRegex !== '' && (bool) preg_match($this->internalRegex, $host);
  }

  /**
   * Turns lines of * patterns into one case-insensitive regex, or ''.
   *
   * @param string $lines
   *   One pattern per line. "*" matches anything (including "/").
   * @param bool $paths
   *   TRUE for paths: a pattern without a leading "/" or "*" gets one.
   */
  public static function globRegex(string $lines, bool $paths = TRUE): string {
    $parts = [];
    foreach (preg_split('/\R/', $lines) as $line) {
      $line = trim($line);
      if ($line === '' || str_starts_with($line, '#')) {
        continue;
      }
      if ($paths && $line[0] !== '/' && $line[0] !== '*') {
        $line = '/' . $line;
      }
      if (!$paths) {
        $line = strtolower($line);
      }
      $parts[] = str_replace('\*', '.*', preg_quote($line, '~'));
    }
    return $parts ? '~^(?:' . implode('|', $parts) . ')$~i' : '';
  }

  /**
   * Splits "/path?query" from the browser.
   *
   * @return array{0: string, 1: string}
   *   Raw path and query.
   */
  public function splitPath(string $raw): array {
    $raw = mb_substr(trim($raw), 0, 2048);
    $raw = explode('#', $raw, 2)[0];
    $parts = explode('?', $raw, 2);
    return [$parts[0], $parts[1] ?? ''];
  }

  /**
   * Cleans a path and query for saving and grouping.
   *
   * The path is URL-decoded (when that gives valid UTF-8), personal
   * information (emails, long numbers) is replaced, and it is cut to 255.
   * The query keeps its parameters in order but drops tracking parameters
   * and blanks values that could be secrets or personal information.
   *
   * @return array{0: string, 1: string}
   *   Path (starting with "/") and query (without "?").
   */
  public function normalize(string $path, string $query): array {
    $decoded = rawurldecode($path);
    if (mb_check_encoding($decoded, 'UTF-8') && !preg_match('/[\x00-\x1F\x7F]/', $decoded)) {
      $path = $decoded;
    }
    $path = '/' . ltrim($path, '/');
    $path = self::scrubUrlText($path);
    $path = mb_substr($path, 0, 255);

    $kept = [];
    if ($query !== '') {
      foreach (explode('&', $query) as $pair) {
        if ($pair === '') {
          continue;
        }
        [$k, $v] = array_pad(explode('=', $pair, 2), 2, NULL);
        $name = urldecode((string) $k);
        if ($name === '' || preg_match(self::TRACKING, $name)) {
          continue;
        }
        $value = $v === NULL ? NULL : urldecode($v);
        if ($value !== NULL && (preg_match(self::SECRET_PARAMS, $name) || PiiScrubber::hasPii($value))) {
          $value = 'removed';
        }
        $kept[] = self::encodePart($name) . ($value === NULL ? '' : '=' . self::encodePart($value));
      }
    }
    $query = mb_substr(implode('&', $kept), 0, 255);
    return [$path, $query];
  }

  /**
   * Readable URL encoding: only spaces, &, =, #, ? and controls encoded.
   */
  protected static function encodePart(string $s): string {
    if (!mb_check_encoding($s, 'UTF-8')) {
      return rawurlencode($s);
    }
    return (string) preg_replace_callback('/[\s&=#?%\x00-\x1F\x7F]/u', static fn ($m) => rawurlencode($m[0]), $s);
  }

  /**
   * Personal information in a URL path: emails and 9+ digit numbers.
   */
  public static function scrubUrlText(string $text): string {
    $text = (string) preg_replace('/[^\s\/@<>()?&=]+@[^\s\/@<>()?&=]+\.[a-z]{2,}/iu', 'removed', $text);
    // SSN-like numbers. Shorter numbers are kept: they are usually IDs.
    $text = (string) preg_replace('/(?<!\d)\d{3}-\d{2}-\d{4}(?!\d)/', 'removed', $text);
    return $text;
  }

  /**
   * The linking page: [scheme://host/path, host, type].
   *
   * The query and fragment are dropped (they can hold search terms or
   * personal information). Only http and https count.
   */
  public function referrer(string $raw, string $own_host): array {
    $raw = trim($raw);
    if ($raw === '' || mb_strlen($raw) > 4096) {
      return ['', '', HitStorage::REF_NONE];
    }
    $parts = parse_url($raw);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], TRUE) || $host === '' || !preg_match('/^[a-z0-9.\-]+$/', $host)) {
      return ['', '', HitStorage::REF_NONE];
    }
    $path = (string) ($parts['path'] ?? '/');
    $decoded = rawurldecode($path);
    if (mb_check_encoding($decoded, 'UTF-8') && !preg_match('/[\x00-\x1F\x7F]/', $decoded)) {
      $path = $decoded;
    }
    $path = self::scrubUrlText('/' . ltrim($path, '/'));
    $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
    $url = mb_substr($scheme . '://' . $host . $port . $path, 0, 512);
    $type = $this->isInternalHost($host, $own_host) ? HitStorage::REF_INTERNAL : HitStorage::REF_EXTERNAL;
    return [$url, $host, $type];
  }

  /**
   * Group key for a broken address.
   */
  public static function hash(string $path, string $query): string {
    return md5($path . "\n" . $query);
  }

  /**
   * Signed marker for a hit: "id.created.signature".
   */
  public function token(int $id, int $created): string {
    return $id . '.' . $created . '.' . $this->sign($id . ':' . $created);
  }

  /**
   * Checks a marker. Returns id and created, or NULL.
   *
   * @return array{id: int, created: int}|null
   *   The hit the marker was made for.
   */
  public function parseToken(string $token): ?array {
    if (!preg_match('/^(\d{1,12})\.(\d{1,12})\.([A-Za-z0-9_\-]{20,64})$/', $token, $m)) {
      return NULL;
    }
    if (!hash_equals($this->sign($m[1] . ':' . $m[2]), $m[3])) {
      return NULL;
    }
    return ['id' => (int) $m[1], 'created' => (int) $m[2]];
  }

  /**
   * HMAC with the site's private key and hash salt.
   */
  protected function sign(string $data): string {
    return Crypt::hmacBase64('meck404:' . $data, $this->privateKey->get() . Settings::getHashSalt());
  }

}
