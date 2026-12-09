<?php

/**
 * @file
 * Historic property pages: the page title band => a Meck Hero with the photo.
 *
 * Usage (on the HLC site):
 *   drush php:script scripts/meck-historic-title-to-hero.php            (dry run)
 *   drush php:script scripts/meck-historic-title-to-hero.php -- --apply
 *   drush php:script scripts/meck-historic-title-to-hero.php -- --only=/historic-properties/carolina-theatre --apply
 *
 * Each Historic property page gets a Meck Hero (Meck Hero 1.3.0, photo
 * placement "Beside the text") as the first section of its layout:
 * - the heading is the page title, as the page's H1;
 * - the text is the year from the page's hero on hl.mecknc.gov, such as
 *   "(ca. 1927)", then the page's Summary;
 * - the photo is the hero photo on hl.mecknc.gov
 *   (scripts/data/hlc-landmark-heroes.yml), else the page's Image, marked
 *   decorative (empty alt text) as it is there.
 * The page's own title band is hidden ("Hide page title"), so the name shows
 * once. The page's Image is set to the hero photo when they differ, so cards
 * show the same photo. Nothing else in the layout changes.
 *
 * A page that already has a Meck Hero is left alone, so the script can be
 * run again. Each changed page gets a new revision in the same moderation
 * state; its Layout Builder draft is cleared.
 */

use Drupal\Core\Serialization\Yaml;
use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\media\Entity\Media;

$apply = in_array('--apply', $extra ?? [], TRUE);
$only = '';
foreach ($extra ?? [] as $arg) {
  if (str_starts_with((string) $arg, '--only=')) {
    $only = rtrim(substr((string) $arg, 7), '/');
  }
}
if (!\Drupal::service('plugin.manager.block')->hasDefinition('meck_hero')) {
  echo "Meck Hero is not installed on this site. Nothing changed.\n";
  return;
}
$live = Yaml::decode((string) file_get_contents(__DIR__ . '/data/hlc-landmark-heroes.yml')) ?: [];
$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$media_storage = $etm->getStorage('media');
$aliases = \Drupal::service('path_alias.manager');
$uuid = \Drupal::service('uuid');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');

// The site's image media for a hl.mecknc.gov hero photo: the media with that
// DAM external ID, else the DAM asset found by file name (and the same
// external ID), linked as media (as scripts/meck-www-sync.php does).
$dam = static function (string $ext, string $file) use ($media_storage, $apply, &$notes): ?object {
  $found = $media_storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.external_id' => $ext]);
  if ($found) {
    return reset($found);
  }
  if (!\Drupal::hasService('acquia_dam.client.factory')) {
    return NULL;
  }
  $base = pathinfo($file, PATHINFO_FILENAME);
  try {
    $res = \Drupal::service('acquia_dam.client.factory')->getSiteClient()->search('fn:' . $base . '*', '-created_date', 20);
  }
  catch (\Throwable $e) {
    $notes[] = 'DAM search failed: ' . $e->getMessage();
    return NULL;
  }
  foreach ($res['items'] ?? [] as $item) {
    if (($item['external_id'] ?? '') !== $ext) {
      continue;
    }
    $found = $media_storage->loadByProperties(['bundle' => 'acquia_dam_image', 'acquia_dam_asset_id.asset_id' => $item['id']]);
    if ($found) {
      return reset($found);
    }
    $media = Media::create([
      'bundle' => 'acquia_dam_image',
      'name' => $item['filename'] ?? $base,
      'acquia_dam_asset_id' => ['asset_id' => $item['id'], 'version_id' => $item['version_id'] ?? NULL, 'external_id' => $ext],
      'status' => 1,
      'uid' => 1,
    ]);
    if ($apply) {
      $media->save();
    }
    return $media;
  }
  return NULL;
};

