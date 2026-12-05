<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * A plain list of dates with their place (the event page has its own blocks).
 */
#[FieldFormatter(
  id: 'meck_event_date',
  label: new TranslatableMarkup('Event dates list'),
  field_types: ['meck_event_date'],
)]
class EventDateFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    $formatter = \Drupal::service('date.formatter');
    foreach ($items as $delta => $item) {
      $line = $formatter->format((int) $item->start, 'custom', 'l, F j, Y, g:i a');
      if (is_numeric($item->end) && (int) $item->end > (int) $item->start) {
        $line .= ' – ' . $formatter->format((int) $item->end, 'custom', 'g:i a');
      }
      $place = trim((string) $item->place);
      $elements[$delta] = ['#markup' => $line . ($place !== '' ? ', ' . $place : ''), '#allowed_tags' => []];
    }
    return $elements;
  }

}
