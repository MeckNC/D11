<?php

declare(strict_types=1);

namespace Drupal\meck_air_quality;

/**
 * Fixed, allowlisted data endpoints (no user-supplied URLs => no SSRF).
 */
final class Endpoints {

  public const ALLOWED_HOSTS = ['maps.mecklenburgcountync.gov', 'www.airnowapi.org', 'files.airnowtech.org'];

  /**
   * AirNow's public file with the forecast of every area. It needs no key.
   */
  public const PUBLIC_FORECASTS = 'https://files.airnowtech.org/airnow/today/reportingarea.dat';

  public const AREA = 'Mecklenburg County|NC';

  public const DATA_PAGE = 'https://airquality.mecknc.gov/data';

  /**
   * The exact read-only county query used by the legacy widget.
   */
  public static function countyUrl(): string {
    return 'https://maps.mecklenburgcountync.gov/rest/v1/ws_aq_attributequery.php?' . http_build_query([
      'format' => 'json',
      'connection' => 'aqconnectionAQdata',
      'table' => 'AirNowData',
      'fields' => 'top 1 site,parameter,aqi,category',
      'parameters' => "parameter='OZONE' or parameter='PM2.5' order by aqi desc",
    ], '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Current AirNow forecast endpoint (ZIP-filtered).
   */
  public static function forecastUrl(string $zip, string $key): string {
    if (!preg_match('/^\d{5}$/', $zip)) {
      throw new \InvalidArgumentException('Invalid ZIP code.');
    }
    return 'https://www.airnowapi.org/aq/forecast/current/?' . http_build_query([
      'format' => 'application/json',
      'zipCode' => $zip,
      'API_KEY' => $key,
    ], '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * TRUE only for https URLs on an allowlisted host.
   */
  public static function isAllowed(string $url): bool {
    $p = parse_url($url);
    return is_array($p) && ($p['scheme'] ?? '') === 'https' && in_array($p['host'] ?? '', self::ALLOWED_HOSTS, TRUE) && !isset($p['user']) && !isset($p['port']);
  }

}
