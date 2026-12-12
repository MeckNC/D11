<?php

declare(strict_types=1);

namespace Drupal\meck_global_alerts;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Who can write alerts: "Post global alerts" (administrators).
 *
 * On www they are global alerts; on any other site (1.1.0), site alerts that
 * show only there.
 */
class AlertAccessControlHandler extends EntityAccessControlHandler {

  /**
   * {@inheritdoc}
   */
  protected function checkAccess(EntityInterface $entity, $operation, AccountInterface $account): AccessResultInterface {
    if ($operation === 'view') {
      return AccessResult::allowed();
    }
    return static::writeAccess($account);
  }

  /**
   * {@inheritdoc}
   */
  protected function checkCreateAccess(AccountInterface $account, array $context, $entity_bundle = NULL): AccessResultInterface {
    return static::writeAccess($account);
  }

  /**
   * The permission, on every site (1.1.0: before, www only).
   */
  public static function writeAccess(AccountInterface $account): AccessResultInterface {
    return AccessResult::allowedIfHasPermission($account, 'post global alerts');
  }

}
