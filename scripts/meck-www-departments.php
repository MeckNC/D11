<?php

/**
 * @file
 * Imports Department terms (and their metadata) from www.mecknc.gov.
 *
 * Usage:
 *   drush php:script scripts/meck-www-departments.php
 *   drush php:script scripts/meck-www-departments.php -- --dry-run
 *   drush php:script scripts/meck-www-departments.php -- --also=https://health.mecknc.gov
 *
 * Options:
 *   --dry-run  Print what would change; save nothing.
 *   --also=    More county sites (comma list) whose departments are imported
 *              after www's, for departments www does not have (for example
 *              "Initiatives"). A name already imported is not overwritten.
 *   --keep     Only fill empty fields on terms that already exist.
 *
 * Reads each site's public JSON:API (published Department terms only) and
 * creates or updates this site's Department term of the same name with:
 *   description           -> Description (same text; format kept when it
 *                            exists here, else Full HTML)
 *   field_department_url  -> Department URL
 *   field_image           -> Image (the same Acquia DAM asset)
 *   field_meck_highlight  -> Department color (field_meck_color), the
 *                            theme class turned into a Meck palette ref
 *
 * Meck Services Cards uses these for department headings, descriptions,
 * images and colors. Re-running updates the same terms; nothing is
 * duplicated. Needs Meck Services Cards 1.1.0 (Department color field).
 */

use Drupal\media\Entity\Media;
use Drupal\taxonomy\Entity\Term;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$keep = in_array('--keep', $args, TRUE);
$sites = ['https://www.mecknc.gov'];
foreach ($args as $a) {
  if (str_starts_with($a, '--also=')) {
    foreach (explode(',', substr($a, 7)) as $site) {
      $site = rtrim(trim($site), '/');
      if (preg_match('#^https://[a-z0-9.-]+\.mecknc\.gov$#i', $site) && !in_array($site, $sites, TRUE)) {
        $sites[] = $site;
      }
      elseif ($site !== '') {
        echo "Skipped $site: only https://*.mecknc.gov sites.\n";
      }
    }
  }
}

const MECK_COLOR_FIELD = 'field_meck_color';

// www theme highlight classes (without primary-/secondary-color-) => refs.
$colors = [
  'purple' => 'county_2020/purple',
  'blue' => 'county_2020/blue',
  'red' => 'county_2020/poppy_red_adjusted',
  'poppy-red' => 'county_2020/poppy_red_adjusted',
  'poppy-red-adjusted' => 'county_2020/poppy_red_adjusted',
  'teal' => 'county_2020/teal',
  'gold' => 'county_2020/gold',
  'green' => 'county_2020/green',
  'logo-blue' => 'county_2020/logo_blue',
  'faded-purple' => 'county_2020/faded_purple',
  'overlay-gray' => 'county_2020/overlay_gray',
];

$etm = \Drupal::entityTypeManager();
$http = \Drupal::httpClient();
$terms = $etm->getStorage('taxonomy_term');
$palette = \Drupal::hasService('meck_colors.palette') ? \Drupal::service('meck_colors.palette') : NULL;

if (!$etm->getStorage('taxonomy_vocabulary')->load('department')) {
  echo "No Department vocabulary on this site.\n";
  return;
}
$probe = Term::create(['vid' => 'department', 'name' => 'probe']);
if (!$probe->hasField(MECK_COLOR_FIELD)) {
  echo "The Department color field is missing: deploy Meck Services Cards 1.1.0 and run drush updb first.\n";
  return;
}

$get = static function (string $url) use ($http): array {
  $res = $http->get($url, ['headers' => ['Accept' => 'application/vnd.api+json'], 'timeout' => 30]);
  return json_decode((string) $res->getBody(), TRUE) ?: [];
};

// A highlight value ('{"color":"primary-color-gold"}' or an array) => ref.
$color_ref = static function (mixed $highlight) use ($colors, $palette): string {
  if (is_string($highlight)) {
    $highlight = json_decode($highlight, TRUE) ?? ['color' => $highlight];
  }
  $class = is_array($highlight) ? (string) ($highlight['color'] ?? '') : '';
  $key = preg_replace('/^(?:primary|secondary)-color-/', '', strtolower(trim($class)));
  $ref = $colors[$key] ?? '';
  if ($ref !== '' && $palette && !$palette->cssVar($ref)) {
    return '';
  }
  return $ref;
};

