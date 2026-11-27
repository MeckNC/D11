<?php

/**
 * @file
 * Moves Meck Service pages onto the shared lists (approved mapping only).
 *
 * Usage (each county site, after www's lists are saved and this site has
 * loaded them; dry run unless --apply):
 *   drush php:script scripts/meck-service-taxonomy.php -- --mapping=terms.csv
 *   drush php:script scripts/meck-service-taxonomy.php --
 *     --mapping=terms.csv --apply.
 *
 * The mapping is the approved sheet from meck-service-terms-report.php:
 * columns list, old_term and new_key (other columns are ignored; rows are
 * matched by term name, so one combined sheet serves every site; an empty
 * new_key means "drop this tag").
 *
 * Steps (all at once with --apply):
 * 1. Works out every Meck Service's new Department, Categories and
 *    Audiences from the mapping, and stops if a term in use is missing from
 *    the sheet (unless --drop-unmapped) or a key is not in the lists.
 * 2. Points field_department, field_service_type and field_user_type on
 *    Meck Service at meck_department, meck_service_category and
 *    meck_audience, and lets field_user_type hold several values.
 * 3. Saves each service with its new tags (no new revision, no moderation
 *    change). Field names stay the same, so the search index keeps working;
 *    saved services are re-sent to the index as usual.
 *
 * Old Service type pages and the old vocabularies are left as they are.
 */

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);
$drop = in_array('--drop-unmapped', $args, TRUE);
$file = '';
foreach ($args as $arg) {
  if (str_starts_with($arg, '--mapping=')) {
    $file = substr($arg, 10);
  }
}
if ($file === '' || !is_readable($file)) {
  echo "Give the approved mapping: --mapping=terms.csv\n";
  return;
}

$fields = [
  'field_department' => ['departments', 'meck_department'],
  'field_service_type' => ['categories', 'meck_service_category'],
  'field_user_type' => ['audiences', 'meck_audience'],
];
$etm = \Drupal::entityTypeManager();
$terms = $etm->getStorage('taxonomy_term');
$sync = \Drupal::service('meck_service_categories.sync');

// The mapping: list => lower-case old term name => new key ('' = drop).
$mapping = [];
$handle = fopen($file, 'r');
$header = array_map('trim', (array) fgetcsv($handle));
$col = array_flip($header);
foreach (['list', 'old_term', 'new_key'] as $needed) {
  if (!isset($col[$needed])) {
    echo "The mapping needs the columns list, old_term and new_key.\n";
    return;
  }
}
while (($row = fgetcsv($handle)) !== FALSE) {
  $list = trim((string) ($row[$col['list']] ?? ''));
  $name = mb_strtolower(trim((string) ($row[$col['old_term']] ?? '')));
  if ($list !== '' && $name !== '') {
    $mapping[$list][$name] = trim((string) ($row[$col['new_key']] ?? ''));
  }
}
fclose($handle);

// New term IDs by key, from this site's copies of the shared lists.
$new = [];
foreach ($fields as [$list, $vid]) {
  foreach ($terms->loadByProperties(['vid' => $vid]) as $term) {
    $new[$list][(string) $term->get('field_meck_key')->value] = (int) $term->id();
  }
}

$nodes = $etm->getStorage('node');
$ids = $nodes->getQuery()->accessCheck(FALSE)->condition('type', 'meck_service')->execute();
$plan = [];
$problems = [];
foreach (array_chunk(array_values($ids), 200) as $chunk) {
  foreach ($nodes->loadMultiple($chunk) as $node) {
    foreach ($fields as $field => [$list, $vid]) {
      if (!$node->hasField($field)) {
        continue;
      }
      $values = [];
      foreach ($node->get($field) as $item) {
        $term = $item->entity;
        if (!$term) {
          continue;
        }
        if ($term->bundle() === $vid) {
          // Already on the shared list.
          $values[] = (int) $term->id();
          continue;
        }
        $name = mb_strtolower(trim((string) $term->label()));
        if (!array_key_exists($name, $mapping[$list] ?? [])) {
          $problems["$list: \"{$term->label()}\" is not in the mapping"] = TRUE;
          continue;
        }
        $key = $mapping[$list][$name];
        if ($key === '') {
          continue;
        }
        if (!isset($new[$list][$key])) {
          $problems["$list: key \"$key\" is not in this site's copy of the lists (Load now first?)"] = TRUE;
          continue;
        }
        $values[] = $new[$list][$key];
      }
      $values = array_values(array_unique($values));
      if ($field === 'field_department') {
        $values = array_slice($values, 0, 1);
        if (!$values && ($default = $sync->siteDepartmentTerm())) {
          $values = [$default];
        }
      }
      $plan[(int) $node->id()][$field] = $values;
    }
  }
  $nodes->resetCache($chunk);
}

echo count($plan) . " Meck Service pages.\n";
foreach (array_keys($problems) as $problem) {
  echo "PROBLEM $problem\n";
}
if ($problems && !$drop) {
  echo "Stopped: fix the mapping, or add --drop-unmapped to drop those tags.\n";
  return;
}
if (!$apply) {
  echo "Dry run: nothing changed. Add --apply to make the changes.\n";
  return;
}

// Point the fields at the shared vocabularies.
foreach ($fields as $field => [$list, $vid]) {
  $config = $etm->getStorage('field_config')->load("node.meck_service.$field");
  if (!$config) {
    echo "MISSING node.meck_service.$field\n";
    continue;
  }
  $handler = (array) $config->getSetting('handler_settings');
  $handler['target_bundles'] = [$vid => $vid];
  $handler['auto_create'] = FALSE;
  $config->setSetting('handler_settings', $handler);
  $config->save();
  echo "field $field now uses $vid\n";
}
$storage = $etm->getStorage('field_storage_config')->load('node.field_user_type');
if ($storage && $storage->getCardinality() === 1) {
  $storage->setCardinality(-1)->save();
  echo "field_user_type now takes several audiences\n";
}

$saved = 0;
foreach (array_chunk(array_keys($plan), 100, TRUE) as $chunk) {
  foreach ($nodes->loadMultiple($chunk) as $id => $node) {
    foreach ($plan[$id] as $field => $values) {
      $node->set($field, $values);
    }
    $node->setSyncing(TRUE);
    $node->save();
    $saved++;
  }
  $nodes->resetCache($chunk);
}
echo "Saved $saved services. Run drush cr.\n";
