<?php

/**
 * @file
 * The term mapping spreadsheet for Meck Service Categories.
 *
 * Usage (on each county site; read only, changes nothing):
 *   drush php:script scripts/meck-service-terms-report.php > terms.csv
 *   drush php:script scripts/meck-service-terms-report.php -- --departments.
 *
 * Lists every Department, Service type and User type term this site's
 * services use, how many services use it, and a suggested shared option
 * (TermMatcher: exact, alias, keyword or likely), with new_key filled in
 * when the match is exact or a known alias. Reviewers check new_key, fix the
 * rest, and the approved sheet goes to scripts/meck-service-taxonomy.php.
 * The sheets of every site can be combined: rows are matched by term name.
 *
 * --departments prints instead a proposed Departments list (key, label,
 * uses) from the department terms in use, "- Cloned" copies merged, to
 * paste into Appearance > Meck Service Categories on www.
 */

use Drupal\meck_service_categories\CategoryLists;
use Drupal\meck_service_categories\TermMatcher;

$args = (array) ($extra ?? []);
$etm = \Drupal::entityTypeManager();
$lists = \Drupal::service('meck_service_categories.lists')->current()['lists'];
$fields = [
  'departments' => 'field_department',
  'categories' => 'field_service_type',
  'audiences' => 'field_user_type',
];
$bundles = ['meck_service', 'service'];
$out = fopen('php://stdout', 'w');

/**
 * Uses per term ID of one field across the service types.
 */
$uses = function (string $field) use ($etm, $bundles): array {
  $counts = [];
  $nodes = $etm->getStorage('node');
  $ids = $nodes->getQuery()->accessCheck(FALSE)->condition('type', $bundles, 'IN')->exists($field)->execute();
  foreach (array_chunk(array_values($ids), 200) as $chunk) {
    foreach ($nodes->loadMultiple($chunk) as $node) {
      if (!$node->hasField($field)) {
        continue;
      }
      foreach ($node->get($field) as $item) {
        if ($item->target_id) {
          $counts[(int) $item->target_id] = ($counts[(int) $item->target_id] ?? 0) + 1;
        }
      }
    }
    $nodes->resetCache($chunk);
  }
  return $counts;
};

if (in_array('--departments', $args, TRUE)) {
  fputcsv($out, ['key', 'label', 'uses']);
  $proposed = [];
  foreach ($uses('field_department') as $tid => $count) {
    $term = $etm->getStorage('taxonomy_term')->load($tid);
    if (!$term) {
      continue;
    }
    $label = trim((string) preg_replace('/\s*-\s*cloned\b.*$/i', '', (string) $term->label()));
    $key = CategoryLists::keyFor($label);
    $proposed[$key] ??= ['label' => $label, 'uses' => 0];
    $proposed[$key]['uses'] += $count;
  }
  ksort($proposed);
  foreach ($proposed as $key => $row) {
    fputcsv($out, [$key, $row['label'], $row['uses']]);
  }
  return;
}

fputcsv($out, [
  'list', 'old_vocabulary', 'old_term', 'uses', 'suggested_key', 'suggested_label', 'confidence', 'new_key',
]);
foreach ($fields as $list => $field) {
  $options = [];
  foreach ((array) ($lists[$list] ?? []) as $option) {
    $options[$option['key']] = $option['label'];
  }
  foreach ($uses($field) as $tid => $count) {
    $term = $etm->getStorage('taxonomy_term')->load($tid);
    if (!$term) {
      continue;
    }
    $match = TermMatcher::suggest($list, (string) $term->label(), $options);
    fputcsv($out, [
      $list,
      $term->bundle(),
      (string) $term->label(),
      $count,
      $match['key'],
      $options[$match['key']] ?? '',
      $match['confidence'],
      in_array($match['confidence'], ['exact', 'alias'], TRUE) ? $match['key'] : '',
    ]);
  }
}
