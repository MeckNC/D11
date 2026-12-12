<?php

declare(strict_types=1);

namespace Drupal\meck_service_locations\Plugin\Field\FieldWidget;

use Drupal\Core\Field\Attribute\FieldWidget;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\WidgetBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_service_locations\FacilityOptions;
use Drupal\meck_service_locations\Plugin\Field\FieldType\ServiceLocationItem;

/**
 * The location checklist.
 *
 * Online, then every facility (ticked ones first), a box to narrow the
 * list, and a note beside each ticked place.
 */
#[FieldWidget(
  id: 'meck_service_location_checklist',
  label: new TranslatableMarkup('Checklist: Online and facilities'),
  field_types: ['meck_service_location'],
  multiple_values: TRUE,
)]
class ServiceLocationChecklistWidget extends WidgetBase {

  /**
   * {@inheritdoc}
   */
  public function formElement(FieldItemListInterface $items, $delta, array $element, array &$form, FormStateInterface $form_state): array {
    $saved = [];
    foreach ($items as $item) {
      $key = (string) $item->key;
      if ($key !== '') {
        $saved[$key] = ['title' => (string) $item->title, 'url' => (string) $item->url, 'note' => (string) $item->note];
      }
    }
    $facilities = \Drupal::service('meck_service_locations.facilities')->all();
    // A saved facility no longer in the list stays, so nothing is lost.
    foreach ($saved as $key => $value) {
      if (!FacilityOptions::isOnline($key) && !isset($facilities[$key])) {
        $facilities[$key] = ['title' => $value['title'] ?: $key, 'url' => $value['url'], 'address' => ''];
      }
    }
    // Ticked places first, then A to Z.
    uksort($facilities, static function (string $a, string $b) use ($saved, $facilities): int {
      return (isset($saved[$b]) <=> isset($saved[$a])) ?: strnatcasecmp($facilities[$a]['title'], $facilities[$b]['title']);
    });

    $element += [
      '#type' => 'fieldset',
      '#attributes' => ['class' => ['msl-widget']],
      '#attached' => ['library' => ['meck_service_locations/widget']],
    ];
    $element['online'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['msl-widget__row', 'msl-widget__row--online'], 'data-msl-row' => ''],
      'on' => [
        '#type' => 'checkbox',
        '#title' => $this->t('Online, by phone or countywide (no specific location)'),
        '#default_value' => isset($saved[ServiceLocationItem::ONLINE]),
      ],
      'note' => static::noteField($saved[ServiceLocationItem::ONLINE]['note'] ?? ''),
    ];
    if (!$facilities) {
      $element['empty'] = [
        '#markup' => '<p class="description">' . $this->t('The facility list is empty on this site. It is kept on the County site (Structure > Taxonomy > Facilities) and reaches every site within about 10 minutes.') . '</p>',
      ];
    }
    else {
      $element['filter'] = [
        '#type' => 'search',
        '#title' => $this->t('Find a facility'),
        '#attributes' => [
          'data-msl-filter' => '',
          'autocomplete' => 'off',
          'placeholder' => $this->t('Type part of a name or address'),
        ],
        '#size' => 40,
      ];
      $element['facilities'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['msl-widget__list'], 'data-msl-list' => ''],
      ];
      foreach ($facilities as $key => $facility) {
        $title = $facility['title'] . ($facility['address'] !== '' ? ' — ' . $facility['address'] : '');
        $element['facilities'][hash('crc32b', $key)] = [
          '#type' => 'container',
          '#attributes' => [
            'class' => ['msl-widget__row'],
            'data-msl-row' => '',
            'data-msl-text' => mb_strtolower($title),
          ],
          'on' => [
            '#type' => 'checkbox',
            '#title' => $title,
            '#default_value' => isset($saved[$key]),
          ],
          'note' => static::noteField($saved[$key]['note'] ?? ''),
          'key' => ['#type' => 'value', '#value' => $key],
          'title' => ['#type' => 'value', '#value' => $facility['title']],
          'url' => ['#type' => 'value', '#value' => $facility['url']],
        ];
      }
    }
    return $element;
  }

  /**
   * The note box beside a place.
   */
  protected static function noteField(string $value): array {
    return [
      '#type' => 'textfield',
      '#title' => new TranslatableMarkup('Note for this place'),
      '#title_display' => 'invisible',
      '#default_value' => $value,
      '#maxlength' => 160,
      '#size' => 30,
      '#placeholder' => new TranslatableMarkup('Optional note, for example: Tuesdays only'),
      '#attributes' => ['class' => ['msl-widget__note']],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function massageFormValues(array $values, array $form, FormStateInterface $form_state): array {
    return static::itemsFromValues($values);
  }

  /**
   * Field items from the submitted checklist.
   */
  public static function itemsFromValues(array $values): array {
    $items = [];
    if (!empty($values['online']['on'])) {
      $items[] = [
        'key' => ServiceLocationItem::ONLINE,
        'title' => 'Online',
        'url' => '',
        'note' => static::clean($values['online']['note'] ?? ''),
      ];
    }
    foreach ((array) ($values['facilities'] ?? []) as $row) {
      if (empty($row['on']) || !is_string($row['key'] ?? NULL) || $row['key'] === '') {
        continue;
      }
      $items[] = [
        'key' => $row['key'],
        'title' => mb_substr((string) ($row['title'] ?? ''), 0, 255),
        'url' => (string) ($row['url'] ?? ''),
        'note' => static::clean($row['note'] ?? ''),
      ];
    }
    return $items;
  }

  /**
   * A note: plain text, one line, 160 characters at most.
   */
  protected static function clean(mixed $note): string {
    $note = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $note)));
    return mb_substr($note, 0, 160);
  }

}
