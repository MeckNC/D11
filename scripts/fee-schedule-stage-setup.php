<?php

/**
 * @file
 * Puts the Fee schedule block (fee_schedule 1.5.0, fees from a CSV file) on
 * the Public Health fee schedule page, in place of the embedded JavaScript
 * fee schedule (its two data blocks and the script that draws the table).
 *
 * Usage (a dry run unless --apply is given):
 *   drush php:script scripts/fee-schedule-stage-setup.php
 *   drush php:script scripts/fee-schedule-stage-setup.php -- --apply
 * Options:
 *   --path=/service/public-health-fee-schedule  The page (default).
 *   --heading="Fee schedule, FY 2027"            The block's heading.
 *
 * What --apply does:
 * - Creates (once) a Document media item "Public Health fee schedule FY 2027
 *   (CSV)" from scripts/fee-schedule/public-health-fees-fy2027.csv, the 472
 *   fees exported from the live page on Dec. 11, 2026. Run again, it reuses
 *   that media item and does not replace its file (Edit rows may have
 *   changed it).
 * - Removes the layout components whose text holds the embedded fee
 *   schedule ("FeeSchedule") and puts one Fee schedule block where the
 *   first of them was. A Fee schedule block already on the page is updated
 *   instead, so the script can run again.
 * - Saves the page as a new published revision with a log message.
 */

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\fee_schedule\FeeScheduleCsv;
use Drupal\fee_schedule\FeeScheduleData;
use Drupal\layout_builder\SectionComponent;

$apply = FALSE;
$path = '/service/public-health-fee-schedule';
$heading = 'Fee schedule, FY 2027';
foreach ($extra ?? [] as $a) {
  if ($a === '--apply') {
    $apply = TRUE;
  }
  elseif (str_starts_with($a, '--path=')) {
    $path = '/' . ltrim(substr($a, 7), '/');
  }
  elseif (str_starts_with($a, '--heading=')) {
    $heading = substr($a, 10);
  }
}
$media_name = 'Public Health fee schedule FY 2027 (CSV)';
$csv_source = __DIR__ . '/fee-schedule/public-health-fees-fy2027.csv';
echo ($apply ? 'APPLY' : 'DRY RUN (add -- --apply to save)') . " on " . \Drupal::request()->getSchemeAndHttpHost() . "\n";

if (!\Drupal::moduleHandler()->moduleExists('fee_schedule') || !class_exists(FeeScheduleCsv::class)) {
  echo "fee_schedule 1.5.0 is not on this site yet: deploy the code, then drush cr.\n";
  return;
}

$etm = \Drupal::entityTypeManager();
$internal = \Drupal::service('path_alias.manager')->getPathByAlias($path);
if (!preg_match('~^/node/(\d+)$~', $internal, $m) || !($node = $etm->getStorage('node')->load((int) $m[1]))) {
  echo "No page at $path.\n";
  return;
}
echo "Page: node/{$node->id()} \"{$node->label()}\"" . ($node->hasField('moderation_state') ? ' (' . $node->get('moderation_state')->value . ')' : '') . "\n";
if (!$node->hasField('layout_builder__layout')) {
  echo "This page has no Layout Builder layout; nothing done.\n";
  return;
}

// The text of a component: inline blocks and reusable custom blocks.
$component_text = static function (SectionComponent $c) use ($etm): string {
  $conf = $c->get('configuration');
  $plugin = (string) ($conf['id'] ?? '');
  $block = NULL;
  if (str_starts_with($plugin, 'inline_block:')) {
    if (!empty($conf['block_revision_id'])) {
      $block = $etm->getStorage('block_content')->loadRevision($conf['block_revision_id']);
    }
    elseif (!empty($conf['block_serialized'])) {
      $block = unserialize($conf['block_serialized'], ['allowed_classes' => TRUE]);
    }
  }
  elseif (str_starts_with($plugin, 'block_content:')) {
    $found = $etm->getStorage('block_content')->loadByProperties(['uuid' => substr($plugin, 14)]);
    $block = $found ? reset($found) : NULL;
  }
  if (!$block) {
    return json_encode($conf) ?: '';
  }
  $text = '';
  foreach ($block->getFields() as $field) {
    foreach ($field as $item) {
      $text .= ' ' . ($item->value ?? '');
    }
  }
  return $text;
};

$sections = $node->get('layout_builder__layout')->getSections();
$remove = [];
$existing = NULL;
$place = NULL;
foreach ($sections as $si => $section) {
  echo "Section " . ($si + 1) . ' (' . $section->getLayoutId() . ")\n";
  $components = $section->getComponents();
  uasort($components, static fn ($a, $b) => $a->getWeight() <=> $b->getWeight());
  foreach ($components as $uuid => $c) {
    $conf = $c->get('configuration');
    $plugin = (string) ($conf['id'] ?? '');
    $label = (string) ($conf['label'] ?? '');
    $text = $component_text($c);
    $is_js = str_contains($text, 'FeeSchedule');
    $mark = '';
    if ($plugin === 'fee_schedule') {
      $existing ??= [$si, $uuid];
      $mark = '  <- Fee schedule block (will be updated)';
    }
    elseif ($is_js) {
      $remove[] = [$si, $uuid];
      $place ??= [$si, $c->getRegion(), $c->getWeight()];
      $mark = '  <- embedded fee schedule (will be removed)';
    }
    $snippet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? ''), 0, 70);
    echo "  [{$c->getRegion()} {$c->getWeight()}] $plugin \"$label\" $snippet$mark\n";
  }
}
if (!$existing && !$place) {
  echo "No embedded fee schedule and no Fee schedule block on this page; nothing done.\n";
  return;
}

