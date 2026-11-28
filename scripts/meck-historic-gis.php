<?php

/**
 * @file
 * Adds county GIS details to the Meck Historic Property pages (hl only).
 *
 * Usage (dry run unless --apply):
 *   drush php:script scripts/meck-historic-gis.php
 *   drush php:script scripts/meck-historic-gis.php -- --apply.
 *
 * Options:
 *   --apply        Save. Without it, lists what each page would get.
 *   --file=PATH    Read a saved copy of the layer (the JSON the query below
 *                  returns) instead of the county server.
 *
 * The pages come from hl.mecknc.gov (scripts/meck-www-sync.php with the
 * historic property options), with Region from the live site's area and
 * Property type from its categories. This script never makes or removes a
 * page. For each page it finds the landmark in the county's Local Historic
 * Property layer (by name, then by street address) and fills only empty
 * fields:
 *   Neighborhood   the layer's location, spelling fixed; left empty when it
 *                  is just "Charlotte", a street address or the same as
 *                  the page's Region
 *   Property type  only when the page has none: the layer's type sorted
 *                  into hl.mecknc.gov's ten types (Drupal\
 *                  meck_historic_property_cards\HistoricGis::TYPES)
 *   Year built, Architectural style, Designation date, Map location
 * Nothing an editor filled in is changed. Pages keep their moderation
 * state; changed pages get a new revision. At the end it lists the pages it
 * could not find in the layer and the layer's landmarks with no page.
 */

use Drupal\meck_historic_property_cards\HistoricGis;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$file = '';
foreach ($args as $arg) {
  if (str_starts_with($arg, '--file=')) {
    $file = substr($arg, 7);
  }
}

$etm = \Drupal::entityTypeManager();
if (!$etm->getStorage('node_type')->load('meck_historic_property') || !class_exists(HistoricGis::class)) {
  echo "No Meck Historic Property here: run this on hl.\n";
  return;
}
$nodes = $etm->getStorage('node');
$field_defs = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'meck_historic_property');
if (!isset($field_defs['field_historic_neighborhood'])) {
  echo "No Neighborhood field yet: run scripts/meck-historic-property-config.php first.\n";
  return;
}

// The county layer, every row (one per parcel), in pages.
$features = [];
if ($file !== '') {
  $data = json_decode((string) @file_get_contents($file), TRUE);
  $features = (array) ($data['features'] ?? []);
}
else {
  $offset = 0;
  try {
    do {
      $response = \Drupal::httpClient()->get(HistoricGis::GIS_URL, [
        'query' => [
          'where' => '1=1',
          'outFields' => HistoricGis::FIELDS,
          'returnGeometry' => 'false',
          'orderByFields' => 'objectid',
          'resultOffset' => $offset,
          'resultRecordCount' => 1000,
          'f' => 'json',
        ],
        'timeout' => 60,
      ]);
      $data = json_decode((string) $response->getBody(), TRUE);
      $page = (array) ($data['features'] ?? []);
      $features = array_merge($features, $page);
      $offset += count($page);
    } while (!empty($data['exceededTransferLimit']) && $page);
  }
  catch (\Throwable $e) {
    echo 'Could not read the county GIS layer: ' . $e->getMessage() . "\n";
    return;
  }
}
if (!$features) {
  echo "The county GIS layer returned nothing; nothing done.\n";
  return;
}
$index = HistoricGis::index($features);
echo count($features) . ' rows in the county layer, ' . count($index['records']) . " landmarks.\n";

$terms = $etm->getStorage('taxonomy_term');
$term_id = static function (string $vid, string $name) use ($terms, $apply): int {
  $found = $terms->loadByProperties(['vid' => $vid, 'name' => $name]);
  if ($found) {
    return (int) reset($found)->id();
  }
  if (!$apply) {
    return -1;
  }
  $term = $terms->create(['vid' => $vid, 'name' => $name]);
  $term->save();
  return (int) $term->id();
};
$label = static function ($node, string $field): string {
  $entity = $node->hasField($field) ? $node->get($field)->entity : NULL;
  return $entity ? (string) $entity->label() : '';
};

