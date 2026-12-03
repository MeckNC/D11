<?php

/**
 * @file
 * Replaces the old Datum news and event blocks with the Meck components.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-listing-convert.php            (dry run)
 *   drush php:script scripts/meck-listing-convert.php -- --apply
 *
 * Datum block (Meck Services Listing)         => Meck component
 *   latest_news_views_block ("Latest News")    => meck_news_listing (2x2 / 3x2)
 *   news_views_block ("News listing")          => meck_news_listing (Paged)
 *   event_components_views_block ("Events component") => meck_events_listing (No pager)
 *   events_views_block ("Event listing")       => meck_events_listing (Pager)
 *
 * Every setting is carried over: title and "Display view title", layout,
 * News Category / Event Category / Facility / Age group / Program type
 * filters (term and node UUIDs), images, address, number to display and the
 * "View all" link text and URL (a picked page becomes /node/ID). The block
 * keeps its UUID, region, weight and section.
 *
 * Node layouts get a new revision in the same moderation state, and the
 * node's Layout Builder draft is cleared so the editor shows the new layout.
 * Default layouts of content types are only reported.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\SectionComponent;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);

$map = [
  'latest_news_views_block' => 'meck_news_listing',
  'news_views_block' => 'meck_news_listing',
  'event_components_views_block' => 'meck_events_listing',
  'events_views_block' => 'meck_events_listing',
];
$modules = \Drupal::moduleHandler();

/**
 * UUIDs from a Datum entity_reference list ([{uuid: ...}, ...]).
 */
$uuids = static function ($list): array {
  $out = [];
  foreach ((array) $list as $item) {
    $uuid = is_object($item) ? ($item->uuid ?? '') : (is_array($item) ? ($item['uuid'] ?? '') : '');
    if (is_string($uuid) && preg_match('/^[0-9a-f-]{36}$/i', $uuid)) {
      $out[] = $uuid;
    }
  }
  return array_values(array_unique($out));
};

/**
 * The Datum link as [text, url].
 */
$link = static function ($l): array {
  if (!is_object($l)) {
    return ['', ''];
  }
  $text = trim((string) ($l->title ?? ''));
  $url = '';
  if (isset($l->entity->id) && ($l->entity->type ?? 'node') === 'node' && ctype_digit((string) $l->entity->id)) {
    $url = '/node/' . $l->entity->id;
  }
  elseif (!empty($l->url)) {
    $url = trim((string) $l->url);
  }
  return [$text, $url];
};

/**
 * New configuration for one Datum block.
 */
$convert = static function (string $plugin, array $old) use ($uuids, $link): array {
  $v = json_decode((string) ($old['filters']['value'] ?? '{}')) ?: new \stdClass();
  $base = [
    'label' => (string) ($old['label'] ?? ''),
    'label_display' => '0',
    'context_mapping' => $old['context_mapping'] ?? [],
  ];
  if (str_contains($plugin, 'news')) {
    [$text, $url] = $link($v->link ?? NULL);
    $layout = $plugin === 'news_views_block' ? 'block_1' : (in_array($v->layout ?? '', ['block_2', 'block_3'], TRUE) ? $v->layout : 'block_2');
    return ['id' => 'meck_news_listing', 'provider' => 'meck_news_listing'] + $base + [
      'display_title' => $plugin === 'news_views_block' ? FALSE : (bool) ($v->display_title ?? TRUE),
      'title' => trim((string) ($v->title ?? '')),
      'layout' => $layout,
      'news_categories' => $uuids($v->news_categories ?? []),
      'facilities' => $uuids($v->facilities ?? []),
      'display_images' => (bool) ($v->display_images ?? FALSE),
      'link_title' => $text,
      'link_url' => $url,
    ];
  }
  [$text, $url] = $plugin === 'event_components_views_block' ? $link($v->link ?? NULL) : ['', ''];
  return ['id' => 'meck_events_listing', 'provider' => 'meck_events_listing'] + $base + [
    'display_title' => $plugin === 'events_views_block' ? FALSE : (bool) ($v->display_title ?? TRUE),
    'title' => trim((string) ($v->title ?? '')),
    'num_display' => max(1, min(50, (int) ($v->num_display ?? 4))),
    'pagination' => $plugin === 'events_views_block' ? 'pager' : 'none',
    'event_categories' => $uuids($v->event_categories ?? []),
    'facilities' => $uuids($v->facilities ?? []),
    'age_groups' => $uuids($v->age_groups ?? []),
    'program_types' => $uuids($v->program_types ?? []),
    'display_images' => (bool) ($v->display_images ?? TRUE),
    'display_address' => (bool) ($v->display_address ?? TRUE),
    'link_title' => $text,
    'link_url' => $url,
  ];
};

$etm = \Drupal::entityTypeManager();
$storage = $etm->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$count = 0;
$missing = [];
$ids = $storage->getQuery()->accessCheck(FALSE)->exists(OverridesSectionStorage::FIELD_NAME)->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $changed = FALSE;
    $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id());
    foreach ($sections as $delta => $section) {
      foreach ($section->getComponents() as $uuid => $component) {
        $plugin = $component->getPluginId();
        if (!isset($map[$plugin])) {
          continue;
        }
        if (!$modules->moduleExists($map[$plugin])) {
          $missing[$map[$plugin]] = TRUE;
          echo "SKIPPED   node/" . $node->id() . " $alias: $plugin ($map[$plugin] is not enabled)\n";
          continue;
        }
        $config = $convert($plugin, $component->get('configuration'));
        $summary = $config['id'] . ' ' . json_encode(array_intersect_key($config, array_flip(['title', 'layout', 'pagination', 'num_display', 'news_categories', 'event_categories', 'facilities', 'link_title', 'link_url'])), JSON_UNESCAPED_SLASHES);
        echo ($apply ? 'CONVERTED ' : 'WOULD CONVERT ') . 'node/' . $node->id() . " $alias section " . ($delta + 1) . ": $plugin => $summary\n";
        $weight = $component->getWeight();
        $new = new SectionComponent($uuid, $component->getRegion(), $config, $component->get('additional') ?? []);
        $section->removeComponent($uuid);
        // appendComponent() gives the next weight; restore the old one so
        // the block keeps its place.
        $section->appendComponent($new);
        $new->setWeight($weight);
        $count++;
        $changed = TRUE;
      }
    }
    if ($changed && $apply) {
      $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
      $node->set(OverridesSectionStorage::FIELD_NAME, $sections);
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Datum news and event blocks replaced with Meck News Listing / Meck Events Listing.');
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
  }
  $storage->resetCache($chunk);
}

foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
  foreach ($display->getThirdPartySetting('layout_builder', 'sections') ?: [] as $delta => $section) {
    foreach ($section->getComponents() as $component) {
      if (isset($map[$component->getPluginId()])) {
        echo 'DEFAULT   ' . $display->id() . ' section ' . ($delta + 1) . ': ' . $component->getPluginId() . " in a default layout; change it in Manage display.\n";
      }
    }
  }
}

echo "\n" . ($apply ? "Converted $count" : "Would convert $count") . ' block(s).' . ($missing ? ' Not enabled here: ' . implode(', ', array_keys($missing)) . '.' : '') . ($apply ? '' : ' Dry run: nothing saved. Add -- --apply to save.') . "\n";
