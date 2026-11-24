<?php

declare (strict_types=1);

namespace Drupal\property_map;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Site\Settings;
use GuzzleHttp\ClientInterface;

/**
 * Editor-save-only geocoding, with a physically purgeable short-lived cache.
 */
final class Geocoder {
  public const TTL = 28 * 86400;

  public function __construct(private Connection $database, private ClientInterface $http, private TimeInterface $time) {
  }

  /**
   * Reads unexpired transient coordinates without making a network request.
   */
  public function coordinates(string $address): ?array {
    $this->purge();
    $row = $this->database->select('property_map_geocode', 'g')->fields('g', [
      'latitude',
      'longitude',
    ])->condition('id', hash('sha256', trim($address)))->condition('expires', $this->time->getCurrentTime(), '>')->execute()->fetchAssoc();
    return $row && DirectoryData::coordinatesValid($row['latitude'], $row['longitude']) ? [
      'lat' => (float) $row['latitude'],
      'lng' => (float) $row['longitude'],
    ] : NULL;
  }

  /**
   * Geocodes on editor save, caching only coordinates for the permitted period.
   */
  public function saveAddress(string $address, bool $force = FALSE): bool {
    if (!$force && $this->coordinates($address)) {
      return TRUE;
    }
    $key = (string) Settings::get('property_map_geocoding_key', '');
    if ($key === '' || trim($address) === '') {
      return FALSE;
    }
    try {
      $response = $this->http->request('GET', 'https://maps.googleapis.com/maps/api/geocode/json', [
        'query' => [
          'address' => trim($address),
          'key' => $key,
        ],
        'timeout' => 8,
        'connect_timeout' => 3,
      ]);
      $data = json_decode((string) $response->getBody(), TRUE, 32, JSON_THROW_ON_ERROR);
      $point = $data['results'][0]['geometry']['location'] ?? [];
      if (($data['status'] ?? '') !== 'OK' || !DirectoryData::coordinatesValid($point['lat'] ?? NULL, $point['lng'] ?? NULL)) {
        return FALSE;
      }
      $this->database->merge('property_map_geocode')->keys(['id' => hash('sha256', trim($address))])->fields([
        'latitude' => (float) $point['lat'],
        'longitude' => (float) $point['lng'],
        'expires' => $this->time->getCurrentTime() + self::TTL,
      ])->execute();
      return TRUE;
    }
    catch (\Throwable) {
      return FALSE;
    }
    // Never log request URI: it contains a secret.
  }

  /**
   * Physically deletes expired geocodes.
   */
  public function purge(): void {
    $this->database->delete('property_map_geocode')->condition('expires', $this->time->getCurrentTime(), '<=')->execute();
  }

}
