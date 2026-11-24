<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ravnur_live_stream\StreamData;

/**
 * Edit form for a Ravnur live stream field.
 */
#[FieldWidget(
  id: 'ravnur_live_stream',
  label: new TranslatableMarkup('Ravnur embed link and card options'),
  field_types: ['ravnur_live_stream'],
)]
class LiveStreamWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $value = $items[$delta]->getValue();
    return [
      '#type' => 'ravnur_live_stream',
      '#default_value' => is_array($value) ? StreamData::normalize($value) : [],
    ] + $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    foreach ($values as $delta => $value) {
      if (is_array($value)) {
        $values[$delta] = StreamData::toFieldItem($value) + ['_weight' => $value['_weight'] ?? 0];
      }
    }
    return $values;
  }

}