// A DAM image media's UUID for an asset (linked when missing here).
$media_cache = [];
$dam_media = static function (?array $asset, string $name) use (&$media_cache, $etm, $dry): ?Media {
  $id = $asset['asset_id'] ?? NULL;
  if (!$id) {
    return NULL;
  }
  if (array_key_exists($id, $media_cache)) {
    return $media_cache[$id];
  }
  $storage = $etm->getStorage('media');
  $found = $storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.asset_id' => $id]);
  $media = $found ? reset($found) : NULL;
  if (!$media && !$dry) {
    try {
      $media = Media::create([
        'bundle' => 'acquia_dam_image',
        'name' => $name ?: $id,
        'acquia_dam_asset_id' => [
          'asset_id' => $id,
          'version_id' => $asset['version_id'] ?? NULL,
          'external_id' => $asset['external_id'] ?? NULL,
        ],
        'status' => 1,
        'uid' => 1,
      ]);
      $media->save();
    }
    catch (\Throwable $e) {
      echo "  ! DAM image $id could not be linked: {$e->getMessage()}\n";
      $media = NULL;
    }
  }
  return $media_cache[$id] = $media;
};

$formats = array_keys(filter_formats());
$done = [];
$counts = ['created' => 0, 'updated' => 0, 'unchanged' => 0];

foreach ($sites as $site) {
  echo "== $site\n";
  $url = "$site/jsonapi/taxonomy_term/department?filter%5Bstatus%5D=1&include=field_image&page%5Blimit%5D=50";
  $items = [];
  $included = [];
  try {
    while ($url) {
      $res = $get($url);
      array_push($items, ...($res['data'] ?? []));
      foreach ($res['included'] ?? [] as $inc) {
        $included[$inc['id']] = $inc;
      }
      $url = $res['links']['next']['href'] ?? NULL;
    }
  }
  catch (\Throwable $e) {
    echo "  ! Could not read $site: {$e->getMessage()}\n";
    continue;
  }

  foreach ($items as $item) {
    $a = $item['attributes'] ?? [];
    $name = trim((string) ($a['name'] ?? ''));
    if ($name === '' || isset($done[mb_strtolower($name)])) {
      continue;
    }
    $done[mb_strtolower($name)] = TRUE;

    $values = [];
    $desc = $a['description'] ?? NULL;
    if (is_array($desc) && trim(strip_tags((string) ($desc['value'] ?? ''))) !== '') {
      $values['description'] = [
        'value' => (string) $desc['value'],
        'format' => in_array($desc['format'] ?? '', $formats, TRUE) ? $desc['format'] : 'full_html',
      ];
    }
    $link = $a['field_department_url'] ?? NULL;
    $uri = is_array($link) ? trim((string) ($link['uri'] ?? '')) : '';
    if (str_starts_with($uri, 'internal:/')) {
      $uri = $site . substr($uri, strlen('internal:'));
    }
    if (preg_match('#^https?://#i', $uri)) {
      $values['field_department_url'] = ['uri' => $uri, 'title' => (string) ($link['title'] ?? '')];
    }
    if (($ref = $color_ref($a['field_meck_highlight'] ?? NULL)) !== '') {
      $values[MECK_COLOR_FIELD] = $ref;
    }
    $img = $item['relationships']['field_image']['data'] ?? NULL;
    $img = $img ? ($included[$img['id']] ?? NULL) : NULL;
    $media = $img ? $dam_media($img['attributes']['acquia_dam_asset_id'] ?? NULL, (string) ($img['attributes']['name'] ?? $name)) : NULL;
    if ($media) {
      $values['field_image'] = ['target_id' => $media->id()];
    }

    $found = $terms->loadByProperties(['vid' => 'department', 'name' => $name]);
    $term = $found ? reset($found) : NULL;
    $new = !$term;
    if ($new) {
      $term = Term::create(['vid' => 'department', 'name' => $name, 'status' => 1]);
    }
    $changed = [];
    foreach ($values as $field => $value) {
      if (!$term->hasField($field)) {
        continue;
      }
      if ($keep && !$new && !$term->get($field)->isEmpty()) {
        continue;
      }
      $current = $term->get($field)->getValue()[0] ?? NULL;
      $wanted = is_array($value) ? $value : ['value' => $value];
      if ($current !== NULL && array_intersect_key($current, $wanted) == $wanted) {
        continue;
      }
      $term->set($field, $value);
      $changed[] = $field === MECK_COLOR_FIELD ? "color $value" : $field;
    }
    if ($new || $changed) {
      $counts[$new ? 'created' : 'updated']++;
      echo ($new ? '  + ' : '  ~ ') . $name . ($changed ? ' (' . implode(', ', $changed) . ')' : '') . ($dry ? ' [dry run]' : '') . "\n";
      if (!$dry) {
        $term->save();
      }
    }
    else {
      $counts['unchanged']++;
    }
  }
}

echo sprintf("Done: %d created, %d updated, %d unchanged%s.\n", $counts['created'], $counts['updated'], $counts['unchanged'], $dry ? ' (dry run, nothing saved)' : '');
