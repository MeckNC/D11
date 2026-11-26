<?php

declare(strict_types=1);

namespace Drupal\trash_lookup;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Looks up pickup days for a street address.
 *
 * In demo mode it returns fictional EXAMPLE data. In live mode it calls the
 * JSON service configured at /admin/config/services/trash-lookup. An optional
 * API key is read only from settings.php:
 * @code
 * $settings['trash_lookup_api_key'] = getenv('TRASH_LOOKUP_API_KEY');
 * @endcode
 */
class TrashLookupClient {

  /**
   * Largest response body read, in bytes.
   */
  const MAX_BYTES = 1048576;

  /**
   * Flood event name.
   */
  const FLOOD_EVENT = 'trash_lookup.lookup';

  /**
   * Result fields, in display order.
   */
  const FIELDS = [
    'matched_address',
    'trash_day',
    'trash_note',
    'recycling_day',
    'recycling_note',
    'yard_day',
    'yard_note',
    'holiday_day',
    'holiday_note',
    'notice',
  ];

  public function __construct(
    protected ClientInterface $httpClient,
    protected ConfigFactoryInterface $configFactory,
    protected CacheBackendInterface $cache,
    protected FloodInterface $flood,
    protected RequestStack $requestStack,
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Cleans a visitor-typed address: no control characters, single spaces.
   */
  public static function cleanAddress(string $address): string {
    $address = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $address) ?? '';
    $address = trim(preg_replace('/\s+/u', ' ', $address) ?? '');
    return mb_substr($address, 0, 100);
  }

  /**
   * Whether live mode is on.
   */
  public function isLive(): bool {
    return $this->configFactory->get('trash_lookup.settings')->get('mode') === 'live';
  }

  /**
   * Looks up an address.
   *
   * @return array
   *   'status' is one of found, not_found, error or busy. 'data' holds the
   *   FIELDS as strings when found. 'demo' is TRUE for example data.
   */
  public function lookup(string $address): array {
    $address = static::cleanAddress($address);
    if (!$this->isLive()) {
      return $this->demo($address);
    }
    $config = $this->configFactory->get('trash_lookup.settings');
    $endpoint = trim((string) $config->get('endpoint'));
    if ($endpoint === '' || !static::endpointAllowed($endpoint)) {
      $this->loggerFactory->get('trash_lookup')->error('Live mode is on but the lookup URL is missing or not allowed.');
      return ['status' => 'error', 'data' => [], 'demo' => FALSE];
    }

    $cid = 'trash_lookup:' . hash('sha256', $endpoint . '|' . mb_strtolower($address));
    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    $limit = max(1, (int) ($config->get('flood_limit') ?: 30));
    $ip = $this->requestStack->getCurrentRequest()?->getClientIp() ?? '';
    if (!$this->flood->isAllowed(static::FLOOD_EVENT, $limit, 3600, $ip)) {
      return ['status' => 'busy', 'data' => [], 'demo' => FALSE];
    }
    $this->flood->register(static::FLOOD_EVENT, 3600, $ip);

    $result = $this->fetch($endpoint, $address, $config->get('paths') ?? [], (int) ($config->get('timeout') ?: 5), (string) $config->get('api_key_name'), (string) $config->get('api_key_in'));
    if ($result['status'] === 'found' || $result['status'] === 'not_found') {
      $ttl = max(60, (int) ($config->get('cache_ttl') ?: 3600));
      $this->cache->set($cid, $result, time() + $ttl, ['config:trash_lookup.settings']);
    }
    return $result;
  }