$used = [];
$unmatched = [];
$changed = 0;
$counts = [];
$ids = $nodes->getQuery()->accessCheck(FALSE)->condition('type', 'meck_historic_property')->sort('title')->execute();
foreach ($ids as $nid) {
  // The latest revision, so a draft in progress is never lost.
  $node = $nodes->loadRevision($nodes->getLatestRevisionId($nid)) ?? $nodes->load($nid);
  $title = (string) $node->label();
  $line1 = $node->hasField('field_address') && !$node->get('field_address')->isEmpty() ? (string) $node->get('field_address')->address_line1 : '';
  $record = HistoricGis::match($index, $title, $line1);
  if (!$record) {
    $unmatched[] = $title;
    continue;
  }
  $used[HistoricGis::norm((string) $record['name'])] = TRUE;

  $region = $label($node, 'field_historic_area');
  $set = [];
  $empty = static fn(string $field): bool => $node->hasField($field) && $node->get($field)->isEmpty();
  if ($empty('field_historic_neighborhood') && ($hood = HistoricGis::neighborhood($record, $region)) !== '') {
    $set['field_historic_neighborhood'] = ['name' => $hood, 'vid' => 'meck_historic_neighborhood'];
  }
  if ($empty('field_historic_property_type') && ($type = HistoricGis::type($record)) !== '') {
    $set['field_historic_property_type'] = ['name' => $type, 'vid' => 'meck_historic_property_type'];
  }
  foreach ([
    'field_year_built' => HistoricGis::year($record),
    'field_architectural_style' => HistoricGis::style($record),
    'field_designation_date' => HistoricGis::designationDate($record),
    'field_location' => HistoricGis::location($record),
  ] as $field => $value) {
    if ($value !== '' && $empty($field)) {
      $set[$field] = $value;
    }
  }
  if (!$set) {
    continue;
  }
  $changed++;
  $show = [];
  foreach ($set as $field => $value) {
    $counts[$field] = ($counts[$field] ?? 0) + 1;
    $show[] = str_replace('field_', '', $field) . ': ' . (is_array($value) ? $value['name'] : $value);
  }
  echo "~ $title [" . ($region ?: 'no region') . '] ' . implode(' | ', $show) . "\n";
  if (!$apply) {
    continue;
  }
  foreach ($set as $field => $value) {
    $node->set($field, is_array($value) ? ['target_id' => $term_id($value['vid'], $value['name'])] : $value);
  }
  $node->setNewRevision(TRUE);
  if (method_exists($node, 'setRevisionLogMessage')) {
    $node->setRevisionLogMessage('County GIS details (scripts/meck-historic-gis.php)');
  }
  $node->save();
}

$left = [];
foreach ($index['records'] as $key => $record) {
  if (empty($used[$key]) && !preg_match('/demolish/i', (string) ($record['designation_status'] ?? ''))) {
    $left[] = (string) $record['name'];
  }
}
sort($left);
echo "\n" . count($ids) . ' pages: ' . $changed . ' ' . ($apply ? 'updated' : 'would be updated') . ', '
  . (count($ids) - count($unmatched)) . " found in the county layer.\n";
foreach ($counts as $field => $n) {
  echo '  ' . str_replace('field_', '', $field) . ": $n\n";
}
if ($unmatched) {
  echo "\nPages not found in the county layer (" . count($unmatched) . "; nothing added):\n  " . implode("\n  ", $unmatched) . "\n";
}
if ($left) {
  echo "\nLandmarks in the county layer with no page here (" . count($left) . "; no page made):\n  " . implode("\n  ", $left) . "\n";
}
echo $apply ? "Done. Run drush cr.\n" : "Dry run: nothing saved. Add -- --apply to save.\n";
