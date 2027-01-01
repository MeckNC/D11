<?php

/**
 * @file
 * Read-only (Dec. 31, 2026): the published global pages on this site.
 *
 * Lists title, path, last change, size of the layout and a fingerprint of its
 * text, to see which are the same on every site. Saves nothing. Lines start
 * with "PR".
 */

$db = \Drupal::database();
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
foreach ($db->query("SELECT nid, title, changed FROM {node_field_data} WHERE type = 'global' AND status = 1 AND default_langcode = 1 ORDER BY title") as $r) {
  $alias = $db->query("SELECT alias FROM {path_alias} WHERE path = :p ORDER BY id DESC LIMIT 1", [':p' => "/node/$r->nid"])->fetchField() ?: "/node/$r->nid";
  $ids = [];
  $text = '';
  foreach ($db->query("SELECT layout_builder__layout_section FROM {node__layout_builder__layout} WHERE entity_id = :n AND deleted = 0 ORDER BY delta", [':n' => $r->nid])->fetchCol() as $s) {
    $section = (array) @unserialize($s, ['allowed_classes' => FALSE]);
    foreach ((array) ($section["\0*\0components"] ?? []) as $component) {
      $conf = (array) (((array) $component)["\0*\0configuration"] ?? []);
      $ids[] = str_replace('datum_block:', '', (string) ($conf['id'] ?? ''));
      array_walk_recursive($conf, static function ($v) use (&$text): void {
        $text .= is_string($v) ? ' ' . $v : '';
      });
    }
  }
  $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));
  print("PR GLOBAL\t$host\t$r->nid\t$r->title\t$alias\t" . gmdate('Y-m-d', (int) $r->changed) . "\t" . strlen($text) . "\t" . substr(md5($text), 0, 8) . "\t" . implode(',', array_unique($ids)) . "\n");
}
