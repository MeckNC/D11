<?php

/**
 * @file
 * Historic property pages: the maps two pages lost when they were copied.
 *
 * Usage (on the HLC site):
 *   drush php:script scripts/meck-historic-missing-maps.php            (dry run)
 *   drush php:script scripts/meck-historic-missing-maps.php -- --apply
 *
 * Two pages on hl.mecknc.gov show maps that did not come over with the page
 * (read Dec. 9, 2026). This adds them back in a "Map" section at the end of
 * each page's layout:
 * - Funderburk Brothers Buildings: its two Google maps (159 N. Trade St. and
 *   130 Library Lane) as Responsive Google Map blocks, set up like the maps
 *   scripts/meck-property-map-convert.php makes;
 * - Trolley Walk: its Google My Maps map of the walk. Responsive Google Map
 *   does not take My Maps, so this one is an Embed code block (Meck Text
 *   where Embed code is not installed) holding the same map, 16:9, titled.
 *
 * On Stage the Trolley Walk page holds a Responsive Google Map with the My
 * Maps address, which shows nothing: that block is taken out and the Embed
 * code block goes in its place at the end.
 *
 * A page that already has a working map block is left alone, so the script
 * can be run again. Each changed page gets a new revision in the same moderation
 * state; its Layout Builder draft is cleared.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

$apply = in_array('--apply', $extra ?? [], TRUE);
$pages = [
  '/historic-properties/funderburk-brothers-buildings' => [
    ['kind' => 'google', 'heading' => 'Map: 159 N. Trade St.', 'location' => "159 N. Trade St.\nMatthews, NC 28105", 'source' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3263.5959634753026!2d-80.72455802381981!3d35.116798572774655!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x885426a9f8f5081b%3A0x5274d7001e81572b!2s159%20N%20Trade%20St%2C%20Matthews%2C%20NC%2028105!5e0!3m2!1sen!2sus!4v1718635909179!5m2!1sen!2sus'],
    ['kind' => 'google', 'heading' => 'Map: 130 Library Lane', 'location' => "130 Library Lane\nMatthews, NC 28105", 'source' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3263.590864152489!2d-80.72496992381988!3d35.116925872774594!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x885426a9f62199ed%3A0xdaaf62d5bf55ddbd!2s130%20Library%20Ln%2C%20Matthews%2C%20NC%2028105!5e0!3m2!1sen!2sus!4v1718634972005!5m2!1sen!2sus'],
  ],
  '/historic-properties/trolley-walk' => [
    ['kind' => 'mymaps', 'heading' => 'Map', 'source' => 'https://www.google.com/maps/d/embed?mid=1EJK7tUSPfifWN-busiTMH6x6wqdj5IQ&ehbc=2E312F&noprof=1'],
  ],
];

$blocks = \Drupal::service('plugin.manager.block');
$uuid = \Drupal::service('uuid');
$storage = \Drupal::entityTypeManager()->getStorage('node');
$paths = \Drupal::service('path_alias.manager');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$count = 0;
foreach ($pages as $alias => $maps) {
  $internal = $paths->getPathByAlias($alias);
  $node = preg_match('~^/node/(\d+)$~', $internal, $m) ? $storage->load($m[1]) : NULL;
  if (!$node || $node->bundle() !== 'meck_historic_property' || !$node->hasField(OverridesSectionStorage::FIELD_NAME)) {
    echo "NOT FOUND $alias\n";
    continue;
  }
  $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
  if (!$sections) {
    echo "SKIPPED $alias (no layout of its own)\n";
    continue;
  }
  // A Responsive Google Map holding a My Maps address shows nothing (the
  // block does not take My Maps): it is replaced by the map below.
  $replaced = 0;
  foreach ($sections as $delta => $section) {
    foreach ($section->getComponents() as $cuuid => $component) {
      if ($component->getPluginId() === 'responsive_google_map' && preg_match('~google\.[a-z.]+/maps/d/~i', (string) ($component->get('configuration')['map']['source'] ?? ''))) {
        $section->removeComponent($cuuid);
        $replaced++;
      }
    }
    if ($replaced && !$section->getComponents()) {
      unset($sections[$delta]);
    }
  }
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $component) {
      $conf = $component->get('configuration');
      $text = (string) ($conf['code'] ?? '') . (string) ($conf['data']['text']['value'] ?? '');
      if ($component->getPluginId() === 'responsive_google_map' || preg_match('~<iframe\b[^>]*google\.[a-z.]+/maps~i', $text)) {
        echo "LEFT ALONE $alias (already has a map)\n";
        continue 3;
      }
    }
  }
  $map_section = new Section('meck_one_column', ['label' => 'Map']);
  $made = [];
  foreach ($maps as $weight => $map) {
    $title = 'Map of ' . $node->label() . (count($maps) > 1 ? ', ' . strtok($map['location'], "\n") : '');
    if ($map['kind'] === 'google') {
      if (!$blocks->hasDefinition('responsive_google_map')) {
        echo "SKIPPED $alias (Responsive Google Map is not installed)\n";
        continue 2;
      }
      $component = new SectionComponent($uuid->generate(), 'column_one', [
        'id' => 'responsive_google_map',
        'label' => 'Map',
        'label_display' => '0',
        'provider' => 'responsive_google_map',
        'heading' => $map['heading'],
        'heading_level' => '2',
        'heading_display' => '',
        'heading_highlight' => '',
        'heading_center' => FALSE,
        'heading_none' => FALSE,
        'map' => [
          'source' => $map['source'],
          'title' => $title,
          'location' => $map['location'],
          'zoom' => 0,
          'map_type' => 'roadmap',
          'aspect' => '16x9',
          'height' => 450,
          'directions' => TRUE,
          'click_to_load' => FALSE,
        ],
        'width' => 'full',
      ]);
      $made[] = 'Responsive Google Map';
    }
    else {
      $code = '<h2>' . htmlspecialchars($map['heading']) . '</h2>'
        . '<div style="position: relative; width: 100%; padding-bottom: 56.25%;">'
        . '<iframe src="' . htmlspecialchars($map['source']) . '" title="' . htmlspecialchars($title) . '" loading="lazy" allowfullscreen style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;"></iframe>'
        . '</div>';
      if ($blocks->hasDefinition('meck_embed_code')) {
        $component = new SectionComponent($uuid->generate(), 'column_one', [
          'id' => 'meck_embed_code',
          'label' => 'Map',
          'label_display' => '0',
          'provider' => 'meck_embed_code',
          'code' => $code,
          'note' => 'Google My Maps map copied from the page on hl.mecknc.gov.',
        ]);
        $made[] = 'Embed code';
      }
      else {
        $component = new SectionComponent($uuid->generate(), 'column_one', [
          'id' => 'meck_text',
          'label' => 'Map',
          'label_display' => '0',
          'provider' => 'meck_text',
          'data' => ['text' => ['value' => $code, 'format' => 'full_html'], 'bg_color' => '', 'text_color' => '', 'use_palette_colors' => FALSE],
        ]);
        $made[] = 'Meck Text';
      }
    }
    $component->setWeight($weight);
    $map_section->appendComponent($component);
  }
  $count++;
  echo ($apply ? 'CHANGED ' : 'WOULD CHANGE ') . 'node/' . $node->id() . ' ' . $alias . ' [' . implode(', ', $made) . ($replaced ? '; replaces a map block that showed nothing' : '') . "]\n";
  if (!$apply) {
    continue;
  }
  $state = $node->hasField('moderation_state') ? $node->get('moderation_state')->value : NULL;
  $node->set(OverridesSectionStorage::FIELD_NAME, array_merge(array_values($sections), [$map_section]));
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Map from hl.mecknc.gov added back.');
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
echo "\n" . ($apply ? "Changed $count page(s)." : "Would change $count page(s). Dry run: nothing saved. Add -- --apply to save.") . "\n";
