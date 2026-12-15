<?php

namespace Drupal\meck_cache;

use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use GuzzleHttp\ClientInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Clears addresses from Cloudflare (purge by URL, any plan).
 *
 * The token (Cache Purge permission only) and zone come from the Acquia
 * environment variables MECK_CLOUDFLARE_TOKEN and MECK_CLOUDFLARE_ZONE, or
 * the Meck keys store (meck_cache.cloudflare_token, meck_cache.cloudflare_zone).
 * The token is never logged.
 */
class Cloudflare {

  /**
   * Cloudflare accepts at most 30 URLs per purge call (non-Enterprise).
   */
  const BATCH = 30;

  /**
   * The mecknc.gov zone (not secret), used when none is set.
   */
  const DEFAULT_ZONE = 'aad4342473ff51c5db10d8fc7cf24887';

  public function __construct(
    protected ClientInterface $httpClient,
    protected LoggerChannelFactoryInterface $loggerFactory,
    protected RequestStack $requestStack,
  ) {}

  /**
   * A credential: environment variable first, then the Meck keys store.
   */
  protected static function credential(string $env, string $store_id): string {
    $value = getenv($env);
    if (is_string($value) && trim($value) !== '') {
      return trim($value);
    }
    if (\Drupal::hasService('meck_keys.store')) {
      return trim((string) \Drupal::service('meck_keys.store')->get($store_id));
    }
    return '';
  }

  /**
   * The zone ID: environment variable, Meck keys, else the mecknc.gov zone.
   */
  protected static function zone(): string {
    return static::credential('MECK_CLOUDFLARE_ZONE', 'meck_cache.cloudflare_zone') ?: self::DEFAULT_ZONE;
  }

  /**
   * Whether a token and zone are set.
   */
  public function configured(): bool {
    return static::credential('MECK_CLOUDFLARE_TOKEN', 'meck_cache.cloudflare_token') !== ''
      && preg_match('/^[a-f0-9]{32}$/', static::zone());
  }

  /**
   * Public URLs for paths on this site, or [] when there is no public host.
   *
   * @return string[]
   */
  public function publicUrls(array $paths): array {
    $request = $this->requestStack->getCurrentRequest();
    $host = $request ? Sites::publicHost($request->getHost()) : NULL;
    if ($host === NULL) {
      return [];
    }
    $urls = [];
    foreach ($paths as $path) {
      $path = '/' . ltrim((string) $path, '/');
      $urls[] = 'https://' . $host . ($path === '/' ? '/' : $path);
    }
    return array_values(array_unique($urls));
  }

  /**
   * Clears URLs. Returns how many were accepted, or NULL when not run.
   */
  public function purge(array $urls): ?int {
    $urls = array_values(array_unique(array_filter($urls, static fn ($u) => preg_match('#^https://[a-z0-9.-]+\.mecknc\.gov(/|$)#', (string) $u))));
    if (!$urls || !Sites::cloudflareAllowed() || !$this->configured()) {
      return NULL;
    }
    $logger = $this->loggerFactory->get('meck_cache');
    $token = static::credential('MECK_CLOUDFLARE_TOKEN', 'meck_cache.cloudflare_token');
    $zone = static::zone();
    $done = 0;
    foreach (array_chunk($urls, self::BATCH) as $batch) {
      try {
        $response = $this->httpClient->request('POST', 'https://api.cloudflare.com/client/v4/zones/' . $zone . '/purge_cache', [
          'headers' => ['Authorization' => 'Bearer ' . $token, 'Content-Type' => 'application/json'],
          'body' => json_encode(['files' => $batch]),
          'timeout' => 8,
          'http_errors' => FALSE,
        ]);
        $data = json_decode((string) $response->getBody(), TRUE);
        if (!empty($data['success'])) {
          $done += count($batch);
        }
        else {
          $logger->warning('Cloudflare did not clear @n addresses (HTTP @code): @errors', [
            '@n' => count($batch),
            '@code' => $response->getStatusCode(),
            '@errors' => mb_substr(json_encode($data['errors'] ?? []), 0, 300),
          ]);
        }
      }
      catch (\Throwable $e) {
        $logger->warning('Cloudflare could not be reached: @m', ['@m' => mb_substr($e->getMessage(), 0, 200)]);
      }
    }
    if ($done) {
      $logger->info('Cloudflare cleared @n addresses, for example @url.', ['@n' => $done, '@url' => $urls[0]]);
    }
    return $done;
  }

}
