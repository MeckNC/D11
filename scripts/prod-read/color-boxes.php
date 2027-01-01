<?php

/**
 * @file
 * Read-only (Jan. 1, 2027): what the hover color boxes on the live pages hold.
 *
 * The published text and links of each box (class culturebox), to choose the
 * Meck component that replaces it. Saves nothing. Lines start with "PR".
 */

$db = \Drupal::database();
$schema = $db->schema();
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
$cut = (new \DateTime('2026-07-01 00:00:00', new \DateTimeZone('America/New_York')))->getTimestamp();
$pages = [];
foreach ($db->query("SELECT nid, type, title, created FROM {node_field_data} WHERE default_langcode = 1 AND status = 1") as $r) {
  if (!in_array($r->type, ['news', 'event'], TRUE) || $r->created >= $cut) {
    $pages[(int) $r->nid] = [$r->type, $r->title];
  }
}
$n = [];
$look = static function (int $nid, string $where, string $text) use (&$n): void {
  if (!str_contains($text, 'culturebox')) {
    return;
  }
  $dom = new \DOMDocument();
  @$dom->loadHTML('<?xml encoding="UTF-8">' . $text);
  foreach ((new \DOMXPath($dom))->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' culturebox ')]") as $box) {
    $parts = [];
    foreach ((new \DOMXPath($dom))->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//p|.//li|.//a|.//img', $box) as $e) {
      $parts[] = $e->nodeName . ': ' . mb_substr(trim(preg_replace('/\s+/u', ' ', $e->textContent)), 0, 160) . ($e->nodeName === 'a' ? ' -> ' . $e->getAttribute('href') : ($e->nodeName === 'img' ? $e->getAttribute('src') : ''));
    }
    $up = $box->parentNode;
    $n[$nid]['box'][] = ['class' => $box->getAttribute('class'), 'in' => $where, 'parts' => $parts, 'text' => mb_substr(trim(preg_replace('/\s+/u', ' ', $box->textContent)), 0, 300), 'up' => $up instanceof \DOMElement && $up->nodeName === 'a' ? $up->getAttribute('href') : ''];
  }
};
$walk = static function (mixed $v, int $nid, string $where) use (&$walk, $look): void {
  if (is_array($v) || is_object($v)) {
    foreach ((array) $v as $x) {
      $walk($x, $nid, $where);
    }
  }
  elseif (is_string($v)) {
    // Components keep their settings as JSON.
    $json = $v !== '' && ($v[0] === '{' || $v[0] === '[') ? json_decode($v, TRUE) : NULL;
    is_array($json) ? $walk($json, $nid, $where) : $look($nid, $where, $v);
  }
};
if ($schema->tableExists('node__layout_builder__layout')) {
  foreach ($db->query("SELECT entity_id, layout_builder__layout_section s FROM {node__layout_builder__layout} WHERE deleted = 0") as $r) {
    $nid = (int) $r->entity_id;
    if (isset($pages[$nid])) {
      foreach ((array) (((array) @unserialize($r->s, ['allowed_classes' => FALSE]))["\0*\0components"] ?? []) as $c) {
        $conf = ((array) $c)["\0*\0configuration"] ?? [];
        $walk($conf, $nid, preg_replace('/^datum_block:/', '', (string) ($conf['id'] ?? '?')));
      }
    }
  }
}
foreach ($schema->findTables('node__%') as $table) {
  $field = substr($table, 6);
  if (str_starts_with($table, 'node__') && $schema->fieldExists($table, $field . '_value') && $field !== 'layout_builder__layout') {
    foreach ($db->query("SELECT entity_id, {$field}_value v FROM {" . $table . "} WHERE deleted = 0 AND {$field}_value LIKE '%<%'") as $r) {
      if (isset($pages[(int) $r->entity_id])) {
        $look((int) $r->entity_id, $field, (string) $r->v);
      }
    }
  }
}
foreach ($n as $nid => $d) {
  $alias = $db->query("SELECT alias FROM {path_alias} WHERE path = :p ORDER BY id DESC LIMIT 1", [':p' => "/node/$nid"])->fetchField() ?: "/node/$nid";
  print('PR ' . json_encode(['host' => $host, 'nid' => $nid, 'type' => $pages[$nid][0], 'title' => $pages[$nid][1], 'path' => $alias] + $d, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
}
