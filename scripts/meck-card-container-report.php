<?php

/**
 * @file
 * Lists every Card container section and what is in it. Changes nothing.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-card-container-report.php
 *
 * For each node layout (and each default layout) with a "Meck: Card
 * container" section: the page, the section number, its cards per row and
 * the blocks in each row. "multi" marks blocks that lay out several cards
 * themselves (Icon card, CTA cards, ...): those need no container. A row of
 * one-card blocks needs a replacement that keeps them side by side.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;

// Blocks that hold and arrange several cards on their own.
$multi = ['meck_icon_card', 'meck_cta', 'meck_services_cards', 'meck_historic_property_cards', 'meck_facility_cards', 'meck_commissioner_cards', 'data_stat_cards'];

$etm = \Drupal::entityTypeManager();
$found = 0;
$pages = 0;
$describe = static function (array $sections, string $where) use (&$found, &$pages, $multi): void {
  $hit = FALSE;
  foreach ($sections as $delta => $section) {
    if ($section->getLayoutId() !== 'meck_card_container') {
      continue;
    }
    $hit = TRUE;
    $found++;
    $settings = $section->getLayoutSettings();
    echo "$where  section " . ($delta + 1) . " (cards per row: " . ($settings['cards_per_row'] ?? '?') . ")\n";
    $rows = [];
    foreach ($section->getComponents() as $component) {
      $rows[$component->getRegion()][$component->getWeight() . ':' . $component->getUuid()] = $component;
    }
    foreach (['row_one' => 'header', 'row_two' => 'cards', 'row_three' => 'footer'] as $region => $label) {
      $items = $rows[$region] ?? [];
      ksort($items, SORT_NATURAL);
      $names = [];
      foreach ($items as $component) {
        $id = $component->getPluginId();
        $label_text = (string) ($component->get('configuration')['label'] ?? '');
        $names[] = $id . (in_array($id, $multi, TRUE) ? ' [multi]' : '') . ($label_text !== '' ? " \"$label_text\"" : '');
      }
      echo "    $label: " . ($names ? count($names) . ' — ' . implode('; ', $names) : '(empty)') . "\n";
    }
  }
  $pages += $hit ? 1 : 0;
};

// Node layouts (current revision).
$storage = $etm->getStorage('node');
$ids = $storage->getQuery()->accessCheck(FALSE)->exists(OverridesSectionStorage::FIELD_NAME)->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $node) {
    $sections = $node->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    $alias = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id());
    $describe($sections, 'node/' . $node->id() . ' ' . $alias . ' (' . $node->bundle() . ')');
  }
  $storage->resetCache($chunk);
}

// Default layouts of content types.
foreach ($etm->getStorage('entity_view_display')->loadMultiple() as $display) {
  if ($display->getThirdPartySetting('layout_builder', 'enabled')) {
    $describe($display->getThirdPartySetting('layout_builder', 'sections') ?: [], 'default layout ' . $display->id());
  }
}

echo "\n$found Card container section(s) on $pages page(s) or default layout(s).\n";
