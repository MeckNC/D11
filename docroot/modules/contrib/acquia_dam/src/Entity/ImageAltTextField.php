<?php

namespace Drupal\acquia_dam\Entity;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\media\MediaInterface;

/**
 * Provides storage and field definitions for the alt text field.
 */
final class ImageAltTextField {

  /**
   * The field name.
   */
  public const IMAGE_ALT_TEXT_FIELD_NAME = 'acquia_dam_alt_text';

  /**
   * Resolves the alt text to render for a DAM media entity.
   *
   * The acquia_dam_alt_text field is the single source of truth for image alt
   * text in both download and non-download modes. When the field is unset
   * (NULL) it falls back to the media name without its file extension
   * (issue #3582217). An intentionally empty value ('' - e.g. a decorative
   * image set through CKEditor) is preserved and not overridden by the
   * fallback.
   *
   * @param \Drupal\media\MediaInterface $media
   *   The media entity.
   *
   * @return string
   *   The alt text, or the filename-without-extension fallback.
   */
  public static function getAltText(MediaInterface $media): string {
    $value = $media->hasField(self::IMAGE_ALT_TEXT_FIELD_NAME)
      ? $media->get(self::IMAGE_ALT_TEXT_FIELD_NAME)->value
      : NULL;
    return $value ?? pathinfo((string) $media->label(), PATHINFO_FILENAME);
  }

  /**
   * The maximum stored length, in characters.
   *
   * Alt text is a short, single-line description, so the field stays a string
   * (varchar) rather than string_long. Keeping it a string is what makes
   * Asset::transformMetadataForStorage() cap incoming DAM metadata and what
   * gives the field a Length validation constraint and a single-line widget;
   * string_long has none of those. 512 was too low for Widen's longer
   * description fields, hence 4096.
   *
   * @see \Drupal\acquia_dam\Plugin\media\Source\Asset::formatStringValues()
   */
  public const IMAGE_ALT_TEXT_MAX_LENGTH = 4096;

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
    return self::bundleFieldDefinition()
      ->setTargetEntityTypeId($entity_type_id);
  }

  /**
   * Get the field definition.
   *
   * @param string $entity_type_id
   *   The entity type ID.
   * @param string $bundle
   *   The entity bundle.
   * @param string $label
   *   The field label.
   *
   * @return \Drupal\acquia_dam\Entity\BundleFieldDefinition
   *   The field definition.
   */
  public static function getFieldDefinition(string $entity_type_id, string $bundle, string $label): BundleFieldDefinition {
    return self::bundleFieldDefinition()
      ->setTargetEntityTypeId($entity_type_id)
      ->setTargetBundle($bundle)
      ->setDisplayConfigurable('form', TRUE);
  }

  /**
   * Get the bundle field definition.
   *
   * @return \Drupal\acquia_dam\Entity\BundleFieldDefinition
   *   The bundle field definition.
   */
  private static function bundleFieldDefinition(): BundleFieldDefinition {
    return BundleFieldDefinition::create('string')
      ->setProvider('acquia_dam')
      ->setSetting('max_length', self::IMAGE_ALT_TEXT_MAX_LENGTH)
      ->setName(self::IMAGE_ALT_TEXT_FIELD_NAME)
      ->setLabel(new TranslatableMarkup('Alt text'));
  }

}
