<?php

/**
 * @file
 * Read-only (Dec. 31, 2026): old CSS and component settings, for the move to Canvas.
 *
 * For published pages to be moved (news and events only since July 1, 2026):
 * the CSS classes and inline styles in their text, the layouts of their
 * sections, and the settings each component has (names and short choices, no
 * text). Saves nothing. Lines start with "PR".
 */

$db = \Drupal::database();
$schema = $db->schema();
$host = preg_replace('/-mecklenburgmeo.*$/', '', \Drupal::request()->getHost());
$say = static fn(string $s) => print("PR $s\n");
$cut = (new \DateTime('2026-07-01 00:00:00', new \DateTimeZone('America/New_York')))->getTimestamp();
$pages = [];
foreach ($db->query("SELECT nid, type, created FROM {node_field_data} WHERE default_langcode = 1 AND status = 1") as $r) {
  if (!in_array($r->type, ['news', 'event'], TRUE) || $r->created >= $cut) {
    $pages[(int) $r->nid] = $r->type;
  }
}
$classes = $styles = $tags = $layouts = $opts = $with = $uses = $mix = [];
$html = static function (int $nid, string $text) use (&$classes, &$styles, &$tags, &$with): void {
  if (!str_contains($text, '<')) {
    return;
  }
  if (preg_match_all('/<[a-z][^>]*?\sclass=(["\'])(.*?)\1/is', $text, $m)) {
    $with['class'][$nid] = 1;
    foreach ($m[2] as $list) {
      foreach (preg_split('/\s+/', trim($list), -1, PREG_SPLIT_NO_EMPTY) as $c) {
        $classes[mb_substr($c, 0, 60)][$nid] = 1;
      }
    }
  }
  if (preg_match_all('/<[a-z][^>]*?\sstyle=(["\'])(.*?)\1/is', $text, $m)) {
    $with['style'][$nid] = 1;
    foreach ($m[2] as $list) {
      foreach (explode(';', $list) as $rule) {
        $name = strtolower(trim(explode(':', $rule)[0]));
        if (preg_match('/^-{0,2}[a-z-]{2,40}$/', $name)) {
          $styles[$name][$nid] = 1;
        }
      }
    }
  }
  if (preg_match_all('/<(style|link|font|center|iframe|script|form|table|button)\b/i', $text, $m)) {
    foreach (array_unique(array_map('strtolower', $m[1])) as $t) {
      $tags[$t][$nid] = 1;
    }
  }
};
$walk = static function (mixed $value, string $path, int $nid, string $id) use (&$walk, $html, &$opts): void {
  if (is_array($value) || is_object($value)) {
    foreach ((array) $value as $k => $v) {
      $walk($v, $path . (is_int($k) || ctype_digit((string) $k) ? '.#' : '.' . $k), $nid, $id);
    }
    return;
  }
  $s = (string) $value;
  $html($nid, $s);
  // Short machine values only, so no page text is printed.
  $opts[$id][$path][preg_match('/^[a-z0-9_:-]{0,40}$/', $s) && !ctype_digit($s) ? $s : (ctype_digit($s) ? '(number)' : '(text)')] = ($opts[$id][$path][preg_match('/^[a-z0-9_:-]{0,40}$/', $s) && !ctype_digit($s) ? $s : (ctype_digit($s) ? '(number)' : '(text)')] ?? 0) + 1;
};
if ($schema->tableExists('node__layout_builder__layout')) {
  foreach ($db->query("SELECT entity_id, layout_builder__layout_section s FROM {node__layout_builder__layout} WHERE deleted = 0") as $r) {
    $nid = (int) $r->entity_id;
    if (!isset($pages[$nid])) {
      continue;
    }
    $section = (array) @unserialize($r->s, ['allowed_classes' => FALSE]);
    $layout = (string) ($section["\0*\0layoutId"] ?? '');
    $layouts[$layout][$nid] = 1;
    $walk($section["\0*\0layoutSettings"] ?? [], 'layout', $nid, 'LAYOUT ' . $layout);
    foreach ((array) ($section["\0*\0components"] ?? []) as $component) {
      $component = (array) $component;
      $conf = (array) ($component["\0*\0configuration"] ?? []);
      $id = (string) ($conf['id'] ?? 'unknown');
      $uses[$id][$nid] = ($uses[$id][$nid] ?? 0) + 1;
      $mix[$nid][$id] = 1;
      $walk($conf, 's', $nid, $id);
      $walk($component["\0*\0additional"] ?? [], 'add', $nid, $id);
    }
  }
}
foreach ($schema->findTables('node__%') as $table) {
  $field = substr($table, 6);
  if (str_starts_with($table, 'node__') && $schema->fieldExists($table, $field . '_format')) {
    foreach ($db->query("SELECT entity_id, {$field}_value v FROM {" . $table . "} WHERE deleted = 0") as $r) {
      if (isset($pages[(int) $r->entity_id])) {
        $html((int) $r->entity_id, (string) $r->v);
      }
    }
  }
}
$say("PAGES\t$host\t" . count($pages) . "\t" . count($mix) . "\t" . count($with['class'] ?? []) . "\t" . count($with['style'] ?? []));
foreach (array_count_values($pages) as $t => $n) {
  $say("SCOPE\t$host\t$t\t$n");
}
foreach (['CLASS' => $classes, 'STYLE' => $styles, 'TAG' => $tags, 'LAYOUT' => $layouts] as $kind => $set) {
  foreach ($set as $name => $nids) {
    $say("$kind\t$host\t$name\t" . count($nids));
  }
}
foreach ($uses as $id => $nids) {
  $say("USE\t$host\t$id\t" . array_sum($nids) . "\t" . count($nids));
}
// Which components each page is made of: a page is easy when all are mapped.
foreach ($mix as $nid => $ids) {
  ksort($ids);
  $say("MIX\t$host\t$nid\t{$pages[$nid]}\t" . implode(',', array_keys($ids)));
}
foreach ($opts as $id => $paths) {
  foreach ($paths as $path => $values) {
    arsort($values);
    $say("SET\t$host\t$id\t$path\t" . implode(' | ', array_map(static fn($v, $n) => "$v=$n", array_keys(array_slice($values, 0, 8, TRUE)), array_slice($values, 0, 8, TRUE))));
  }
}
