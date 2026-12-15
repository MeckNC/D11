<?php

namespace Drupal\meck_cache;

use Drupal\Core\Site\Settings;

/**
 * The sites in this Acquia environment and their public addresses.
 */
final class Sites {

  /**
   * Acquia hosts of the other sites in this environment.
   *
   * From trusted_host_patterns, as name-mecklenburgmeo<env>.prod.acquia-sites.com.
   *
   * @return string[]
   *   Host names, without the current one.
   */
  public static function otherHosts(string $current): array {
    $hosts = [];
    foreach ((array) Settings::get('trusted_host_patterns', []) as $pattern) {
      if (preg_match('/^\^([a-z0-9]+)-(mecklenburgmeo[a-z0-9]*)\\\\\.prod\\\\\.acquia-sites\\\\\.com\$$/', (string) $pattern, $m)) {
        $host = $m[1] . '-' . $m[2] . '.prod.acquia-sites.com';
        if ($host !== strtolower($current)) {
          $hosts[$host] = $host;
        }
      }
    }
    return array_values($hosts);
  }

  /**
   * The public mecknc.gov host of the site serving this request.
   *
   * County is www.mecknc.gov, Parks parkandrec.mecknc.gov, HLC hl.mecknc.gov;
   * others are <name>.mecknc.gov (meck_meo_site_key(), factory hooks).
   */
  public static function publicHost(string $host): ?string {
    $host = strtolower($host);
    if (str_ends_with($host, '.mecknc.gov') && !preg_match('/(^|[.-])(stage|staging|test|dev|qa|ode\d*)([.-]|$)/', $host)) {
      return $host;
    }
    if (!function_exists('meck_meo_site_key')) {
      return NULL;
    }
    $key = meck_meo_site_key($host);
    return preg_match('/^[a-z0-9]+$/', $key) ? $key . '.mecknc.gov' : NULL;
  }

  /**
   * Whether Cloudflare may be cleared from this environment.
   *
   * Prod always; elsewhere only with $settings['meck_cache_cloudflare_any_env']
   * = TRUE (for a test: it clears the live site's pages, which is harmless).
   */
  public static function cloudflareAllowed(): bool {
    return getenv('AH_SITE_ENVIRONMENT') === 'prod' || (bool) Settings::get('meck_cache_cloudflare_any_env', FALSE);
  }

}
