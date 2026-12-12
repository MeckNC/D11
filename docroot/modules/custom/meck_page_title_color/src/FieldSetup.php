<?php

declare(strict_types=1);

namespace Drupal\meck_page_title_color;

use Drupal\Core\Config\FileStorage;
use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\NodeType;

/**
 * Merges the field into a site's existing bundle displays.
 */
final class FieldSetup {

  public const FIELD = 'field_page_title_color';
  public const PAGE_DEFAULT = 'park_and_rec/light_orange_darker';
  // 1.4.0: Historic property pages get the solid title band like pages.
  // 1.7.4: the Meck Style Guide type is a Meck Page.
  // 1.7.5: Meck Facility pages too (Mike, Dec. 11, 2026).
  public const PAGE_DEFAULT_BUNDLES = ['page', 'meck_page', 'meck_style_guide', 'meck_global', 'meck_service', 'meck_historic_property', 'meck_news', 'meck_facility'];
  public const STANDARD_TITLES = [...self::PAGE_DEFAULT_BUNDLES, 'global', 'service', 'facility'];

  /**
   * Adds the one field to the bundles that exist on this site.
   */
  public static function install(bool $page_only = FALSE): void {
    $bundles = $page_only ? ['page'] : array_merge(self::STANDARD_TITLES, ['news', 'event', 'meck_event', 'parks', 'webform']);
    $manager = \Drupal::entityTypeManager();
    $config_path = dirname(__DIR__) . '/config';
    if (!FieldStorageConfig::loadByName('node', self::FIELD)) {
      $install = new FileStorage($config_path . '/install');
      FieldStorageConfig::create($install->read('field.storage.node.' . self::FIELD))->save();
    }
    $optional = new FileStorage($config_path . '/optional');

    if (!$page_only) {
      // The theme also prints a title on nodes that reference a webform.
      foreach (FieldStorageConfig::loadMultiple() as $storage) {
        if ($storage->getTargetEntityTypeId() === 'node' && $storage->getType() === 'webform') {
          $bundles = array_merge($bundles, array_keys($storage->getBundles()));
        }
      }
    }
    foreach (NodeType::loadMultiple(array_unique($bundles)) as $bundle => $type) {
      $field = FieldConfig::loadByName('node', $bundle, self::FIELD);
      if (in_array($bundle, self::PAGE_DEFAULT_BUNDLES, TRUE)) {
        $definition = $optional->read('field.field.node.page.' . self::FIELD);
        $definition['id'] = "node.$bundle." . self::FIELD;
        $definition['bundle'] = $bundle;
        $definition['dependencies']['config'] = [
          'field.storage.node.' . self::FIELD,
          "node.type.$bundle",
        ];
        $field ??= FieldConfig::create($definition);
        // 1.5.0: new pages start with the site's default title color
        // (Appearance > Meck page defaults), through a callback.
        $callback = SiteDefaults::class . '::fieldDefault';
        if ($field->isNew() || $field->getDefaultValueLiteral() !== []
          || $field->getDefaultValueCallback() !== $callback || $field->getDescription() !== $definition['description']) {
          $field->setDefaultValue([])
            ->setDefaultValueCallback($callback)
            ->setDescription($definition['description'])
            ->save();
        }
      }
      elseif (!$field) {
        FieldConfig::create([
          'field_name' => self::FIELD,
          'entity_type' => 'node',
          'bundle' => $bundle,
          'label' => 'Page title color',
          'description' => 'Choose a background for the page title. Default uses the site’s usual title styling.',
          'translatable' => TRUE,
        ])->save();
      }

      $form_storage = $manager->getStorage('entity_form_display');
      $forms = $form_storage->loadByProperties(['targetEntityType' => 'node', 'bundle' => $bundle]);
      $default = "node.$bundle.default";
      if (!isset($forms[$default])) {
        $forms[$default] = EntityFormDisplay::create([
          'targetEntityType' => 'node',
          'bundle' => $bundle,
          'mode' => 'default',
          'status' => TRUE,
        ]);
      }
      foreach ($forms as $form) {
        if (($form->getComponent(self::FIELD)['type'] ?? NULL) !== 'meck_page_title_color') {
          $form->setComponent(self::FIELD, ['type' => 'meck_page_title_color'])->save();
        }
      }

      $view_storage = $manager->getStorage('entity_view_display');
      $views = $view_storage->loadByProperties(['targetEntityType' => 'node', 'bundle' => $bundle]);
      if (!isset($views[$default])) {
        $views[$default] = EntityViewDisplay::create([
          'targetEntityType' => 'node',
          'bundle' => $bundle,
          'mode' => 'default',
          'status' => TRUE,
        ]);
      }
      foreach ($views as $view) {
        if ($view->isNew() || $view->getComponent(self::FIELD) !== NULL) {
          $view->removeComponent(self::FIELD)->save();
        }
      }
    }
  }

}
