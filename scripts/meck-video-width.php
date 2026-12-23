<?php

/**
 * @file
 * Sets the width of the YouTube videos already on a site's pages.
 *
 * Usage (per site):
 *   drush php:script scripts/meck-video-width.php            (dry run)
 *   drush php:script scripts/meck-video-width.php -- --apply
 *   ... -- --apply --node=12   (one page only)
 *
 * A video in a one column section becomes 75% wide, on the left (or where it
 * was placed, if it already had a narrower width). A video in a section with
 * two or more columns fills its column. Only "100%" and "Up to 650 pixels"
 * are changed; 75%, 67% and 50% in a one column section are an editor's
 * choice and stay.
 *
 * Reported and left alone: pages with a newer draft and pages with unsaved
 * Layout Builder changes. The page's earlier revision keeps the old width.
 */

use Drupal\layout_builder\Section;

$args = $extra ?? [];
$apply = in_array('--apply', $args, TRUE);
$only = 0;
foreach ($args as $arg) {
  if (preg_match('/^--node=(\d+)$/', $arg, $m)) {
    $only = (int) $m[1];
  }
}

// A save must not send mail to editors or subscribers.
$GLOBALS['config']['system.mail']['interface'] = ['default' => 'test_mail_collector'];
$GLOBALS['config']['mailsystem.settings']['defaults']['sender'] = 'test_mail_collector';
$GLOBALS['config']['mailsystem.settings']['modules'] = [];
\Drupal::configFactory()->reset('system.mail');
\Drupal::configFactory()->reset('mailsystem.settings');

$field = 'layout_builder__layout';
$storage = \Drupal::entityTypeManager()->getStorage('node');
$drafts = \Drupal::service('tempstore.shared')->get('layout_builder.section_storage.overrides');
$layouts = \Drupal::service('plugin.manager.core.layout');
$word = $apply ? 'DONE' : 'WOULD';
$pages = $changed = $left = 0;

// Changes the videos in a section list; returns one note per change.
$set = static function (array $sections) use ($layouts): array {
  $notes = [];
  foreach ($sections as $section) {
    assert($section instanceof Section);
    $columns = count($layouts->getDefinition($section->getLayoutId())->getRegionNames());
    foreach ($section->getComponents() as $component) {
      if ($component->getPluginId() !== 'responsive_youtube') {
        continue;
      }
      $config = $component->get('configuration');
      $old = (string) ($config['width'] ?? 'full');
      if ($columns === 1 && !in_array($old, ['full', '650'], TRUE)) {
        continue;
      }
      $new = $columns === 1 ? '75' : 'full';
      if ($new === $old) {
        continue;
      }
      // A placement saved with 100% was hidden from the editor: start at Left.
      $config['place'] = $old === 'full' ? 'left' : ($config['place'] ?? 'center');
      $config['width'] = $new;
      $component->setConfiguration($config);
      $notes[] = "$old>$new";
    }
  }
  return $notes;
};

$ids = $only ? [$only] : $storage->getQuery()->accessCheck(FALSE)->sort('nid')->execute();
foreach (array_chunk($ids, 50) as $chunk) {
  foreach ($storage->loadMultiple($chunk) as $nid => $node) {
    if (!$node->hasField($field) || $node->get($field)->isEmpty()) {
      continue;
    }
    $sections = $node->get($field)->getSections();
    $notes = $set($sections);
    if (!$notes) {
      continue;
    }
    $stop = $storage->getLatestRevisionId($nid) != $node->getRevisionId() ? 'newer draft' : '';
    foreach (['default', 'full'] as $mode) {
      foreach (['', '.' . $node->language()->getId()] as $suffix) {
        if ($drafts->get("node.$nid.$mode$suffix")) {
          $stop = 'unsaved layout changes';
        }
      }
    }
    if ($stop) {
      $left++;
      echo "STOP $nid $stop: ", $node->toUrl()->toString(), PHP_EOL;
      continue;
    }
    if ($apply) {
      $node->set($field, $sections);
      $node->setNewRevision(TRUE);
      $node->setRevisionLogMessage('Video width: 75% on its own, full width in columns.');
      $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
      $node->save();
    }
    $pages++;
    $changed += count($notes);
    echo "$word $nid ", implode(' ', $notes), ' ', $node->toUrl()->toString(), PHP_EOL;
  }
  $storage->resetCache($chunk);
}
\Drupal::state()->delete('system.test_mail_collector');

// Videos in a content type's default layout are configuration, not content.
foreach (\Drupal::configFactory()->listAll('core.entity_view_display.') as $name) {
  $n = substr_count(json_encode(\Drupal::config($name)->get('third_party_settings.layout_builder')) ?: '', '"id":"responsive_youtube"');
  if ($n) {
    echo "LEFT $name holds $n video(s)", PHP_EOL;
  }
}
echo "SUMMARY $changed videos on $pages pages, $left pages left alone", PHP_EOL;
