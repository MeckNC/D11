<?php

/**
 * @file
 * Read-only (Jan. 1, 2027): a site's published pages, for the move to Canvas.
 *
 * Every published page with its fields and its layout as saved, and what they
 * point to: media, files, terms and other pages (titles and addresses).
 * Saves nothing. One JSON line each, starting with "EX".
 */

$db = \Drupal::database();
$schema = $db->schema();
$out = static fn(string $kind, array $d) => print('EX ' . base64_encode(gzdeflate(json_encode(['kind' => $kind] + $d, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 9)) . "\n");
$site = \Drupal::config('system.site');
$out('site', ['name' => $site->get('name'), 'front' => $site->get('page.front'), 'host' => \Drupal::request()->getHost()]);
$alias = [];
foreach ($db->query("SELECT path, alias FROM {path_alias} WHERE status = 1 ORDER BY id") as $r) {
  $alias[$r->path] = $r->alias;
}
// Layouts hold objects: turned into arrays without loading any class.
$plain = static function (mixed $v) use (&$plain): mixed {
  if (is_object($v) || is_array($v)) {
    $o = [];
    foreach ((array) $v as $k => $x) {
      $k = preg_replace('/^\0[^\0]*\0/', '', (string) $k);
      $o[$k] = $plain($x);
    }
    return $o;
  }
  return $v;
};
$layout = [];
if ($schema->tableExists('node__layout_builder__layout')) {
  foreach ($db->query("SELECT entity_id, delta, layout_builder__layout_section s FROM {node__layout_builder__layout} WHERE deleted = 0 ORDER BY entity_id, delta") as $r) {
    $layout[(int) $r->entity_id][] = $plain(@unserialize($r->s, ['allowed_classes' => FALSE]));
  }
}
$fields = [];
foreach ($schema->findTables('node__%') as $table) {
  if (!str_starts_with($table, 'node__') || $table === 'node__layout_builder__layout') {
    continue;
  }
  $field = substr($table, 6);
  foreach ($db->query("SELECT * FROM {" . $table . "} WHERE deleted = 0 ORDER BY entity_id, delta") as $r) {
    $row = [];
    foreach ((array) $r as $k => $v) {
      if (str_starts_with($k, $field . '_') && $v !== NULL) {
        $row[substr($k, strlen($field) + 1)] = $v;
      }
    }
    $fields[(int) $r->entity_id][$field][] = $row;
  }
}
foreach ($db->query("SELECT d.*, n.uuid FROM {node_field_data} d JOIN {node} n ON n.nid = d.nid WHERE d.default_langcode = 1") as $r) {
  $nid = (int) $r->nid;
  $base = ['nid' => $nid, 'uuid' => $r->uuid, 'type' => $r->type, 'title' => $r->title, 'status' => (int) $r->status, 'created' => (int) $r->created, 'changed' => (int) $r->changed, 'alias' => $alias["/node/$nid"] ?? "/node/$nid"];
  $out('node', $base + ($r->status ? ['fields' => $fields[$nid] ?? [], 'layout' => $layout[$nid] ?? []] : []));
}
foreach ($db->query("SELECT t.tid, t.vid, t.name, d.uuid FROM {taxonomy_term_field_data} t JOIN {taxonomy_term_data} d ON d.tid = t.tid WHERE t.default_langcode = 1") as $r) {
  $out('term', (array) $r);
}
$files = [];
foreach ($db->query("SELECT fid, uuid, uri, filename, filemime FROM {file_managed}") as $r) {
  $files[(int) $r->fid] = (array) $r;
}
$media = [];
foreach ($schema->findTables('media__%') as $table) {
  if (!str_starts_with($table, 'media__')) {
    continue;
  }
  $field = substr($table, 7);
  foreach ($db->query("SELECT * FROM {" . $table . "} WHERE deleted = 0") as $r) {
    $row = [];
    foreach ((array) $r as $k => $v) {
      if (str_starts_with($k, $field . '_') && $v !== NULL && strlen((string) $v) < 4000) {
        $row[substr($k, strlen($field) + 1)] = $v;
      }
    }
    if (isset($row['target_id'], $files[(int) $row['target_id']])) {
      $row['file'] = $files[(int) $row['target_id']];
    }
    $media[(int) $r->entity_id][$field][] = $row;
  }
}
foreach ($db->query("SELECT d.mid, d.bundle, d.name, m.uuid FROM {media_field_data} d JOIN {media} m ON m.mid = d.mid WHERE d.default_langcode = 1") as $r) {
  $out('media', (array) $r + ['fields' => $media[(int) $r->mid] ?? []]);
}
foreach ($db->query("SELECT title, link__uri uri, menu_name, parent, weight, enabled, uuid, id FROM {menu_link_content_data} d JOIN {menu_link_content} m USING (id)") as $r) {
  $out('menu', (array) $r);
}
$out('end', []);
