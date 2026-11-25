<?php

/**
 * @file
 * Adds the Popular Services section to the existing homepage, after the
 * hero search, without rebuilding the rest of the page.
 *
 * Run on the county (www) site: drush php:script scripts/meck-homepage-add-services.php
 * Safe to run again: it does nothing when the homepage already has a Meck
 * Services Cards block.
 */

use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;

$front = (string) \Drupal::config('system.site')->get('page.front');
$path = \Drupal::service('path_alias.manager')->getPathByAlias($front);
if (!preg_match('~^/node/(\d+)$~', $path, $m)) {
  echo "The front page is not a node; nothing to do.\n";
  return;
}
$node = \Drupal::entityTypeManager()->getStorage('node')->load($m[1]);
if (!$node || !$node->hasField('layout_builder__layout')) {
  echo "The front page has no Layout Builder layout; nothing to do.\n";
  return;
}
$has_services = static function (array $sections): bool {
  foreach ($sections as $section) {
    foreach ($section->getComponents() as $component) {
      if ($component->getPluginId() === 'meck_services_cards') {
        return TRUE;
      }
    }
  }
  return FALSE;
};
// Layout Builder Plus gives every section a UUID and re-saves the editor's
// copy when one is missing, which made a stale copy without this section.
$with_uuids = static function (array $sections): array {
  foreach ($sections as $section) {
    if (!$section->getThirdPartySetting('lb_plus', 'uuid')) {
      $section->setThirdPartySetting('lb_plus', 'uuid', \Drupal::service('uuid')->generate());
    }
  }
  return $sections;
};
$sections = $node->get('layout_builder__layout')->getSections();
$section = new Section('meck_one_column', ['label' => 'Popular Services']);
$section->setThirdPartySetting('lb_plus', 'uuid', \Drupal::service('uuid')->generate());
$section->appendComponent(new SectionComponent(\Drupal::service('uuid')->generate(), 'column_one', [
  'id' => 'meck_services_cards',
  'label' => 'Popular Services',
  'label_display' => '0',
  'provider' => 'meck_services_cards',
  'title' => 'Popular Services',
  'title_tag' => '2',
  'card_title_tag' => '3',
  'layout' => 'cards',
  'columns' => 3,
  'limit' => 6,
  'display_images' => FALSE,
]));
// After the hero search (the first section), before Latest News.
if ($has_services($sections)) {
  echo "The saved homepage already has a services listing.\n";
}
else {
  array_splice($sections, min(1, count($sections)), 0, [$section]);
  $node->set('layout_builder__layout', $with_uuids($sections));
  if ($node->hasField('moderation_state')) {
    $node->set('moderation_state', 'published');
  }
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Added Popular Services (Meck Services Cards).');
  $node->save();
  echo "Added Popular Services after the hero search.\n";
}

// An editor's unsaved copy of the layout: add the section there too, so
// saving the layout later keeps it. Nothing else in the copy changes.
$manager = \Drupal::service('plugin.manager.layout_builder.section_storage');
$repo = \Drupal::service('layout_builder.tempstore_repository');
$storage = $manager->load('overrides', ['entity' => \Drupal\Core\Plugin\Context\EntityContext::fromEntity($node)]);
if ($storage && $repo->has($storage)) {
  $copy = $repo->get($storage);
  if (!$has_services($copy->getSections())) {
    $copy->insertSection(min(1, count($copy->getSections())), clone $section);
    $repo->set($copy);
    echo "Also added it to the unsaved layout in the editor.\n";
  }
}
