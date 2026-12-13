<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Request;
use Psr\Log\LoggerInterface;

/**
 * One receiving site passes each DAM webhook event on to every other site.
 *
 * Acquia DAM allows few webhook registrations per account (the
 * acquia_dam_webhooks README states 10), shared by all sites and
 * environments. So in each environment one site (the receiver, County by
 * default: the meck_keys parent site) registers the DAM webhooks with
 * acquia_dam_webhooks. After it has accepted a delivery (signature checked by
 * acquia_dam_webhooks), it POSTs the same event to /meck-dam-collections/relay
 * on every other site of the same environment, signed with HMAC-SHA256 and a
 * time stamp, using a key every site of the environment reads from meck_keys
 * (meck_dam_collections.relay_key, set once on County). A relayed event is
 * never relayed again. The other sites register nothing with the DAM.
 */
class Relay {

  /**
   * The meck_keys store id of the shared signing key.
   */
  const KEY_ID = 'meck_dam_collections.relay_key';

  /**
   * Headers of a relayed event.
   */
  const SIGNATURE_HEADER = 'X-Meck-Relay-Signature';
  const TIME_HEADER = 'X-Meck-Relay-Time';

  /**
   * How old a relayed event may be (seconds); older ones are refused.
   */
  const MAX_AGE = 300;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ClientInterface $httpClient,
    protected TimeInterface $time,
    protected LoggerInterface $logger,
    protected ?object $keyStore = NULL,
  ) {}

  /**
   * The shared signing key, or '' when it is not set for this environment.
   */
  public function key(): string {
    if ($this->keyStore === NULL || !method_exists($this->keyStore, 'get')) {
      return '';
    }
    $key = (string) ($this->keyStore->get(self::KEY_ID) ?? '');
    return strlen($key) >= 32 ? $key : '';
  }

  /**
   * Validates the relay key on the Keys page (meck_keys): NULL when fine.
   */
  public static function validateKey(string $value): ?string {
    return strlen(trim($value)) >= 32 ? NULL : (string) new \Drupal\Core\StringTranslation\TranslatableMarkup('Use at least 32 characters, for example the output of: openssl rand -hex 32');
  }

  /**
   * Whether this site is the environment's receiver.
   *
   * meck_dam_collections.settings:relay_role "receiver" or "member" decides;
   * "auto" (the default) makes the meck_keys parent site (County) the
   * receiver.
   */
  public function isReceiver(): bool {
    $role = (string) ($this->configFactory->get('meck_dam_collections.settings')->get('relay_role') ?: 'auto');
    if ($role !== 'auto') {
      return $role === 'receiver';
    }
    return $this->keyStore !== NULL && method_exists($this->keyStore, 'isParent') && $this->keyStore->isParent();
  }

  /**
   * The signature of a body sent at a time.
   */
  public static function sign(string $key, string $time, string $body): string {
    return hash_hmac('sha256', $time . "\n" . $body, $key);
  }

  /**
   * Whether a relayed request is genuine and fresh.
   */
  public function verify(string $body, string $time, string $signature): bool {
    $key = $this->key();
    if ($key === '' || !ctype_digit($time) || abs($this->time->getCurrentTime() - (int) $time) > self::MAX_AGE) {
      return FALSE;
    }
    return hash_equals(static::sign($key, $time, $body), $signature);
  }

  /**
   * The other sites of this environment: their base URLs.
   *
   * From sites.php (the environment's own sites list): one Acquia address
   * per site folder, same environment as this site, without this site.
   *
   * @return string[]
   *   For example "https://parks-mecklenburgmeostage.prod.acquia-sites.com".
   */
  public function targets(string $own_dir): array {
    $sites = [];
    $file = DRUPAL_ROOT . '/sites/sites.php';
    if (is_file($file)) {
      (static function () use ($file, &$sites): void {
        include $file;
      })();
    }
    return static::targetsFrom($sites, $own_dir);
  }

  /**
   * The other sites of a sites.php list (see targets()).
   *
   * @param array<string, string> $sites
   *   Host name => site folder, as in sites.php.
   *
   * @return string[]
   *   Base URLs.
   */
  public static function targetsFrom(array $sites, string $own_dir): array {
    // Only this environment's Acquia addresses: the suffix of the receiving
    // site's own *.acquia-sites.com host (for example
    // "-mecklenburgmeostage.prod.acquia-sites.com"). Custom domains are never
    // used: before cutover they can point at the old D10 sites.
    $suffix = NULL;
    foreach ($sites as $host => $dir) {
      if ($dir === $own_dir && is_string($host) && preg_match('/^[a-z0-9]+(-[a-z0-9.-]+\.acquia-sites\.com)$/', $host, $m)) {
        $suffix = $m[1];
        break;
      }
    }
    if ($suffix === NULL) {
      return [];
    }
    $pick = [];
    foreach ($sites as $host => $dir) {
      if ($dir === $own_dir || !is_string($dir) || isset($pick[$dir]) || !is_string($host) || !preg_match('/^[a-z0-9]+$/', substr($host, 0, -strlen($suffix))) || !str_ends_with($host, $suffix)) {
        continue;
      }
      $pick[$dir] = 'https://' . $host;
    }
    ksort($pick);
    return array_values($pick);
  }

  /**
   * Sends one accepted DAM event to every other site (receiver only).
   *
   * @return array{sent: int, failed: string[]}
   *   How many sites took it, and which did not.
   */
  public function relay(array $payload, string $own_dir): array {
    $key = $this->key();
    if ($key === '') {
      $this->logger->warning('DAM webhook not relayed: the relay key (meck_dam_collections.relay_key) is not set for this environment.');
      return ['sent' => 0, 'failed' => []];
    }
    $body = json_encode(array_intersect_key($payload, array_flip(['event_type', 'asset_id', 'webhook_configuration_id', 'timestamp', 'version_id'])), JSON_UNESCAPED_SLASHES) ?: '{}';
    $time = (string) $this->time->getCurrentTime();
    $headers = [
      'Content-Type' => 'application/json',
      self::TIME_HEADER => $time,
      self::SIGNATURE_HEADER => static::sign($key, $time, $body),
    ];
    $targets = $this->targets($own_dir);
    $failed = [];
    $requests = static function () use ($targets, $headers, $body) {
      foreach ($targets as $base) {
        yield new Request('POST', $base . '/meck-dam-collections/relay', $headers, $body);
      }
    };
    $pool = new Pool($this->httpClient, $requests(), [
      'concurrency' => 8,
      'options' => ['timeout' => 20, 'connect_timeout' => 5, 'http_errors' => FALSE],
      'fulfilled' => static function ($response, $i) use (&$failed, $targets): void {
        if ($response->getStatusCode() >= 300) {
          $failed[] = $targets[$i] . ' (' . $response->getStatusCode() . ')';
        }
      },
      'rejected' => static function ($reason, $i) use (&$failed, $targets): void {
        $failed[] = $targets[$i] . ' (no answer)';
      },
    ]);
    $pool->promise()->wait();
    if ($failed) {
      // Those sites catch up on their next scheduled check.
      $this->logger->warning('DAM webhook @event for @asset not relayed to: @sites', ['@event' => $payload['event_type'] ?? '', '@asset' => $payload['asset_id'] ?? '', '@sites' => implode(', ', $failed)]);
    }
    return ['sent' => count($targets) - count($failed), 'failed' => $failed];
  }

}
