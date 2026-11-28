<?php

/**
 * @file
 * Adds the shared service keys and locations to the content search index.
 *
 * Usage (Stage first; dry run unless --apply):
 *   drush php:script scripts/meck-service-index-fields.php
 *   drush php:script scripts/meck-service-index-fields.php -- --apply
 *
 * Options:
 *   --apply        Add the fields and queue every service to be re-indexed.
 *                  Without it, only prints what would change.
 *   --production   Needed to run with --apply on the production
 *                  environment (approved for Stage first; production only
 *                  after testing there).
 *   --index=ID     The index (default: content).
 *
 * What it adds (index fields read by Meck Services Cards and the services
 * listing filter):
 *   meck_category_key    field_service_type » term » field_meck_key
 *   meck_audience_key    field_user_type » term » field_meck_key
 *   meck_location_key    field_meck_locations » key ("online" or the
 *                        facility page's address)
 *   meck_location_title  field_meck_locations » title
 * All are plain strings, so Solr's existing dynamic fields hold them: no
 * schema change, no server change. Nothing else in the index changes: other
 * fields, processors and the server are left as they are. A field that is
 * already there is left alone, so running it again changes nothing.
 *
 * A field whose source is not on this site yet is skipped with the reason:
 * the category and audience keys need scripts/meck-service-taxonomy.php
 * --apply first (Meck Service fields pointing at the shared lists); the
 * locations need Meck Service Locations.
 *
 * With --apply, every Meck Service and Service page on this site is queued
 * to be re-indexed (cron sends them in batches; drush sapi-i sends them
 * now). To undo, remove the four fields from the index (Configuration >
 * Search and metadata > Search API > the index > Fields).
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

$wanted = [
  'meck_category_key' => ['Service category » shared key', 'field_service_type:entity:field_meck_key', 'scripts/meck-service-taxonomy.php --apply (Categories on the shared list)'],
  'meck_audience_key' => ['Audience » shared key', 'field_user_type:entity:field_meck_key', 'scripts/meck-service-taxonomy.php --apply (Audiences on the shared list)'],
  'meck_location_key' => ['Where offered » key', 'field_meck_locations:key', 'drush en meck_service_locations'],
  'meck_location_title' => ['Where offered » name', 'field_meck_locations:title', 'drush en meck_service_locations'],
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
  echo "Nothing changed. Run again with -- --apply to add " . count($add) . " field(s) and re-index this site's services.\n";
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

// Queue this site's services for re-indexing (only services, not all content).
$bundles = array_filter(['meck_service', 'service'], static fn(string $b): bool => (bool) \Drupal::entityTypeManager()->getStorage('node_type')->load($b));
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
echo "Added " . count($add) . " field(s) to '$index_id'; $queued service(s) queued to re-index (cron, or drush sapi-i $index_id now).\n";
