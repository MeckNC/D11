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
 *   publishing and Send back to draft, removes the two old review states
 *   (kept, relabelled Retired, only where a page or old revision is in
 *   one), removes the two "Send to Review" transitions, lets Publish start
 *   from Draft and Ready to publish, and sets which
 *   transitions send an email (on the email templates, where Workbench
 *   Email 3 reads it). Meck Ordinance is put under the workflow; the other
 *   content types the workflow covers are left as they are. Content already
 *   in a retired state stays there and can be published, archived or moved
 *   back to Draft.
 * - Email templates: Back to Draft, Submit for Publishing, Published,
 *   Archived and Draft Created (made when missing; To Published and To
 *   Archived are renamed). The two Transition to Review templates are
 *   deleted.
 * - Every workflow email goes to the site's Department Webmasters; fixed
 *   email addresses are removed from the email templates.
 * - Moderation dashboard: the "In review" list also shows Ready to publish.
 * - Scheduling (publish on / unpublish on) is turned on for every content
 *   type under the workflow, with its fields on the edit form.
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
// The old review states: gone where nothing uses them, kept (as Retired)
// where a page is or was in one, so those pages and revisions still work.
$removed_states = [];
foreach ($data['workflow']['retired_states'] ?? [] as $id => $state) {
  if (!isset($config['states'][$id])) {
    continue;
  }
  if ($plugin->workflowStateHasData($workflow, $plugin->getState($id))) {
    $config['states'][$id] = $state;
    foreach ($data['workflow']['retired_states_from'] as $transition_id) {
      $config['transitions'][$transition_id]['from'][] = $id;
      sort($config['transitions'][$transition_id]['from']);
    }
    echo "  workflow state kept, pages or old revisions use it: {$state['label']} ($id)\n";
  }
  else {
    $removed_states[$id] = $config['states'][$id]['label'];
    unset($config['states'][$id]);
  }
}
foreach ($config['transitions'] as $id => $transition) {
  if (!isset($config['states'][$transition['to']]) || array_diff($transition['from'], array_keys($config['states']))) {
    echo "Stopped: transition $id uses a state this site's workflow does not have.\n";
    return;
  }
}
// Content types to put under the workflow (their existing pages keep their
// published or unpublished status: Published or Draft).
$added_types = [];
foreach ($data['workflow']['add_types'] ?? [] as $type) {
  if (\Drupal\node\Entity\NodeType::load($type) && !in_array($type, $config['entity_types']['node'] ?? [], TRUE)) {
    $config['entity_types']['node'][] = $type;
    sort($config['entity_types']['node']);
    $added_types[] = $type;
  }
}
ksort($config['states']);
ksort($config['transitions']);
// Workbench Email 3 keeps "which transitions send this email" on each email
// template (its Transitions tick boxes), not on the workflow: the workflow's
// old workbench_email_templates setting is not read any more, so it is
// removed here, with the workflow's enforced dependencies on the templates
// (the templates now depend on the workflow).
$email_module = \Drupal::moduleHandler()->moduleExists('workbench_email');
$template_changes = [];
$templates = [];
$legacy = FALSE;
if ($email_module) {
  $template_storage = \Drupal::entityTypeManager()->getStorage('workbench_email_template');
  $templates = $template_storage->loadMultiple();
  // Email templates this site does not have yet. Their transitions and
  // recipients are set below, with the others.
  foreach ($data['workflow']['email_templates'] ?? [] as $template_id => $spec) {
    if (isset($templates[$template_id])) {
      continue;
    }
    $changed = TRUE;
    echo "  email template added: {$spec['label']} ($template_id)\n";
    $templates[$template_id] = $template_storage->create([
      'id' => $template_id,
      'label' => $spec['label'],
      'format' => 'plain_text',
      'subject' => $spec['subject'],
      'body' => ['value' => $spec['body'], 'format' => 'plain_text'],
    ]);
    if (!$dry) {
      $templates[$template_id]->save();
    }
  }
  foreach ($data['workflow']['email_labels'] ?? [] as $template_id => $label) {
    if (isset($templates[$template_id]) && $templates[$template_id]->label() !== $label) {
      $changed = TRUE;
      echo "  email template renamed: {$templates[$template_id]->label()} => $label ($template_id)\n";
      $templates[$template_id]->set('label', $label);
      if (!$dry) {
        $templates[$template_id]->save();
      }
    }
  }
  // Templates to delete are deleted after the workflow is saved (below).
  $delete_templates = array_intersect_key($templates, array_flip($data['workflow']['delete_email_templates'] ?? []));
  $templates = array_diff_key($templates, $delete_templates);
  $wanted = [];
  foreach ($data['workflow']['emails'] as $transition => $list) {
    foreach (array_keys($list) as $template_id) {
      if (isset($templates[$template_id])) {
        $wanted[$template_id][$transition] = $transition;
      }
      else {
        echo "  email template not on this site, skipped: $template_id ($transition)\n";
      }
    }
  }
  foreach ($templates as $template_id => $template) {
    $now = $template->getTransitions();
    $new = $now;
    if (isset($wanted[$template_id])) {
      // A template in the data file sends on exactly the transitions listed.
      ksort($wanted[$template_id]);
      $new['editorial'] = $wanted[$template_id];
    }
    else {
      // Any other template only loses transitions that no longer exist.
      $new['editorial'] = array_intersect_key($now['editorial'] ?? [], $config['transitions']);
    }
    if (!$new['editorial']) {
      unset($new['editorial']);
    }
    if ($new != $now) {
      $template_changes[$template_id] = $new;
    }
  }
  $enforced = $workflow->get('dependencies')['enforced']['config'] ?? [];
  $legacy = $workflow->getThirdPartySetting('workbench_email', 'workbench_email_templates') !== NULL
    || array_filter($enforced, fn($name) => str_starts_with($name, 'workbench_email.workbench_email_template.'));
}
else {
  echo "  Workbench Email is not turned on here: no workflow emails were set.\n";
}
if ($config != $before || $legacy || $template_changes) {
  $changed = TRUE;
  foreach (array_diff_key($config['states'], $before['states']) as $id => $state) {
    echo "  workflow state added: {$state['label']} ($id)\n";
  }
  foreach ($added_types as $type) {
    echo "  workflow now covers content type: $type\n";
  }
  foreach ($removed_states as $id => $label) {
    echo "  workflow state removed, no page uses it: $label ($id)\n";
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
  foreach ($template_changes as $template_id => $new) {
    echo "  email \"{$templates[$template_id]->label()}\" ($template_id) now sent on: " . (implode(', ', $new['editorial'] ?? []) ?: 'no transition') . "\n";
  }
  if ($legacy) {
    echo "  workflow: old email setting removed (the email templates hold it now)\n";
  }
  if (!$dry) {
    $plugin->setConfiguration($config);
    if ($legacy) {
      $workflow->unsetThirdPartySetting('workbench_email', 'workbench_email_templates');
      $dependencies = $workflow->get('dependencies');
      $dependencies['enforced']['config'] = array_values(array_filter($dependencies['enforced']['config'] ?? [], fn($name) => !str_starts_with($name, 'workbench_email.workbench_email_template.')));
      if (!$dependencies['enforced']['config']) {
        unset($dependencies['enforced']['config']);
      }
      if (empty($dependencies['enforced'])) {
        unset($dependencies['enforced']);
      }
      $workflow->set('dependencies', $dependencies);
    }
    $workflow->save();
    // After the workflow, so the transitions the templates name exist.
    foreach ($template_changes as $template_id => $new) {
      $templates[$template_id]->setTransitions($new)->save();
    }
  }
}
else {
  echo "Editorial workflow: nothing to change.\n";
}

// 1a. Email templates that are no longer used. After the workflow save
// above: a workflow that still had its old enforced dependency on a
// template would be deleted with it, so nothing is deleted while any other
// config depends on the template.
foreach ($delete_templates ?? [] as $template_id => $template) {
  $dependents = array_keys(\Drupal::service('config.manager')->findConfigEntityDependencies('config', [$template->getConfigDependencyName()]));
  if ($dry && $legacy) {
    // The real run removes the workflow's old dependency first.
    $dependents = array_diff($dependents, [$workflow->getConfigDependencyName()]);
  }
  if ($dependents) {
    echo "  email template {$template->label()} ($template_id) NOT deleted, still needed by: " . implode(', ', $dependents) . "\n";
    continue;
  }
  $changed = TRUE;
  echo "  email template deleted: {$template->label()} ($template_id)\n";
  if (!$dry) {
    $template->delete();
  }
}

// 1a-2. Who gets the workflow emails: the role in the data file (Department
// Webmaster) on every email template, and no fixed addresses.
$recipient_role = $data['workflow']['email_recipients']['role'] ?? NULL;
if ($email_module && $recipient_role) {
  if (!Role::load($recipient_role)) {
    echo "  email recipients: role $recipient_role is not on this site, emails left as they are\n";
  }
  else {
    foreach (array_keys($templates) as $template_id) {
      // A fresh copy, so the recipients are set before anything reads them.
      $template = $dry ? $templates[$template_id] : $template_storage->loadUnchanged($template_id);
      $types = $template->get('recipient_types') ?: [];
      $before_types = $types;
      $roles = !empty($types['role']['status']) ? ($types['role']['settings']['roles'] ?? []) : [];
      $roles = array_diff_key($roles, array_flip($data['workflow']['email_recipients']['remove_roles'][$template_id] ?? []));
      $types['role'] = [
        'id' => 'role',
        'provider' => 'workbench_email',
        'status' => TRUE,
        'settings' => ['roles' => $roles + [$recipient_role => $recipient_role]],
      ];
      $fixed = !empty($types['fixed_email']['status']) ? trim($types['fixed_email']['settings']['recipients'] ?? '') : '';
      if (isset($types['fixed_email'])) {
        $types['fixed_email']['status'] = FALSE;
        $types['fixed_email']['settings']['recipients'] = '';
      }
      if ($types == $before_types) {
        continue;
      }
      $changed = TRUE;
      echo "  email \"{$template->label()}\" ($template_id): recipient roles now " . implode(', ', array_keys($types['role']['settings']['roles'])) . ($fixed ? "; fixed addresses removed: $fixed" : '') . "\n";
      if (!$dry) {
        $template->set('recipient_types', $types)->save();
      }
    }
  }
}

// 1a-3. Email subjects, only where a site still has the old subject.
if ($email_module) {
  foreach ($data['workflow']['email_subjects'] ?? [] as $template_id => $subject) {
    if (!isset($templates[$template_id])) {
      continue;
    }
    $template = $dry ? $templates[$template_id] : \Drupal::entityTypeManager()->getStorage('workbench_email_template')->loadUnchanged($template_id);
    if ($template->getSubject() === $subject['to']) {
      continue;
    }
    if ($template->getSubject() !== $subject['from']) {
      echo "  email \"{$template->label()}\" ($template_id): subject was changed on this site, left as it is\n";
      continue;
    }
    $changed = TRUE;
    echo "  email \"{$template->label()}\" ($template_id): subject now \"{$subject['to']}\"\n";
    if (!$dry) {
      $template->setSubject($subject['to']);
      $template->save();
    }
  }
}

// 1b. Moderation dashboard: the "In review" list also shows Ready to publish
// (it only listed the retired Editorial review state, so submitted pages
// were on no list). States already in the filter stay.
$view_config = \Drupal::configFactory()->getEditable('views.view.content_moderation_dashboard_in_review');
$filter_key = 'display.block_1.display_options.filters.moderation_state.value';
$filter = $view_config->get($filter_key);
if (!$view_config->isNew() && is_array($filter)) {
  $new_filter = ['editorial-ready_to_publish' => 'editorial-ready_to_publish'] + $filter;
  // An old review state the workflow no longer has leaves the list too.
  foreach (array_keys($data['workflow']['retired_states'] ?? []) as $id) {
    if (!isset($config['states'][$id])) {
      unset($new_filter["editorial-$id"]);
    }
  }
  if ($new_filter != $filter) {
    $changed = TRUE;
    echo "  moderation dashboard: \"In review\" list shows " . implode(', ', array_map(fn($key) => substr($key, 10), array_keys($new_filter))) . "\n";
    if (!$dry) {
      $view_config->set($filter_key, $new_filter)->save();
    }
  }
}

// 1c. Scheduling: on for every content type under the workflow, and the
// scheduling fields shown on its edit form.
if (!empty($data['scheduler']) && \Drupal::moduleHandler()->moduleExists('scheduler')) {
  $display_repository = \Drupal::service('entity_display.repository');
  foreach ($config['entity_types']['node'] ?? [] as $type_id) {
    $type = \Drupal\node\Entity\NodeType::load($type_id);
    if (!$type) {
      continue;
    }
    $now = $type->getThirdPartySettings('scheduler');
    if (empty($now['publish_enable']) || empty($now['unpublish_enable'])) {
      $changed = TRUE;
      echo "  scheduling turned on: {$type->label()} ($type_id)\n";
      if (!$dry) {
        // Settings a site already has stay; only the two switches are forced.
        foreach ($data['scheduler']['settings'] as $key => $value) {
          if (!isset($now[$key]) || in_array($key, ['publish_enable', 'unpublish_enable'], TRUE)) {
            $type->setThirdPartySetting('scheduler', $key, $value);
          }
        }
        $type->save();
      }
    }
    $form_display = $display_repository->getFormDisplay('node', $type_id);
    $missing = array_diff_key($data['scheduler']['form'], $form_display->getComponents());
    // The state pickers need Scheduler Content Moderation Integration.
    if (!\Drupal::moduleHandler()->moduleExists('scheduler_content_moderation_integration')) {
      unset($missing['publish_state'], $missing['unpublish_state']);
    }
    if ($missing) {
      $changed = TRUE;
      echo "  scheduling fields shown on the edit form: {$type->label()} ($type_id): " . implode(', ', array_keys($missing)) . "\n";
      if (!$dry) {
        foreach ($missing as $name => $component) {
          $form_display->setComponent($name, $component);
        }
        $form_display->save();
      }
    }
  }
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
