<?php

/**
 * @file
 * Shared Facilities list (meck_service_locations 1.1.0, Dec. 12, 2026).
 *
 * drush php:script scripts/meck-facility-terms.php -- seed [--apply]
 *   County only. Creates a Facilities term for each facility page in Meck
 *   Listing Filter's facility list (one per building), with its page link
 *   and address. Pages that are not a building or place are left out
 *   (SKIP below). Existing terms (same page path or name) are kept.
 *
 * drush php:script scripts/meck-facility-terms.php -- move [--apply]
 *   Any site, after its Facilities terms arrived from County. Changes each
 *   service's "Where offered" facility from its page address (the old key)
 *   to its Facilities term (matched by page path, then by name), on the
 *   default and the latest revision, without a new revision. Places it
 *   cannot match are listed and left as they are.
 *
 * Without --apply nothing is saved. Lines start with "MFT".
 */

declare(strict_types=1);

use Drupal\meck_service_locations\FacilityOptions;

$args = array_values(array_filter((array) ($extra ?? []), 'is_string'));
$mode = $args[0] ?? '';
$apply = in_array('--apply', $args, TRUE);
$say = static fn(string $s) => print("MFT $s\n");
$host = \Drupal::request()->getHost();
$types = \Drupal::entityTypeManager();
$terms = $types->getStorage('taxonomy_term');

if (!$types->getStorage('taxonomy_vocabulary')->load(FacilityOptions::VOCABULARY)) {
  $say("$host: no Facilities vocabulary yet (run drush updb).");
  return;
}

// Path (no host) and lower-case name => term UUID, for this site's terms.
$index = static function () use ($terms): array {
  $by_path = $by_name = [];
  foreach ($terms->loadTree(FacilityOptions::VOCABULARY, 0, NULL, TRUE) as $term) {
    $url = $term->get('field_facility_page')->isEmpty() ? '' : (string) $term->get('field_facility_page')->uri;
    if (($path = FacilityOptions::path($url)) !== '') {
      $by_path[$path] = $term;
    }
    $by_name[mb_strtolower(trim((string) $term->label()))] = $term;
  }
  return [$by_path, $by_name];
};

if ($mode === 'seed') {
  if (!\Drupal::service('meck_shared_terms.sync')->isSource()) {
    $say("$host: seed runs on County only.");
    return;
  }
  // Not a building or place a service is offered at.
  $skip = ['dog parks', 'greenways', 'mecklenburg county parkland reserves'];
  [$by_path, $by_name] = $index();
  $made = 0;
  foreach (\Drupal::service('meck_listing_filter.snapshot')->peek('facilities') as $item) {
    $title = trim((string) ($item['title'] ?? ''));
    $url = (string) ($item['url'] ?? '');
    $path = FacilityOptions::path($url);
    if ($title === '' || $path === '') {
      continue;
    }
    if (in_array(mb_strtolower($title), $skip, TRUE)) {
      $say("skip (not a building): $title");
      continue;
    }
    if (isset($by_path[$path]) || isset($by_name[mb_strtolower($title)])) {
      continue;
    }
    $address = trim((string) preg_replace('/\s+/u', ' ', (string) ($item['address'] ?? '')));
    $say(($apply ? 'add' : 'would add') . ": $title | $url | $address");
    if ($apply) {
      $terms->create([
        'vid' => FacilityOptions::VOCABULARY,
        'name' => mb_substr($title, 0, 255),
        'field_facility_page' => [['uri' => FacilityOptions::key($url), 'title' => '', 'options' => []]],
        'field_facility_address' => mb_substr($address, 0, 255),
      ])->save();
    }
    $by_path[$path] = TRUE;
    $by_name[mb_strtolower($title)] = TRUE;
    $made++;
  }
  $say("$host: " . ($apply ? 'added' : 'would add') . " $made facilities.");
  return;
}

if ($mode === 'move') {
  [$by_path, $by_name] = $index();
  if (!$by_path && !$by_name) {
    $say("$host: no Facilities terms here yet (drush meck-shared-terms:sync).");
    return;
  }
  $db = \Drupal::database();
  if (!$db->schema()->tableExists('node__field_meck_locations')) {
    $say("$host: no Where offered field.");
    return;
  }
  $nids = $db->query("SELECT DISTINCT entity_id FROM {node_revision__field_meck_locations} WHERE field_meck_locations_key LIKE 'http%'")->fetchCol();
  $nodes = $types->getStorage('node');
  $changed = $missing = 0;
  foreach ($nids as $nid) {
    $default = $nodes->load($nid);
    if (!$default) {
      continue;
    }
    $revisions = [$default];
    $latest = $nodes->getLatestRevisionId($nid);
    if ($latest && (int) $latest !== (int) $default->getRevisionId()) {
      $revisions[] = $nodes->loadRevision($latest);
    }
    foreach ($revisions as $node) {
      $items = $node->get('field_meck_locations')->getValue();
      $dirty = FALSE;
      foreach ($items as &$item) {
        $key = (string) ($item['key'] ?? '');
        if (!preg_match('#^https?://#i', $key)) {
          continue;
        }
        $term = $by_path[FacilityOptions::path($key)] ?? $by_name[mb_strtolower(trim((string) ($item['title'] ?? '')))] ?? NULL;
        if (!$term) {
          $say("no match: node $nid \"{$node->label()}\" -> {$item['title']} ($key)");
          $missing++;
          continue;
        }
        $item['key'] = $term->uuid();
        $item['title'] = (string) $term->label();
        $item['url'] = $term->get('field_facility_page')->isEmpty() ? '' : (string) $term->get('field_facility_page')->uri;
        $dirty = TRUE;
      }
      unset($item);
      if ($dirty) {
        $say(($apply ? 'moved' : 'would move') . ": node $nid \"{$node->label()}\" (revision {$node->getRevisionId()})");
        $changed++;
        if ($apply) {
          $node->set('field_meck_locations', $items);
          $node->setNewRevision(FALSE);
          $node->setSyncing(TRUE);
          $node->save();
        }
      }
    }
  }
  $say("$host: " . ($apply ? 'moved' : 'would move') . " $changed revisions; $missing places not matched.");
  return;
}

$say('Use: seed [--apply] (County) or move [--apply] (any site).');
