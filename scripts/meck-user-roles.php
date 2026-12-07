<?php

/**
 * @file
 * Applies the editing roles and Editorial workflow changes to this site.
 *
 * Usage:
 *   drush php:script scripts/meck-user-roles.php -- --dry-run
 *   drush php:script scripts/meck-user-roles.php
 *   drush cr
 *
 * What it does (the lists are in scripts/data/meck-user-roles.yml):
 * - Editorial workflow: adds the Ready to publish state with Submit for
 *   publishing and Send back to draft, relabels the two review states as
 *   Retired, removes the two "Send to Review" transitions, lets Publish start
 *   from Draft, Ready to publish and the retired review state, and sets which
 *   transitions send an email. The content types the workflow covers are
 *   left as they are. Content already in a retired state stays there and can
 *   be published, archived or moved back to Draft.
 * - Roles: Webmaster becomes Department Webmaster and Content Admin becomes
 *   Communication Specialist (machine names unchanged); permissions are added
 *   to and removed from Developer, Webmaster, Content Admin, Content
 *   Contributor and Authenticated user. A permission this site does not
 *   define is skipped and listed. The permissions for the removed
 *   transitions are taken from every role.
 * - Deletes the Department Services Contributor, Facilities Contributor,
 *   Pages Contributor and Public Information Officer roles (with their bulk
 *   "add role" and "remove role" actions). Users who had them keep their
 *   other roles and are listed first.
 * Safe to run again: a second run reports nothing to change. No full config
 * import is run.
 */

use Drupal\Core\Serialization\Yaml;
use Drupal\system\Entity\Action;
use Drupal\user\Entity\Role;
use Drupal\workflows\Entity\Workflow;

$args = (array) ($extra ?? []);
$dry = in_array('--dry-run', $args, TRUE);
$data = Yaml::decode(file_get_contents(__DIR__ . '/data/meck-user-roles.yml'));
$changed = FALSE;

// 1. Editorial workflow.
$workflow = Workflow::load('editorial');
if (!$workflow) {
  echo "Stopped: this site has no Editorial workflow.\n";
  return;
}
$plugin = $workflow->getTypePlugin();
$config = $plugin->getConfiguration();
$before = $config;
foreach ($data['workflow']['states'] as $id => $state) {
  $config['states'][$id] = $state;
}
$removed_transitions = array_keys(array_diff_key($config['transitions'], $data['workflow']['transitions']));
$config['transitions'] = $data['workflow']['transitions'];
foreach ($config['transitions'] as $id => $transition) {
  if (!isset($config['states'][$transition['to']]) || array_diff($transition['from'], array_keys($config['states']))) {
    echo "Stopped: transition $id uses a state this site's workflow does not have.\n";
    return;
  }
}
ksort($config['states']);
ksort($config['transitions']);
$emails = $data['workflow']['emails'];
$emails_before = $workflow->getThirdPartySetting('workbench_email', 'workbench_email_templates', NULL);
$email_module = \Drupal::moduleHandler()->moduleExists('workbench_email');
if ($email_module) {
  $templates = \Drupal::entityTypeManager()->getStorage('workbench_email_template')->loadMultiple();
  foreach ($emails as $transition => $list) {
    $emails[$transition] = array_intersect_key($list, $templates);
    if ($missing = array_diff_key($list, $templates)) {
      echo "  email template not on this site, skipped: " . implode(', ', array_keys($missing)) . " ($transition)\n";
    }
  }
  $emails = array_filter($emails);
}
if ($config != $before || ($email_module && $emails != $emails_before)) {
  $changed = TRUE;
  foreach (array_diff_key($config['states'], $before['states']) as $id => $state) {
    echo "  workflow state added: {$state['label']} ($id)\n";
  }
  foreach ($config['states'] as $id => $state) {
    if (isset($before['states'][$id]) && $before['states'][$id]['label'] !== $state['label']) {
      echo "  workflow state relabelled: {$before['states'][$id]['label']} => {$state['label']}\n";
    }
  }
  foreach (array_diff_key($config['transitions'], $before['transitions']) as $id => $transition) {
    echo "  workflow transition added: {$transition['label']} ($id)\n";
  }
  foreach ($removed_transitions as $id) {
    echo "  workflow transition removed: {$before['transitions'][$id]['label']} ($id)\n";
  }
  foreach ($config['transitions'] as $id => $transition) {
    if (isset($before['transitions'][$id]) && $before['transitions'][$id]['from'] != $transition['from']) {
      echo "  workflow transition $id now starts from: " . implode(', ', $transition['from']) . "\n";
    }
  }
  if ($email_module && $emails != $emails_before) {
    echo "  workflow emails now sent on: " . implode(', ', array_keys($emails)) . "\n";
  }
  if (!$dry) {
    $plugin->setConfiguration($config);
    if ($email_module) {
      $workflow->setThirdPartySetting('workbench_email', 'workbench_email_templates', $emails);
    }
    $workflow->save();
  }
}
else {
  echo "Editorial workflow: nothing to change.\n";
}

