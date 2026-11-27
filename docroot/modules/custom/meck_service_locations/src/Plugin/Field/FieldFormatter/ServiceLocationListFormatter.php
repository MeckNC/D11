<?php

declare(strict_types=1);

namespace Drupal\meck_service_locations\Plugin\Field\FieldFormatter;

use Drupal\Core\Field\Attribute\FieldFormatter;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Field\FormatterBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_listing_filter\Snapshot;
use Drupal\meck_service_locations\FacilityOptions;

/**
 * The Where to go list.
 *
 * Online first, then each facility with its address, Directions and note.
 */
#[FieldFormatter(
  id: 'meck_service_location_list',
  label: new TranslatableMarkup('Where to go list'),
  field_types: ['meck_service_location'],
)]
class ServiceLocationListFormatter extends FormatterBase {

  /**
   * {@inheritdoc}
   */
  public function viewElements(FieldItemListInterface $items, $langcode): array {
    if ($items->isEmpty()) {
      return [];
    }
    $facilities = \Drupal::service('meck_service_locations.facilities')->all();
    $rows = [];
    foreach ($items as $item) {
      $rows[] = static::row((string) $item->key, (string) $item->title, (string) $item->url, (string) $item->note, $facilities);
    }
    // Online first, then as entered.
    usort($rows, static fn(array $a, array $b): int => ($b['online'] <=> $a['online']));
    $list = [];
    foreach ($rows as $row) {
      $list[] = ['#markup' => static::markup($row)];
    }
    return [[
      '#theme' => 'item_list',
      '#items' => $list,
      '#attributes' => ['class' => ['msl-list']],
      '#attached' => ['library' => ['meck_service_locations/list']],
      '#cache' => ['tags' => [Snapshot::cacheTag('facilities')]],
    ],
    ];
  }

  /**
   * One place: name, link, address, directions, note.
   */
  public static function row(string $key, string $title, string $url, string $note, array $facilities): array {
    $online = FacilityOptions::isOnline($key);
    $facility = $facilities[$key] ?? NULL;
    $address = $facility['address'] ?? '';
    return [
      'online' => $online,
      'title' => $online ? 'Online' : ($facility['title'] ?? ($title !== '' ? $title : $key)),
      'url' => $online ? '' : ($facility['url'] ?? $url),
      'address' => $address,
      'directions' => $address !== '' ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($address) : '',
      'note' => $note,
    ];
  }

  /**
   * Escaped markup for one place.
   */
  public static function markup(array $row): string {
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $name = $row['url'] !== '' && preg_match('#^https?://#i', $row['url'])
      ? '<a class="msl-list__name" href="' . $e($row['url']) . '">' . $e($row['title']) . '</a>'
      : '<span class="msl-list__name">' . $e($row['title']) . '</span>';
    $html = $name;
    if ($row['address'] !== '') {
      $html .= '<span class="msl-list__address">' . $e($row['address']) . '</span>';
    }
    if ($row['note'] !== '') {
      $html .= '<span class="msl-list__note">' . $e($row['note']) . '</span>';
    }
    if ($row['directions'] !== '') {
      $html .= '<a class="msl-list__directions" href="' . $e($row['directions']) . '" target="_blank" rel="noopener">'
        . $e((string) new TranslatableMarkup('Directions')) . '<span class="visually-hidden"> '
        . $e((string) new TranslatableMarkup('to @place (opens Google Maps in a new tab)', ['@place' => $row['title']])) . '</span></a>';
    }
    return $html;
  }

}
