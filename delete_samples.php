<?php

/**
 * @file
 * Deletes the SAMPLE Ordinance nodes made by sample_ordinances.php.
 *
 * Run from /home/ide/project:
 *   drush php:script delete_samples.php
 *
 * A node is deleted only if ALL of these are true:
 * - its type is Ordinance;
 * - it is tagged "Sample" (Ordinance topics);
 * - its summary starts with "SAMPLE";
 * - it is not node 501–505.
 * Nothing else is touched. The "Sample" tag is removed once nothing uses it.
 */

$protected = [501, 502, 503, 504, 505];
$etm = \Drupal::entityTypeManager();
$terms = $etm->getStorage('taxonomy_term')->loadByProperties(['vid' => 'ordinance_topics', 'name' => 'Sample']);
if (!$terms) {
  print "No \"Sample\" tag found; nothing to delete.\n";
  return;
}
$tids = array_keys($terms);

$storage = $etm->getStorage('node');
$ids = $storage->getQuery()->accessCheck(FALSE)
  ->condition('type', 'ordinance')
  ->condition('field_ord_tags', $tids, 'IN')
  ->condition('field_ord_summary', 'SAMPLE', 'STARTS_WITH')
  ->execute();
$ids = array_diff(array_map('intval', $ids), $protected);

$deleted = 0;
foreach ($storage->loadMultiple($ids) as $node) {
  $summary = (string) $node->get('field_ord_summary')->value;
  $tagged = array_intersect($tids, array_column($node->get('field_ord_tags')->getValue(), 'target_id'));
  if ($node->bundle() !== 'ordinance' || !str_starts_with($summary, 'SAMPLE') || !$tagged) {
    continue;
  }
  printf("Deleted node %d: %s\n", $node->id(), $node->label());
  $node->delete();
  $deleted++;
}

$still = $storage->getQuery()->accessCheck(FALSE)->condition('field_ord_tags', $tids, 'IN')->count()->execute();
if (!$still) {
  foreach ($terms as $term) {
    $term->delete();
  }
  print "Removed the unused \"Sample\" tag.\n";
}
printf("Done. Deleted %d sample node(s).\n", $deleted);