  /**
   * Whether a lookup URL is allowed: https, or http on this machine only.
   */
  public static function endpointAllowed(string $endpoint): bool {
    if (!str_contains($endpoint, '{address}')) {
      return FALSE;
    }
    $test = str_replace('{address}', 'x', $endpoint);
    if (!filter_var($test, FILTER_VALIDATE_URL)) {
      return FALSE;
    }
    $scheme = strtolower((string) parse_url($test, PHP_URL_SCHEME));
    $host = strtolower((string) parse_url($test, PHP_URL_HOST));
    return $scheme === 'https' || ($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], TRUE));
  }

  /**
   * Calls the service and maps its JSON to result fields.
   */
  protected function fetch(string $endpoint, string $address, array $paths, int $timeout, string $key_name, string $key_in): array {
    $error = ['status' => 'error', 'data' => [], 'demo' => FALSE];
    $logger = $this->loggerFactory->get('trash_lookup');
    $url = str_replace('{address}', rawurlencode($address), $endpoint);
    $options = [
      'timeout' => max(1, min(30, $timeout)),
      'connect_timeout' => max(1, min(10, $timeout)),
      'allow_redirects' => FALSE,
      'http_errors' => FALSE,
      'headers' => ['Accept' => 'application/json'],
      'stream' => TRUE,
    ];
    $key = static::apiKey();
    if ($key !== '' && preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $key_name)) {
      if ($key_in === 'query') {
        $options['query'] = [$key_name => $key];
        // Guzzle replaces the query string, so keep the URL's own parameters.
        parse_str((string) parse_url($url, PHP_URL_QUERY), $own);
        $options['query'] = $own + $options['query'];
      }
      else {
        $options['headers'][$key_name] = $key;
      }
    }
    try {
      $response = $this->httpClient->request('GET', $url, $options);
    }
    catch (GuzzleException $e) {
      // Never log the URL: it may carry the key.
      $logger->error('The pickup day service could not be reached (@class).', ['@class' => get_class($e)]);
      return $error;
    }
    $code = $response->getStatusCode();
    if ($code === 404) {
      return ['status' => 'not_found', 'data' => [], 'demo' => FALSE];
    }
    if ($code !== 200) {
      $logger->error('The pickup day service answered HTTP @code.', ['@code' => $code]);
      return $error;
    }
    $body = $response->getBody();
    $raw = '';
    while (!$body->eof() && strlen($raw) <= static::MAX_BYTES) {
      $raw .= $body->read(65536);
    }
    if (strlen($raw) > static::MAX_BYTES) {
      $logger->error('The pickup day service response was larger than 1 MB.');
      return $error;
    }
    try {
      $json = json_decode($raw, TRUE, 64, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException $e) {
      $logger->error('The pickup day service did not return JSON.');
      return $error;
    }
    if (!is_array($json)) {
      return $error;
    }
    return static::map($json, $paths);
  }

  /**
   * Maps decoded JSON to result fields using dot paths.
   */
  public static function map(array $json, array $paths): array {
    $found_path = trim((string) ($paths['found'] ?? ''));
    if ($found_path !== '') {
      $flag = static::pick($json, $found_path, TRUE);
      if (in_array($flag, [NULL, FALSE, 0, '', '0', 'false', 'no'], TRUE)) {
        return ['status' => 'not_found', 'data' => [], 'demo' => FALSE];
      }
    }
    $data = [];
    foreach (static::FIELDS as $field) {
      $path = trim((string) ($paths[$field] ?? ''));
      $value = $path === '' ? '' : static::pick($json, $path);
      $data[$field] = is_scalar($value) ? mb_substr(trim(strip_tags((string) $value)), 0, 300) : '';
    }
    $any = $data['trash_day'] . $data['recycling_day'] . $data['yard_day'] . $data['holiday_day'];
    if (trim($any) === '') {
      return ['status' => 'not_found', 'data' => [], 'demo' => FALSE];
    }
    return ['status' => 'found', 'data' => $data, 'demo' => FALSE];
  }

  /**
   * Reads a dot path such as "results.0.trash.day".
   */
  public static function pick(array $json, string $path, bool $raw = FALSE): mixed {
    $value = $json;
    foreach (explode('.', $path) as $part) {
      if (!is_array($value) || !array_key_exists($part, $value)) {
        return NULL;
      }
      $value = $value[$part];
    }
    if ($raw) {
      return $value;
    }
    if (is_bool($value)) {
      return '';
    }
    return $value;
  }

  /**
   * Fictional EXAMPLE data for demo mode. "0 ..." addresses are not found.
   */
  protected function demo(string $address): array {
    if ($address === '' || preg_match('/^0\s/', $address)) {
      return ['status' => 'not_found', 'data' => [], 'demo' => TRUE];
    }
    return [
      'status' => 'found',
      'demo' => TRUE,
      'data' => [
        'matched_address' => $address,
        'trash_day' => 'Every Tuesday',
        'trash_note' => 'Cart at the curb by 7 a.m. (EXAMPLE)',
        'recycling_day' => 'Tuesday, Week A',
        'recycling_note' => 'Every other week (EXAMPLE)',
        'yard_day' => 'Every Wednesday',
        'yard_note' => 'Bags or bundles, up to 10 (EXAMPLE)',
        'holiday_day' => 'Thanksgiving week',
        'holiday_note' => 'Pickup moves one day later (EXAMPLE)',
        'notice' => '',
      ],
    ];
  }

  /**
   * Meck keys store id of the data service key (1.1.0).
   */
  public const KEY_ID = 'trash_lookup.api_key';

  /**
   * The data service key, or ''.
   *
   * $settings['trash_lookup_api_key'] in settings.php first, then
   * Configuration > Meck Components > Keys and settings (1.1.0). Never
   * printed or logged.
   */
  public static function apiKey(): string {
    $key = trim((string) (Settings::get('trash_lookup_api_key') ?? ''));
    if ($key === '' && \Drupal::hasService('meck_keys.store')) {
      $key = trim((string) \Drupal::service('meck_keys.store')->get(self::KEY_ID));
    }
    return $key;
  }

}
