<?php

declare(strict_types=1);

namespace Drupal\meck_property_page;

use Drupal\Core\Entity\FieldableEntityInterface;

/**
 * What the property header and details show.
 *
 * Read from a park or a historic property.
 * Works from whichever fields the content has, so one header and one
 * sidebar serve Meck Park and Meck Historic Property alike, and anything
 * empty is simply left out.
 */
final class PropertyData {

  /**
   * Amenities shown before "See all".
   */
  public const AMENITIES_SHOWN = 10;

  /**
   * The header data.
   *
   * @return array{title: string, tag: string, summary: string, address: string[], directions: string, hours: string, buttons: array, alert: string, icons: array}
   *   Plain values; alert is processed text (HTML from the text format).
   */
  public static function header(FieldableEntityInterface $node): array {
    $address = static::addressLines($node);
    $location = static::text($node, 'field_location');
    return [
      'title' => (string) $node->label(),
      'tag' => static::tag($node),
      'summary' => static::text($node, 'field_summary'),
      'address' => $address,
      'directions' => static::directions($address, $location),
      'hours' => static::text($node, 'field_park_hours'),
      'buttons' => static::buttons($node),
      'alert' => static::processed($node, 'field_park_alert'),
      'icons' => static::amenities($node),
    ];
  }

  /**
   * The sidebar data: a park's amenities, or a property's details.
   *
   * @return array{kind: string, amenities: array, rows: array}
   *   kind: "amenities", "details" or "" (nothing to show).
   */
  public static function details(FieldableEntityInterface $node): array {
    if ($node->hasField('field_park_amenities')) {
      $amenities = static::amenities($node);
      return ['kind' => $amenities ? 'amenities' : '', 'amenities' => $amenities, 'rows' => []];
    }
    $rows = [];
    $add = static function (string $label, string|array $value) use (&$rows): void {
      $value = is_array($value) ? implode(', ', array_filter($value)) : trim($value);
      if ($value !== '') {
        $rows[] = ['label' => $label, 'value' => $value];
      }
    };
    $add('Region', static::labels($node, 'field_historic_area'));
    $add('Neighborhood', static::labels($node, 'field_historic_neighborhood'));
    $add('Property type', static::labels($node, 'field_historic_property_type'));
    $add('Year built', static::text($node, 'field_year_built'));
    $add('Architect or builder', static::text($node, 'field_architect'));
    $add('Architectural style', static::text($node, 'field_architectural_style'));
    $designation = static::listLabel($node, 'field_designation_status');
    $date = static::text($node, 'field_designation_date');
    if ($designation !== '' && preg_match('/^(\d{4})-\d{2}-\d{2}/', $date, $m)) {
      $designation .= ' (' . $m[1] . ')';
    }
    $add('Designation', $designation);
    if ($node->hasField('field_open_to_public') && !$node->get('field_open_to_public')->isEmpty()) {
      $add('Open to the public', $node->get('field_open_to_public')->value ? 'Yes' : 'No');
    }
    return ['kind' => $rows ? 'details' : '', 'amenities' => [], 'rows' => $rows];
  }

  /**
   * The short label at the top: the park's Tag, or the designation.
   */
  public static function tag(FieldableEntityInterface $node): string {
    $tag = static::text($node, 'field_park_tag');
    if ($tag !== '') {
      return $tag;
    }
    $designation = static::listLabel($node, 'field_designation_status');
    // The long list labels are for the details; the tag stays short.
    return match (static::text($node, 'field_designation_status')) {
      'designated' => 'Historic Landmark',
      'district' => 'Historic District',
      'study_list' => 'Study List',
      'former' => 'Former Landmark',
      default => $designation,
    };
  }

  /**
   * A park's amenities, in vocabulary order: [label, icon].
   *
   * @return array<int, array{label: string, icon: string}>
   *   The amenities.
   */
  public static function amenities(FieldableEntityInterface $node): array {
    if (!$node->hasField('field_park_amenities')) {
      return [];
    }
    $out = [];
    foreach ($node->get('field_park_amenities') as $item) {
      $term = $item->entity;
      if (!$term || (method_exists($term, 'isPublished') && !$term->isPublished())) {
        continue;
      }
      $out[] = [
        'label' => (string) $term->label(),
        'icon' => $term->hasField('field_meck_icon') ? trim((string) $term->get('field_meck_icon')->value) : '',
        'weight' => method_exists($term, 'getWeight') ? (int) $term->getWeight() : 0,
      ];
    }
    usort($out, static fn(array $a, array $b): int => ($a['weight'] <=> $b['weight']) ?: strnatcasecmp($a['label'], $b['label']));
    return array_map(static fn(array $a): array => ['label' => $a['label'], 'icon' => $a['icon']], $out);
  }

