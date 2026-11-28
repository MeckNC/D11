<?php

/**
 * @file
 * Puts Meck Facility Cards on the County Facilities page.
 *
 * Usage:
 *   drush php:script scripts/meck-facility-listing.php -- --dry-run
 *   drush php:script scripts/meck-facility-listing.php
 *   drush php:script scripts/meck-facility-listing.php -- --path=/facilities
 *
 * Options:
 *   --dry-run  Print what would change; save nothing.
 *   --path=    The page (URL alias). Default /service/county-facilities.
 *
 * What it does:
 * The page's sections that hold only image text cards (the www sync's
 * snapshot of www's old facilities listing) are replaced by one section
 * with a Meck Facility Cards block: every county site's facilities, live,
 * grouped by category, regular cards with images, address and Directions,
 * category tags and the services offered at each. Other sections stay. The
 * change is a new revision, so it can be reverted. Re-running does nothing
 * once the block is on the page.
 */

use Drupal\Component\Uuid\Php as Uuid;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$alias = '/service/county-facilities';
foreach ($args as $a) {
  if (str_starts_with($a, '--path=')) {
    $alias = '/' . trim(substr($a, 7), ' /');
  }
}

if (!\Drupal::moduleHandler()->moduleExists('meck_facility_cards')) {
  echo "Meck Facility Cards is not enabled: drush en meck_facility_cards\n";
  return;
}
$path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
$node = preg_match('~^/node/(\d+)$~', $path, $m) ? Node::load($m[1]) : NULL;
if (!$node || !$node->hasField('layout_builder__layout')) {
  echo "No Layout Builder page at $alias.\n";
  return;
}

$sections = $node->get('layout_builder__layout')->getSections();
foreach ($sections as $section) {
  foreach ($section->getComponents() as $component) {
    if ($component->getPluginId() === 'meck_facility_cards') {
      echo "$alias already has Meck Facility Cards; nothing to do.\n";
      return;
    }
  }
}

$keep = [];
$replaced = 0;
$insert_at = NULL;
foreach ($sections as $i => $section) {
  $ids = array_map(fn($c) => $c->getPluginId(), $section->getComponents());
  if ($ids && !array_diff($ids, ['meck_image_text_card'])) {
    $replaced++;
    $insert_at ??= count($keep);
    continue;
  }
  $keep[] = $section;
}
$insert_at ??= count($keep);

$uuid = (new Uuid())->generate();
$block = new SectionComponent($uuid, 'column_one', [
  'id' => 'meck_facility_cards',
  'label' => 'Meck Facility Cards',
  'label_display' => '0',
  'provider' => 'meck_facility_cards',
  'title' => '',
  'layout' => 'cards',
  'columns' => 3,
  'limit' => 0,
  'summary' => 'short',
  'display_images' => TRUE,
  'group_by' => 'department',
  'group_title_tag' => '2',
  'show_facilities' => TRUE,
  'show_address' => TRUE,
  'show_tags' => TRUE,
  'include_projects' => FALSE,
  'source' => 'filters',
]);
$settings = [
  'label' => '',
  'bg_color' => '',
  'spacing_outer' => 'md',
  'spacing_inner' => 'remove',
];
$new = new Section('meck_one_column', $settings, [$uuid => $block]);
array_splice($keep, $insert_at, 0, [$new]);

echo sprintf("%s (node %d): %d snapshot section(s) replaced by Meck Facility Cards (grouped by category) at section %d; %d section(s) in all.\n", $alias, $node->id(), $replaced, $insert_at, count($keep));
if ($dry) {
  echo "Dry run: nothing saved.\n";
  return;
}
$node->set('layout_builder__layout', $keep);
$node->setNewRevision(TRUE);
$node->setRevisionUserId(1);
$node->setRevisionLogMessage('Meck Facility Cards in place of the facilities snapshot (scripts/meck-facility-listing.php)');
$node->save();
// An unsaved Layout Builder draft would hide the new layout in the editor.
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
foreach (['default', 'full'] as $mode) {
  foreach (['', '.' . $node->language()->getId()] as $lang) {
    $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
  }
}
echo "Saved.\n";
