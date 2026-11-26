<?php

namespace Drupal\meck_regions;

use Acquia\Drupal\RecommendedSettings\Helpers\EnvironmentDetector;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Resolves the county origin and reads shared JSON for department sites.
 */
final class CountySource {

  public const CONFIG = 'meck_regions.settings';
  public const TAG = 'config:' . self::CONFIG;
  public const SPLIT_TAG = 'config:config_split.config_split.site_county';
  public const ROLE_TAGS = [self::TAG, self::SPLIT_TAG];
  private const PRODUCTION = 'https://www.mecknc.gov';

  /**
   * The parent (County) site on MEO stage and dev (1.0.12).
   */
  private const STAGE = 'https://county-mecklenburgmeostage.prod.acquia-sites.com';
  private const DEV = 'https://county-mecklenburgmeodev.prod.acquia-sites.com';

  public function __construct(
    private ConfigFactoryInterface $config,
    private ClientInterface $client,
    private CacheBackendInterface $cache,
    private TimeInterface $time,
    private LanguageManagerInterface $languages,
  ) {}

  public function role(): string {
    $config = $this->config->get(self::CONFIG);
    if ($config->get('site_role') === 'county') {
      return 'county';
    }
    if ($config->hasOverrides('site_role')) {
      return 'department';
    }
    // "This site is" on the Meck regions form.
    $department = (string) ($config->get('site_department') ?? '');
    if ($department !== '') {
      return $department === 'county' ? 'county' : 'department';
    }

    $split = \Drupal::hasService('config_split.manager')
      ? \Drupal::service('config_split.manager')->getSplitConfig('site_county')
      : NULL;
    return $split?->get('status') ? 'county' : 'department';
  }

  public function baseUrl(): string {
    return $this->source()['url'];
  }

  /**
   * Returns the configured first origin and where it was selected.
   */
  public function source(): array {
    $override = $this->validateOrigin(Settings::get('meck_regions_county_base_url'));
    if ($override !== NULL) {
      return ['url' => $override, 'override' => 'settings.php'];
    }
    $override = $this->validateOrigin($this->config->get(self::CONFIG)->get('county_base_url'));
    if ($override !== NULL) {
      return ['url' => $override, 'override' => 'admin form'];
    }
    return ['url' => $this->environmentUrl(), 'override' => 'environment default'];
  }

  /**
   * Returns the configured inheritance mode for a shared element.
   *
   * @return 'inherit'|'local'
   *   The mode, defaulting to inherit.
   */
  public function elementMode(string $element): string {
    $key = match ($element) {
      'menu' => 'menu_mode',
      'footer' => 'footer_mode',
      'social' => 'social_mode',
      'utility' => 'utility_mode',
      default => NULL,
    };
    return $key !== NULL && $this->config->get(self::CONFIG)->get($key) === 'local' ? 'local' : 'inherit';
  }

  /**
   * Returns the main menu mode for existing callers.
   */
  public function menuMode(): string {
    return $this->elementMode('menu');
  }

