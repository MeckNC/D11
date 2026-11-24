<?php

namespace Drupal\search_api_exclude_entity\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for search_api_exclude_entity.
 */
class SearchApiExcludeEntityHooks {

  /**
   * Implements hook_form_FORM_ID_alter() for 'field_storage_config_edit_form'.
   */
  #[Hook('form_field_storage_config_edit_form_alter')]
  public static function formFieldStorageConfigEditFormAlter(&$form, FormStateInterface $form_state): void {
    if ($form_state->getFormObject()->getEntity()->getType() == 'search_api_exclude_entity') {
      // Hide the cardinality field.
      $form['cardinality_container']['#access'] = FALSE;
      $form['cardinality_container']['#disabled'] = TRUE;
    }
  }

  /**
   * Implements hook_entity_field_access().
   */
  #[Hook('entity_field_access')]
  public static function entityFieldAccess($operation, FieldDefinitionInterface $field_definition, AccountInterface $account, ?FieldItemListInterface $items = NULL): AccessResultInterface {
    if ($field_definition->getType() == 'search_api_exclude_entity' && $operation == 'edit') {
      return AccessResult::allowedIfHasPermission($account, 'edit search api exclude entity')->isAllowed() ? AccessResult::allowed() : AccessResult::forbidden();
    }
    return AccessResult::neutral();
  }

}
