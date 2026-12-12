<?php

/**
 * @file
 * Read-only (Dec. 12, 2026): which services name a facility, on this site.
 *
 * Lists each service with the older Facility field (field_service_facility)
 * and with "Where offered" (field_meck_locations), with the facility's name
 * and page path. Saves nothing. Lines start with "PR".
 */

$db = \Drupal::database();
$host = \Drupal::request()->getHost();
$say = static fn(string $s) => print("PR $s\n");
$alias = static function (int $nid) use ($db): string {
  $a = $db->query("SELECT alias FROM {path_alias} WHERE path = :p ORDER BY id DESC LIMIT 1", [':p' => "/node/$nid"])->fetchField();
  return $a ?: "/node/$nid";
};
foreach ($db->query("SELECT type, COUNT(*) c FROM {node_field_data} WHERE type IN ('service','meck_service','facility','meck_facility') GROUP BY type") as $r) {
  $say("$host count $r->type=$r->c");
}
if ($db->schema()->tableExists('node__field_service_facility')) {
  $rows = $db->query("SELECT s.nid, s.title st, s.status ss, f.field_service_facility_target_id t, n.title ft, n.type fty FROM {node__field_service_facility} f JOIN {node_field_data} s ON s.nid = f.entity_id LEFT JOIN {node_field_data} n ON n.nid = f.field_service_facility_target_id ORDER BY st, ft")->fetchAll();
  $say("$host old-facility links=" . count($rows));
  foreach ($rows as $r) {
    $say("OLD\t$r->nid\t$r->st\t" . $alias((int) $r->nid) . "\tpub=$r->ss\t" . ($r->ft ?? "missing #$r->t") . "\t" . ($r->ft ? $alias((int) $r->t) : '') . "\t" . ($r->fty ?? ''));
  }
}
else {
  $say("$host no old Facility field");
}
if ($db->schema()->tableExists('node__field_meck_locations')) {
  $rows = $db->query("SELECT s.nid, s.title st, l.field_meck_locations_key k, l.field_meck_locations_title lt FROM {node__field_meck_locations} l JOIN {node_field_data} s ON s.nid = l.entity_id ORDER BY st")->fetchAll();
  $say("$host where-offered links=" . count($rows));
  foreach ($rows as $r) {
    $say("NEW\t$r->nid\t$r->st\t$r->lt\t$r->k");
  }
}
