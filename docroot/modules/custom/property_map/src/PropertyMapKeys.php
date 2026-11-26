<?php

declare(strict_types=1);

namespace Drupal\property_map;

use Drupal\Core\Site\Settings;

/**
 * The two Google keys (1.2.0: entered on Keys and settings).
 *
 * Browser key: Keys and settings, then the property_map.settings
 * browser_key value saved before 1.2.0 (update 10003 moves it). Server
 * geocoding key: $settings['property_map_geocoding_key'] in settings.php,
 * then Keys and settings. Values are never printed or logged.
 */
final class PropertyMapKeys {

  /**
   * Meck keys store id of the public browser key.
   */
  public const BROWSER = 'property_map.browser_key';

  /**
   * Meck keys store id of the server geocoding key.
   */
  public const GEOCODING = 'property_map.geocoding_key';

  /**
   * A value from the Meck keys store, or ''.
   */
  private static function stored(string $id): string {
    return \Drupal::hasService('meck_keys.store') ? trim((string) \Drupal::service('meck_keys.store')->get($id)) : '';
  }

  /**
   * The public browser key (Maps JavaScript API), or ''.
   */
  public static function browser(): string {
    $key = self::stored(self::BROWSER);
    return $key !== '' ? $key : trim((string) \Drupal::config('property_map.settings')->get('browser_key'));
  }

  /**
   * The server geocoding key, or ''.
   */
  public static function geocoding(): string {
    $key = trim((string) Settings::get('property_map_geocoding_key', ''));
    return $key !== '' ? $key : self::stored(self::GEOCODING);
  }

  /**
   * Validate callback for both entries (never quotes the value).
   */
  public static function validate(string $value): ?string {
    return preg_match('/^[A-Za-z0-9_\-]{20,100}$/', trim($value))
      ? NULL
      : (string) t('A Google API key is letters, numbers, "-" and "_" (20 to 100 characters).');
  }

}
