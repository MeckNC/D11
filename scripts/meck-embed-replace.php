<?php

/**
 * @file
 * Edits the code in Embed code blocks from a list of replacements (and in
 * Meck Text blocks that hold a style or a script).
 *
 *   drush php:script scripts/meck-embed-replace.php -- --map=scripts/data/health-embed-fixes.json
 *   drush php:script scripts/meck-embed-replace.php -- --map=scripts/data/health-embed-fixes.json --only=/Home --apply
 *
 * The map is a JSON file: {"replace": [{"from": "...", "to": "..."}, ...]}.
 * Each entry replaces every "from" with "to" in the code of each Embed code
 * block (meck_embed_code) on the pages. An entry may also have:
 *
 *   - "ci": true    match without regard to case (hex colors);
 *   - "in": "..."   only in a block whose code holds this text;
 *   - "unless": "..." not in a block whose code already holds this text
 *                   (so an addition is made once);
 *   - "note": "..." what the entry is for (not used).
 *
 * Pages: --only=/page[,/page], or every page with such a block. A dry
 * run unless --apply is given; a changed page is saved as a new revision,
 * and its unsaved Layout Builder draft (tempstore) is cleared, so a layout
 * opened before the change cannot be saved over it (the Public Health home
 * page lost its featured news fixes that way on Dec. 9, 2026). The dry run
 * says when a changed page has such a draft. Safe to run again.
 */

$map = '';
$only = [];
$apply = FALSE;
foreach ($extra ?? [] as $a) {
  if (str_starts_with($a, '--map=')) {
    $map = substr($a, 6);
  }
  elseif (str_starts_with($a, '--only=')) {
    $only = array_values(array_filter(array_map('trim', explode(',', substr($a, 7)))));
  }
  elseif ($a === '--apply') {
    $apply = TRUE;
  }
}
$file = $map === '' ? '' : (str_starts_with($map, '/') ? $map : dirname(DRUPAL_ROOT) . '/' . $map);
$ops = $file !== '' && is_file($file) ? (json_decode((string) file_get_contents($file), TRUE)['replace'] ?? NULL) : NULL;
if (!is_array($ops) || !$ops) {
  echo "Give --map=<a JSON file with a \"replace\" list>.\n";
  return;
}

$storage = \Drupal::entityTypeManager()->getStorage('node');
$ids = [];
if ($only) {
  $aliases = \Drupal::service('path_alias.manager');
  foreach ($only as $path) {
    $path = '/' . ltrim($path, '/');
    if (preg_match('~^/node/(\d+)$~', $aliases->getPathByAlias($path), $m)) {
      $ids[] = (int) $m[1];
    }
    else {
      echo "$path: no page at this address here.\n";
    }
  }
}
else {
  $ids = \Drupal::database()->select('node__layout_builder__layout', 'l')
    ->fields('l', ['entity_id'])
    ->condition(\Drupal::database()->condition('OR')
      ->condition('layout_builder__layout_section', '%meck_embed_code%', 'LIKE')
      ->condition('layout_builder__layout_section', '%<style%', 'LIKE'))
    ->distinct()
    ->execute()
    ->fetchCol();
}

$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$draft_keys = static function ($node): array {
  $keys = [];
  foreach (['default', 'full'] as $mode) {
    foreach (['', '.' . $node->language()->getId()] as $lang) {
      $keys[] = 'node.' . $node->id() . '.' . $mode . $lang;
    }
  }
  return $keys;
};

$pages = 0;
$total = 0;
foreach (array_unique($ids) as $id) {
  $node = $storage->load($id);
  if (!$node || !$node->hasField('layout_builder__layout')) {
    continue;
  }
  $sections = $node->get('layout_builder__layout')->getSections();
  $lines = [];
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $component) {
      $config = $component->get('configuration');
      $plugin = $component->getPluginId();
      $held = $plugin === 'meck_embed_code' ? (string) ($config['code'] ?? '') : ($plugin === 'meck_text' ? (string) ($config['data']['text']['value'] ?? '') : '');
      // A Meck Text block counts when it holds a style or a script.
      if ($held === '' || ($plugin === 'meck_text' && !preg_match('~<(?:style|script)\b~i', $held))) {
        continue;
      }
      $code = $before = $held;
      foreach ($ops as $op) {
        $from = (string) ($op['from'] ?? '');
        if ($from === '' || (isset($op['in']) && !str_contains($code, (string) $op['in'])) || (isset($op['unless']) && str_contains($code, (string) $op['unless']))) {
          continue;
        }
        $n = 0;
        $code = empty($op['ci']) ? str_replace($from, (string) $op['to'], $code, $n) : str_ireplace($from, (string) $op['to'], $code, $n);
        if ($n) {
          $lines[] = sprintf('  %s x%d: %s', mb_substr(trim(preg_replace('/\s+/', ' ', $from)), 0, 40), $n, mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($op['note'] ?? $op['to']))), 0, 70));
          $total += $n;
        }
      }
      if ($code !== $before) {
        // A section is saved in one blob field (64 KB in MySQL).
        if (strlen(serialize($section)) + strlen($code) - strlen($before) > 62000) {
          $lines[] = '  ! a block was left as it is: the change would take its section over the size a section saves at.';
          continue;
        }
        if ($plugin === 'meck_embed_code') {
          $config['code'] = $code;
        }
        else {
          $config['data']['text']['value'] = $code;
        }
        $component->setConfiguration($config);
      }
    }
  }
  if (!$lines) {
    continue;
  }
  $pages++;
  echo "\n" . $node->toUrl()->toString() . "\n" . implode("\n", $lines) . "\n";
  $open = array_filter($draft_keys($node), static fn ($key) => $drafts->getMetadata($key) !== NULL);
  if ($open) {
    echo '  Has an unsaved Layout Builder draft' . ($apply ? ': cleared.' : ' (cleared on --apply).') . "\n";
  }
  if ($apply) {
    foreach ($draft_keys($node) as $key) {
      $drafts->delete($key);
    }
    $node->set('layout_builder__layout', array_values($sections));
    $node->setNewRevision(TRUE);
    $node->setRevisionUserId(1);
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $node->setRevisionLogMessage('Embed code edited by scripts/meck-embed-replace.php (' . basename($file) . ')');
    $node->save();
    echo "  Saved.\n";
  }
}
echo "\n" . ($apply ? "$total replacements made on $pages pages." : "Dry run: $total replacements on $pages pages. Add --apply to save.") . "\n";
