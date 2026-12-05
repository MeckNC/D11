<?php

/**
 * @file
 * Can this site index into search? One line per finding.
 *
 * drush php:script scripts/meck-search-check.php [-- --fix]
 *
 * Checks the content index: its server, that it is writable here, that
 * this environment's SearchStax write token is set (secrets.settings.php or
 * Keys and settings), and that the site indexes under its own name
 * (meck_search SiteScope). With --fix, sets the search name when it is
 * wrong. Never prints a token.
 *
 * Prints "SEARCH_OK <site> ..." or "SEARCH_PROBLEM <site>: ..." lines;
 * exits 1 when there is a problem, so callers can warn.
 */

use Drupal\meck_search\SiteScope;

$fix = in_array('--fix', $extra ?? [], TRUE);
$problems = [];
$site = class_exists(SiteScope::class) ? SiteScope::own() : '';
$env = getenv('AH_SITE_ENVIRONMENT') ?: 'local';
$label = $site !== '' ? $site : \Drupal::request()->getHost();

if ($site === '') {
  $problems[] = 'no search name for this address (meck_meo_site_key()); listings cannot choose this site';
}
else {
  $hash = (string) \Drupal::state()->get('search_api_solr.site_hash');
  if ($hash !== $site) {
    if ($fix && SiteScope::ensureSiteHash()) {
      echo "SEARCH_FIXED $label: search name was '" . ($hash ?: 'none') . "', now '$site'; re-index this site (drush search-api:clear content && drush search-api:index content)\n";
    }
    else {
      $problems[] = "indexes as '" . ($hash ?: 'none') . "' instead of '$site' (run with --fix, then re-index)";
    }
  }
}

$index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load('content');
if (!$index) {
  $problems[] = 'no "content" search index';
}
else {
  $server = $index->getServerInstance();
  $reads_prod = (bool) \Drupal\Core\Site\Settings::get('meck_search_reads_prod', FALSE);
  if (!$server || !$server->status()) {
    $problems[] = 'the content index has no enabled server';
  }
  elseif ($reads_prod) {
    echo "SEARCH_OK $label: reads production's search (read-only); nothing to index here\n";
  }
  elseif ($index->isReadOnly()) {
    $problems[] = 'the content index is read-only in this environment ($meck_search_writable for Stage, $meck_search_prod_writable for Prod, in global.settings.php)';
  }
  elseif (str_starts_with($server->id(), 'searchstax_')) {
    $token = $server->getBackendConfig()['connector_config']['update_token'] ?? '';
    if (!is_string($token) || trim($token) === '') {
      $suffix = $env === 'prod' ? 'prod' : ($env === 'dev' ? 'dev' : 'stage');
      $problems[] = "no SearchStax write token for $env: add to /mnt/files/<group>.$env/secrets.settings.php: \$settings['meck_keys']['meck_search_suggest.index_token_$suffix'] = '...';";
    }
  }
  if (!$problems && !$reads_prod) {
    $t = $index->getTrackerInstance();
    echo "SEARCH_OK $label: server " . $server->id() . ', ' . $t->getIndexedItemsCount() . '/' . $t->getTotalItemsCount() . " indexed\n";
  }
}

foreach ($problems as $p) {
  echo "SEARCH_PROBLEM $label: $p\n";
}
if ($problems) {
  exit(1);
}
