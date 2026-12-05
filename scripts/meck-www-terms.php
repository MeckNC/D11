<?php

/**
 * @file
 * Imports the services listing's taxonomy terms from www.mecknc.gov.
 *
 * Usage:
 *   drush php:script scripts/meck-www-terms.php
 *   drush php:script scripts/meck-www-terms.php -- --dry-run
 *   drush php:script scripts/meck-www-terms.php -- --vocab=service_type
 *
 * Options:
 *   --dry-run  Print what would change; save nothing.
 *   --source=  Read the terms from this site instead of www.mecknc.gov, for
 *              example County Stage
 *              (https://county-mecklenburgmeostage.prod.acquia-sites.com),
 *              whose Department list has the programs as sub-items
 *              (Dec. 2026).
 *   --vocab=   Only these vocabularies (comma list). Default: age_group,
 *              program_type, service_type, department.
 *
 * The services listing search (and the Meck Services Cards and old Services
 * listing filters) matches terms by UUID. Services on every county site are
 * tagged with www's terms, so this site needs the same terms with the same
 * UUIDs. Each published term on www's public JSON:API is created here with
 * its UUID, name, description, weight and parents, or updated when a term
 * with that UUID exists. Re-running updates the same terms; nothing is
 * duplicated. A local term with the same name but another UUID is reported,
 * not changed.
 *
 * Department (Dec. 2026): www is the parent site that department sites take
 * their Department list from (Meck Regions 1.0.13), so County needs www's
 * departments with their UUIDs, and the department link
 * (field_department_url) where the site has that field.
 */

use Drupal\taxonomy\Entity\Term;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$vocabs = ['age_group', 'program_type', 'service_type', 'department'];
foreach ($args as $a) {
  if (str_starts_with($a, '--vocab=')) {
    $vocabs = array_values(array_intersect($vocabs, array_map('trim', explode(',', substr($a, 8)))));
  }
}

$source = 'https://www.mecknc.gov';
foreach ($args as $arg) {
  if (str_starts_with((string) $arg, '--source=') && preg_match('#^https://[a-z0-9.-]+$#i', rtrim(substr((string) $arg, 9), '/'))) {
    $source = rtrim(substr((string) $arg, 9), '/');
  }
}
define('WWW_TERMS', $source);

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('taxonomy_term');
$http = \Drupal::httpClient();
$formats = array_keys(filter_formats());
$totals = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

foreach ($vocabs as $vid) {
  echo "== $vid\n";
  if (!$etm->getStorage('taxonomy_vocabulary')->load($vid)) {
    echo "  ! No $vid vocabulary on this site; skipped.\n";
    continue;
  }
  $items = [];
  $url = WWW_TERMS . "/jsonapi/taxonomy_term/$vid?filter%5Bstatus%5D=1&page%5Blimit%5D=50";
  try {
    while ($url) {
      $res = json_decode((string) $http->get($url, ['headers' => ['Accept' => 'application/vnd.api+json'], 'timeout' => 30])->getBody(), TRUE) ?: [];
      array_push($items, ...($res['data'] ?? []));
      $url = $res['links']['next']['href'] ?? NULL;
    }
  }
  catch (\Throwable $e) {
    echo "  ! Could not read www: {$e->getMessage()}\n";
    continue;
  }

  // Parents first, so each term's parent exists when it is saved.
  $by_id = [];
  foreach ($items as $item) {
    $by_id[$item['id']] = $item;
  }
  $parents_of = static function (array $item): array {
    $out = [];
    foreach ($item['relationships']['parent']['data'] ?? [] as $p) {
      if (($p['id'] ?? 'virtual') !== 'virtual') {
        $out[] = $p['id'];
      }
    }
    return $out;
  };
  $ordered = [];
  $visit = static function (string $id) use (&$visit, &$ordered, $by_id, $parents_of): void {
    if (isset($ordered[$id]) || !isset($by_id[$id])) {
      return;
    }
    $ordered[$id] = FALSE;
    foreach ($parents_of($by_id[$id]) as $pid) {
      $visit($pid);
    }
    $ordered[$id] = $by_id[$id];
  };
  foreach (array_keys($by_id) as $id) {
    $visit($id);
  }

  $local_tids = [];
  foreach ($ordered as $uuid => $item) {
    $a = $item['attributes'];
    $name = trim((string) ($a['name'] ?? ''));
    if ($name === '') {
      continue;
    }
    $found = $storage->loadByProperties(['uuid' => $uuid]);
    $term = $found ? reset($found) : NULL;
    $new = !$term;
    if ($new) {
      $same_name = $storage->loadByProperties(['vid' => $vid, 'name' => $name]);
      if ($same_name) {
        echo "  note: \"$name\" also exists here with another UUID; www's is added beside it.\n";
      }
      $term = Term::create(['vid' => $vid, 'uuid' => $uuid, 'name' => $name, 'status' => 1]);
    }
    elseif ($term->bundle() !== $vid) {
      echo "  ! $uuid is a {$term->bundle()} term here; skipped.\n";
      continue;
    }
    $values = ['name' => $name, 'weight' => (int) ($a['weight'] ?? 0)];
    $desc = $a['description'] ?? NULL;
    if (is_array($desc) && trim(strip_tags((string) ($desc['value'] ?? ''))) !== '') {
      $values['description'] = [
        'value' => (string) $desc['value'],
        'format' => in_array($desc['format'] ?? '', $formats, TRUE) ? $desc['format'] : 'full_html',
      ];
    }
    // Department link (a link field on www and here).
    $link = $a['field_department_url'] ?? NULL;
    if ($term->hasField('field_department_url') && is_array($link) && preg_match('~^https?://~i', (string) ($link['uri'] ?? ''))) {
      $values['field_department_url'] = ['uri' => (string) $link['uri'], 'title' => (string) ($link['title'] ?? '')];
    }
    $parent_tids = [];
    foreach ($parents_of($item) as $pid) {
      if (isset($local_tids[$pid])) {
        $parent_tids[] = $local_tids[$pid];
      }
    }
    $values['parent'] = $parent_tids ?: [0];

    $changed = [];
    foreach ($values as $field => $value) {
      $current = $field === 'parent'
        ? array_map('intval', array_column($term->get('parent')->getValue(), 'target_id')) ?: [0]
        : (in_array($field, ['description', 'field_department_url'], TRUE) ? ($term->get($field)->getValue()[0] ?? NULL) : $term->get($field)->value);
      $wanted = $field === 'parent' ? array_map('intval', $value) : $value;
      if (in_array($field, ['description', 'field_department_url'], TRUE) && is_array($current)) {
        $current = array_intersect_key($current, $wanted);
      }
      if ($current != $wanted) {
        $term->set($field, $value);
        $changed[] = $field;
      }
    }
    if ($new || $changed) {
      $totals[$new ? 'created' : 'updated']++;
      echo ($new ? '  + ' : '  ~ ') . $name . ($new ? '' : ' (' . implode(', ', $changed) . ')') . ($dry ? ' [dry run]' : '') . "\n";
      if (!$dry) {
        $term->save();
      }
    }
    else {
      $totals['unchanged']++;
    }
    // A dry run has no IDs for new parents; their children are listed as top level.
    if ($term->id()) {
      $local_tids[$uuid] = (int) $term->id();
    }
  }
}

echo sprintf("Done: %d created, %d updated, %d unchanged%s.\n", $totals['created'], $totals['updated'], $totals['unchanged'], $dry ? ' (dry run, nothing saved)' : '');
