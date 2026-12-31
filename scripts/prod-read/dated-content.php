<?php

/**
 * @file
 * Read-only (Dec. 31, 2026): news and events by date, on or after July 1, 2026.
 *
 * Counts published news and events before and since the cutoff by each date
 * field and by the created date. Saves nothing. Lines start with "PR".
 */

$cut = '2026-07-01';
// Midnight Eastern.
$cut_ts = (new \DateTime("$cut 00:00:00", new \DateTimeZone('America/New_York')))->getTimestamp();
$db = \Drupal::database();
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
$say = static fn(string $s) => print("PR $s\n");
$fields = \Drupal::service('entity_field.manager');
foreach (['news', 'event'] as $type) {
  $row = $db->query("SELECT COUNT(*) n, SUM(created >= :c) s FROM {node_field_data} WHERE type = :t AND status = 1 AND default_langcode = 1", [':c' => $cut_ts, ':t' => $type])->fetchObject();
  if (!$row->n) {
    continue;
  }
  $say("DATE\t$host\t$type\tcreated\t$row->n\t$row->s");
  foreach ($fields->getFieldDefinitions('node', $type) as $name => $def) {
    if ($def->getFieldStorageDefinition()->isBaseField() || !in_array($def->getType(), ['datetime', 'daterange', 'smartdate', 'timestamp', 'date_recur'], TRUE)) {
      continue;
    }
    $table = "node__$name";
    $end = $db->schema()->fieldExists($table, $name . '_end_value') ? "GREATEST({$name}_value, COALESCE({$name}_end_value, {$name}_value))" : $name . '_value';
    $c = in_array($def->getType(), ['smartdate', 'timestamp'], TRUE) ? $cut_ts : $cut;
    $r = $db->query("SELECT COUNT(DISTINCT f.entity_id) n, COUNT(DISTINCT CASE WHEN $end >= :c THEN f.entity_id END) s FROM {" . $table . "} f JOIN {node_field_data} n ON n.nid = f.entity_id AND n.default_langcode = 1 WHERE n.type = :t AND n.status = 1 AND f.deleted = 0", [':c' => $c, ':t' => $type])->fetchObject();
    $say("DATE\t$host\t$type\t$name (" . $def->getType() . ")\t$r->n\t$r->s");
  }
}