// 2. Permissions of transitions that no longer exist, on every role. The
// new transitions' permissions are defined once the workflow is saved.
$defined = array_keys(\Drupal::service('user.permissions')->getPermissions());
foreach (array_keys($data['workflow']['transitions']) as $id) {
  // In a dry run the new transitions are not saved yet.
  $defined[] = "use editorial transition $id";
}
// Found from the roles themselves, so a second run still clears them.
$stale = [];
foreach (Role::loadMultiple() as $role) {
  foreach ($role->getPermissions() as $permission) {
    if (preg_match('/^use editorial transition (.+)$/', $permission, $m) && !isset($data['workflow']['transitions'][$m[1]])) {
      $stale[$permission] = $permission;
    }
  }
}
$stale = array_values($stale);
foreach (Role::loadMultiple() as $role) {
  if ($role->isAdmin() || isset($data['roles'][$role->id()]) || in_array($role->id(), $data['delete_roles'], TRUE)) {
    continue;
  }
  if ($held = array_intersect($stale, $role->getPermissions())) {
    $changed = TRUE;
    echo "  role {$role->id()}: removed " . implode(', ', $held) . "\n";
    if (!$dry) {
      array_map([$role, 'revokePermission'], $held);
      $role->save();
    }
  }
}

// 3. Roles to edit.
foreach ($data['roles'] as $rid => $spec) {
  $role = Role::load($rid);
  if (!$role) {
    echo "  role $rid: not on this site, skipped.\n";
    continue;
  }
  $has = $role->getPermissions();
  $add = array_diff($spec['add'], $has);
  $skip = array_diff($add, $defined);
  $add = array_diff($add, $skip);
  $remove = array_intersect(array_unique(array_merge($spec['remove'], $stale)), $has);
  $relabel = $role->label() !== $spec['label'];
  if ($skip) {
    echo "  role $rid: " . count($skip) . " permission(s) not defined on this site, skipped: " . implode('; ', $skip) . "\n";
  }
  if ($add || $remove || $relabel) {
    $changed = TRUE;
    echo "  role $rid: " . ($relabel ? "label {$role->label()} => {$spec['label']}; " : '') . count($add) . " permission(s) added, " . count($remove) . " removed\n";
    foreach ($remove as $permission) {
      echo "      - $permission\n";
    }
    if ($dry) {
      continue;
    }
    array_map([$role, 'grantPermission'], $add);
    array_map([$role, 'revokePermission'], $remove);
    $role->set('label', $spec['label'])->save();
  }
  foreach (['add' => 'Add the %s role to the selected user(s)', 'remove' => 'Remove the %s role from the selected user(s)'] as $op => $pattern) {
    $action = Action::load("user_{$op}_role_action.$rid");
    $label = sprintf($pattern, $spec['label']);
    if ($action && $action->label() !== $label) {
      $changed = TRUE;
      echo "  bulk action relabelled: $label\n";
      if (!$dry) {
        $action->set('label', $label)->save();
      }
    }
  }
}

// 4. Roles to delete.
foreach ($data['delete_roles'] as $rid) {
  $role = Role::load($rid);
  if (!$role) {
    continue;
  }
  $changed = TRUE;
  $uids = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('roles', $rid)->execute();
  $names = [];
  foreach (\Drupal::entityTypeManager()->getStorage('user')->loadMultiple($uids) as $account) {
    $names[] = $account->getAccountName();
  }
  echo "  deleted: role $rid ({$role->label()})" . ($names ? ', taken from ' . implode(', ', $names) : ', no users') . "\n";
  if (!$dry) {
    $role->delete();
  }
}

if (!$changed) {
  echo "Nothing to change.\n";
}
echo $dry ? "Dry run: nothing saved.\n" : "Done. Run drush cr.\n";
