<?php

/**
 * @file
 * Config splits on MEO: which environment and which site this is.
 *
 * Included from 000-includes.php. (Site Factory is retired; its rule, site
 * 126 is County, is gone.)
 *
 * - Environment splits (dev, stage, prod, local) follow Acquia's own
 *   AH_SITE_ENVIRONMENT, never the hostname.
 * - Site splits follow the site key: the hostname's own name without a
 *   dev/stage/test part (meck_meo_site_key()). www is County; parkandrec and
 *   hl have their own splits; every other site is Other.
 *
 * Splits only change anything on a config import (drush cim), which no
 * MEO deploy runs until this is approved (docs/search-and-content-plan.md,
 * section 8). scripts/meck_modules.py uses the same site keys.
 *
 * phpcs:disable DrupalPractice.CodeAnalysis.VariableAnalysis
 */

if (!function_exists('meck_meo_site_key')) {

  /**
   * The site key for a hostname, the same as scripts/meck_modules.py.
   *
   * parkandrec.mecknc.gov, parkandrec.dev.mecknc.gov,
   * parkandrec-stage.mecknc.gov, stage-parkandrec.mecknc.gov and
   * stage.parkandrec.mecknc.gov are all "parkandrec", and so is Acquia's
   * parks-mecklenburgmeostage.prod.acquia-sites.com (MEO names: county is
   * www, parks is parkandrec, hlc is hl).
   */
  function meck_meo_site_key(string $host): string {
    $env = '(?:stage|staging|test|dev|qa|ode\d*)';
    $host = strtolower(trim($host));
    $host = preg_replace('#^[a-z]+://#', '', $host);
    $host = explode(':', explode('/', $host)[0])[0];
    $labels = array_values(array_filter(explode('.', $host), 'strlen'));
    if (count($labels) > 2 && preg_match('/^' . $env . '$/', $labels[0])) {
      array_shift($labels);
    }
    $first = $labels[0] ?? '';
    // Acquia's own addresses (county-mecklenburgmeostage.prod.acquia-
    // sites.com): the site's name is before "-<group><env>".
    if (preg_match('/\.(acquia-sites|acsitefactory)\.com$/', $host) && str_contains($first, '-')) {
      $first = substr($first, 0, strrpos($first, '-'));
    }
    $first = preg_replace('/^' . $env . '[-_]/', '', $first);
    $first = preg_replace('/[-_]' . $env . '$/', '', $first);
    // MEO sites keep their Site Factory names.
    $names = ['county' => 'www', 'home' => 'www', 'parks' => 'parkandrec', 'hlc' => 'hl'];
    return $names[$first] ?? $first;
  }

  /**
   * The environment split for an AH_SITE_ENVIRONMENT value.
   */
  function meck_meo_env_split(string $environment): string {
    $environment = strtolower($environment);
    if (preg_match('/^(prod|production|\d*live)$/', $environment)) {
      return 'prod';
    }
    if (preg_match('/^(test|stage|staging)$/', $environment)) {
      return 'stage';
    }
    if (preg_match('/^(dev|development)$/', $environment)) {
      return 'dev';
    }
    // The Cloud IDE, on-demand environments and local machines.
    return 'local';
  }

  /**
   * The site split for a site key.
   */
  function meck_meo_site_split(string $key): string {
    $splits = [
      'www' => 'site_county',
      'mecknc' => 'site_county',
      'parkandrec' => 'site_parkandrec',
      'hl' => 'site_hl',
    ];
    return $splits[$key] ?? 'site_other';
  }

}

$meck_env = (string) (getenv('AH_SITE_ENVIRONMENT') ?: '');
$config['config_split.config_split.' . meck_meo_env_split($meck_env)]['status'] = TRUE;
$meck_host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
if ($meck_host !== '' && $meck_host !== 'default') {
  $config['config_split.config_split.' . meck_meo_site_split(meck_meo_site_key($meck_host))]['status'] = TRUE;
  // HLC has every historic property as its own page (Dec. 2026: 386 of
  // hl.mecknc.gov's 387), so its Historic Property Explorer and search page
  // list and link those pages instead of the live site's.
  if (meck_meo_site_key($meck_host) === 'hl') {
    $settings['meck_listing_filter_historic_local'] = TRUE;
  }
  // Search index name (Dec. 8, 2026): each site's items are marked with its
  // name (county, parks, hlc, health...; meck_search's SiteScope::own()).
  // Search API Solr reads this setting before its saved state; when that
  // state was empty it gave every saved page a new random name, which the
  // searches then left out. The setting can't be lost.
  if (preg_match('/\.(acquia-sites\.com|mecknc\.gov)$/', strtolower($meck_host))) {
    $meck_index = meck_meo_site_key($meck_host);
    $meck_index = ['www' => 'county', 'parkandrec' => 'parks', 'hl' => 'hlc'][$meck_index] ?? $meck_index;
    if (preg_match('/^[a-z0-9]+$/', $meck_index)) {
      $settings['search_api_solr.site_hash'] = $meck_index;
    }
    unset($meck_index);
  }
}
unset($meck_env, $meck_host);
