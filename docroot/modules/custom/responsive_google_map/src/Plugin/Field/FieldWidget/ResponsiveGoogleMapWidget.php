<?php

declare(strict_types=1);

namespace Drupal\responsive_google_map\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_google_map\MapData;
use Symfony\Component\Validator\ConstraintViolationInterface;

/**
 * Edits a Google map field with the responsive_google_map form element.
 */
#[FieldWidget(
  id: 'responsive_google_map',
  label: new TranslatableMarkup('Google map'),
  field_types: ['responsive_google_map'],
)]
class ResponsiveGoogleMapWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $item = $items[$delta];
    $values = $item->isEmpty() ? MapData::defaults() : MapData::normalize($item->toArray());
    $element += [
      '#type' => 'fieldset',
    ];
    $element['map'] = [
      '#type' => 'responsive_google_map',
      '#default_value' => $values,
      '#require_map' => !empty($element['#required']),
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    $items = [];
    foreach ($values as $delta => $value) {
      $map = MapData::normalize(is_array($value['map'] ?? NULL) ? $value['map'] : []);
      if ($map['source'] === '') {
        continue;
      }
      $map['directions'] = (int) $map['directions'];
      $map['click_to_load'] = (int) $map['click_to_load'];
      $map['_weight'] = $value['_weight'] ?? $delta;
      $items[] = $map;
    }
    return $items;
  }

  /**
   * {@inheritdoc}
   */
  public function errorElement(array $element, ConstraintViolationInterface $error, array $form, FormStateInterface $form_state) {
    $property = (string) $error->getPropertyPath();
    $child = str_ends_with($property, 'title') ? 'title' : 'source';
    return $element['map'][$child] ?? $element;
  }

}