  /**
   * Validates and normalizes an origin shared by PHP and the admin form.
   */
  public function validateOrigin(mixed $value): ?string {
    if (!is_string($value) || !preg_match('~^(https?)://(\[::1\]|[a-z0-9.-]+)(?::([0-9]{1,5}))?/?$~iD', $value, $parts)) {
      return NULL;
    }
    $scheme = strtolower($parts[1]);
    $host = strtolower($parts[2]);
    $port = isset($parts[3]) ? (int) $parts[3] : NULL;
    if ($port !== NULL && ($port < 1 || $port > 65535)) {
      return NULL;
    }
    $loopback = in_array($host, ['localhost', '127.0.0.1', '[::1]'], TRUE);
    if (!$loopback && ($scheme !== 'https' || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
      return NULL;
    }
    $allowed = $loopback || in_array($host, [
      'www.mecknc.gov',
      'county-mecklenburgmeostage.prod.acquia-sites.com',
      'county-mecklenburgmeodev.prod.acquia-sites.com',
      // Site Factory, until it is retired.
      'county.dev-mecklenburgacsf.acsitefactory.com',
      'county.test-mecklenburgacsf.acsitefactory.com',
    ], TRUE);
    $extra = Settings::get('meck_regions_county_allowed_hosts', []);
    foreach (array_merge(['mecknc.gov', 'ddev.site', 'ahdev.cloud'], is_array($extra) ? $extra : []) as $suffix) {
      if (is_string($suffix)) {
        $suffix = preg_replace('/^\*?\./', '', strtolower($suffix));
        $allowed = $allowed || ($suffix !== '' && str_ends_with($host, '.' . $suffix));
      }
    }
    if (!$allowed) {
      return NULL;
    }
    $default_port = $scheme === 'https' ? 443 : 80;
    return $scheme . '://' . $host . ($port !== NULL && $port !== $default_port ? ':' . $port : '');
  }

  private function environmentUrl(): string {
    $environment = strtolower((string) (getenv('AH_SITE_ENVIRONMENT') ?: ($_SERVER['AH_SITE_ENVIRONMENT'] ?? '')));
    if ($environment === '' && is_callable([EnvironmentDetector::class, 'getEnvironments'])) {
      $environment = array_key_first(array_filter(EnvironmentDetector::getEnvironments()));
    }
    // 1.0.12: the MEO parent site (the County site) in each environment.
    return match ($environment) {
      '01dev', 'dev' => self::DEV,
      '01test', 'test', 'stage', 'staging' => self::STAGE,
      default => self::PRODUCTION,
    };
  }

  /**
   * Reads a fixed endpoint. An unavailable or invalid response yields NULL.
   */
  public function fetch(string $path, int $ttl = 600, bool $refresh = FALSE, int $maxBytes = 2097152): ?array {
    if ($this->role() === 'county' || !preg_match('~^/[a-z0-9_./-]+$~iD', $path) || str_starts_with($path, '//') || str_contains($path, '..')) {
      return NULL;
    }
    $language = $this->languages->getCurrentLanguage()->getId();
    $origin = $this->baseUrl();
    $data = $this->fetchUrl($origin . $path, $language, $ttl, $refresh, $maxBytes);
    $default = $this->environmentUrl();
    if ($data === NULL && $origin !== $default) {
      return $this->fetchUrl($default . $path, $language, $ttl, $refresh, $maxBytes);
    }
    return $data;
  }

  private function fetchUrl(string $url, string $language, int $ttl, bool $refresh, int $maxBytes): ?array {
    $maxBytes = min($maxBytes, 2097152);
    $cid = 'meck_regions:county:' . hash('sha256', $url . ':' . $language . ':' . $maxBytes);
    if (!$refresh && ($cached = $this->cache->get($cid))) {
      return $cached->data;
    }

    $data = NULL;
    try {
      $response = $this->client->request('GET', $url, [
        'allow_redirects' => FALSE,
        'connect_timeout' => 2,
        'timeout' => 5,
        'read_timeout' => 2,
        'stream' => TRUE,
        'headers' => ['Accept' => 'application/json', 'Accept-Language' => $language],
        'auth' => Settings::get('meck_regions_county_auth'),
      ]);
      $body = $response->getBody();
      try {
        $limit = $maxBytes;
        $deadline = microtime(TRUE) + 5;
        $raw = '';
        while (!$body->eof() && strlen($raw) <= $limit && microtime(TRUE) < $deadline) {
          $chunk = $body->read(min(8192, $limit + 1 - strlen($raw)));
          if ($chunk === '') {
            break;
          }
          $raw .= $chunk;
        }
        $mime_type = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]));
        if ($response->getStatusCode() === 200
          && ($mime_type === 'application/json' || str_ends_with($mime_type, '+json'))
          && $body->eof() && strlen($raw) <= $limit) {
          $decoded = json_decode($raw, TRUE, 64, JSON_THROW_ON_ERROR);
          $data = is_array($decoded) ? $decoded : NULL;
        }
      }
      finally {
        $body->close();
      }
    }
    catch (GuzzleException | \JsonException | \RuntimeException) {
      // Consumers retain local defaults or their last validated copy.
    }
    $this->cache->set($cid, $data, $this->time->getCurrentTime() + ($data === NULL ? 60 : $ttl), [self::TAG]);
    return $data;
  }

}
