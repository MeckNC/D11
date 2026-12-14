<?php

declare(strict_types=1);

namespace Drupal\meck_park;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Site\Settings;

/**
 * Park amenities belong to the Parks site (1.3.0, Mike, Dec. 14, 2026).
 *
 * Meck Park is on every site (so County's roles import everywhere with
 * their permissions), which puts the Park amenities vocabulary on every
 * site too. Only Parks (parkandrec) uses it: elsewhere it is hidden from
 * the Taxonomy menu and list, and its terms can't be added or edited.
 */
final class ParksSite {

  /**
   * The vocabulary kept to Parks.
   */
  public const VOCABULARY = 'meck_park_amenity';

  /**
   * The MEO site key of the Parks site.
   */
  public const SITE_KEY = 'parkandrec';

  /**
   * Whether this site is Parks.
   *
   * $settings['meck_park_parks_site'] (TRUE or FALSE) wins; otherwise the
   * MEO site key of this request's address (parks-…stage…, parkandrec…).
   * Drush without an address counts as Parks, so scripts are never blocked.
   */
  public static function isParks(): bool {
    $setting = Settings::get('meck_park_parks_site');
    if ($setting !== NULL) {
      return (bool) $setting;
    }
    $request = \Drupal::hasRequest() ? \Drupal::request() : NULL;
    $host = $request ? strtolower((string) $request->getHost()) : '';
    if ($host === '' || $host === 'default' || (PHP_SAPI === 'cli' && $host === 'localhost')) {
      return TRUE;
    }
    return static::keyForHost($host) === self::SITE_KEY;
  }

  /**
   * The MEO site key for an address (www, parkandrec, hl…).
   */
  public static function keyForHost(string $host): string {
    if (function_exists('meck_meo_site_key')) {
      return (string) meck_meo_site_key($host);
    }
    $first = explode('.', $host)[0];
    $first = (string) preg_replace('/-mecklenburgmeo[a-z0-9]*$/', '', $first);
    return ['parks' => 'parkandrec', 'county' => 'www'][$first] ?? $first;
  }

  /**
   * Forbidden off Parks, neutral on Parks; varies by site.
   */
  public static function access(): AccessResultInterface {
    $result = static::isParks() ? AccessResult::neutral() : AccessResult::forbidden('Park amenities are managed on the Parks site.');
    return $result->addCacheContexts(['url.site']);
  }

}
