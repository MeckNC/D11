<?php

/**
 * @file
 * Archives this site's copies of buildings that now have a www page.
 *
 * Usage (on each department site, never on www):
 *   drush php:script scripts/meck-facility-archive.php
 *   drush php:script scripts/meck-facility-archive.php -- --apply
 *
 * Options:
 *   --apply   Archive them. Without it, only lists what would be archived
 *             (the default, so a plain run changes nothing).
 *
 * What it does:
 * scripts/meck-facility-pages.php builds one Meck Facility page per building
 * on www (at /facility/...). The same building is often still a Facility
 * page on several department sites. Meck Facility Cards groups the copies
 * of each building from the search index; for every group that has a www
 * /facility/ page, this script finds the copies on this site and moves each
 * one to the Editorial workflow's Archived state: unpublished, kept with
 * its revisions, restorable. Nothing is deleted and no redirect is made, so
 * the old address shows "page not found".
 *
 * The workflow's "moved to Archived" emails (workbench_email) are not sent
 * for these: the queued emails for the archived pages are removed.
 * Pages already archived or unpublished are left alone.
 *
 * Needs Meck Facility Cards 1.0.3 and the www facility pages in the index.
 */

use Drupal\Core\Url;

$args = (array) ($extra ?? []);
$apply = in_array('--apply', $args, TRUE);

/**
 * A hostname's site key: www, parkandrec, dcr... (dev/stage parts removed).
 *
 * The same rule as scripts/meck_modules.py.
 */
$site_key = static function (string $host): string {
  $env = '(?:stage|staging|test|dev|qa|ode\d*)';
  $host = strtolower(trim($host));
  $labels = array_values(array_filter(explode('.', $host), 'strlen'));
  if (count($labels) > 2 && preg_match('/^' . $env . '$/', $labels[0])) {
    array_shift($labels);
  }
  $first = $labels[0] ?? '';
  $first = preg_replace('/^' . $env . '[-_]/', '', $first);
  return (string) preg_replace('/[-_]' . $env . '$/', '', $first);
};

$here = $site_key((string) parse_url(Url::fromRoute('<front>')->setAbsolute()->toString(), PHP_URL_HOST));
if ($here === 'www' || $here === 'mecknc') {
  echo "This is www: run it on the department sites, not here.\n";
  return;
}
if (!\Drupal::hasService('meck_facility_cards.source')) {
  echo "Meck Facility Cards is not enabled: drush en meck_facility_cards\n";
  return;
}
$etm = \Drupal::entityTypeManager();
$workflow = $etm->hasDefinition('workflow') ? $etm->getStorage('workflow')->load('editorial') : NULL;
if (!$workflow || !$workflow->getTypePlugin()->hasState('archived')) {
  echo "The Editorial workflow has no Archived state here; nothing done.\n";
  return;
}

// Every building with all its copies (partner sites and projects too).
$cards = \Drupal::service('meck_facility_cards.source')->cards([], 0, FALSE, FALSE, [], FALSE, TRUE, TRUE);
$aliases = \Drupal::service('path_alias.manager');
$nodes = $etm->getStorage('node');
$moderation = \Drupal::service('content_moderation.moderation_information');
$found = [];
foreach ($cards as $card) {
  $copies = (array) ($card['copies'] ?? []);
  $www = NULL;
  foreach ($copies as $url) {
    $path = (string) parse_url($url, PHP_URL_PATH);
    if ($site_key((string) parse_url($url, PHP_URL_HOST)) === 'www' && str_starts_with($path, '/facility/')) {
      $www = $url;
    }
  }
  if ($www === NULL) {
    continue;
  }
  foreach ($copies as $url) {
    if ($site_key((string) parse_url($url, PHP_URL_HOST)) !== $here) {
      continue;
    }
    $path = (string) parse_url($url, PHP_URL_PATH);
    $internal = $aliases->getPathByAlias($path);
    if (!preg_match('#^/node/(\d+)$#', $internal, $m)) {
      echo "- {$card['title']}: $path is not a page here, skipped\n";
      continue;
    }
    $node = $nodes->load((int) $m[1]);
    if (!$node || !in_array($node->bundle(), ['facility', 'meck_facility'], TRUE)) {
      echo "- {$card['title']}: $path is not a facility page, skipped\n";
      continue;
    }
    if (!$moderation->isModeratedEntity($node)) {
      echo "- {$node->label()}: not in the Editorial workflow, skipped\n";
      continue;
    }
    if ($node->get('moderation_state')->value === 'archived' || !$node->isPublished()) {
      continue;
    }
    $found[$node->id()] = [$node, $path, $www];
  }
}

if (!$found) {
  echo "No copies here to archive.\n";
  return;
}
echo ($apply ? 'Archiving ' : 'Would archive ') . count($found) . " facility page(s) on $here:\n";
foreach ($found as [$node, $path, $www]) {
  echo "  {$node->label()}  $path  (www page: $www)\n";
}
if (!$apply) {
  echo "Nothing changed. Run again with -- --apply to archive them.\n";
  return;
}

$uuids = [];
foreach ($found as [$node]) {
  $node->set('moderation_state', 'archived');
  $node->setNewRevision(TRUE);
  $node->setRevisionLogMessage('Archived: this building now has one page on www (scripts/meck-facility-archive.php).');
  $node->setRevisionUserId(1);
  $node->save();
  $uuids[$node->uuid()] = TRUE;
}

// Drop the workflow emails queued for these pages; keep every other one.
$queue = \Drupal::queue('workbench_email_send:node');
$dropped = 0;
$keep = [];
while ($item = $queue->claimItem(60)) {
  $data = $item->data;
  if (is_object($data) && method_exists($data, 'getUuid') && isset($uuids[$data->getUuid()])) {
    $queue->deleteItem($item);
    $dropped++;
  }
  else {
    $keep[] = $item;
  }
}
foreach ($keep as $item) {
  $queue->releaseItem($item);
}
echo "Done: " . count($uuids) . " archived; $dropped workflow email(s) not sent.\n";
