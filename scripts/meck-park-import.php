<?php

/**
 * @file
 * Makes the Meck Park pages from the park map list and the county GIS.
 *
 * Usage (parkandrec only; dry run unless --apply):
 *   drush php:script scripts/meck-park-import.php
 *   drush php:script scripts/meck-park-import.php -- --apply
 *
 * Options:
 *   --apply              Save. Without it, lists what each page would get.
 *   --include-parkland   Also the parks the map marks "parkland without
 *                        facilities" (left out by default).
 *   --file=PATH          Another list (default scripts/data/park-regions.csv).
 *
 * For each park on the Park and Rec park map (scripts/data/park-regions.csv:
 * 159 parks with facilities; Jeff Adams Tennis Center and Southview are built
 * later as their own pages), it reads the county's Park Locations GIS layer
 * and makes a Draft Meck Park with: the title (the longer of the two names),
 * region, park type, address, map location, hours, a "Make a Reservation"
 * button where
 * the layer marks reservable facilities, and the amenities from the layer's
 * flags. See Drupal\meck_park\ParkImport for the rules. Photos are left for
 * editors (from the DAM).
 *
 * Running it again changes no page an editor has filled in: an existing
 * page (same title) only gets fields that are still empty and amenities it
 * does not have yet; nothing is removed. New pages are Drafts, unpublished,
 * so visitors and Park Search see nothing until an editor publishes them.
 */

use Drupal\meck_park\ParkImport;
use Drupal\meck_park\ParkTerms;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$parkland = in_array('--include-parkland', $args, TRUE);
$file = DRUPAL_ROOT . '/../scripts/data/park-regions.csv';
foreach ($args as $arg) {
  if (str_starts_with($arg, '--file=')) {
    $file = substr($arg, 7);
  }
}

$etm = \Drupal::entityTypeManager();
if (!$etm->getStorage('node_type')->load('meck_park') || !class_exists(ParkImport::class)) {
  echo "No Meck Park here: run this on parkandrec (drush en meck_park).\n";
  return;
}
$list = ParkImport::readList($file);
if (!$list) {
  echo "Cannot read the park list: $file\n";
  return;
}

// The county layer: every park, with its point in latitude and longitude.
try {
  $response = \Drupal::httpClient()->get(ParkImport::GIS_URL, [
    'query' => [
      'where' => '1=1',
      'outFields' => '*',
      'outSR' => 4326,
      'returnGeometry' => 'true',
      'f' => 'json',
    ],
    'timeout' => 60,
  ]);
  $data = json_decode((string) $response->getBody(), TRUE);
}
catch (\Throwable $e) {
  echo 'Could not read the county GIS layer: ' . $e->getMessage() . "\n";
  return;
}
$features = (array) ($data['features'] ?? []);
if (!$features) {
  echo "The county GIS layer returned no parks; nothing done.\n";
  return;
}
$plan = ParkImport::plan($list, $features, !$parkland);
echo count($features) . ' places in the county layer; ' . count($plan['parks']) . ' parks to make'
  . ($parkland ? '' : ' (parkland without facilities left out)') . ".\n";
if ($plan['unmatched']) {
  echo 'Not in the county layer (no page made): ' . implode(', ', $plan['unmatched']) . "\n";
}

// Terms: amenities and regions (added if missing).
if ($apply) {
  ParkTerms::seed($etm);
}
$terms = $etm->getStorage('taxonomy_term');
$term_id = static function (string $vid, string $name) use ($terms): int {
  $found = $terms->loadByProperties(['vid' => $vid, 'name' => $name]);
  return $found ? (int) reset($found)->id() : 0;
};

$nodes = $etm->getStorage('node');
$existing = [];
foreach ($nodes->loadMultiple($nodes->getQuery()->accessCheck(FALSE)->condition('type', 'meck_park')->execute()) as $node) {
  $existing[ParkImport::norm((string) $node->label())] = $node;
}

$made = 0;
$updated = 0;
$counts = [];
foreach ($plan['parks'] as $park) {
  foreach ($park['amenities'] as $amenity) {
    $counts[$amenity] = ($counts[$amenity] ?? 0) + 1;
  }
  $node = $existing[ParkImport::norm($park['title'])] ?? $existing[ParkImport::norm($park['list_name'])] ?? NULL;
  $line = sprintf(
    '%s %s [%s, %s] %s | %s | %s | %d amenities%s',
    $node ? '~' : '+',
    $park['title'],
    $park['region'],
    $park['type'],
    $park['address'] ? $park['address']['address_line1'] . ', ' . $park['address']['locality'] : 'no address',
    $park['location'] ?: 'no location',
    $park['hours'] ?: 'no hours',
    count($park['amenities']),
    $park['reserve'] ? ' | reservations' : '',
  );
  echo $line . "\n";
  if (!$apply) {
    continue;
  }
  $is_new = $node === NULL;
  if ($is_new) {
    $node = $nodes->create(['type' => 'meck_park', 'title' => $park['title'], 'status' => 0, 'uid' => 1]);
    if ($node->hasField('moderation_state')) {
      $node->set('moderation_state', 'draft');
    }
  }
  $fill = static function (string $field, mixed $value) use ($node): void {
    if ($value !== NULL && $value !== '' && $node->hasField($field) && $node->get($field)->isEmpty()) {
      $node->set($field, $value);
    }
  };
  $fill('field_park_region', $term_id('meck_park_region', $park['region']) ?: NULL);
  $fill('field_park_type', $term_id('meck_park_type', $park['type']) ?: NULL);
  $fill('field_address', $park['address']);
  $fill('field_location', $park['location']);
  $fill('field_park_hours', $park['hours']);
  $fill('field_park_reserve', $park['reserve']);
  if ($node->hasField('field_park_amenities')) {
    $have = array_map('intval', array_column($node->get('field_park_amenities')->getValue(), 'target_id'));
    foreach ($park['amenities'] as $amenity) {
      $id = $term_id('meck_park_amenity', $amenity);
      if ($id && !in_array($id, $have, TRUE)) {
        $node->get('field_park_amenities')->appendItem(['target_id' => $id]);
        $have[] = $id;
      }
    }
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('From the Park and Rec park map and the county GIS Park Locations layer (scripts/meck-park-import.php).');
  $node->setRevisionUserId(1);
  $node->save();
  $is_new ? $made++ : $updated++;
}

arsort($counts);
echo "\nAmenities (parks): ";
echo implode(', ', array_map(static fn(string $n, int $c): string => "$n $c", array_keys($counts), $counts)) . "\n";
echo $apply
  ? "Done: $made Draft park page(s) made, $updated existing page(s) filled in.\n"
  : "Nothing changed. Run again with -- --apply to make the pages (as Drafts).\n";
