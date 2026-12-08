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
    foreach ($items as $delta => $item) {
      // #586: AP style, like the event page ("Tuesday, Dec. 8, 6 to 8 p.m.").
      $start = (int) $item->start;
      $end = is_numeric($item->end) && (int) $item->end > $start ? (int) $item->end : $start;
      $line = \Drupal\meck_event_page\EventView::day($start) . ', ' . \Drupal\meck_event_page\EventView::times(['start' => $start, 'end' => $end]);
      $place = trim((string) $item->place);
      $elements[$delta] = [
        '#markup' => $line . ($place !== '' ? ', ' . $place : ''),
        '#allowed_tags' => [],
        // #586: the year shows only when it is not this year.
        '#cache' => ['max-age' => \Drupal\meck_component_base\ApDate::secondsToYearEnd(\Drupal\meck_event_page\EventView::tz())],
      ];
    }
    return $elements;
  }

}
