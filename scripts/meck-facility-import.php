<?php

/**
 * @file
 * Brings the live sites' facility pages into Meck Facility on this site (AFM).
 *
 *   drush php:script scripts/meck-facility-import.php              (dry run)
 *   drush php:script scripts/meck-facility-import.php -- --apply
 *
 * Options:
 *   --sites=   Live sites to read, comma list (default: health, hub, dcr, ada,
 *              css, www, luesa). HLC is left out: its "facilities" are
 *              historic landmarks (Historic Property pages on HLC).
 *   --apply    Save. Without it, nothing is saved.
 *   --keep-path  Keep each live page's address (importing onto the same site).
 *
 * One page per place: facilities at the same street address on any of the
 * sites become one Meck Facility (the copy with the most details wins; the
 * longest title is used). Ryan White program provider pages and pages with
 * no address (index pages) are left out. Places this site
 * already has (same title) are skipped. Address, location, details, summary,
 * facility category (by name, when this site has it) and DAM image come
 * along. Each page gets the address /facility/<title>. Prints, for every
 * live copy, its old address and the new page's address, for redirects.
 */

use Drupal\media\Entity\Media;
use Drupal\node\Entity\Node;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);
// --keep-path: keep the live page's address (for an import onto the same
// site, such as recycle's own facilities).
$keep_path = in_array('--keep-path', $args, TRUE);
$sites = ['health', 'hub', 'dcr', 'ada', 'css', 'www', 'luesa'];
foreach ($args as $a) {
  if (str_starts_with($a, '--sites=')) {
    $sites = array_filter(array_map('trim', explode(',', substr($a, 8))));
  }
}
$etm = \Drupal::entityTypeManager();
if (!$etm->getStorage('node_type')->load('meck_facility')) {
  echo "This site has no Meck Facility content type.\n";
  exit(1);
}
$http = \Drupal::httpClient();
$get = static function (string $url) use ($http): ?array {
  for ($try = 1; $try <= 3; $try++) {
    try {
      return json_decode((string) $http->get($url, ['timeout' => 60, 'headers' => ['Accept' => 'application/vnd.api+json']])->getBody(), TRUE) ?: [];
    }
    catch (\Throwable $e) {
      if ($try === 3) {
        return NULL;
      }
      sleep(5 * $try);
    }
  }
  return NULL;
};
$norm = static fn(string $t): string => preg_replace('/\s+/', ' ', strtolower(trim(preg_replace('/\s*-\s*new title\s*$/i', '', $t))));
$clean_title = static fn(string $t): string => trim(preg_replace(['/\s*-\s*new title\s*$/i', '/\bNorth west\b/'], ['', 'Northwest'], preg_replace('/\s+/', ' ', $t)));

echo ($apply ? 'APPLY' : 'DRY RUN') . ': facilities from ' . implode(', ', $sites) . " into Meck Facility here\n";

// Live facility pages, grouped by place (street address).
$places = [];
$skipped = [];
$addr_key = static function (string $street, string $city): string {
  $a = strtolower("$street $city");
  $a = preg_replace('/[^a-z0-9 ]+/', ' ', $a);
  $a = preg_replace(['/\broad\b/', '/\bdrive\b/', '/\bstreet\b/', '/\bavenue\b/', '/\bboulevard\b/', '/\bsuite\b.*$/'], ['rd', 'dr', 'st', 'ave', 'blvd', ''], $a);
  return trim(preg_replace('/\s+/', ' ', $a));
};
foreach ($sites as $site) {
  $source = "https://$site.mecknc.gov";
  $url = "$source/jsonapi/node/facility?filter[status]=1&sort=drupal_internal__nid&page[limit]=50";
  $n = 0;
  while ($url) {
    $r = $get($url);
    if ($r === NULL) {
      echo "  ! $source did not answer\n";
      break;
    }
    foreach ($r['data'] ?? [] as $item) {
      $n++;
      $path = (string) ($item['attributes']['path']['alias'] ?? '');
      $street = trim((string) ($item['attributes']['field_address']['address_line1'] ?? ''));
      // Program provider profiles stay on their site (Health's Ryan White
      // pages became draft Meck Pages there, Dec. 4, 2026); index pages
      // with no address are replaced by the Facilities listing.
      if (preg_match('~/ryan-white-program/~', $path) || $street === '') {
        $skipped[] = "$site$path (" . ($street === '' ? 'no address' : 'program provider') . ')';
        continue;
      }
      $title = $clean_title((string) $item['attributes']['title']);
      // One page per place: the same street address is the same place.
      $key = $addr_key($street, (string) ($item['attributes']['field_address']['locality'] ?? ''));
      $places[$key]['copies'][] = ['site' => $site, 'source' => $source, 'item' => $item, 'title' => $title];
    }
    $url = $r['links']['next']['href'] ?? NULL;
  }
  echo "  $site: $n facility pages\n";
}

// Pick the copy with the most details for each place.
$score = static function (array $item): int {
  $a = $item['attributes'];
  return strlen(strip_tags((string) ($a['field_details']['value'] ?? ''))) + (empty($a['field_address']['address_line1']) ? 0 : 500)
    + (empty($item['relationships']['field_image']['data']) ? 0 : 200);
};
$existing = [];
foreach ($etm->getStorage('node')->loadByProperties(['type' => ['meck_facility', 'facility']]) as $node) {
  $existing[$norm($node->label())] = $node;
}

