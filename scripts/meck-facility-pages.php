<?php

/**
 * @file
 * Builds one Meck Facility page per building, from the county sites.
 *
 * Usage:
 *   drush php:script scripts/meck-facility-pages.php -- --dry-run
 *   drush php:script scripts/meck-facility-pages.php
 *   drush php:script scripts/meck-facility-pages.php -- --list
 *
 * Options:
 *   --dry-run           Run the sync in dry-run mode: print what each page
 *                       would become; save nothing.
 *   --list              Only list the buildings and the copy each page is
 *                       built from; run nothing.
 *   --include-projects  Also build pages for projects and studies.
 *
 * What it does:
 * Many buildings are on several county sites (the Community Resource
 * Centers on up to five). This site gets exactly one Meck Facility page for
 * each: Meck Facility Cards picks the copy (the one most services point to,
 * then one with an address, an image, then dcr, health, parkandrec,
 * wipeoutwaste), and scripts/meck-www-sync.php builds the page from that
 * copy with Meck components, at /facility/ plus the building's name (for
 * example /facility/valerie-c-woodard-community-resource-center). The page
 * is matched by that address, so re-running updates the same page, even if
 * a different copy is picked later; nothing is duplicated. Hub pages and
 * hl.mecknc.gov's landmarks and partner sites (the Ryan White clinics) are
 * left out, as in the cards. Once the pages
 * exist, Meck Facility Cards links to them.
 */

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$list = in_array('--list', $args, TRUE);
$projects = in_array('--include-projects', $args, TRUE);

if (!\Drupal::hasService('meck_facility_cards.source')) {
  echo "Meck Facility Cards is not enabled: drush en meck_facility_cards\n";
  return;
}
$source = \Drupal::service('meck_facility_cards.source');
// Partner sites (Ryan White clinics) get no page: Property map lists them.
$cards = $source->cards([], 0, FALSE, FALSE, [], FALSE, $projects, FALSE);

// The county copy each page is built from, by site.
$by_site = [];
foreach ($cards as $card) {
  $url = (string) ($card['source_url'] ?? '');
  $host = (string) parse_url($url, PHP_URL_HOST);
  $path = (string) parse_url($url, PHP_URL_PATH);
  if ($host === '' || $path === '') {
    echo "- {$card['title']}: no county copy, skipped\n";
    continue;
  }
  $by_site[$host][$path] = $card['title'];
}
ksort($by_site);
$total = array_sum(array_map('count', $by_site));
echo "$total buildings on " . count($by_site) . " county sites:\n";
foreach ($by_site as $host => $paths) {
  echo "  $host: " . count($paths) . "\n";
  if ($list) {
    foreach ($paths as $path => $title) {
      echo "    $title  <=  https://$host$path\n";
    }
  }
}
if ($list) {
  return;
}

$drush = DRUPAL_ROOT . '/../vendor/bin/drush';
$sync = DRUPAL_ROOT . '/../scripts/meck-www-sync.php';
$failed = [];
foreach ($by_site as $host => $paths) {
  $command = [
    $drush, 'php:script', $sync, '--',
    '--source=https://' . $host,
    '--types=facility:meck_facility',
    '--path-prefix=/facility',
    '--path-from-title',
    '--only=' . implode(',', array_keys($paths)),
  ];
  if ($dry) {
    $command[] = '--dry-run';
  }
  echo "\n== $host\n";
  passthru(implode(' ', array_map('escapeshellarg', $command)), $code);
  if ($code !== 0) {
    $failed[] = $host;
  }
}
echo $failed ? "\nFailed: " . implode(', ', $failed) . "\n" : "\nDone.\n";
