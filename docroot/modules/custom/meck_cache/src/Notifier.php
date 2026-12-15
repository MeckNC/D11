<?php

namespace Drupal\meck_cache;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\DestructableInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Promise\Utils;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tells every site that news or events changed, after the response is sent.
 *
 * Saving a published news story or event (any site) queues a notice. At the
 * end of the request, after Search API has indexed the change into SearchStax,
 * this site refreshes its own listings and posts a signed notice to every other
 * site in the environment (/meck-cache/notify), which does the same: it
 * invalidates the listing tag (Drupal caches and Varnish, through Acquia
 * Purge) and clears its listing pages from Cloudflare.
 */
class Notifier implements DestructableInterface {

  /**
   * Bundles whose changes are announced, and the listing type they feed.
   */
  const BUNDLES = [
    'news' => 'news',
    'meck_news' => 'news',
    'event' => 'events',
    'meck_event' => 'events',
  ];

  /**
   * Signed notices are accepted for 5 minutes.
   */
  const WINDOW = 300;

  /**
   * Types queued in this request.
   *
   * @var string[]
   */
  protected array $types = [];

  public function __construct(
    protected ClientInterface $httpClient,
    protected LoggerChannelFactoryInterface $loggerFactory,
    protected RequestStack $requestStack,
    protected TimeInterface $time,
  ) {}

  /**
   * The listing type for a node bundle, or NULL.
   */
  public static function typeForBundle(string $bundle): ?string {
    return self::BUNDLES[$bundle] ?? NULL;
  }

  /**
   * The cache tag a listing type carries.
   */
  public static function tag(string $type): string {
    return 'meck_remote_' . $type;
  }

  /**
   * The signature of a notice.
   */
  public static function sign(string $type, int $ts): string {
    return hash_hmac('sha256', 'meck_cache|' . $type . '|' . $ts, static::key());
  }

  /**
   * The signing key every site in the environment shares (1.1.1).
   *
   * Each site has its own hash salt, so: the Acquia environment variable
   * MECK_NOTIFY_KEY when set, else a hash of the environment's secret values
   * ($settings['meck_keys'] from secrets.settings.php, the same on every
   * site), else this site's hash salt (one site, local).
   */
  public static function key(): string {
    $env = getenv('MECK_NOTIFY_KEY');
    if (is_string($env) && strlen(trim($env)) >= 16) {
      return trim($env);
    }
    $keys = (array) Settings::get('meck_keys', []);
    if ($keys) {
      ksort($keys);
      return hash('sha256', 'meck_cache_notify|' . serialize($keys));
    }
    return Settings::getHashSalt();
  }

  /**
   * Whether a notice is genuine and recent.
   */
  public static function verify(string $type, int $ts, string $sig, int $now): bool {
    return in_array($type, self::BUNDLES, TRUE)
      && abs($now - $ts) <= self::WINDOW
      && hash_equals(static::sign($type, $ts), $sig);
  }

  /**
   * Queues a notice for the end of this request.
   */
  public function queue(string $type): void {
    if (in_array($type, self::BUNDLES, TRUE)) {
      $this->types[$type] = $type;
    }
  }

  /**
   * Refreshes this site's listings for a type (also used by the receiver).
   */
  public static function refreshLocal(string $type): void {
    Cache::invalidateTags([static::tag($type)]);
    $pages = \Drupal::service('meck_cache.listing_pages')->paths($type);
    $cloudflare = \Drupal::service('meck_cache.cloudflare');
    $cloudflare->purge($cloudflare->publicUrls(array_merge(['/'], $pages)));
  }

  /**
   * {@inheritdoc}
   */
  public function destruct() {
    if (!$this->types) {
      return;
    }
    $types = $this->types;
    $this->types = [];
    // The change must be in SearchStax first: run Search API's own
    // end-of-request indexing now (it does nothing when already done), then
    // give SearchStax a moment to commit.
    if (\Drupal::hasService('search_api.post_request_indexing')) {
      try {
        \Drupal::service('search_api.post_request_indexing')->destruct();
      }
      catch (\Throwable $e) {
        $this->loggerFactory->get('meck_cache')->warning('Indexing before the refresh notice failed: @m', ['@m' => $e->getMessage()]);
      }
    }
    sleep(3);
    $request = $this->requestStack->getCurrentRequest();
    $current = $request ? $request->getHost() : '';
    $hosts = Sites::otherHosts($current);
    $promises = [];
    foreach ($types as $type) {
      static::refreshLocal($type);
      $ts = $this->time->getCurrentTime();
      $body = json_encode(['type' => $type, 'ts' => $ts, 'sig' => static::sign($type, $ts)]);
      foreach ($hosts as $host) {
        $promises[$host . ':' . $type] = $this->httpClient->requestAsync('POST', 'https://' . $host . '/meck-cache/notify', [
          'headers' => ['Content-Type' => 'application/json'],
          'body' => $body,
          'timeout' => 20,
          'connect_timeout' => 5,
          'http_errors' => FALSE,
        ]);
      }
    }
    $failed = [];
    foreach (Utils::settle($promises)->wait() as $key => $result) {
      $ok = $result['state'] === 'fulfilled' && $result['value']->getStatusCode() === 202;
      if (!$ok) {
        $failed[] = $key;
      }
    }
    $this->loggerFactory->get('meck_cache')->info('Refresh notice for @types sent to @n sites@failed.', [
      '@types' => implode(', ', $types),
      '@n' => count($hosts),
      '@failed' => $failed ? '; not accepted by ' . implode(', ', array_slice($failed, 0, 10)) : '',
    ]);
  }

}
