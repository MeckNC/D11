<?php

namespace Drupal\workbench_email_test\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for workbench_email_test.
 */
class WorkbenchEmailTestHooks {

  /**
   * Implements hook_ENTITY_TYPE_access().
   */
  #[Hook('node_access')]
  public function nodeAccess(EntityInterface $entity, string $operation, AccountInterface $account): AccessResultInterface {
    if ($account->getEmail() === 'editor2@example.com' && $operation === 'update') {
      return AccessResult::forbidden();
    }
    return AccessResult::neutral();
  }

  /**
   * Implements hook_mail_alter().
   */
  #[Hook('mail_alter')]
  public function mailAlter(array &$message): void {
    $nid = $message['params']['entity']->id();
    // Add the node id to the subject so we can test the entity is available
    // as a message param.
    $message['subject'] .= " (node id: {$nid})";
  }

}
