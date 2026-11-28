<?php

declare(strict_types=1);

namespace Drupal\meck_historic_property_cards;

/**
 * Details for Meck Historic Property pages from the county GIS.
 *
 * The pages themselves come from hl.mecknc.gov (scripts/meck-www-sync.php),
 * with Region from the live area and Property type from the live
 * categories. The county's Local Historic Property layer only adds detail:
 * Neighborhood, and the property type, year built, style, designation date
 * and map location where a page has none. Used by
 * scripts/meck-historic-gis.php.
 */
final class HistoricGis {

  /**
   * The county GIS Local Historic Property layer (public, read-only).
   */
  public const GIS_URL = 'https://meckgis.mecklenburgcountync.gov/server/rest/services/LocalHistoricProperty/FeatureServer/0/query';

  /**
   * Fields read from the layer.
   */
  public const FIELDS = 'objectid,name,address,location,type,archstyle,year,desigdate,designation_status,latitude,longitude';

  /**
   * Neighborhood spellings in the layer => the name used.
   */
  public const NEIGHBORHOOD_FIX = [
    'Huntersvillle' => 'Huntersville',
    'Biddlevile' => 'Biddleville',
    'North Mecklenburg' => 'North Meck',
    'Crescent Hts' => 'Crescent Heights',
  ];

  /**
   * Layer locations that are not a neighborhood (too broad).
   */
  public const NOT_NEIGHBORHOOD = ['Charlotte'];

  /**
   * The layer's detailed types => hl.mecknc.gov's ten property types.
   *
   * Only used for a page that has no property type. A type not listed here
   * is left for an editor.
   */
  public const TYPES = [
    'House' => 'House',
    'Farmhouse' => 'House',
    'Duplex' => 'House',
    'Log Cabin' => 'House',
    'Farm' => 'House',
    'Building' => 'Building',
    'Apartment Building' => 'Building',
    'Commercial Building' => 'Building',
    'Barbershop' => 'Building',
    'Clubhouse' => 'Building',
    'Courthouse' => 'Building',
    'Dormitory' => 'Building',
    'Factory' => 'Building',
    'Funeral Home' => 'Building',
    'Gymnasium' => 'Building',
    'Hotel' => 'Building',
    'Jail' => 'Building',
    'Library' => 'Building',
    'Lodge' => 'Building',
    'Museum' => 'Building',
    'Post Office' => 'Building',
    'Railroad Terminal' => 'Building',
    'Recording Studio' => 'Building',
    'Restaurant' => 'Building',
    'Theater' => 'Building',
    'Train Station' => 'Building',
    'Workshop' => 'Building',
    'School' => 'School',
    'Church' => 'Church',
    'Mill' => 'Mill',
    'Cemetery' => 'Cemetery',
    'Fire Station' => 'Fire Station',
    'Store' => 'Store',
    'Stadium' => 'Stadium',
    'Coliseum' => 'Stadium',
    'Boulder' => 'Miscellaneous',
    'Garden' => 'Miscellaneous',
    'Land' => 'Miscellaneous',
    'Marker' => 'Miscellaneous',
    'Park' => 'Miscellaneous',
    'Path' => 'Miscellaneous',
    'Ruin' => 'Miscellaneous',
    'Silo' => 'Miscellaneous',
    'Stone Gates' => 'Miscellaneous',
    'Wall' => 'Miscellaneous',
  ];

  /**
   * A name for matching: lower case, "Smith, John House" as "john smith house".
   */
  public static function norm(string $name): string {
    $name = mb_strtolower(trim($name));
    // "Alexander House, Charles" and "Smith, John House": the part after the
    // comma first.
    if (preg_match('/^([^,]+),\s*([^,]+)$/', $name, $m)) {
      $name = $m[2] . ' ' . $m[1];
    }
    $name = str_replace(['&', '#'], [' and ', ' '], $name);
    $name = preg_replace('/[^a-z0-9]+/', ' ', $name) ?? '';
    $name = preg_replace('/\b(the)\b/', ' ', $name) ?? '';
    return trim(preg_replace('/\s+/', ' ', $name) ?? '');
  }

  /**
   * A looser name: also without house, home and building.
   */
  public static function loose(string $name): string {
    $name = preg_replace('/\b(house|home|building)\b/', ' ', static::norm($name)) ?? '';
    return trim(preg_replace('/\s+/', ' ', $name) ?? '');
  }

