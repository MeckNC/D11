<?php

declare(strict_types=1);

namespace Drupal\meck_shared_roles;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\meck_keys\KeyStore;
use Drupal\meck_shared_terms\SharedTerms;
use Drupal\user\PermissionHandlerInterface;
use GuzzleHttp\ClientInterface;

/**
 * Roles, the Editorial workflow and the workflow emails, from County.
 *
 * Mike, Dec. 9, 2026: County's roles and related workflow stages and emails
 * are copied to all sites and managed from County (www). County serves them
 * at /meck-shared-roles.json to requests that carry the shared key (Meck
 * keys, meck_shared_roles.feed_key; County makes one the first time and its
 * Meck keys page shares it with every site in the environment). Every other
 * site copies them:
 *
 * - Roles: label, weight, admin flag and permissions. Only permissions that
 *   County defines are managed; a permission County does not have (for
 *   example the Park pages' permissions on Parks) stays as the site has it.
 *   A permission the site does not define is skipped and listed. Roles that
 *   only the site has are kept and listed.
 * - Editorial workflow: County's states, transitions and default state. A
 *   state County dropped stays while content (or an old revision) is in it.
 *   The content types under the workflow are the site's own plus County's
 *   that exist on the site; none is taken off.
 * - Workflow email templates (Workbench Email): made or updated to match
 *   County's; templates only the site has are kept and listed.
 *
 * Nothing is copied on cron until meck_shared_roles.settings:auto is TRUE
 * (after the first copy is reviewed); "drush meck-shared-roles:sync
 * --dry-run" shows what would change.
 */
final class SharedRoles {

  public const FORMAT = 'meck-shared-roles/1';

  public const FEED_PATH = '/meck-shared-roles.json';

  public const KEY_ID = 'meck_shared_roles.feed_key';

  public const HEADER = 'X-Meck-Shared-Roles-Key';

  public const WORKFLOW = 'editorial';

  public const TEMPLATE_TYPE = 'workbench_email_template';

  public const MAX_BYTES = 2097152;

  private const STATE_STATUS = 'meck_shared_roles.status';

  /**
   * Template keys that are not copied.
   */
  private const TEMPLATE_SKIP = ['uuid', '_core', 'dependencies'];

  public function __construct(
    private readonly SharedTerms $terms,
    private readonly KeyStore $keys,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly PermissionHandlerInterface $permissions,
    private readonly StateInterface $state,
    private readonly ClientInterface $httpClient,
    private readonly TimeInterface $time,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
    private readonly Connection $database,
  ) {}

  /**
   * TRUE on County.
   */
  public function isSource(): bool {
    return $this->terms->isSource();
  }

  /**
   * TRUE when this site follows County on cron and its copies are read-only.
   */
  public function isManaged(): bool {
    return !$this->isSource() && (bool) $this->configFactory->get('meck_shared_roles.settings')->get('auto');
  }

  /**
   * The shared key; County makes one when there is none yet.
   */
  public function feedKey(): string {
    $key = (string) $this->keys->get(self::KEY_ID);
    if ($key === '' && $this->isSource()) {
      $key = bin2hex(random_bytes(32));
      $this->keys->set(self::KEY_ID, $key);
    }
    return $key;
  }

  /**
   * County's roles, workflow and templates, as the feed.
   */
  public function feed(): array {
    $roles = [];
    foreach ($this->entityTypeManager->getStorage('user_role')->loadMultiple() as $role) {
      /** @var \Drupal\user\RoleInterface $role */
      $permissions = $role->getPermissions();
      sort($permissions);
      $roles[$role->id()] = [
        'label' => (string) $role->label(),
        'weight' => (int) $role->getWeight(),
        'is_admin' => $role->isAdmin(),
        'permissions' => $permissions,
      ];
    }
    $workflow = NULL;
    $entity = $this->entityTypeManager->getStorage('workflow')->load(self::WORKFLOW);
    if ($entity) {
      $workflow = ['label' => (string) $entity->label()] + (array) $entity->getTypePlugin()->getConfiguration();
    }
    $templates = [];
    if ($this->entityTypeManager->hasDefinition(self::TEMPLATE_TYPE)) {
      foreach ($this->entityTypeManager->getStorage(self::TEMPLATE_TYPE)->loadMultiple() as $template) {
        $templates[$template->id()] = array_diff_key($template->toArray(), array_flip(self::TEMPLATE_SKIP));
      }
    }
    $defined = array_keys($this->permissions->getPermissions());
    sort($defined);
    $out = ['roles' => $roles, 'defined' => $defined, 'workflow' => $workflow, 'templates' => $templates];
    return ['format' => self::FORMAT, 'hash' => hash('sha256', json_encode($out))] + $out;
  }

