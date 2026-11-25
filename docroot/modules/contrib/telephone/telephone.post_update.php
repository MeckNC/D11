<?php

/**
 * @file
 * Post update functions for the Telephone module.
 */

declare(strict_types=1);

use Drupal\Core\Config\Entity\ConfigEntityUpdater;
use Drupal\Core\Entity\Display\EntityFormDisplayInterface;
use Drupal\Core\Entity\Sql\SqlContentEntityStorage;
use Drupal\field\FieldConfigInterface;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Drupal\Core\Entity\Display\EntityViewDisplayInterface;

/**
 * Adds the 'size' setting to existing telephone_default widget instances.
 */
function telephone_post_update_add_widget_size_setting(array &$sandbox = []): void {
  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'entity_form_display', function (EntityFormDisplayInterface $display): bool {
    $changed = FALSE;
    foreach ($display->getComponents() as $name => $component) {
      if (($component['type'] ?? NULL) === 'telephone_default' && !isset($component['settings']['size'])) {
        $component['settings']['size'] = 60;
        $display->setComponent($name, $component);
        $changed = TRUE;
      }
    }
    return $changed;
  });
}

/**
 * Renames the 'telephone_formatter' formatter to 'telephone_libphonenumber'.
 */
function telephone_post_update_rename_libphonenumber_formatter(array &$sandbox = []): void {
  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'entity_view_display', function (EntityViewDisplayInterface $display): bool {
    $changed = FALSE;
    foreach ($display->getComponents() as $name => $component) {
      if (($component['type'] ?? NULL) === 'telephone_formatter') {
        $component['type'] = 'telephone_libphonenumber';
        $display->setComponent($name, $component);
        $changed = TRUE;
      }
    }
    return $changed;
  });
}

/**
 * Adds the 'e164' column to existing telephone field tables.
 */
function telephone_post_update_add_e164_column(): void {
  /** @var \Drupal\field\FieldStorageConfigInterface[] $field_storages */
  $field_storages = \Drupal::entityTypeManager()
    ->getStorage('field_storage_config')
    ->loadByProperties(['type' => 'telephone']);

  $database_schema = \Drupal::database()->schema();
  $entity_type_manager = \Drupal::entityTypeManager();
  $update_manager = \Drupal::entityDefinitionUpdateManager();

  $column_spec = [
    'type' => 'varchar',
    'length' => 20,
    'not null' => FALSE,
    'description' => 'The phone number in E.164 format.',
  ];

  foreach ($field_storages as $field_storage) {
    $entity_storage = $entity_type_manager->getStorage($field_storage->getTargetEntityTypeId());
    if (!$entity_storage instanceof SqlContentEntityStorage) {
      continue;
    }

    $table_mapping = $entity_storage->getTableMapping();
    $field_name = $field_storage->getName();
    $column_name = $field_name . '_e164';
    $index_name = $field_name . '_e164';

    foreach ([
      $table_mapping->getDedicatedDataTableName($field_storage),
      $table_mapping->getDedicatedRevisionTableName($field_storage),
    ] as $table_name) {
      if (!$database_schema->tableExists($table_name)) {
        continue;
      }
      if (!$database_schema->fieldExists($table_name, $column_name)) {
        $database_schema->addField($table_name, $column_name, $column_spec);
      }
      if (!$database_schema->indexExists($table_name, $index_name)) {
        $database_schema->addIndex($table_name, $index_name, [$column_name], [
          'fields' => [$column_name => $column_spec],
        ]);
      }
    }

    $field_storage->setSetting('column_changes_handled', TRUE);
    $update_manager->updateFieldStorageDefinition($field_storage);
    $field_storage->setSetting('column_changes_handled', FALSE);
  }
}

/**
 * Disables phone validation on existing telephone fields for backward compat.
 */
function telephone_post_update_disable_validation_on_existing_fields(array &$sandbox = []): void {
  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'field_config', function (FieldConfigInterface $field_config): bool {
    if ($field_config->getType() !== 'telephone') {
      return FALSE;
    }
    $field_config->setSetting('validate_phone_number', FALSE);
    return TRUE;
  });
}

/**
 * Backfills the 'e164' column for existing telephone field data.
 */