  /**
   * An address for matching: the street number and the street's first word.
   */
  public static function addressKey(string $line): string {
    $line = strtoupper(str_replace('.', '', trim($line)));
    // "21324 and 21328 Catawba Ave", "318 & 312 Chairman Blake Ln": the first
    // number and the street.
    $line = preg_replace('/^(\d+)(?:\s*(?:AND|&|,)\s*\d+)+/', '$1', $line) ?? $line;
    return preg_match('/^(\d+)\s+(?:(?:N|S|E|W|NORTH|SOUTH|EAST|WEST)\s+)?([A-Z0-9]+)/', $line, $m) ? $m[1] . ' ' . $m[2] : '';
  }

  /**
   * One record per landmark (the layer has one row per parcel).
   *
   * @param array $features
   *   The layer's features (each with 'attributes').
   *
   * @return array
   *   ['by_name' => [...], 'by_loose' => [...], 'by_address' => [...],
   *   'records' => [...]], keyed records with the first non-empty value of
   *   each field.
   */
  public static function index(array $features): array {
    $records = [];
    foreach ($features as $feature) {
      $a = (array) ($feature['attributes'] ?? $feature);
      $key = static::norm((string) ($a['name'] ?? ''));
      if ($key === '') {
        continue;
      }
      foreach ($a as $field => $value) {
        if (($records[$key][$field] ?? NULL) === NULL || ($records[$key][$field] ?? '') === '') {
          $records[$key][$field] = is_string($value) ? trim($value) : $value;
        }
      }
    }
    $out = ['by_name' => [], 'by_loose' => [], 'by_address' => [], 'records' => $records];
    foreach ($records as $key => $r) {
      $out['by_name'][$key] = $key;
      $loose = static::loose((string) $r['name']);
      if ($loose !== '') {
        $out['by_loose'][$loose] ??= $key;
      }
      $address = static::addressKey((string) ($r['address'] ?? ''));
      if ($address !== '') {
        $out['by_address'][$address] ??= $key;
      }
    }
    return $out;
  }

  /**
   * The layer's record for a page, or NULL.
   *
   * By name, then by the looser name, then by street address.
   */
  public static function match(array $index, string $title, string $address_line): ?array {
    $key = $index['by_name'][static::norm($title)]
      ?? $index['by_loose'][static::loose($title)]
      ?? $index['by_address'][static::addressKey($address_line)]
      ?? NULL;
    return $key === NULL ? NULL : $index['records'][$key];
  }

  /**
   * The neighborhood for a record, or '' (none, too broad, or the region).
   */
  public static function neighborhood(array $record, string $region = ''): string {
    $location = trim((string) ($record['location'] ?? ''));
    $location = static::NEIGHBORHOOD_FIX[$location] ?? $location;
    if ($location === '' || preg_match('/^\d/', $location) || in_array($location, static::NOT_NEIGHBORHOOD, TRUE)) {
      return '';
    }
    return mb_strtolower($location) === mb_strtolower(trim($region)) ? '' : $location;
  }

  /**
   * One of hl.mecknc.gov's ten property types for a record, or ''.
   */
  public static function type(array $record): string {
    $type = trim((string) ($record['type'] ?? ''));
    $type = ucwords(mb_strtolower($type));
    if ($type === '' && preg_match('/\bhouse\b/i', (string) ($record['name'] ?? ''))) {
      return 'House';
    }
    return static::TYPES[$type] ?? '';
  }

  /**
   * The year built ('' when the layer has none).
   */
  public static function year(array $record): string {
    $year = (int) ($record['year'] ?? 0);
    return $year >= 1700 && $year <= 2100 ? (string) $year : '';
  }

  /**
   * The designation date as Y-m-d (Eastern time), or ''.
   */
  public static function designationDate(array $record): string {
    $ms = $record['desigdate'] ?? NULL;
    if (!is_numeric($ms) || (int) $ms <= 0) {
      return '';
    }
    $date = new \DateTimeImmutable('@' . intdiv((int) $ms, 1000));
    return $date->setTimezone(new \DateTimeZone('America/New_York'))->format('Y-m-d');
  }

  /**
   * The map location as "latitude, longitude" (6 decimals), or ''.
   */
  public static function location(array $record): string {
    $lat = $record['latitude'] ?? NULL;
    $lng = $record['longitude'] ?? NULL;
    if (!is_numeric($lat) || !is_numeric($lng) || (float) $lat === 0.0 || (float) $lng === 0.0) {
      return '';
    }
    return sprintf('%.6f, %.6f', (float) $lat, (float) $lng);
  }

  /**
   * The architectural style, tidied ('' when none).
   */
  public static function style(array $record): string {
    return trim(preg_replace('/\s+/', ' ', (string) ($record['archstyle'] ?? '')) ?? '');
  }

}
