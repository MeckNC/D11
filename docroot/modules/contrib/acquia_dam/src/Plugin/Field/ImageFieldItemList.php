<?php

declare(strict_types=1);

namespace Drupal\acquia_dam\Plugin\Field;

use Drupal\acquia_dam\Entity\ImageAltTextField;
use Drupal\file\FileInterface;

/**
 * Computed field class to dynamically return image field values.
 */
final class ImageFieldItemList extends AssetFieldItemList {

  /**
   * {@inheritdoc}
   */
  protected function computeValue() {
    parent::computeValue();
    if ($this->computedValue) {
      $entity = $this->getEntity();
      // acquia_dam_alt_text is the single source of truth, with a shared
      // filename-without-extension fallback (issue #3582217).
      //
      // The value is deliberately not truncated here. This list belongs to the
      // fully computed acquia_dam field type - AssetFieldType::schema() returns
      // an empty array - so nothing is ever written to a column and there is no
      // length limit to respect. Capping it would only shorten the rendered alt
      // attribute, and would disagree with the other renderers of the same
      // value, which all emit it in full.
      //
      // @see \Drupal\acquia_dam\Entity\ImageAltTextField::getAltText()
      // @see \Drupal\acquia_dam\Plugin\Field\FieldType\AssetFieldType::schema()
      $alt = ImageAltTextField::getAltText($entity);
      $value = [
        'alt' => (string) $alt,
        'width' => $this->getImageSize('width'),
        'height' => $this->getImageSize('height'),
      ];
      $this->list[0] = $this->createItem(0, ($this->computedValue + $value));
    }
  }

  /**
   * Gets the image size for the specified property.
   *
   * Attempts to retrieve the image dimension (width or height) from the local
   * file asset if download & sync option is enabled, fallback to metadata.
   *
   * @param string $property
   *   The image property to retrieve ('width' or 'height').
   */
  protected function getImageSize(string $property): int|null {
    $entity = $this->getEntity();
    if ($this->isLocalAssetEnabled()) {
      $field = $entity->get($this->getSource()->getLocalFileAssetField());
      $file = $field->first()->get('entity')?->getTarget()?->getValue();
      if (!$field->isEmpty() && $file instanceof FileInterface) {
        $image = \Drupal::service('image.factory')->get($file->getFileUri());
        $size = match ($property) {
          'width' => $image->getWidth(),
          'height' => $image->getHeight(),
        };
      }
    }
    if (!isset($size)) {
      $image_properties = $this->getSource()->getMetadata($entity, 'image_properties');
      // Cast value to integer for correct type, as Acquia DAM returns floats.
      // Also, we should return NULL if the value is zero.
      $size = !empty($image_properties[$property]) ? (int) $image_properties[$property] : NULL;
    }
    return $size;
  }

}
