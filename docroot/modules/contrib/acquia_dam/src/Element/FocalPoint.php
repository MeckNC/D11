<?php

namespace Drupal\acquia_dam\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Element\FormElement;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

// Backward-compatibility fallback layer:
// If FormElementBase exists (Drupal 10.3+ / 11 / 12) but FormElement is
// gone (Drupal 12), alias FormElementBase to FormElement so the class
// declaration below works across core versions.
if (!class_exists('\Drupal\Core\Render\Element\FormElement') &&
    class_exists('\Drupal\Core\Render\Element\FormElementBase')) {
  class_alias(
    '\Drupal\Core\Render\Element\FormElementBase',
    '\Drupal\Core\Render\Element\FormElement'
  );
}

/**
 * Provides Focal Point form element.
 *
 * Related issue https://www.drupal.org/project/focal_point/issues/2657592.
 *
 * @FormElement("acquia_dam_focal_point")
 */
class FocalPoint extends FormElement {

  /**
   * Token name used for the focal point preview page access check.
   */
  const PREVIEW_TOKEN_NAME = 'focal_point_preview';

  /**
   * {@inheritdoc}
   */
  public function getInfo() {
    return [
      '#input' => TRUE,
      '#style_name' => 'thumbnail',
      '#fid' => NULL,
      '#process' => [
        [self::class, 'process'],
      ],
      '#theme_wrappers' => ['form_element'],
    ];
  }

  /**
   * Renders an element for focal point.
   *
   * @param array $element
   *   Element array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   *
   * @return array
   *   Render array for focal point.
   */
  public static function process(array $element, FormStateInterface $form_state): array {
    if (!empty($element['#thumbnail_uri'])) {
      $element_selectors = [
        'focal_point' => 'focal-point-' . implode('-', $element['#parents']),
      ];

      // Delta set to 0, for now we insert one element at a time.
      $element['indicator'] = self::createFocalPointIndicator(0, $element_selectors);
      $element['preview_thumbnail'] = [
        '#theme' => 'image_style',
        '#style_name' => $element['#style_name'],
        '#uri' => $element['#thumbnail_uri'],
      ];

      if (!empty($element['#position'])) {
        $element['#value'] = $element['#position'];
      }

      // Add the preview link only when a file id is available. The native
      // focal_point.preview route is fid-based, so without a file id the link
      // is omitted and the focal point field still works.
      if (!empty($element['#fid'])) {
        $default_focal_point_value = $element['#value']
          ?? (\Drupal::config('focal_point.settings')->get('default_value') ?: '50,50');
        $element['preview_link'] = self::createPreviewLink(
          $element['#fid'],
          $element['#name'],
          $element_selectors,
          $default_focal_point_value
        );
      }

      // Add the focal point field.
      $element['focal_point'] = self::createFocalPointField($element['#name'], $element_selectors, $element['#value']);
    }

    return $element;
  }

  /**
   * Creates the preview link to the native focal point preview modal.
   *
   * Mirrors FocalPointImageWidget::createPreviewLink() from focal_point.
   *
   * @param int $fid
   *   The file id to preview.
   * @param string $field_name
   *   The name of the field element for the image field.
   * @param array $element_selectors
   *   The element selectors to ultimately be used by javascript.
   * @param string $default_focal_point_value
   *   The default focal point value in the form x,y.
   *
   * @return array
   *   The preview link render array.
   */
  private static function createPreviewLink(int $fid, string $field_name, array $element_selectors, string $default_focal_point_value) {
    // Replace comma (,) with an x to make javascript handling easier.
    $preview_focal_point_value = str_replace(',', 'x', $default_focal_point_value);

    // Create a token to be used during an access check on the preview page.
    $token = \Drupal::csrfToken()->get(self::PREVIEW_TOKEN_NAME);

    return [
      '#type' => 'link',
      '#title' => new TranslatableMarkup('Preview'),
      '#url' => new Url('focal_point.preview', [
        'fid' => $fid,
        'focal_point_value' => $preview_focal_point_value,
      ], [
        'query' => ['focal_point_token' => $token],
      ]),
      '#attached' => [
        'library' => ['core/drupal.dialog.ajax'],
      ],
      '#attributes' => [
        'class' => ['focal-point-preview-link', 'use-ajax'],
        'data-selector' => $element_selectors['focal_point'],
        'data-field-name' => $field_name,
        'data-dialog-type' => 'modal',
        'target' => '_blank',
      ],
    ];
  }

  /**
   * Create the focal point form element.
   *
   * @param int $delta
   *   The delta of the image field widget.
   * @param array $element_selectors
   *   The element selectors to ultimately be used by javascript.
   *
   * @return array
   *   The focal point field form element.
   */
  private static function createFocalPointIndicator(int $delta, array $element_selectors): array {
    return [
      '#type' => 'html_tag',
      '#tag' => 'div',
      '#attributes' => [
        'class' => ['focal-point-indicator'],
        'data-selector' => $element_selectors['focal_point'],
        'data-delta' => $delta,
      ],
    ];
  }

  /**
   * Validates the focal point value.
   *
   * Without this, malformed input silently saves a crop at (0,0).
   *
   * @param array $element
   *   The form element.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  public static function validatePosition(array &$element, FormStateInterface $form_state): void {
    $value = trim((string) ($element['#value'] ?? ''));
    if ($value === '') {
      // Empty is valid; submit handler applies the default position.
      return;
    }
    if (!preg_match('/^\d{1,3},\d{1,3}$/', $value)) {
      $form_state->setError($element, new TranslatableMarkup('Specify the focal point as x,y where x and y are percentages between 0 and 100. Ex: 25,75'));
      return;
    }
    [$x, $y] = array_map('intval', explode(',', $value));
    if ($x < 0 || $x > 100 || $y < 0 || $y > 100) {
      $form_state->setError($element, new TranslatableMarkup('The focal point offsets must be percentages between 0 and 100.'));
    }
  }

  /**
   * Create the focal point form element.
   *
   * @param string $field_name
   *   The name of the field element for the image field.
   * @param array $element_selectors
   *   The element selectors to ultimately be used by javascript.
   * @param string $default_focal_point_value
   *   The default focal point value in the form x,y.
   *
   * @return array
   *   The preview link form element.
   */
  private static function createFocalPointField(string $field_name, array $element_selectors, string $default_focal_point_value): array {
    return [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Focal point'),
      '#description' => new TranslatableMarkup('Specify the focus of this image in the form "leftoffset,topoffset" where offsets are in percents. Ex: 25,75'),
      '#default_value' => $default_focal_point_value,
      '#element_validate' => [
        [self::class, 'validatePosition'],
      ],
      '#attributes' => [
        'class' => ['focal-point', $element_selectors['focal_point']],
        'data-selector' => $element_selectors['focal_point'],
        'data-field-name' => $field_name,
      ],
      '#wrapper_attributes' => [
        'class' => ['focal-point-wrapper'],
      ],
      '#attached' => [
        'library' => ['focal_point/drupal.focal_point'],
      ],
    ];
  }

}
