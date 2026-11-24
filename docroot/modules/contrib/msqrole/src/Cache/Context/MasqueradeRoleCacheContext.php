<?php

namespace Drupal\msqrole\Cache\Context;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\Context\CacheContextInterface;
use Drupal\Core\Cache\Context\UserCacheContextBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\msqrole\RoleManagerInterface;

/**
 * Cache context for masquerade role state.
 *
 * Cache context ID: 'msqrole_is_active'.
 *
 * Varies by whether the current user is masquerading and which roles they
 * are masquerading as. Necessary because the core 'user.permissions' context
 * evaluates to 'is-admin' for all administrators, causing shared render cache
 * entries even when one administrator is masquerading as a non-admin role.
 */
class MasqueradeRoleCacheContext extends UserCacheContextBase implements CacheContextInterface {

  /**
   * The role manager.
   *
   * @var \Drupal\msqrole\RoleManagerInterface
   */
  protected RoleManagerInterface $roleManager;

  /**
   * Constructs a MasqueradeRoleCacheContext object.
   *
   * @param \Drupal\Core\Session\AccountInterface $user
   *   The current user.
   * @param \Drupal\msqrole\RoleManagerInterface $role_manager
   *   The msqrole role manager.
   */
  public function __construct(AccountInterface $user, RoleManagerInterface $role_manager) {
    parent::__construct($user);
    $this->roleManager = $role_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function getLabel() {
    return t('Masquerade role state');
  }

  /**
   * {@inheritdoc}
   */
  public function getContext() {
    $uid = $this->user->id();

    if (!$this->roleManager->isActive($uid)) {
      return 'inactive';
    }

    $roles = $this->roleManager->getRoles($uid);
    sort($roles);
    return 'active:' . implode(',', $roles);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheableMetadata() {
    return new CacheableMetadata();
  }

}
