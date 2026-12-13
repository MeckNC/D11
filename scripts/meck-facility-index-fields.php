<?php

/**
 * @file
 * Adds facility Amenities and Region names to the content search index.
 *
 * Usage (Stage first; dry run unless --apply):
 *   drush php:script scripts/meck-facility-index-fields.php
 *   drush php:script scripts/meck-facility-index-fields.php -- --apply
 *
 * Options:
 *   --apply        Add the fields and queue every facility to be re-indexed.
 *                  Without it, only prints what would change.
 *   --production   Needed to run with --apply on the production
 *                  environment (approved for Stage first; production only
 *                  after testing there).
 *   --index=ID     The index (default: content).
 *
 * What it adds (index fields read by Meck Facility Listing and the
 * facilities listing filter, meck_facility_cards 1.3.0):
 *   meck_amenity_name  field_facility_amenities » term » name
 *   meck_region_name   field_facility_region » term » name
 * Names, not keys, so Park amenities (Park and Recreation's own list) are
 * filterable too; www's shared options have the same name on every site.
 * Both are plain strings, so Solr's existing dynamic fields hold them: no
 * schema change, no server change. Nothing else in the index changes. A
 * field already there is left alone, so running it again changes nothing.
 *
 * A field whose source is not on this site yet is skipped with the reason
 * (the facility fields come with meck_service_categories 1.1.0: drush updb).
 *
 * Every site writes its own facilities into the shared index, so run it on
 * each site whose facilities should be filterable (the index config is per
 * site). With --apply, this site's Meck Facility pages are queued to be
 * re-indexed (cron sends them; drush sapi-i sends them now). To undo,
 * remove the two fields from the index (Configuration > Search and
 * metadata > Search API > the index > Fields).
 */

use Drupal\search_api\Entity\Index;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$production = in_array('--production', $args, TRUE);
$index_id = 'content';
foreach ($args as $arg) {
  if (str_starts_with($arg, '--index=')) {
    $index_id = substr($arg, 8);
  }
}

$environment = strtolower((string) getenv('AH_SITE_ENVIRONMENT'));
if ($apply && preg_match('/^(prod|production|\d*live)$/', $environment) && !$production) {
  echo "This is production. Approved for Stage first: run it there, test, then add --production here.\n";
  return;
}

$index = Index::load($index_id);
if (!$index) {
  echo "No search index '$index_id' on this site.\n";
  return;
}
if (!$index->isValidDatasource('entity:node')) {
  echo "Index '$index_id' does not index content (entity:node).\n";
  return;
}

$needs = 'drush updb (meck_service_categories 1.1.0 adds the facility fields)';
$wanted = [
  'meck_amenity_name' => ['Facility amenities » name', 'field_facility_amenities:entity:name', $needs],
  'meck_region_name' => ['Facility region » name', 'field_facility_region:entity:name', $needs],
];

$helper = \Drupal::service('search_api.fields_helper');
$properties = $index->getPropertyDefinitions('entity:node');
$add = [];
foreach ($wanted as $id => [$label, $path, $needs]) {
  $existing = $index->getField($id);
  if ($existing) {
    $same = $existing->getPropertyPath() === $path && $existing->getDatasourceId() === 'entity:node';
    echo $same ? "= $id is already in the index.\n" : "! $id is in the index with another source ({$existing->getPropertyPath()}); left alone.\n";
    continue;
  }
  if (!$helper->retrieveNestedProperty($properties, $path)) {
    echo "- $id skipped: $path is not on this site yet. First: $needs.\n";
    continue;
  }
  $add[$id] = [$label, $path];
  echo "+ $id ($label): $path, string\n";
}

if (!$add) {
  echo "Nothing to add.\n";
  return;
}
if (!$apply) {
  echo "Nothing changed. Run again with -- --apply to add " . count($add) . " field(s) and re-index this site's facilities.\n";
  return;
}

foreach ($add as $id => [$label, $path]) {
  $field = $helper->createField($index, $id, [
    'label' => $label,
    'type' => 'string',
    'datasource_id' => 'entity:node',
    'property_path' => $path,
  ]);
  $index->addField($field);
}
$index->save();

// Queue this site's facilities for re-indexing (only facilities).
$bundles = array_filter(['meck_facility'], static fn(string $b): bool => (bool) \Drupal::entityTypeManager()->getStorage('node_type')->load($b));
$queued = 0;
if ($bundles) {
  $nids = \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', $bundles, 'IN')->execute();
  $languages = array_keys(\Drupal::languageManager()->getLanguages());
  foreach (array_chunk(array_values($nids), 200) as $chunk) {
    $ids = [];
    foreach ($chunk as $nid) {
      foreach ($languages as $langcode) {
        $ids[] = $nid . ':' . $langcode;
      }
    }
    $index->trackItemsUpdated('entity:node', $ids);
    $queued += count($chunk);
  }
}
echo "Added " . count($add) . " field(s) to '$index_id'; $queued facilit" . ($queued === 1 ? 'y' : 'ies') . " queued to re-index (cron, or drush sapi-i $index_id now).\n";
