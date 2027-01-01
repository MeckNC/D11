<?php

/**
 * @file
 * Read-only (Dec. 31, 2026): where style tags and frames are on published pages.
 *
 * Counts pages by the field or component that holds them and by the first CSS
 * selectors, and the frames by host. Saves nothing. Lines start with "PR".
 */

$db = \Drupal::database();
$schema = $db->schema();
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
$say = static fn(string $s) => print("PR $s\n");
$pages = $db->query("SELECT nid, type FROM {node_field_data} WHERE default_langcode = 1 AND status = 1")->fetchAllKeyed();
$n = [];
$look = static function (int $nid, string $where, string $text) use (&$n, $pages): void {
  if (preg_match_all('/<style\b[^>]*>(.*?)<\/style>/is', $text, $m)) {
    foreach ($m[1] as $css) {
      preg_match_all('/([.#]?[a-z][\w-]*)[^{}]*\{/i', $css, $s);
      $n["STYLE\t$where\t" . implode(' ', array_slice(array_unique($s[1]), 0, 4))][$nid] = 1;
    }
  }
  elseif (preg_match('/<style\b/i', $text)) {
    $n["STYLE\t$where\t(open)"][$nid] = 1;
  }
  if (preg_match_all('/<iframe\b[^>]*?\ssrc=["\']?(?:https?:)?\/\/([^\/"\'\s>?]+)/i', $text, $m)) {
    foreach ($m[1] as $h) {
      $n["FRAME\t$where\t$h"][$nid] = 1;
    }
  }
};
$walk = static function (mixed $v, int $nid, string $where) use (&$walk, $look): void {
  if (is_array($v) || is_object($v)) {
    foreach ((array) $v as $x) {
      $walk($x, $nid, $where);
    }
  }
  elseif (is_string($v)) {
    $look($nid, $where, $v);
  }
};
if ($schema->tableExists('node__layout_builder__layout')) {
  foreach ($db->query("SELECT entity_id, layout_builder__layout_section s FROM {node__layout_builder__layout} WHERE deleted = 0") as $r) {
    $nid = (int) $r->entity_id;
    if (isset($pages[$nid])) {
      foreach ((array) (((array) @unserialize($r->s, ['allowed_classes' => FALSE]))["\0*\0components"] ?? []) as $c) {
        $conf = ((array) $c)["\0*\0configuration"] ?? [];
        $walk($conf, $nid, $pages[$nid] . ' ' . ($conf['id'] ?? '?'));
      }
    }
  }
}
foreach ($schema->findTables('node__%') as $table) {
  $field = substr($table, 6);
  if (str_starts_with($table, 'node__') && $schema->fieldExists($table, $field . '_value') && $field !== 'layout_builder__layout') {
    foreach ($db->query("SELECT entity_id, {$field}_value v FROM {" . $table . "} WHERE deleted = 0 AND ({$field}_value LIKE '%<style%' OR {$field}_value LIKE '%<iframe%')") as $r) {
      if (isset($pages[(int) $r->entity_id])) {
        $look((int) $r->entity_id, $pages[(int) $r->entity_id] . " $field", (string) $r->v);
      }
    }
  }
}
foreach ($n as $k => $nids) {
  [$kind, $rest] = explode("\t", $k, 2);
  $say("$kind\t$host\t$rest\t" . count($nids));
}