  /**
   * Last check: checked, ok, message, changes, notes.
   */
  public function status(): array {
    return (array) $this->state->get(self::STATE_STATUS, []) + ['checked' => 0, 'ok' => NULL, 'message' => '', 'changes' => [], 'notes' => []];
  }

  /**
   * Copies from County when the last check is older than ten minutes (cron).
   */
  public function refreshIfStale(): void {
    if ($this->isManaged() && $this->time->getCurrentTime() - (int) $this->status()['checked'] >= 600) {
      $this->refresh(FALSE);
    }
  }

  /**
   * Reads County's feed and applies it (or, with $dry, only reports).
   *
   * @return array{changes: string[], notes: string[]}|null
   *   What changed (or would change) and what was left alone; NULL when the
   *   feed could not be read.
   */
  public function refresh(bool $dry): ?array {
    if ($this->isSource()) {
      return ['changes' => [], 'notes' => ['This is County: the other sites copy from here.']];
    }
    $url = $this->terms->feedUrl();
    $url = substr($url, 0, -strlen(SharedTerms::FEED_PATH)) . self::FEED_PATH;
    try {
      if (parse_url($url, PHP_URL_SCHEME) !== 'https') {
        throw new \RuntimeException('the County address must start with https://');
      }
      $key = (string) $this->keys->get(self::KEY_ID);
      if ($key === '') {
        throw new \RuntimeException('no shared key yet: open County once so it makes one, or set ' . self::KEY_ID . ' in Meck keys');
      }
      $response = $this->httpClient->request('GET', $url, [
        'timeout' => 15,
        'connect_timeout' => 3,
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json', self::HEADER => $key],
      ]);
      if ($response->getStatusCode() !== 200) {
        throw new \RuntimeException('County answered HTTP ' . $response->getStatusCode());
      }
      $body = (string) $response->getBody()->read(self::MAX_BYTES + 1);
      if (strlen($body) > self::MAX_BYTES) {
        throw new \RuntimeException('the feed is larger than 2 MB');
      }
      $feed = json_decode($body, TRUE, 64);
      if (!is_array($feed) || ($feed['format'] ?? '') !== self::FORMAT || !is_array($feed['roles'] ?? NULL)) {
        throw new \RuntimeException('the feed was not in the expected format');
      }
      $result = $this->apply($feed, $dry);
      if (!$dry) {
        $message = count($result['changes']) . ' change(s), ' . count($result['notes']) . ' note(s)';
        $this->state->set(self::STATE_STATUS, ['checked' => $this->time->getCurrentTime(), 'ok' => TRUE, 'message' => $message] + $result);
        if ($result['changes']) {
          $this->loggerFactory->get('meck_shared_roles')->notice('Roles and workflow from County: @changes', ['@changes' => implode('; ', $result['changes'])]);
        }
      }
      return $result;
    }
    catch (\Throwable $e) {
      if (!$dry) {
        $this->state->set(self::STATE_STATUS, ['checked' => $this->time->getCurrentTime(), 'ok' => FALSE, 'message' => $e->getMessage()] + $this->status());
      }
      $this->loggerFactory->get('meck_shared_roles')->warning('Roles and workflow not read from County: @m. Nothing here changed.', ['@m' => $e->getMessage()]);
      return NULL;
    }
  }

  /**
   * Makes this site match the feed: workflow, then roles, then templates.
   *
   * @return array{changes: string[], notes: string[]}
   *   What changed (or would) and what was kept as it is.
   */
  public function apply(array $feed, bool $dry): array {
    $changes = [];
    $notes = [];
    $transitions = $this->applyWorkflow((array) ($feed['workflow'] ?? []), $dry, $changes, $notes);
    $this->applyRoles((array) $feed['roles'], (array) ($feed['defined'] ?? []), $transitions, $dry, $changes, $notes);
    $this->applyTemplates((array) ($feed['templates'] ?? []), $dry, $changes, $notes);
    return ['changes' => $changes, 'notes' => $notes];
  }

