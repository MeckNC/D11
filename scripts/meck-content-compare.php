<?php

/**
 * @file
 * Compares this site's content with its live county site.
 *
 *   drush php:script scripts/meck-content-compare.php
 *   drush php:script scripts/meck-content-compare.php -- --source=https://www.mecknc.gov
 *
 * Reads every published node on the live site through its JSON:API (title,
 * address, type) and reports, per live content type: how many live, how
 * many of their addresses exist here (as a page address or a redirect), and
 * the first missing ones. Saves nothing. Writes the full list of missing
 * addresses to /shared/logs/content-compare/<site>.csv when it can.
 *
 * The live site is https://<site key>.mecknc.gov (www for County), from
 * meck_meo_site_key(), except the sites in $live_hosts below (for example
 * countynews is news.mecknc.gov); --source= overrides.
 */

$args = $extra ?? [];
$source = NULL;
foreach ($args as $a) {
  if (str_starts_with($a, '--source=')) {
    $source = rtrim(substr($a, 9), '/');
  }
}
$host = \Drupal::request()->getHost();
$key = function_exists('meck_meo_site_key') ? (string) meck_meo_site_key($host) : '';
// Sites whose live address is not <site key>.mecknc.gov (Mike, Dec. 4, 2026).
// NULL: no live site to compare.
$live_hosts = [
  'countynews' => 'news', 'aq' => 'airquality', 'aud' => 'audit', 'covid19' => 'covid-19',
  'dssmain' => 'dss', 'dss' => 'cfas', 'ele' => 'vote', 'esp2' => 'esp', 'meckeffect' => 'themeckeffect',
  'mswcd' => 'conserve', 'omb' => 'budget', 'photos' => 'media', 'recycle' => 'wipeoutwaste',
  'tao' => 'tax', 'template' => NULL,
  'spe' => 'strategy', 'stormwater' => 'stormwaterservices', 'hub' => NULL, 'qol' => NULL,
];
if (!$source && array_key_exists($key, $live_hosts) && $live_hosts[$key] === NULL) {
  echo "COMPARE $key: no live site (skipped).\n";
  return;
}
$live = $live_hosts[$key] ?? $key;
$source = $source ?: ($live !== '' ? "https://$live.mecknc.gov" : '');
if ($source === '') {
  echo "COMPARE $host: no live site known; pass --source=.\n";
  exit(1);
}
$http = \Drupal::httpClient();
$get = static function (string $url) use ($http): ?array {
  for ($try = 1; $try <= 3; $try++) {
    try {
      $r = $http->get($url, ['timeout' => 60, 'headers' => ['Accept' => 'application/vnd.api+json']]);
      return json_decode((string) $r->getBody(), TRUE) ?: [];
    }
    catch (\Throwable $e) {
      if ($try === 3) {
        return NULL;
      }
      sleep(5 * $try);
    }
  }
  return NULL;
};

$index = $get("$source/jsonapi");
if ($index === NULL) {
  echo "COMPARE " . ($key ?: $host) . ": live site $source did not answer its JSON:API.\n";
  exit(1);
}
$types = [];
foreach (array_keys($index['links'] ?? []) as $res) {
  if (preg_match('/^node--(.+)$/', $res, $m)) {
    $types[] = $m[1];
  }
}

// Local addresses: page aliases, node paths and redirect sources.
$db = \Drupal::database();
$local = [];
foreach ($db->query("SELECT alias FROM {path_alias} WHERE path LIKE '/node/%'")->fetchCol() as $p) {
  $local[strtolower(rtrim($p, '/'))] = TRUE;
}
if ($db->schema()->tableExists('redirect')) {
  foreach ($db->query("SELECT redirect_source__path FROM {redirect}")->fetchCol() as $p) {
    $local['/' . strtolower(trim($p, '/'))] = TRUE;
  }
}
$local_counts = $db->query("SELECT type, COUNT(*) FROM {node_field_data} WHERE status = 1 AND default_langcode = 1 GROUP BY type")->fetchAllKeyed();

$name = $key ?: $host;
$missing_all = [];
$live_total = $found_total = 0;
$lines = [];
foreach ($types as $type) {
  $url = "$source/jsonapi/node/$type?filter[status]=1&sort=drupal_internal__nid&page[limit]=50&fields[node--$type]=title,path";
  $live = $found = 0;
  $missing = [];
  while ($url) {
    $r = $get($url);
    if ($r === NULL) {
      $lines[] = "  $type: live list stopped (site did not answer)";
      break;
    }
    foreach ($r['data'] ?? [] as $n) {
      $live++;
      $alias = (string) ($n['attributes']['path']['alias'] ?? '');
      $p = strtolower(rtrim($alias, '/'));
      if ($p !== '' && isset($local[$p])) {
        $found++;
      }
      else {
        $missing[] = [$type, $alias ?: '(no address)', trim((string) ($n['attributes']['title'] ?? ''))];
      }
    }
    $url = $r['links']['next']['href'] ?? NULL;
  }
  if (!$live) {
    continue;
  }
  $live_total += $live;
  $found_total += $found;
  $missing_all = array_merge($missing_all, $missing);
  $lines[] = sprintf('  %-22s live %4d | here %4d | missing %4d%s', $type, $live, $found, count($missing),
    $missing ? '  e.g. ' . implode(', ', array_map(static fn($m) => $m[1], array_slice($missing, 0, 3))) : '');
}

$local_total = array_sum($local_counts);
echo sprintf("COMPARE %s (%s): live %d published, %d of their addresses here, %d missing; this site has %d published nodes (%s)\n",
  $name, $source, $live_total, $found_total, count($missing_all), $local_total,
  implode(', ', array_map(static fn($t, $c) => "$t $c", array_keys($local_counts), $local_counts)));
foreach ($lines as $l) {
  echo "$l\n";
}

$dir = '/shared/logs/content-compare';
if ((is_dir($dir) || @mkdir($dir, 0775, TRUE)) && ($fh = @fopen("$dir/$name.csv", 'w'))) {
  fputcsv($fh, ['live type', 'live address', 'title']);
  foreach ($missing_all as $m) {
    fputcsv($fh, $m);
  }
  fclose($fh);
}