function telephone_post_update_backfill_e164(array &$sandbox = []): void {
  $entity_type_manager = \Drupal::entityTypeManager();

  if (!isset($sandbox['storages'])) {
    $sandbox['storages'] = [];
    /** @var \Drupal\field\FieldStorageConfigInterface[] $field_storages */
    $field_storages = $entity_type_manager
      ->getStorage('field_storage_config')
      ->loadByProperties(['type' => 'telephone']);
    foreach ($field_storages as $field_storage) {
      $sandbox['storages'][] = [
        'entity_type' => $field_storage->getTargetEntityTypeId(),
        'field_name' => $field_storage->getName(),
      ];
    }
    $sandbox['storage_index'] = 0;
    $sandbox['last_entity_id'] = 0;
    $sandbox['processed'] = 0;
  }

  if ($sandbox['storage_index'] >= count($sandbox['storages'])) {
    $sandbox['#finished'] = 1;
    return;
  }

  $current = $sandbox['storages'][$sandbox['storage_index']];
  $entity_storage = $entity_type_manager->getStorage($current['entity_type']);
  $field_name = $current['field_name'];

  $id_key = $entity_type_manager->getDefinition($current['entity_type'])->getKey('id');
  $ids = $entity_storage->getQuery()
    ->accessCheck(FALSE)
    ->condition($id_key, $sandbox['last_entity_id'], '>')
    ->exists($field_name)
    ->sort($id_key)
    ->range(0, 50)
    ->execute();

  if (empty($ids)) {
    $sandbox['storage_index']++;
    $sandbox['last_entity_id'] = 0;
    $sandbox['#finished'] = $sandbox['storage_index'] / max(count($sandbox['storages']), 1);
    return;
  }

  $phone_util = PhoneNumberUtil::getInstance();
  foreach ($entity_storage->loadMultiple($ids) as $entity) {
    if (!$entity->hasField($field_name)) {
      continue;
    }
    $default_country = $entity->getFieldDefinition($field_name)->getSetting('default_country') ?: NULL;
    $changed = FALSE;
    foreach ($entity->get($field_name) as $item) {
      $value = $item->value;
      if ($value === NULL || $value === '' || !empty($item->e164)) {
        continue;
      }
      try {
        $number = $phone_util->parse($value, $default_country);
        $item->e164 = $phone_util->format($number, PhoneNumberFormat::E164);
        $changed = TRUE;
      }
      catch (NumberParseException) {
        // Skip entries that cannot be parsed; e164 stays NULL.
      }
    }
    if ($changed) {
      $entity->setSyncing(TRUE);
      $entity->save();
    }
    $sandbox['last_entity_id'] = $entity->id();
    $sandbox['processed']++;
  }

  $sandbox['#finished'] = 0;
}

/**
 * Migrates telephone_validation.settings config to telephone.settings.
 */
function telephone_post_update_migrate_telephone_validation_config(): void {
  $config_factory = \Drupal::configFactory();
  $legacy = $config_factory->get('telephone_validation.settings');
  if ($legacy->isNew()) {
    return;
  }
  $config_factory->getEditable('telephone.settings')
    ->set('format', $legacy->get('format'))
    ->set('country', $legacy->get('country') ?: [])
    ->save();
  $config_factory->getEditable('telephone_validation.settings')->delete();
}

/**
 * Migrates telephone_validation third-party settings into field settings.
 */
function telephone_post_update_migrate_telephone_validation_settings(array &$sandbox = []): void {
  \Drupal::classResolver(ConfigEntityUpdater::class)->update($sandbox, 'field_config', function (FieldConfigInterface $field_config): bool {
    if ($field_config->getType() !== 'telephone') {
      return FALSE;
    }
    $validation_module = $field_config->getThirdPartySettings('telephone_validation');
    if ($validation_module === []) {
      return FALSE;
    }

    if (isset($validation_module['format'])) {
      $field_config->setSetting('format', $validation_module['format']);
    }
    if (isset($validation_module['country'])) {
      $field_config->setSetting('country', $validation_module['country']);
    }

    foreach (array_keys($validation_module) as $key) {
      $field_config->unsetThirdPartySetting('telephone_validation', $key);
    }

    return TRUE;
  });
}
