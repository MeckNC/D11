<?php

/**
 * @file
 * Sets each Meck Park's region from the Park and Rec park map list.
 *
 * Usage (parkandrec only; dry run unless --apply):
 *   drush php:script scripts/meck-park-regions.php
 *   drush php:script scripts/meck-park-regions.php -- --apply
 *   drush php:script scripts/meck-park-regions.php -- --create-missing --apply
 *
 * Options:
 *   --apply           Save the changes. Without it, only lists them.
 *   --create-missing  Also make a Draft Meck Park (title and region only,
 *                     unpublished) for each listed park that has no page.
 *   --skip-parkland   Leave out the parks the map marks "parkland without
 *                     facilities" (no page made for them).
 *   --file=PATH       Another list (default: scripts/data/park-regions.csv).
 *
 * The list (scripts/data/park-regions.csv) is the "Mecklenburg County Park
 * and Recreation" park map, MCPR-Park-Map-WEB.pdf in the DAM: 203 parks in
 * the North (77), Central (68) and South (58) regions, with their map number
 * and whether the map marks them "parkland without facilities".
 *
 * Parks are matched by name, ignoring case, punctuation, "&" or "and", and
 * spacing (so "R.C. Bradford Park" matches "RC Bradford Park"). A region
 * term (North, Central, South) is added to Park regions if missing. A park
 * already in its listed region is left alone. Pages are saved as a new
 * revision with a log message; their published state does not change.
 * Parks that match nothing, and listed parks with no page, are listed so
 * they can be checked by hand.
 */

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$create = in_array('--create-missing', $args, TRUE);
$skip_parkland = in_array('--skip-parkland', $args, TRUE);
$file = DRUPAL_ROOT . '/../scripts/data/park-regions.csv';
foreach ($args as $arg) {
  if (str_starts_with($arg, '--file=')) {
    $file = substr($arg, 7);
  }
}

$etm = \Drupal::entityTypeManager();
if (!$etm->getStorage('node_type')->load('meck_park')) {
  echo "No Meck Park content type here: run this on parkandrec (drush en meck_park).\n";
  return;
}
if (!is_readable($file) || !($handle = fopen($file, 'r'))) {
  echo "Cannot read the list: $file\n";
  return;
}

$norm = static function (string $name): string {
  $name = mb_strtolower(html_entity_decode($name, ENT_QUOTES));
  $name = str_replace('&', ' and ', $name);
  // "R.C." and "RC", "Peoples" and "People's" are the same.
  $name = preg_replace("/[.'\x{2019}]/u", '', $name);
  $name = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name);
  return trim(preg_replace('/\s+/', ' ', $name));
};

// The list: normalized name => [name, region].
$header = fgetcsv($handle);
$list = [];
while (($row = fgetcsv($handle)) !== FALSE) {
  $row = array_combine($header, array_pad($row, count($header), ''));
  $name = trim((string) $row['name']);
  $region = trim((string) $row['region']);
  if ($skip_parkland && strtolower(trim((string) ($row['parkland_only'] ?? ''))) === 'yes') {
    continue;
  }
  if ($name !== '' && $region !== '') {
    $list[$norm($name)] = [$name, $region];
  }
}
fclose($handle);
echo count($list) . ' parks in the list' . ($skip_parkland ? ' (parkland without facilities left out)' : '') . ".\n";

// Region terms, added if missing.
$terms = $etm->getStorage('taxonomy_term');
$region_ids = [];
foreach (array_unique(array_column($list, 1)) as $region) {
  $found = $terms->loadByProperties(['vid' => 'meck_park_region', 'name' => $region]);
  if ($found) {
    $region_ids[$region] = (int) reset($found)->id();
  }
  elseif ($apply) {
    $term = $terms->create(['vid' => 'meck_park_region', 'name' => $region]);
    $term->save();
    $region_ids[$region] = (int) $term->id();
    echo "+ Added the region $region.\n";
  }
  else {
    $region_ids[$region] = 0;
    echo "+ Would add the region $region.\n";
  }
}

$nodes = $etm->getStorage('node');
$ids = $nodes->getQuery()->accessCheck(FALSE)->condition('type', 'meck_park')->execute();
$matched = [];
$changed = 0;
$unmatched = [];
foreach ($nodes->loadMultiple($ids) as $park) {
  $key = $norm((string) $park->label());
  if (!isset($list[$key])) {
    $unmatched[] = $park->label() . ' (node ' . $park->id() . ')';
    continue;
  }
  $matched[$key] = TRUE;
  [, $region] = $list[$key];
  $current = $park->get('field_park_region')->target_id;
  if ($current && (int) $current === $region_ids[$region]) {
    continue;
  }
  $changed++;
  echo ($apply ? '= ' : '~ ') . $park->label() . ": $region\n";
  if ($apply) {
    $park->set('field_park_region', $region_ids[$region]);
    $park->setNewRevision(TRUE);
    $park->setRevisionLogMessage("Region: $region (Park and Rec park map, scripts/meck-park-regions.php).");
    $park->setRevisionUserId(1);
    $park->save();
  }
}

$missing = array_diff_key($list, $matched);
$created = 0;
if ($create && $missing) {
  foreach ($missing as [$name, $region]) {
    echo ($apply ? '+ Draft: ' : '+ Would make a draft: ') . "$name ($region)\n";
    if ($apply) {
      $park = $nodes->create([
        'type' => 'meck_park',
        'title' => $name,
        'status' => 0,
        'field_park_region' => $region_ids[$region],
        'uid' => 1,
      ]);
      if ($park->hasField('moderation_state')) {
        $park->set('moderation_state', 'draft');
      }
      $park->save();
      $created++;
    }
  }
}

echo "\n" . count($ids) . " Meck Park page(s); $changed region(s) " . ($apply ? 'set' : 'to set') . ".\n";
if ($unmatched) {
  echo count($unmatched) . " page(s) not in the list (check the name by hand):\n  " . implode("\n  ", $unmatched) . "\n";
}
if ($missing && !$create) {
  echo count($missing) . " listed park(s) have no page here:\n  " . implode("\n  ", array_column($missing, 0)) . "\n";
  echo "Add -- --create-missing to make Draft pages for them.\n";
}
if ($created) {
  echo "$created Draft page(s) made.\n";
}
if (!$apply) {
  echo "Nothing changed. Run again with -- --apply to save.\n";
}