  /**
   * The Editorial workflow.
   *
   * @return string[]
   *   The transition ids the workflow has after the copy.
   */
  private function applyWorkflow(array $county, bool $dry, array &$changes, array &$notes): array {
    $storage = $this->entityTypeManager->getStorage('workflow');
    /** @var \Drupal\workflows\WorkflowInterface|null $workflow */
    $workflow = $storage->load(self::WORKFLOW);
    if (!$workflow) {
      $notes[] = 'No Editorial workflow on this site; workflow not copied.';
      return [];
    }
    $plugin = $workflow->getTypePlugin();
    $local = (array) $plugin->getConfiguration();
    if (!$county || empty($county['states'])) {
      $notes[] = 'County sent no Editorial workflow; workflow unchanged.';
      return array_keys((array) ($local['transitions'] ?? []));
    }
    $new = $local;
    $states = (array) $county['states'];
    foreach (array_diff_key((array) ($local['states'] ?? []), $states) as $id => $state) {
      $used = $this->stateUse($id);
      if ($used > 0) {
        $states[$id] = $state;
        $notes[] = sprintf('Workflow state "%s" kept: County no longer has it, but %d content revision(s) here are in it.', $state['label'] ?? $id, $used);
      }
    }
    $new['states'] = $states;
    $new['transitions'] = [];
    foreach ((array) ($county['transitions'] ?? []) as $id => $transition) {
      $from = array_values(array_filter((array) ($transition['from'] ?? []), static fn($s) => isset($states[$s])));
      if ($from && isset($states[$transition['to'] ?? ''])) {
        $new['transitions'][$id] = ['from' => $from] + $transition;
      }
    }
    if (isset($county['default_moderation_state'], $states[$county['default_moderation_state']])) {
      $new['default_moderation_state'] = $county['default_moderation_state'];
    }
    $types = (array) ($local['entity_types'] ?? []);
    foreach ((array) ($county['entity_types'] ?? []) as $entity_type => $bundles) {
      if (!$this->entityTypeManager->hasDefinition($entity_type)) {
        continue;
      }
      $info = \Drupal::service('entity_type.bundle.info')->getBundleInfo($entity_type);
      $add = array_values(array_filter((array) $bundles, static fn($b) => isset($info[$b])));
      $merged = array_values(array_unique([...(array) ($types[$entity_type] ?? []), ...$add]));
      sort($merged);
      if ($merged) {
        $types[$entity_type] = $merged;
      }
    }
    $new['entity_types'] = $types;
    if (static::canonical($new) !== static::canonical($local)) {
      $added = array_keys(array_diff_key($new['states'], (array) ($local['states'] ?? [])));
      $removed = array_keys(array_diff_key((array) ($local['states'] ?? []), $new['states']));
      $changes[] = sprintf('Editorial workflow: states, transitions and labels set to County\'s%s%s.', $added ? ' (adds ' . implode(', ', $added) . ')' : '', $removed ? ' (removes ' . implode(', ', $removed) . ')' : '');
      if (!$dry) {
        $plugin->setConfiguration($new);
        $workflow->save();
      }
    }
    return array_keys($new['transitions']);
  }

  /**
   * Content revisions in a workflow state.
   */
  private function stateUse(string $state): int {
    $count = 0;
    foreach (['content_moderation_state_field_data', 'content_moderation_state_field_revision'] as $table) {
      if ($this->database->schema()->tableExists($table)) {
        $count += (int) $this->database->select($table, 't')
          ->condition('workflow', self::WORKFLOW)
          ->condition('moderation_state', $state)
          ->countQuery()->execute()->fetchField();
      }
    }
    return $count;
  }

