<?php

/**
 * @file
 * Read-only (Dec. 31, 2026): what a site's content is made of.
 *
 * Counts pages by type, the components and paragraphs they use, and the
 * published pages with embeds, scripts, forms, tables or inline styles, to
 * plan the move to Canvas. Saves nothing and prints no page text. Lines
 * start with "PR".
 */

$db = \Drupal::database();
$schema = $db->schema();
$say = static fn(string $s) => print("PR $s\n");
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
$site = \Drupal::config('system.site');
$say("SITE\t$host\t" . $site->get('name') . "\t" . $site->get('uuid') . "\tDrupal " . \Drupal::VERSION);

$published = [];
foreach ($db->query("SELECT nid, type, status, changed FROM {node_field_data} WHERE default_langcode = 1") as $r) {
  $types[$r->type][$r->status ? 'pub' : 'unpub'] = ($types[$r->type][$r->status ? 'pub' : 'unpub'] ?? 0) + 1;
  $types[$r->type]['changed'] = max($types[$r->type]['changed'] ?? 0, $r->changed);
  if ($r->status) {
    $published[(int) $r->nid] = $r->type;
  }
}
foreach ($types ?? [] as $type => $c) {
  $say("TYPE\t$host\t$type\t" . ($c['pub'] ?? 0) . "\t" . ($c['unpub'] ?? 0) . "\t" . gmdate('Y-m-d', $c['changed']));
}

// Things in text that need a person's look, in fields and in components.
$marks = [
  'iframe' => '%<iframe%', 'script' => '%<script%', 'form' => '%<form%', 'webform' => '%webform%',
  'table' => '%<table%', 'inline-style' => '%style="%', 'video' => '%<video%', 'media' => '%<drupal-media%',
  'pdf-link' => '%.pdf%',
];
$found = $hosts = [];
$scan = static function (int $nid, string $text) use ($marks, &$found, &$hosts): void {
  foreach ($marks as $mark => $like) {
    if (stripos($text, trim($like, '%')) !== FALSE) {
      $found[$mark][$nid] = 1;
    }
  }
  if (preg_match_all('/<(iframe|script)\b[^>]*?\ssrc=["\']?(?:https?:)?\/\/([^\/"\'\s>?]+)/i', $text, $m, PREG_SET_ORDER)) {
    foreach ($m as $x) {
      $hosts[strtolower($x[1] . "\t" . $x[2])][$nid] = 1;
    }
  }
};

// Layout Builder components on published pages: uses and pages.
$inline = [];
if ($schema->tableExists('node__layout_builder__layout')) {
  $uses = $pages = $lb = [];
  foreach ($db->query("SELECT entity_id, layout_builder__layout_section s FROM {node__layout_builder__layout} WHERE deleted = 0") as $r) {
    $nid = (int) $r->entity_id;
    if (!isset($published[$nid])) {
      continue;
    }
    $lb[$nid] = 1;
    $scan($nid, $r->s);
    // Read without loading any classes, so nothing on the site runs.
    $section = (array) @unserialize($r->s, ['allowed_classes' => FALSE]);
    foreach ((array) ($section["\0*\0components"] ?? []) as $component) {
      $conf = (array) (((array) $component)["\0*\0configuration"] ?? []);
      $id = preg_replace('/^(block_content):.*/', '$1', (string) ($conf['id'] ?? 'unknown'));
      $uses[$id] = ($uses[$id] ?? 0) + 1;
      $pages[$id][$nid] = 1;
      if (!empty($conf['block_revision_id'])) {
        $inline[(int) $conf['block_revision_id']] = $nid;
      }
    }
  }
  $say("LB\t$host\tpages=" . count($lb));
  arsort($uses);
  foreach ($uses as $id => $n) {
    $say("COMP\t$host\t$id\t$n\t" . count($pages[$id]));
  }
}

// Which page a paragraph or custom block is on.
$block_page = [];
if ($inline && $schema->tableExists('block_content')) {
  foreach ($db->query("SELECT id, revision_id FROM {block_content}") as $r) {
    if (isset($inline[(int) $r->revision_id])) {
      $block_page[(int) $r->id] = $inline[(int) $r->revision_id];
    }
  }
}
$para = [];
if ($schema->tableExists('paragraphs_item_field_data')) {
  foreach ($db->query("SELECT id, type, parent_type t, parent_id p FROM {paragraphs_item_field_data} WHERE default_langcode = 1") as $r) {
    $para[(int) $r->id] = [$r->type, $r->t, (int) $r->p];
  }
}
$page = static function (string $entity, int $id) use ($para, $block_page): int {
  for ($i = 0; $i < 10 && $entity === 'paragraph'; $i++) {
    if (!isset($para[$id])) {
      return 0;
    }
    [, $entity, $id] = [NULL, (string) $para[$id][1], $para[$id][2]];
  }
  return $entity === 'node' ? $id : ($entity === 'block_content' ? ($block_page[$id] ?? 0) : 0);
};
$ptypes = [];
foreach ($para as $id => $p) {
  $nid = $page('paragraph', $id);
  if (isset($published[$nid])) {
    $ptypes[$p[0]]['n'] = ($ptypes[$p[0]]['n'] ?? 0) + 1;
    $ptypes[$p[0]]['p'][$nid] = 1;
  }
}
uasort($ptypes, static fn($a, $b) => $b['n'] <=> $a['n']);
foreach ($ptypes as $type => $c) {
  $say("PARA\t$host\t$type\t{$c['n']}\t" . count($c['p']));
}

foreach (['node', 'paragraph', 'block_content'] as $entity) {
  foreach ($schema->findTables($entity . '__%') as $table) {
    if (!str_starts_with($table, $entity . '__')) {
      continue;
    }
    $field = substr($table, strlen($entity) + 2);
    if (!$schema->fieldExists($table, $field . '_format') || !$schema->fieldExists($table, $field . '_value')) {
      continue;
    }
    foreach ($db->query("SELECT entity_id, " . $field . "_value v FROM {" . $table . "} WHERE deleted = 0") as $r) {
      $nid = $page($entity, (int) $r->entity_id);
      if (isset($published[$nid])) {
        $scan($nid, (string) $r->v);
      }
    }
  }
}
foreach ($hosts as $h => $nids) {
  $say("EMBED\t$host\t$h\t" . count($nids));
}
foreach ($found as $mark => $nids) {
  $say("TEXT\t$host\t$mark\t" . count($nids));
}
$alias = static fn(int $nid): string => $db->query("SELECT alias FROM {path_alias} WHERE path = :p ORDER BY id DESC LIMIT 1", [':p' => "/node/$nid"])->fetchField() ?: "/node/$nid";
foreach (['script', 'form', 'iframe'] as $mark) {
  foreach (array_slice(array_keys($found[$mark] ?? []), 0, 60) as $nid) {
    $say("PAGE\t$host\t$mark\t{$published[$nid]}\t" . $alias($nid));
  }
}
if ($schema->tableExists('webform')) {
  $say("WEBFORMS\t$host\t" . count(\Drupal::configFactory()->listAll('webform.webform.')));
}
if ($schema->tableExists('media_field_data')) {
  foreach ($db->query("SELECT bundle, COUNT(*) c FROM {media_field_data} WHERE default_langcode = 1 GROUP BY bundle") as $r) {
    $say("MEDIA\t$host\t$r->bundle\t$r->c");
  }
}
