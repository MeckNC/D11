<?php

/**
 * @file
 * Creates (or refreshes) the published "Zoning Ordinance" node.
 *
 * Run from /home/ide/project:
 *   drush php:script docroot/modules/custom/meck_ordinance/scripts/import_zoning.php
 *
 * Content: the cleaned-up HTML conversion of the Mecklenburg County Zoning
 * Ordinance, codified through June 15, 2021 (14 chapters + Appendices 1-5),
 * read from zoning_sections.json next to this script. Only creates or updates
 * an Ordinance node titled "Zoning Ordinance" (alias /zoning, topics Land
 * development, Zoning districts and Watershed); no other node is touched, and
 * it refuses to edit test nodes 501-504. If /zoning is already used by
 * another path, the alias is left alone.
 * Safe to run again: it updates the same node (as a new revision) instead of
 * making a copy.
 */

use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;

if (!\Drupal::moduleHandler()->moduleExists('meck_ordinance')) {
  throw new \RuntimeException('Enable meck_ordinance first: drush en meck_ordinance -y');
}

$title = 'Zoning Ordinance';
$summary = 'Rules for how land in unincorporated Mecklenburg County can be used and built on, including zoning districts, permitted uses, development standards, signs and how to request changes.';
$alias = '/zoning';
$topics = ['Land development', 'Zoning districts', 'Watershed'];

$file = __DIR__ . '/zoning_sections.json';
if (!is_readable($file)) {
  throw new \RuntimeException("Missing $file");
}
$sections = json_decode((string) file_get_contents($file), TRUE, 512, JSON_THROW_ON_ERROR);
foreach ($sections as $i => $s) {
  if (!isset($s['level'], $s['number'], $s['heading'], $s['body'], $s['history']) || !in_array($s['level'], ['article', 'section', 'subsection'], TRUE)) {
    throw new \RuntimeException("Item $i in $file is not a valid section.");
  }
}

// Tags (vocabulary "Ordinance topics").
$tids = [];
$term_storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
foreach ($topics as $name) {
  $found = $term_storage->loadByProperties(['vid' => 'ordinance_topics', 'name' => $name]);
  $term = $found ? reset($found) : Term::create(['vid' => 'ordinance_topics', 'name' => $name]);
  if ($term->isNew()) {
    $term->save();
  }
  $tids[] = ['target_id' => $term->id()];
}

$storage = \Drupal::entityTypeManager()->getStorage('node');
$existing = $storage->getQuery()->accessCheck(FALSE)
  ->condition('type', 'ordinance')->condition('title', $title)
  ->sort('nid')->range(0, 1)->execute();
$node = $existing ? $storage->load(reset($existing)) : Node::create(['type' => 'ordinance', 'uid' => 1]);
if (!$node->isNew() && in_array((int) $node->id(), [501, 502, 503, 504], TRUE)) {
  throw new \RuntimeException('Refusing to modify test node ' . $node->id());
}
$is_new = $node->isNew();
$node->setTitle($title);
$node->set('field_ord_summary', $summary);
$node->set('field_ord_number', '');
$node->set('field_ord_official_note', '');
$node->set('field_ord_sections', $sections);
$node->set('field_ord_tags', $tids);
$node->setPublished();
if ($node->hasField('path') && \Drupal::moduleHandler()->moduleExists('path')) {
  $aliases = \Drupal::entityTypeManager()->getStorage('path_alias')->loadByProperties(['alias' => $alias]);
  $taken = FALSE;
  foreach ($aliases as $a) {
    if ($is_new || $a->getPath() !== '/node/' . $node->id()) {
      $taken = TRUE;
    }
  }
  if (!$taken) {
    $node->set('path', ['alias' => $alias, 'pathauto' => 0]);
  }
  else {
    print "Alias $alias is already used; leaving the node path alone.\n";
  }
}
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Imported from the cleaned-up HTML conversion of the Zoning Ordinance (codified through June 15, 2021).');
$node->save();

$levels = array_count_values(array_column($sections, 'level'));
$tables = 0;
foreach ($sections as $s) {
  $tables += substr_count($s['body'], '<table');
}
printf("%s node %d: %s\n", $is_new ? 'Created' : 'Updated', $node->id(), $node->toUrl()->toString());
printf("Items: %d (articles %d, sections %d, subsections %d), tables %d\n", count($sections), $levels['article'] ?? 0, $levels['section'] ?? 0, $levels['subsection'] ?? 0, $tables);