  /**
   * Roles and permissions.
   */
  private function applyRoles(array $county, array $defined, array $transitions, bool $dry, array &$changes, array &$notes): void {
    $storage = $this->entityTypeManager->getStorage('user_role');
    $here = array_keys($this->permissions->getPermissions());
    // Transition permissions that the copied workflow makes.
    foreach ($transitions as $transition) {
      $here[] = 'use ' . self::WORKFLOW . ' transition ' . $transition;
    }
    $here = array_flip($here);
    $managed = array_flip($defined);
    $skipped = [];
    foreach ($county as $id => $data) {
      /** @var \Drupal\user\RoleInterface|null $role */
      $role = $storage->load($id);
      $created = FALSE;
      if (!$role) {
        $role = $storage->create(['id' => $id, 'label' => (string) $data['label']]);
        $created = TRUE;
      }
      $want = [];
      foreach ((array) $data['permissions'] as $permission) {
        if (isset($here[$permission])) {
          $want[] = $permission;
        }
        else {
          $skipped[$permission] = TRUE;
        }
      }
      // Permissions County does not define stay as the site has them.
      foreach ($role->getPermissions() as $permission) {
        if (!isset($managed[$permission])) {
          $want[] = $permission;
        }
      }
      $want = array_values(array_unique($want));
      sort($want);
      $have = $role->getPermissions();
      sort($have);
      $diff = [];
      if ($created) {
        $diff[] = 'new role';
      }
      if ((string) $role->label() !== (string) $data['label']) {
        $diff[] = 'label "' . $role->label() . '" to "' . $data['label'] . '"';
      }
      if ((int) $role->getWeight() !== (int) $data['weight']) {
        $diff[] = 'order';
      }
      if ($role->isAdmin() !== (bool) $data['is_admin']) {
        $diff[] = 'admin flag';
      }
      $add = array_diff($want, $have);
      $remove = array_diff($have, $want);
      if ($add) {
        $diff[] = '+' . count($add) . ' permission(s): ' . implode(', ', $add);
      }
      if ($remove) {
        $diff[] = '-' . count($remove) . ' permission(s): ' . implode(', ', $remove);
      }
      if (!$diff) {
        continue;
      }
      $changes[] = sprintf('Role %s (%s): %s.', $data['label'], $id, implode('; ', $diff));
      if (!$dry) {
        $role->set('label', (string) $data['label']);
        $role->setWeight((int) $data['weight']);
        $role->setIsAdmin((bool) $data['is_admin']);
        foreach ($remove as $permission) {
          $role->revokePermission($permission);
        }
        foreach ($add as $permission) {
          $role->grantPermission($permission);
        }
        $role->save();
      }
    }
    foreach ($storage->loadMultiple() as $id => $role) {
      if (!isset($county[$id])) {
        $notes[] = sprintf('Role %s (%s) is only on this site; kept as it is.', $role->label(), $id);
      }
    }
    if ($skipped) {
      $notes[] = count($skipped) . ' County permission(s) not defined on this site, skipped: ' . implode(', ', array_keys($skipped));
    }
  }

  /**
   * Workflow email templates.
   */
  private function applyTemplates(array $county, bool $dry, array &$changes, array &$notes): void {
    if (!$this->entityTypeManager->hasDefinition(self::TEMPLATE_TYPE)) {
      if ($county) {
        $notes[] = 'Workflow emails not copied: Workbench Email is off on this site.';
      }
      return;
    }
    $storage = $this->entityTypeManager->getStorage(self::TEMPLATE_TYPE);
    foreach ($county as $id => $values) {
      $template = $storage->load($id);
      if (!$template) {
        $changes[] = sprintf('Workflow email "%s" (%s): new.', $values['label'] ?? $id, $id);
        if (!$dry) {
          $storage->create(['id' => $id] + $values)->save();
        }
        continue;
      }
      $local = array_diff_key($template->toArray(), array_flip(self::TEMPLATE_SKIP));
      if (static::canonical($local) === static::canonical($values)) {
        continue;
      }
      $keys = [];
      foreach ($values as $key => $value) {
        if (static::canonical($local[$key] ?? NULL) !== static::canonical($value)) {
          $keys[] = $key;
        }
      }
      $changes[] = sprintf('Workflow email "%s" (%s): %s set to County\'s.', $values['label'] ?? $id, $id, implode(', ', $keys));
      if (!$dry) {
        foreach ($values as $key => $value) {
          if ($key !== 'id') {
            $template->set($key, $value);
          }
        }
        $template->save();
      }
    }
    foreach ($storage->loadMultiple() as $id => $template) {
      if (!isset($county[$id])) {
        $notes[] = sprintf('Workflow email "%s" (%s) is only on this site; kept as it is.', $template->label(), $id);
      }
    }
  }

  /**
   * A value with its keys sorted, for comparing.
   */
  public static function canonical($value): string {
    $sort = static function ($v) use (&$sort) {
      if (!is_array($v)) {
        return $v;
      }
      if (!array_is_list($v)) {
        ksort($v);
      }
      return array_map($sort, $v);
    };
    return json_encode($sort($value));
  }

}
