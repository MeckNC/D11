<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Entity;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides storage and field definitions for the DAM media source plugin.
 */
final class ManagedFileField {

  /**
   * The field name.
   */
  public const MANAGED_FILE_FIELD_NAME = 'acquia_dam_managed_file';

  /**
   * Synthetic field_map target for the downloaded file's description column.
   *
   * The managed file field's description is a column on the file field, not a
   * mappable media field. Using this key as a field_map target lets the media
   * type map a DAM attribute to it without core touching it: core
   * Media::prepareSave() and MetadataRefreshTrait both skip field_map entries
   * whose target is not a real field (hasField() is FALSE for this key). The
   * value is instead applied to the description column during download by
   * \Drupal\acquia_dam\AssetFileEntityHelper::getMappedDescription().
   */
  public const DESCRIPTION_MAP_KEY = 'acquia_dam_managed_file_description';

  /**
   * Get the field storage definition.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   *
   * @return \Drupal\acquia_dam\Entity\BundleFieldDefinition
   *   The storage definition.
   */
  public static function getStorageDefinition(string $entity_type_id): BundleFieldDefinition {
    return self::bundleFieldDefinition()->setTargetEntityTypeId($entity_type_id);
  }

  /**
   * Get the field definition.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The entity bundle.
   * @param string $bundle_label
   *   The bundle label. Deprecated in Acquia Dam 1.1.
   * @param string $file_extensions
   *   Supported file extensions.
   *
   * @return \Drupal\acquia_dam\Entity\BundleFieldDefinition
   *   The field definition.
   */
  public static function getFieldDefinition(string $entity_type_id, string $bundle, string $bundle_label = '', string $file_extensions = ''): BundleFieldDefinition {
    if ($bundle_label !== '') {
      @trigger_error('Passing a bundle label to ManagedFileField::getFieldDefinition() is deprecated in acquia_dam:1.1.0 and is removed from acquia_dam:2.0.0. This parameter never set the label, there is no replacement. See https://www.drupal.org/project/acquia_dam/issues/3620012', E_USER_DEPRECATED);
    }

    // Get uri_scheme from media type source.
    $media_type = \Drupal::entityTypeManager()->getStorage('media_type')->load($bundle);
    $uri_scheme = $media_type->getSource()->getUriScheme();
    $file_extensions = $media_type->getSource()->getFileExtensions();

    $bundle_definitions = self::bundleFieldDefinition($uri_scheme, $file_extensions)
      ->setDisplayConfigurable('view', TRUE)
      ->setDisplayConfigurable('form', TRUE)
      ->setTargetEntityTypeId($entity_type_id)
      ->setTargetBundle($bundle);

    if ($file_extensions !== '') {
      $bundle_definitions->setSetting('file_extensions', $file_extensions);
    }

    return $bundle_definitions;
  }

  /**
   * Get the bundle field definition.
   *
   * @param string $uri_scheme
   *   The URI scheme for file storage (public or private).
   * @param string $file_extensions
   *   The allowed file extensions, separated by a comma or space.
   *
   * @return \Drupal\acquia_dam\Entity\BundleFieldDefinition
   *   The bundle field definition.
   */
  private static function bundleFieldDefinition(string $uri_scheme = '', string $file_extensions = ''): BundleFieldDefinition {
    $bundle_field_definition = BundleFieldDefinition::create('file')
      ->setSetting('target_type', 'file')
      ->setSetting('uri_scheme', $uri_scheme)
      ->setProvider('acquia_dam')
      ->setName(self::MANAGED_FILE_FIELD_NAME)
      ->setDescription(t('For keeping track of locally stored files of DAM assets.'))
      ->setLabel(new TranslatableMarkup('On-site stored asset file'))
      ->setReadOnly(FALSE);

    if (!empty($file_extensions)) {
      $bundle_field_definition->setSetting('file_extensions', $file_extensions);
    }

    return $bundle_field_definition;
  }

}
