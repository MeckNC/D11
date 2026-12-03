<?php

/**
 * @file
 * Builds a filter (search) page with the Meck Listing Filter block.
 *
 * Usage (on the site):
 *   drush php:script scripts/meck-filter-page.php -- --source=parks --title="Park Search" --path=/park-search --tone=green --explorer
 *   drush php:script scripts/meck-filter-page.php -- --source=historic_properties --title="Historic Property Search" --path=/historic-property-search
 *
 * Options:
 *   --source=    What to list: parks, historic_properties, services or
 *                facilities (Meck Listing Filter sources).
 *   --title=     Page title.
 *   --path=      Page address.
 *   --tone=      navy (default), green, blue or teal.
 *   --explorer   Also put the Meck Listing Explorer on the front page, in its
 *                own section after the first one, pointing at this page.
 *   --dry-run    Say what would change; save nothing.
 *
 * Re-running keeps the page (found by its address) and replaces nothing an
 * editor added: the filter block is added only when the page has none, and
 * the Explorer only when the front page has none. Pages are published.
 */

use Drupal\layout_builder\Plugin\SectionStorage\OverridesSectionStorage;
use Drupal\layout_builder\Section;
use Drupal\layout_builder\SectionComponent;
use Drupal\node\Entity\Node;

$opts = ['source' => '', 'title' => '', 'path' => '', 'tone' => 'navy'];
$explorer = $dry = FALSE;
foreach ($extra ?? [] as $arg) {
  if (preg_match('/^--(source|title|path|tone)=(.*)$/s', $arg, $m)) {
    $opts[$m[1]] = trim($m[2]);
  }
  $explorer = $explorer || $arg === '--explorer';
  $dry = $dry || $arg === '--dry-run';
}
$sources = \Drupal::hasService('meck_listing_filter.sources') ? \Drupal::service('meck_listing_filter.sources')->options() : [];
if (!isset($sources[$opts['source']])) {
  echo "Unknown or unavailable --source. Available here: " . implode(', ', array_keys($sources)) . "\n";
  exit(1);
}
if ($opts['title'] === '' || !preg_match('~^/[a-z0-9/_-]+$~', $opts['path'])) {
  echo "Give --title and --path (for example --path=/park-search).\n";
  exit(1);
}
$tone = in_array($opts['tone'], ['navy', 'green', 'blue', 'teal'], TRUE) ? $opts['tone'] : 'navy';
$uuid = \Drupal::service('uuid');

$new_section = static function () use ($uuid): Section {
  $s = new Section('meck_one_column', ['label' => '', 'bg_color' => '', 'spacing_outer' => 'sm', 'spacing_inner' => 'remove']);
  $s->setThirdPartySetting('lb_plus', 'uuid', $uuid->generate());
  return $s;
};
$has_block = static function (array $sections, string $plugin): bool {
  foreach ($sections as $s) {
    foreach ($s->getComponents() as $c) {
      if ($c->getPluginId() === $plugin) {
        return TRUE;
      }
    }
  }
  return FALSE;
};
$save = static function (Node $node) use ($dry): void {
  if ($dry) {
    return;
  }
  if ($node->hasField('moderation_state')) {
    $node->set('moderation_state', 'published');
  }
  $node->setPublished();
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Filter page (scripts/meck-filter-page.php).');
  $node->save();
  // An unsaved Layout Builder draft from before this save would hide the new
  // section in the editor (Parks homepage Explorer, Dec. 2026).
  $drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
  foreach (['default', 'full'] as $mode) {
    foreach (['', '.' . $node->language()->getId()] as $lang) {
      $drafts->delete('node.' . $node->id() . '.' . $mode . $lang);
    }
  }
};

// The filter page.
$system_path = \Drupal::service('path_alias.manager')->getPathByAlias($opts['path']);
$node = preg_match('~^/node/(\d+)$~', $system_path, $m) ? Node::load($m[1]) : NULL;
if (!$node) {
  $node = Node::create(['type' => 'meck_page', 'title' => $opts['title'], 'uid' => 1, 'path' => ['alias' => $opts['path'], 'pathauto' => 0]]);
  echo ($dry ? 'Would make' : 'Made') . " the page {$opts['path']} (\"{$opts['title']}\").\n";
}
$sections = $node->hasField(OverridesSectionStorage::FIELD_NAME) ? $node->get(OverridesSectionStorage::FIELD_NAME)->getSections() : [];
if (!$has_block($sections, 'meck_listing_filter')) {
  $s = $new_section();
  $s->appendComponent(new SectionComponent($uuid->generate(), 'column_one', [
    'id' => 'meck_listing_filter',
    'label' => $opts['title'],
    'label_display' => '0',
    'provider' => 'meck_listing_filter',
    'source' => $opts['source'],
    'heading' => 'Filters',
    'per_page' => 12,
    'show_more' => 0,
    'collapsed' => [],
    'collapsed_saved' => FALSE,
    'labels' => [],
    'tone' => $tone,
  ]));
  $sections[] = $s;
  $node->set(OverridesSectionStorage::FIELD_NAME, $sections);
  echo ($dry ? 'Would add' : 'Added') . " the Meck Listing Filter ({$opts['source']}, $tone).\n";
}
else {
  echo "{$opts['path']} already has a Meck Listing Filter: left as it is.\n";
}
$save($node);

// The Explorer on the front page.
if ($explorer) {
  $front = (string) \Drupal::config('system.site')->get('page.front');
  $front = \Drupal::service('path_alias.manager')->getPathByAlias($front);
  $home = preg_match('~^/node/(\d+)$~', $front, $m) ? Node::load($m[1]) : NULL;
  if (!$home || !$home->hasField(OverridesSectionStorage::FIELD_NAME)) {
    echo "No front page node with a layout: the Explorer was not placed.\n";
  }
  else {
    $home_sections = $home->get(OverridesSectionStorage::FIELD_NAME)->getSections();
    if ($has_block($home_sections, 'meck_listing_explorer')) {
      echo "The front page already has a Meck Listing Explorer: left as it is.\n";
    }
    else {
      $s = $new_section();
      $s->appendComponent(new SectionComponent($uuid->generate(), 'column_one', [
        'id' => 'meck_listing_explorer',
        'label' => 'Explorer',
        'label_display' => '0',
        'provider' => 'meck_listing_filter',
        'source' => $opts['source'],
        'heading' => '',
        'target' => $opts['path'],
        'groups' => [],
        'button' => 'Apply',
        'popular' => TRUE,
        'popular_heading' => '',
        'tone' => $tone,
      ]));
      array_splice($home_sections, min(1, count($home_sections)), 0, [$s]);
      $home->set(OverridesSectionStorage::FIELD_NAME, $home_sections);
      $save($home);
      echo ($dry ? 'Would put' : 'Put') . ' the Meck Listing Explorer on the front page (node/' . $home->id() . "), after its first section, pointing at {$opts['path']}.\n";
    }
  }
}
echo $dry ? "Dry run: nothing saved.\n" : "Done.\n";
