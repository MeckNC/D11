<?php

declare(strict_types=1);

namespace Drupal\meck_canvas;

use Drupal\acquia_dam\Plugin\Field\FieldType\ImageFieldType;
use Drupal\media\MediaInterface;
use Drupal\meck_component_base\AltText;

/**
 * The DAM image values Canvas reads, with the County's alt text rule.
 *
 * A DAM photo's alt text is its DAM description, as in every Meck component
 * (AltText::mediaAlt()), not the DAM's own alt text field or file name.
 *
 * The field is computed and never saved.
 *
 * @see \Drupal\meck_canvas\Hook\CanvasHooks::damAltText()
 */
class DamImageItem extends ImageFieldType {

  /**
   * {@inheritdoc}
   *
   * The DAM module names none, so Drupal assumes "value", which this field
   * does not have. Canvas then stops when it lists the fields of a content
   * type with a DAM photo.
   */
  public static function mainPropertyName(): string {
    return 'src';
  }

  /**
   * {@inheritdoc}
   */
  public function setValue($values, $notify = TRUE): void {
    if (is_array($values) && $this->getParent() !== NULL) {
      $media = $this->getEntity();
      if ($media instanceof MediaInterface) {
        $values['alt'] = AltText::mediaAlt($media);
      }
    }
    parent::setValue($values, $notify);
  }

}
