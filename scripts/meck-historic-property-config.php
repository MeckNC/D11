<?php

/**
 * @file
 * Adds the Meck Historic Property content type's config without a full import.
 *
 * Usage:
 *   drush php:script scripts/meck-historic-property-config.php
 *   drush php:script scripts/meck-historic-property-config.php -- --dry-run.
 *
 * Creates (or updates) only these items from config/default, in dependency
 * order: the Historic areas and Historic property types vocabularies, the
 * historic fields' storage, the node type, its field instances, the promote
 * override, the form and view displays, and the URL alias pattern; then adds
 * the type to the Editorial workflow. Re-running after an update adds the
 * new fields to a site that already has the type. Nothing else in config/default is read or changed, and
 * no search config is touched (the content index takes every node type).
 */

use Drupal\Core\Config\FileStorage;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);

$dir = DRUPAL_ROOT . '/../config/default';
$source = new FileStorage($dir);
$etm = \Drupal::entityTypeManager();
$cm = \Drupal::service('config.manager');

$fields = [
  'field_address', 'field_details', 'field_exclude_from_search',
  'field_facility_category', 'field_image', 'field_location',
  'field_metatag', 'field_summary', 'layout_builder__layout',
];
// Meck Historic Property's own fields (and their vocabularies).
$own = [
  'field_historic_area', 'field_historic_neighborhood', 'field_historic_property_type',
  'field_designation_status', 'field_designation_date', 'field_year_built',
  'field_architect', 'field_architectural_style', 'field_open_to_public',
];
$names = [
  'taxonomy.vocabulary.meck_historic_area',
  'taxonomy.vocabulary.meck_historic_property_type',
  'taxonomy.vocabulary.meck_historic_neighborhood',
];
foreach ($own as $f) {
  $names[] = "field.storage.node.$f";
}
$names[] = 'node.type.meck_historic_property';
foreach ([...$fields, ...$own] as $f) {
  $names[] = "field.field.node.meck_historic_property.$f";
}
$names[] = 'core.base_field_override.node.meck_historic_property.promote';
$names[] = 'core.entity_form_display.node.meck_historic_property.default';
$names[] = 'core.entity_view_display.node.meck_historic_property.default';
$names[] = 'core.entity_view_display.node.meck_historic_property.teaser';
$names[] = 'pathauto.pattern.historic_property_path';

foreach ($names as $name) {
  $data = $source->read($name);
  if (!$data) {
    echo "MISSING $name\n";
    continue;
  }
  $type = $cm->getEntityTypeIdByName($name);
  $storage = $etm->getStorage($type);
  $id = substr($name, strlen($etm->getDefinition($type)->getConfigPrefix()) + 1);
  $existing = $storage->load($id);
  echo ($existing ? 'update ' : 'create ') . $name . "\n";
  if ($dry) {
    continue;
  }
  if ($existing) {
    $storage->updateFromStorageRecord($existing, $data)->save();
  }
  else {
    $storage->createFromStorageRecord($data)->save();
  }
}

// Editorial workflow: moderate the new type like the other Meck types.
$wf = $etm->getStorage('workflow')->load('editorial');
if ($wf) {
  $plugin = $wf->getTypePlugin();
  if (!$plugin->appliesToEntityTypeAndBundle('node', 'meck_historic_property')) {
    echo "workflow editorial: add meck_historic_property\n";
    if (!$dry) {
      $plugin->addEntityTypeAndBundle('node', 'meck_historic_property');
      $wf->save();
    }
  }
}

echo $dry ? "Dry run: nothing saved.\n" : "Done. Run drush cr.\n";