// The CSV media item.
$media_storage = $etm->getStorage('media');
$found = $media_storage->loadByProperties(['name' => $media_name]);
$media = $found ? reset($found) : NULL;
if ($media) {
  echo "Media: reusing media/{$media->id()} \"$media_name\".\n";
}
else {
  $types = FeeScheduleCsv::mediaTypes();
  if (!$types) {
    echo "No local Document media type that allows .csv files; nothing done.\n";
    return;
  }
  echo "Media: will create \"$media_name\" ({$types[0]}) from " . basename($csv_source) . "\n";
  if ($apply) {
    $dir = 'public://fee-schedule';
    \Drupal::service('file_system')->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
    $file = \Drupal::service('file.repository')->writeData((string) file_get_contents($csv_source), "$dir/public-health-fees-fy2027.csv", FileExists::Rename);
    $file->setPermanent();
    $file->save();
    $type = $etm->getStorage('media_type')->load($types[0]);
    $field = $type->getSource()->getConfiguration()['source_field'];
    $media = $media_storage->create(['bundle' => $types[0], 'name' => $media_name, $field => ['target_id' => $file->id()], 'status' => 1, 'uid' => 1]);
    $media->save();
    echo "Media: created media/{$media->id()}.\n";
  }
}
$read = $media ? FeeScheduleCsv::read($media) : FeeScheduleCsv::parse((string) file_get_contents($csv_source)) + ['error' => ''];
echo "Fees in the file: " . count($read['rows']) . ($read['error'] ? " ERROR: {$read['error']}" : '') . "\n";
foreach (FeeScheduleCsv::check($read['rows'], $read['lines']) as $issue) {
  echo "  File check: $issue\n";
}

$data = FeeScheduleData::normalize([
  'heading' => $heading,
  'heading_level' => '2',
  'intro' => 'Find the charge for a clinic visit, lab test, vaccine, dental service, permit or record. Search by service, drug or code, or choose a service area.',
  'effective' => '2026-11-01',
  'reviewed' => date('Y-m-d'),
  'reviewed_by' => 'Public Health',
  'effective_text' => 'November 2026',
  'source' => 'file',
  'data_file' => $media ? $media->uuid() : '',
  'service_heading' => 'Treatment or service',
  'fee_heading' => 'FY 27 fee',
  'show_filter' => TRUE,
  'filter_label' => 'Search fees',
  'filter_hint' => 'Searches this table only. Try a code, such as 90675, or a word, such as “rabies”.',
  'show_category' => TRUE,
  'sortable' => TRUE,
  'show_print' => TRUE,
  'print_org' => 'Mecklenburg County Public Health',
  'print_count' => TRUE,
  'none_text' => 'No fees match. Check the spelling, try the code, or choose “All categories.”',
  'note' => '',
  'doc_text' => '',
  'contact_text' => 'Questions about a fee? Contact Public Health',
  'contact_url' => '',
]);
if (!$apply) {
  echo "Would " . ($existing ? 'update the Fee schedule block' : 'add a Fee schedule block where the first embedded block is') . ' and remove ' . count($remove) . " embedded block(s).\n";
  return;
}
$errors = FeeScheduleData::validate($data, TRUE);
if ($errors) {
  echo "The block settings do not validate:\n";
  foreach ($errors as $k => $e) {
    echo "  $k: $e\n";
  }
  return;
}
$config = ['id' => 'fee_schedule', 'label' => 'Fee schedule', 'label_display' => '0', 'provider' => 'fee_schedule', 'data' => $data];
if ($existing) {
  [$si, $uuid] = $existing;
  $component = $sections[$si]->getComponent($uuid);
  $component->setConfiguration($config);
}
else {
  [$si, $region, $weight] = $place;
  $sections[$si]->appendComponent(new SectionComponent(\Drupal::service('uuid')->generate(), $region, $config));
  // appendComponent() puts it last; put it where the first embedded block was.
  $components = $sections[$si]->getComponents();
  end($components)->setWeight($weight);
}
foreach ($remove as [$si, $uuid]) {
  $sections[$si]->removeComponent($uuid);
}
$node->set('layout_builder__layout', $sections);
if ($node->hasField('moderation_state')) {
  $node->set('moderation_state', 'published');
}
$node->setNewRevision(TRUE);
$node->setRevisionLogMessage('Fee schedule block (fees from a CSV file, fee_schedule 1.5.0) replaces the embedded JavaScript fee schedule.');
$node->setRevisionUserId(1);
$node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
$node->save();
echo "Saved node/{$node->id()} as a new published revision.\n";
