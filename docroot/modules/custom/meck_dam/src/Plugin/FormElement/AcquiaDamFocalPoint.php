<?php

namespace Drupal\meck_dam\Plugin\FormElement;

use Drupal\Core\Render\Element\FormElementBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides form element for Acquia DAM focal point.
 *
 * @FormElement("acquia_dam_focal_point")
 */
class AcquiaDamFocalPoint extends FormElementBase {

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#tree' => TRUE,
      '#style_name' => 'thumbnail',
      '#process' => [
        [self::class, 'process'],
      ],
      '#theme_wrappers' => ['form_element'],
    ];
  }

  /**
   * Processes the focal point element for DAM images.
   *
   * @param array $element
   *   The element array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param array $complete_form
   *   The complete form.
   *
   * @return array
   *   The processed element.
   */
  public static function process(array $element, FormStateInterface $form_state, array &$complete_form) {
    if (empty($element['#thumbnail_uri'])) {
      return $element;
    }

    $element_selectors = [
      'focal_point' => 'focal-point-' . implode('-', $element['#parents']),
    ];

    // Add the focal point indicator overlay.
    $element['indicator'] = [
      '#type' => 'html_tag',
      '#tag' => 'div',
      '#attributes' => [
        'class' => ['focal-point-indicator'],
        'data-selector' => $element_selectors['focal_point'],
        'data-delta' => 0,
      ],
    ];

    // Add the preview thumbnail.
    $element['preview_thumbnail'] = [
      '#theme' => 'image_style',
      '#style_name' => $element['#style_name'],
      '#uri' => $element['#thumbnail_uri'],
    ];

    // Add the focal point position field.
    $element['focal_point'] = [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Focal point'),
      '#description' => new TranslatableMarkup('Specify the focus of this image in the form "leftoffset,topoffset" where offsets are in percents. Ex: 25,75'),
      '#default_value' => $element['#position'] ?? '50,50',
      '#attributes' => [
        'class' => ['focal-point', $element_selectors['focal_point']],
        'data-selector' => $element_selectors['focal_point'],
      ],
      '#wrapper_attributes' => [
        'class' => ['focal-point-wrapper'],
      ],
      '#attached' => [
        'library' => ['focal_point/drupal.focal_point'],
      ],
    ];

    return $element;
  }

}
