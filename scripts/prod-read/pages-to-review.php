<?php

/**
 * @file
 * Read-only (Jan. 1, 2027): live pages with scripts or CSS built by hand.
 *
 * For the published pages to be moved to Canvas: title, address, what the
 * scripts are and what the CSS styles. Saves nothing. Lines start with "PR".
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
  if (preg_match_all('/<script\b([^>]*)>(.*?)(?:<\/script>|$)/is', $text, $m, PREG_SET_ORDER)) {
    foreach ($m as $s) {
      $src = preg_match('/src\s*=\s*["\']?([^"\'\s>]+)/i', $s[1], $x) ? $x[1] : '';
      $n[$nid]['script'][] = ['src' => mb_substr($src, 0, 160), 'type' => preg_match('/type\s*=\s*["\']?([^"\'\s>]+)/i', $s[1], $x) ? $x[1] : '', 'code' => mb_substr(trim(preg_replace('/\s+/', ' ', $s[2])), 0, 220), 'len' => strlen($s[2]), 'in' => $where];
    }
  }
  if (preg_match_all('/<style\b[^>]*>(.*?)(?:<\/style>|$)/is', $text, $m)) {
    foreach ($m[1] as $css) {
      $css = preg_replace(['/\/\*.*?\*\//s', '/<!--\/\*--><!\[CDATA\[.*?\*\/|<!--|-->|\/\*\]\]>\*\//s', '/@(?:media|supports)[^{]*\{/i'], '', $css);
      preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $s, PREG_SET_ORDER);
      foreach ($s as $rule) {
        $n[$nid]['css'][mb_substr(trim(preg_replace('/\s+/', ' ', $rule[1])), 0, 80)] = mb_substr(trim(preg_replace('/\s+/', ' ', $rule[2])), 0, 90);
      }
    }
  }
  if (preg_match_all('/<iframe\b[^>]*?\ssrc\s*=\s*["\']?(?:https?:)?\/\/([^\/"\'\s>?]+)/i', $text, $m)) {
    foreach ($m[1] as $h) {
      $n[$nid]['frame'][$h] = 1;
    }
  }
  if (preg_match_all('/\sstyle\s*=\s*["\'][^"\']/i', $text, $m)) {
    $n[$nid]['inline'] = ($n[$nid]['inline'] ?? 0) + count($m[0]);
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
