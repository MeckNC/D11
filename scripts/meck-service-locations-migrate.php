<?php

/**
 * @file
 * Copies each Meck Service's old Facility links into "Where is this offered".
 *
 * Usage (each county site; dry run unless --apply):
 *   drush php:script scripts/meck-service-locations-migrate.php
 *   drush php:script scripts/meck-service-locations-migrate.php -- --apply.
 *
 * For every Meck Service with Facility (field_service_facility) set and no
 * locations yet, each facility is matched to the shared facility list (Meck
 * Listing Filter's "facilities"): by page address, else by name. Matches
 * use the main copy of a building that has copies on several sites.
 * Unmatched facilities are listed and kept as they are (their address and
 * name are stored, so nothing is lost). The old field is left untouched.
 */

use Drupal\meck_service_locations\FacilityOptions;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$options = \Drupal::service('meck_service_locations.facilities')->all();
$by_title = [];
foreach ($options as $key => $facility) {
  $by_title[mb_strtolower($facility['title'])] ??= $key;
}
$nodes = \Drupal::entityTypeManager()->getStorage('node');
$ids = $nodes->getQuery()->accessCheck(FALSE)->condition('type', 'meck_service')->exists('field_service_facility')->execute();
$changed = 0;
foreach ($nodes->loadMultiple($ids) as $node) {
  if (!$node->hasField('field_meck_locations') || !$node->get('field_meck_locations')->isEmpty()) {
    continue;
  }
  $items = [];
  foreach ($node->get('field_service_facility') as $ref) {
    $facility = $ref->entity;
    if (!$facility) {
      continue;
    }
    $url = $facility->toUrl('canonical', ['absolute' => TRUE])->toString();
    $key = FacilityOptions::key($url);
    $title = (string) $facility->label();
    if (!isset($options[$key])) {
      $match = $by_title[mb_strtolower($title)] ?? NULL;
      if ($match !== NULL) {
        $key = $match;
      }
      else {
        echo "not in the list (kept as is): {$node->label()} -> $title ($url)\n";
      }
    }
    $items[] = [
      'key' => $key,
      'title' => $options[$key]['title'] ?? $title,
      'url' => $options[$key]['url'] ?? $url,
      'note' => '',
    ];
  }
  if (!$items) {
    continue;
  }
  echo "{$node->label()}: " . implode(', ', array_column($items, 'title')) . "\n";
  $changed++;
  if ($apply) {
    $node->set('field_meck_locations', $items);
    $node->setSyncing(TRUE);
    $node->save();
  }
}
echo $apply ? "Saved $changed services.\n" : "$changed services would change. Dry run: add --apply.\n";
