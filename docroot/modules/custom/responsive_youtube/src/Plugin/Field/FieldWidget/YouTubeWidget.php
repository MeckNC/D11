<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\responsive_youtube\VideoData;

/**
 * Edit form for a YouTube video field.
 */
#[FieldWidget(
  id: 'responsive_youtube',
  label: new TranslatableMarkup('YouTube link and accessibility details'),
  field_types: ['responsive_youtube'],
)]
class YouTubeWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state) {
    $value = $items[$delta]->getValue();
    return [
      '#type' => 'responsive_youtube_video',
      '#default_value' => is_array($value) ? $value : [],
    ] + $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state) {
    foreach ($values as $delta => $value) {
      if (is_array($value)) {
        $values[$delta] = VideoData::normalize($value) + ['_weight' => $value['_weight'] ?? 0];
      }
    }
    return $values;
  }

}