$ids = $storage->getQuery()->accessCheck(FALSE)->condition('type', 'meck_historic_property')->sort('nid')->execute();
$count = 0;
$skipped = 0;
$no_photo = [];
$no_year = [];
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $path = $aliases->getAliasByPath('/node/' . $node->id());
    if ($only !== '' && $path !== $only) {
      continue;
    }
    if (!$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
      continue;
    }
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    if (!$sections) {
      // The page follows the type's default layout: no layout of its own to
      // put a hero in.
      echo 'SKIPPED node/' . $node->id() . ' ' . $node->label() . " (no layout of its own)\n";
      $skipped++;
      continue;
    }
    foreach ($sections as $section) {
      foreach ($section->getComponents() as $component) {
        if ($component->getPluginId() !== 'meck_hero') {
          continue;
        }
        // A hero this script made before it marked the photo decorative:
        // the DAM alt text of these photos is an ID, not a description.
        $conf = $component->get('configuration');
        if (($conf['photo_layout'] ?? '') === 'beside' && empty($conf['decorative'])) {
          $count++;
          echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $path . " [hero photo marked decorative]\n";
          if ($apply) {
            $conf['decorative'] = TRUE;
            $component->setConfiguration($conf);
            $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
            $node->set(OverridesSectionStorage::FIELD_NAME, array_values($sections));
            $node->setNewRevision(TRUE);
            $node->setRevisionLogMessage('Hero photo marked decorative.');
            $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
            if ($state) {
              $node->set('moderation_state', $state);
            }
            $node->save();
          }
          continue 3;
        }
        $skipped++;
        continue 3;
      }
    }
    $notes = [];
    $row = $live[$path] ?? [];
    $media = NULL;
    if (!empty($row['image'])) {
      $media = $dam((string) $row['image'], (string) ($row['file'] ?? ''));
      if (!$media) {
        $notes[] = 'production photo ' . $row['image'] . ' not found in DAM';
      }
    }
    $own = $node->hasField('field_image') ? $node->get('field_image')->entity : NULL;
    if ($media && $node->hasField('field_image') && (!$own || $own->uuid() !== $media->uuid())) {
      $notes[] = $own ? 'Image changed to the production photo' : 'Image set';
      if ($apply) {
        $node->set('field_image', ['target_id' => $media->id()]);
      }
    }
    elseif (!$media && $own) {
      $media = $own;
      $notes[] = "the page's own Image";
    }
    if (!$media) {
      $no_photo[] = $path;
      $notes[] = 'NO PHOTO';
    }
    $year = trim((string) ($row['year'] ?? ''));
    if ($year === '') {
      $no_year[] = $path;
      $notes[] = 'no year';
    }
    $summary = $node->hasField('field_summary') ? trim(strip_tags(html_entity_decode((string) $node->get('field_summary')->value, ENT_QUOTES | ENT_HTML5))) : '';
    $text = implode("\n\n", array_filter([$year !== '' ? '(' . $year . ')' : '', $summary]));

    $hero = new SectionComponent($uuid->generate(), 'column_one', [
      'id' => 'meck_hero',
      'label' => mb_substr((string) $node->label(), 0, 120),
      'provider' => 'meck_hero',
      'label_display' => '0',
      'title' => (string) $node->label(),
      'heading_level' => '1',
      'heading_display' => '2',
      'text' => $text,
      'media_uuid' => $media ? (string) $media->uuid() : '',
      // Decorative (empty alt), as on hl.mecknc.gov: the DAM alt text of
      // these photos is an ID, not a description.
      'decorative' => TRUE,
      'primary_text' => '',
      'primary_url' => '',
      'secondary_text' => '',
      'secondary_url' => '',
      'focus_x' => NULL,
      'focus_y' => NULL,
      'focus_mode' => '',
      'gradient' => '',
      'photo_layout' => 'beside',
    ]);
    $section = new Section('meck_full_width', ['label' => 'Hero', 'bg_color' => '', 'spacing_outer' => 'remove', 'spacing_inner' => 'remove']);
    $section->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
    $section->appendComponent($hero);

    $count++;
    echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $path . ($year !== '' ? ' (' . $year . ')' : '') . ($notes ? ' [' . implode('; ', $notes) . ']' : '') . "\n";
    if (!$apply) {
      continue;
    }
    $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
    $node->set(OverridesSectionStorage::FIELD_NAME, array_merge([$section], array_values($sections)));
    if ($node->hasField('field_page_title_color')) {
      $node->set('field_page_title_color', ['value' => $node->get('field_page_title_color')->value, 'hide_title' => 1]);
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Page title band replaced by a Meck Hero with the photo.');
    $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    if ($state) {
      $node->set('moderation_state', $state);
    }
    $node->save();
    foreach (['default', 'full'] as $mode) {
      foreach (['', '.' . $node->language()->getId()] as $lang) {
        $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
      }
    }
  }
  $storage->resetCache($chunk);
}
echo "\n" . ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . " Left alone: $skipped.\n";
if ($no_photo) {
  echo 'No photo (' . count($no_photo) . '): ' . implode(', ', $no_photo) . "\n";
}
if ($no_year) {
  echo 'No year (' . count($no_year) . '): ' . implode(', ', $no_year) . "\n";
}