$category_ids = static function (?array $rel, string $source) use ($get, $etm): array {
  $out = [];
  $data = $rel['data'] ?? [];
  $data = isset($data['id']) ? [$data] : (array) $data;
  foreach ($data as $d) {
    [, $bundle] = explode('--', $d['type']) + [1 => ''];
    $name = trim((string) ($get("$source/jsonapi/taxonomy_term/$bundle/{$d['id']}")['data']['attributes']['name'] ?? ''));
    $found = $name === '' ? [] : $etm->getStorage('taxonomy_term')->loadByProperties(['name' => $name]);
    if ($found) {
      $out[] = ['target_id' => reset($found)->id()];
    }
  }
  return $out;
};
$image_id = static function (?array $rel, string $source) use ($get, $etm, $apply): ?int {
  $d = $rel['data'] ?? NULL;
  if (!$d || ($d['type'] ?? '') !== 'media--acquia_dam_image') {
    return NULL;
  }
  $asset = $get("$source/jsonapi/media/acquia_dam_image/{$d['id']}")['data']['attributes']['acquia_dam_asset_id'] ?? NULL;
  if (empty($asset['asset_id'])) {
    return NULL;
  }
  $found = $etm->getStorage('media')->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.asset_id' => $asset['asset_id']]);
  $media = $found ? reset($found) : NULL;
  if (!$media && $apply) {
    $media = Media::create(['bundle' => 'acquia_dam_image', 'name' => $asset['asset_id'], 'acquia_dam_asset_id' => $asset, 'status' => 1, 'uid' => 1]);
    $media->save();
  }
  return $media ? (int) $media->id() : NULL;
};
$formats = array_keys(filter_formats());
$fmt = static fn(string $want) => in_array($want, $formats, TRUE) ? $want : 'full_html';
$alias_of = static fn(string $title): string => '/facility/' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Drupal::service('transliteration')->transliterate($title))), '-');

// Typos on the live sites (Dec. 2026).
$fix_address = static function (?array $addr): ?array {
  if ($addr) {
    foreach (['address_line1', 'address_line2'] as $k) {
      if (isset($addr[$k])) {
        $addr[$k] = trim(str_replace(['E\\Road', ' Steet'], ['Road', ' Street'], (string) $addr[$k]));
      }
    }
  }
  return $addr;
};
$new = $skip = 0;
$redirects = [];
ksort($places);
foreach ($places as $key => $place) {
  usort($place['copies'], static fn($x, $y) => $score($y['item']) <=> $score($x['item']));
  $best = $place['copies'][0];
  // The longest title among the copies (the fullest name of the place).
  $titles = array_column($place['copies'], 'title');
  usort($titles, static fn($x, $y) => strlen($y) <=> strlen($x));
  $place['title'] = $titles[0];
  $key = $norm($place['title']);
  $a = $best['item']['attributes'];
  $from = implode(', ', array_unique(array_column($place['copies'], 'site')));
  $alias = $keep_path && !empty($a['path']['alias']) ? (string) $a['path']['alias'] : $alias_of($place['title']);
  $has = isset($existing[$key]);
  $fixed = $fix_address($a['field_address'] ?? NULL) ?? [];
  $addr = trim(implode(' ', array_filter([$fixed['address_line1'] ?? '', $fixed['locality'] ?? ''])));
  echo sprintf("  %s %s | from %s | %s | %s\n", $has ? 'have' : 'new ', $place['title'], $from, $addr ?: 'no address', $alias);
  foreach ($place['copies'] as $c) {
    $old = (string) ($c['item']['attributes']['path']['alias'] ?? '');
    if ($old !== '') {
      $redirects[] = "{$c['site']}$old -> afm$alias";
    }
  }
  if ($has) {
    $skip++;
    continue;
  }
  $new++;
  if (!$apply) {
    continue;
  }
  $node = Node::create([
    'type' => 'meck_facility',
    'title' => $place['title'],
    'uid' => 1,
    'status' => 1,
    'field_address' => $fix_address($a['field_address'] ?? NULL),
    'field_location' => $a['field_location'] ?? NULL,
    'field_details' => isset($a['field_details']['value']) ? ['value' => $a['field_details']['value'], 'summary' => $a['field_details']['summary'] ?? '', 'format' => $fmt((string) ($a['field_details']['format'] ?? 'full_html'))] : NULL,
    'field_summary' => isset($a['field_summary']) ? ['value' => (string) $a['field_summary'], 'format' => $fmt('filtered_html')] : NULL,
    'field_facility_category' => $category_ids($best['item']['relationships']['field_facility_category'] ?? NULL, $best['source']),
    'field_exclude_from_search' => (int) !empty($a['field_exclude_from_search']),
    'path' => ['alias' => $alias, 'pathauto' => 0],
  ]);
  if ($mid = $image_id($best['item']['relationships']['field_image'] ?? NULL, $best['source'])) {
    $node->set('field_image', ['target_id' => $mid]);
  }
  if ($node->hasField('moderation_state')) {
    $node->set('moderation_state', 'published');
  }
  $node->setRevisionLogMessage('Imported from ' . $best['source'] . ' (' . $from . ')');
  $node->save();
}

echo ($apply ? '' : 'Would make ') . "$new new Meck Facility pages; $skip already here.\n";
echo 'Left out: ' . count($skipped) . "\n";
foreach ($skipped as $x) {
  echo "  - $x\n";
}
echo "Old addresses and their new page (for redirects):\n";
foreach ($redirects as $r) {
  echo "  $r\n";
}
echo $apply ? "Saved. Re-index: drush search-api:index content\n" : "Dry run only; run again with --apply to save.\n";
