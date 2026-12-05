<?php

declare(strict_types=1);

namespace Drupal\meck_event_page\Plugin\Field\FieldWidget;

use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_event_page\EventDates;
use Drupal\meck_event_page\Plugin\Field\FieldType\EventDateItem;

/**
 * One fieldset per date: when, where, and the date's own links.
 */
#[FieldWidget(
  id: 'meck_event_date',
  label: new TranslatableMarkup('Event date, location and links'),
  field_types: ['meck_event_date'],
)]
class EventDateWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $item = $items[$delta];
    $tz = date_default_timezone_get();
    $start = is_numeric($item->start) ? DrupalDateTime::createFromTimestamp((int) $item->start, $tz) : NULL;
    $end = is_numeric($item->end) ? DrupalDateTime::createFromTimestamp((int) $item->end, $tz) : NULL;
    $element += [
      '#type' => 'details',
      '#open' => $start === NULL || $start->getTimestamp() >= \Drupal::time()->getRequestTime() - 86400,
      '#title' => $start ? $start->format('l, F j, Y, g:i a') : $this->t('New date'),
    ];
    $element['start'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Starts'),
      '#default_value' => $start,
      '#required' => $element['#required'] && $delta === 0,
    ];
    $element['end'] = [
      '#type' => 'datetime',
      '#title' => $this->t('Ends'),
      '#default_value' => $end,
      '#description' => $this->t('Optional. Left empty, the date lasts one hour.'),
    ];
    $facilities = EventDates::facilityOptions();
    if ($facilities) {
      $element['facility'] = [
        '#type' => 'select',
        '#title' => $this->t('Facility'),
        '#options' => ['' => $this->t('- None: type a location below, or leave both empty for online only -')] + $facilities,
        '#default_value' => isset($facilities[(string) $item->facility]) ? (string) $item->facility : '',
        '#description' => $this->t('A county facility. Its name and address are shown with a link to its page.'),
      ];
    }
    else {
      $element['facility'] = ['#type' => 'value', '#value' => (string) $item->facility];
    }
    $element['place'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Location name'),
      '#default_value' => (string) $item->place,
      '#maxlength' => EventDateItem::TEXT['place'],
      '#description' => $this->t('For a place that is not a county facility, such as "Sherrills Ford-Terrell Library Community Room". Leave the facility, name and address empty for an online-only date.'),
    ];
    $element['address'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Street address'),
      '#default_value' => (string) $item->address,
      '#rows' => 2,
    ];
    $element['signup'] = [
      '#type' => 'url',
      '#title' => $this->t('Sign up link (optional)'),
      '#default_value' => (string) $item->signup,
      '#maxlength' => EventDateItem::TEXT['signup'],
      '#description' => $this->t('For this date only. Adds a Sign up button.'),
    ];
    $element['online'] = [
      '#type' => 'url',
      '#title' => $this->t('Join online link (optional)'),
      '#default_value' => (string) $item->online,
      '#maxlength' => EventDateItem::TEXT['online'],
      '#description' => $this->t('For this date only. Left empty, the event\'s Join Online link is used.'),
    ];
    $element['note'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Note (optional)'),
      '#default_value' => (string) $item->note,
      '#maxlength' => EventDateItem::TEXT['note'],
      '#description' => $this->t('A short line for this date, such as "Moved to the Library this month."'),
    ];
    return $element;
  }

  /**
   * {@inheritdoc}
   */
  public function errorElement(array $element, $error, array $form, FormStateInterface $form_state) {
    return $element['start'] ?? $element;
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    $facilities = EventDates::facilities();
    $out = [];
    foreach ($values as $value) {
      $start = $value['start'] ?? NULL;
      if (!$start instanceof DrupalDateTime) {
        continue;
      }
      $end = ($value['end'] ?? NULL) instanceof DrupalDateTime ? $value['end']->getTimestamp() : NULL;
      $s = $start->getTimestamp();
      if ($end === NULL || $end <= $s) {
        $end = $s + 3600;
      }
      $facility = (string) ($value['facility'] ?? '');
      $place = trim((string) ($value['place'] ?? ''));
      $address = trim((string) ($value['address'] ?? ''));
      // A picked facility fills in its name and address.
      if ($facility !== '' && isset($facilities[$facility])) {
        $place = $place !== '' ? $place : $facilities[$facility]['title'];
        $address = $address !== '' ? $address : $facilities[$facility]['address'];
      }
      $out[] = [
        'start' => $s,
        'end' => $end,
        'facility' => $facility,
        'place' => $place,
        'address' => $address,
        'signup' => trim((string) ($value['signup'] ?? '')),
        'online' => trim((string) ($value['online'] ?? '')),
        'note' => trim((string) ($value['note'] ?? '')),
        '_weight' => $value['_weight'] ?? 0,
      ];
    }
    // Earliest first.
    usort($out, static fn(array $a, array $b): int => $a['start'] <=> $b['start']);
    return $out;
  }

}
