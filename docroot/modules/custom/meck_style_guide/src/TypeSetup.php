<?php

declare(strict_types=1);

namespace Drupal\meck_style_guide;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\Core\Field\Entity\BaseFieldOverride;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;

/**
 * Creates the Meck Style Guide content type as a copy of Meck Page.
 *
 * Copies the type settings, fields, form and view displays (Layout Builder
 * with overrides, its default sections and block restrictions), the
 * Editorial workflow and each role's Meck Page permissions, then adds the
 * Contents groups field. Runs on install; safe to run again.
 */
final class TypeSetup {

  public const BUNDLE = 'meck_style_guide';
  public const SOURCE = 'meck_page';
  public const GROUPS = 'field_sg_groups';
  public const GROUPS_HELP = 'One group per line, as "Group name | first part number", for example "Design Foundations | 2". The Contents box lists the page\'s H2 Meck Headings that start with a number ("2. Colors") as its parts; each group holds the parts from its number up to the next group\'s. Parts before the first group are listed on their own. Leave empty for a plain list.';

  /**
   * Creates what is missing. Returns a short report.
   */
  public static function ensure(): string {
    $source = NodeType::load(self::SOURCE);
    if (!$source) {
      return 'No Meck Page content type to copy on this site.';
    }
    $done = [];
    if (!NodeType::load(self::BUNDLE)) {
      $values = static::copyValues($source->toArray());
      $values['type'] = self::BUNDLE;
      $values['name'] = 'Meck Style Guide';
      $values['description'] = 'The Style Guide page: a Meck Page with a Contents box built from its H2 Meck Headings. Set the box\'s groups under Contents groups.';
      NodeType::create($values)->save();
      $done[] = 'content type';
    }

    foreach (\Drupal::entityTypeManager()->getStorage('base_field_override')->loadByProperties(['entity_type' => 'node', 'bundle' => self::SOURCE]) as $override) {
      if (!BaseFieldOverride::load('node.' . self::BUNDLE . '.' . $override->getName())) {
        $values = static::copyValues($override->toArray());
        $values['bundle'] = self::BUNDLE;
        BaseFieldOverride::create($values)->save();
      }
    }

    foreach (\Drupal::entityTypeManager()->getStorage('field_config')->loadByProperties(['entity_type' => 'node', 'bundle' => self::SOURCE]) as $field) {
      if (!FieldConfig::loadByName('node', self::BUNDLE, $field->getName())) {
        $values = static::copyValues($field->toArray());
        $values['bundle'] = self::BUNDLE;
        FieldConfig::create($values)->save();
        $done[] = $field->getName();
      }
    }

    if (!FieldStorageConfig::loadByName('node', self::GROUPS)) {
      FieldStorageConfig::create([
        'field_name' => self::GROUPS,
        'entity_type' => 'node',
        'type' => 'string_long',
        'cardinality' => 1,
      ])->save();
    }
    if (!FieldConfig::loadByName('node', self::BUNDLE, self::GROUPS)) {
      FieldConfig::create([
        'field_name' => self::GROUPS,
        'entity_type' => 'node',
        'bundle' => self::BUNDLE,
        'label' => 'Contents groups',
        'description' => self::GROUPS_HELP,
      ])->save();
      $done[] = self::GROUPS;
    }

    $repository = \Drupal::service('entity_display.repository');
    foreach ([EntityFormDisplay::class => 'entity_form_display', EntityViewDisplay::class => 'entity_view_display'] as $class => $type) {
      foreach (\Drupal::entityTypeManager()->getStorage($type)->loadByProperties(['targetEntityType' => 'node', 'bundle' => self::SOURCE]) as $display) {
        $id = 'node.' . self::BUNDLE . '.' . $display->getMode();
        if (!$class::load($id)) {
          $values = static::copyValues($display->toArray());
          $values['bundle'] = self::BUNDLE;
          $values['id'] = $id;
          $class::create($values)->save();
          $done[] = $type . ' ' . $display->getMode();
        }
      }
    }
    $form = $repository->getFormDisplay('node', self::BUNDLE, 'default');
    if (!$form->getComponent(self::GROUPS)) {
      $form->setComponent(self::GROUPS, ['type' => 'string_textarea', 'weight' => 5, 'settings' => ['rows' => 5, 'placeholder' => 'Design Foundations | 2']])->save();
    }
    foreach (\Drupal::entityTypeManager()->getStorage('entity_view_display')->loadByProperties(['targetEntityType' => 'node', 'bundle' => self::BUNDLE]) as $view) {
      if ($view->getComponent(self::GROUPS)) {
        $view->removeComponent(self::GROUPS)->save();
      }
    }

    if (\Drupal::moduleHandler()->moduleExists('workflows') && ($workflow = \Drupal::entityTypeManager()->getStorage('workflow')->load('editorial'))) {
      $plugin = $workflow->getTypePlugin();
      if (method_exists($plugin, 'appliesToEntityTypeAndBundle') && $plugin->appliesToEntityTypeAndBundle('node', self::SOURCE) && !$plugin->appliesToEntityTypeAndBundle('node', self::BUNDLE)) {
        $plugin->addEntityTypeAndBundle('node', self::BUNDLE);
        $workflow->save();
        $done[] = 'Editorial workflow';
      }
    }

    $available = \Drupal::service('user.permissions')->getPermissions();
    foreach (Role::loadMultiple() as $role) {
      $changed = FALSE;
      foreach ($role->getPermissions() as $permission) {
        if (!str_contains($permission, self::SOURCE)) {
          continue;
        }
        $copy = str_replace(self::SOURCE, self::BUNDLE, $permission);
        if (isset($available[$copy]) && !$role->hasPermission($copy)) {
          $role->grantPermission($copy);
          $changed = TRUE;
        }
      }
      if ($changed) {
        $role->save();
      }
    }

    return $done ? 'Meck Style Guide: added ' . implode(', ', $done) . '.' : 'Meck Style Guide is already set up.';
  }

  /**
   * A config entity's values without its identity and computed parts.
   */
  protected static function copyValues(array $values): array {
    unset($values['uuid'], $values['_core'], $values['dependencies'], $values['id'], $values['originalId']);
    return $values;
  }

}