  /**
   * Address lines: street, then "City, ST 28203".
   *
   * @return string[]
   *   The lines (none without an address).
   */
  public static function addressLines(FieldableEntityInterface $node): array {
    if (!$node->hasField('field_address') || $node->get('field_address')->isEmpty()) {
      return [];
    }
    $a = $node->get('field_address')->first()->getValue();
    $street = trim(implode(' ', array_filter([
      (string) ($a['address_line1'] ?? ''),
      (string) ($a['address_line2'] ?? ''),
    ])));
    $city = trim((string) ($a['locality'] ?? ''));
    $state = trim((string) ($a['administrative_area'] ?? ''));
    $zip = trim((string) ($a['postal_code'] ?? ''));
    $second = trim(($city !== '' ? $city . ($state !== '' ? ', ' : '') : '') . $state . ($zip !== '' ? ' ' . $zip : ''));
    return array_values(array_filter([$street, $second], static fn(string $l): bool => $l !== ''));
  }

  /**
   * What the map shows: the map location's "lat, lng", else the address.
   *
   * @return string
   *   "lat,lng", an address, or '' (no map).
   */
  public static function mapSource(FieldableEntityInterface $node): string {
    $location = static::text($node, 'field_location');
    if (preg_match('/^\s*(-?\d{1,2}(\.\d+)?)\s*,\s*(-?\d{1,3}(\.\d+)?)\s*$/', $location, $m)) {
      return $m[1] . ',' . $m[3];
    }
    return implode(', ', static::addressLines($node));
  }

  /**
   * A Google Maps directions address, from the map location or address.
   */
  public static function directions(array $address, string $location): string {
    if (preg_match('/^\s*(-?\d{1,2}(\.\d+)?)\s*,\s*(-?\d{1,3}(\.\d+)?)\s*$/', $location, $m)) {
      $destination = $m[1] . ',' . $m[3];
    }
    elseif ($address) {
      $destination = implode(', ', $address);
    }
    else {
      return '';
    }
    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destination);
  }

  /**
   * The header buttons: [title, url], http(s) or site paths only.
   *
   * @return array<int, array{title: string, url: string}>
   *   Up to three.
   */
  public static function buttons(FieldableEntityInterface $node): array {
    if (!$node->hasField('field_park_reserve')) {
      return [];
    }
    $out = [];
    foreach ($node->get('field_park_reserve') as $item) {
      try {
        $url = $item->getUrl()->toString();
      }
      catch (\Throwable) {
        continue;
      }
      $title = trim((string) $item->title);
      if ($title === '' || !preg_match('#^(https?://|/)#i', $url)) {
        continue;
      }
      $out[] = ['title' => $title, 'url' => $url];
    }
    return array_slice($out, 0, 3);
  }

  /**
   * A plain text value, or ''.
   */
  public static function text(FieldableEntityInterface $node, string $field): string {
    if (!$node->hasField($field) || $node->get($field)->isEmpty()) {
      return '';
    }
    return trim(strip_tags((string) $node->get($field)->value));
  }

  /**
   * A formatted text value, processed by its text format, or ''.
   */
  public static function processed(FieldableEntityInterface $node, string $field): string {
    if (!$node->hasField($field) || $node->get($field)->isEmpty()) {
      return '';
    }
    $item = $node->get($field)->first();
    $processed = (string) ($item->processed ?? '');
    return trim(strip_tags($processed)) === '' ? '' : $processed;
  }

  /**
   * Referenced term labels.
   *
   * @return string[]
   *   The labels.
   */
  public static function labels(FieldableEntityInterface $node, string $field): array {
    if (!$node->hasField($field)) {
      return [];
    }
    $out = [];
    foreach ($node->get($field) as $item) {
      if ($item->entity) {
        $out[] = (string) $item->entity->label();
      }
    }
    return $out;
  }

  /**
   * The label of a list field's value, or ''.
   */
  public static function listLabel(FieldableEntityInterface $node, string $field): string {
    $value = static::text($node, $field);
    if ($value === '') {
      return '';
    }
    $allowed = (array) $node->get($field)->getFieldDefinition()->getFieldStorageDefinition()->getSetting('allowed_values');
    foreach ($allowed as $key => $label) {
      if (is_array($label) && ($label['value'] ?? NULL) === $value) {
        return (string) $label['label'];
      }
      if ((string) $key === $value && is_scalar($label)) {
        return (string) $label;
      }
    }
    return $value;
  }

}
