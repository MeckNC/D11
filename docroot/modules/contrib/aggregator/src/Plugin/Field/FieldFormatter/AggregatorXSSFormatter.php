<?php

namespace Drupal\aggregator\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Plugin implementation of the 'aggregator_xss' formatter.
 */
#[FieldFormatter(
  id: 'aggregator_xss',
  label: new TranslatableMarkup('Aggregator XSS'),
  description: new TranslatableMarkup('Filter output for aggregator items'),
  field_types: ['string', 'string_long'],
)]
class AggregatorXSSFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode) {
    $elements = [];

    foreach ($items as $delta => $item) {
      $elements[$delta] = [
        '#type' => 'processed_text',
        '#text' => $item->value,
        '#format' => 'aggregator_html',
      ];
    }
    return $elements;
  }

}
