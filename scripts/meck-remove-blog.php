<?php

/**
 * @file
 * Turns off the Blog content type, its roles, and Person in Page Feedback.
 *
 * Usage:
 *   drush php:script scripts/meck-remove-blog.php -- --dry-run
 *   drush php:script scripts/meck-remove-blog.php
 *
 * What it does:
 * Deletes the Blog content type when no Blog content exists. Drupal then
 * deletes what belongs only to it (fields, displays, URL pattern, language
 * settings) and takes the blog permissions out of the roles and Blog out of
 * the Editorial workflow, matching config/default. Blog and Person are taken
 * out of Page Feedback's content types (Person is not a content type here).
 * The Blog Admin and Blog Contributor roles are deleted; users who had them
 * keep their other roles (they are listed first).
 * It stops, changing nothing, if Blog content exists or if any search config
 * would change. No full config import is run.
 */

use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);

$type = NodeType::load('blog');
if ($type) {
  $count = (int) \Drupal::entityQuery('node')->accessCheck(FALSE)->condition('type', 'blog')->count()->execute();
  if ($count > 0) {
    echo "Stopped: $count Blog item(s) exist. Move or delete them first.\n";
    return;
  }
  $changes = \Drupal::service('config.manager')->getConfigEntitiesToChangeOnDependencyRemoval('config', [$type->getConfigDependencyName()]);
  foreach (['update' => 'updated', 'delete' => 'deleted'] as $key => $verb) {
    foreach ($changes[$key] ?? [] as $entity) {
      $name = $entity->getConfigDependencyName();
      if (str_starts_with($name, 'search_api.')) {
        echo "Stopped: removing Blog would change search config ($name).\n";
        return;
      }
      echo "  $verb: $name\n";
    }
  }
  echo "  deleted: node.type.blog\n";
  if (!$dry) {
    $type->delete();
  }
}
else {
  echo "Blog content type: already gone.\n";
}

foreach (['blog_admin', 'blog_contributor'] as $rid) {
  $role = Role::load($rid);
  if (!$role) {
    continue;
  }
  $uids = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('roles', $rid)->execute();
  $names = [];
  foreach (\Drupal::entityTypeManager()->getStorage('user')->loadMultiple($uids) as $account) {
    $names[] = $account->getAccountName();
  }
  echo "  deleted: role $rid" . ($names ? ' (taken from ' . implode(', ', $names) . ')' : ' (no users)') . "\n";
  if (!$dry) {
    $role->delete();
  }
}

$config = \Drupal::configFactory()->getEditable('meck_page_feedback.settings');
$types = (array) $config->get('node_types');
$left = array_values(array_diff($types, ['blog', 'person']));
if ($left !== $types) {
  echo "  Page Feedback content types: " . implode(', ', array_intersect($types, ['blog', 'person'])) . " removed\n";
  if (!$dry) {
    $config->set('node_types', $left)->save();
  }
}

echo $dry ? "Dry run: nothing saved.\n" : "Done. Run drush cr.\n";
