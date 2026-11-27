<?php

declare(strict_types=1);

namespace Drupal\meck_global_alerts;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Entity\EntityAccessControlHandler;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Session\AccountInterface;

/**
 * Only the global alert team, and only on www, can write alerts.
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
   * The permission, on www only.
   */
  public static function writeAccess(AccountInterface $account): AccessResultInterface {
    $www = \Drupal::service('meck_fontawesome.allowed')->isSource();
    return AccessResult::allowedIf($www && $account->hasPermission('post global alerts'))
      ->cachePerPermissions()
      ->addCacheTags(['config:meck_fontawesome.settings']);
  }

}
