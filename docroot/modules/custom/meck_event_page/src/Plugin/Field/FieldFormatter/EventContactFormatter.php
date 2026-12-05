<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Name, email and phone, one contact per line.
 */
#[FieldFormatter(
  id: 'meck_event_contact',
  label: new TranslatableMarkup('Event contacts'),
  field_types: ['meck_event_contact'],
)]
class EventContactFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    $elements = [];
    foreach ($items as $delta => $item) {
      $elements[$delta] = ['#plain_text' => implode(', ', array_filter([(string) $item->name, (string) $item->email, (string) $item->phone]))];
    }
    return $elements;
  }

}
