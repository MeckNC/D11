<?php

declare(strict_types=1);

namespace Drupal\meck_optimize;

/**
 * The live (production) address of a Meck site.
 *
 * On Prod the request host is the live address. Elsewhere (Stage, local) it
 * is https://<site key>.mecknc.gov, from meck_meo_site_key(), except the
 * sites below, whose live address has another name (the same list as
 * scripts/meck-content-compare.php, Mike, Dec. 4 and 5, 2026). NULL: no live
 * public site.
 */
final class LiveSite {

  public const HOSTS = [
    'www' => 'www',
    'countynews' => 'news',
    'aq' => 'airquality',
    'aud' => 'audit',
    'covid19' => 'covid-19',
    'dssmain' => 'dss',
    'dss' => 'cfas',
    'ele' => 'vote',
    'esp2' => 'esp',
    'meckeffect' => 'themeckeffect',
    'mswcd' => 'conserve',
    'omb' => 'budget',
    'photos' => 'media',
    'recycle' => 'wipeoutwaste',
    'tao' => 'tax',
    'template' => NULL,
    // Mike, Dec. 5, 2026.
    'spe' => 'strategy',
    'stormwater' => 'stormwaterservices',
    'hub' => NULL,
    'qol' => NULL,
  ];

  /**
   * The live host name for a request host, or NULL.
   */
  public static function host(string $request_host): ?string {
    $request_host = strtolower($request_host);
    $key = function_exists('meck_meo_site_key') ? (string) meck_meo_site_key($request_host) : '';
    if ($key !== '' && array_key_exists($key, self::HOSTS) && self::HOSTS[$key] === NULL) {
      return NULL;
    }
    if (preg_match('/^[a-z0-9-]+\.mecknc\.gov$/', $request_host) && !preg_match('/^(stage|dev|test|qa)[.-]/', $request_host)) {
      return $request_host;
    }
    if ($key === '') {
      return NULL;
    }
    return (self::HOSTS[$key] ?? $key) . '.mecknc.gov';
  }

  /**
   * Live host => one request host, for every site in sites.php.
   *
   * @return array<string, string>
   *   Sites without a live address are left out.
   */
  public static function all(): array {
    $sites = [];
    if (is_file(DRUPAL_ROOT . '/sites/sites.php')) {
      include DRUPAL_ROOT . '/sites/sites.php';
    }
    $by_dir = [];
    foreach ($sites as $host => $dir) {
      $acquia = (bool) preg_match('/acquia-sites\.com$/', $host);
      if (!isset($by_dir[$dir]) || ($acquia && !$by_dir[$dir][1])) {
        $by_dir[$dir] = [$host, $acquia];
      }
    }
    $out = [];
    foreach ($by_dir as [$host]) {
      if ($live = self::host($host)) {
        $out[$live] = $host;
      }
    }
    ksort($out);
    return $out;
  }

}
