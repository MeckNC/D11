<?php

namespace Drupal\meck_regions;

/**
 * Provides the county social link settings in display order.
 */
final class SocialLinks {

  public const CONFIG = 'meck_regions.social_links';

  public const NETWORKS = [
    'linkedin' => 'LinkedIn',
    'x' => 'X',
    'facebook' => 'Facebook',
    'instagram' => 'Instagram',
    'youtube' => 'YouTube',
    'threads' => 'Threads',
  ];

  /**
   * Reads saved settings or the legacy theme defaults on first use.
   */
  public static function values(): array {
    return \Drupal::config(self::CONFIG)->get('links') ?? self::legacyValues();
  }

  /**
   * Reads the legacy values for the form defaults and migration.
   */
  public static function legacyValues(): array {
    $legacy = \Drupal::config('meck_uswds.settings')->get('meck_social') ?? [];
    $values = [];
    foreach (self::NETWORKS as $network => $label) {
      $values[$network] = trim((string) ($legacy[$network] ?? ''));
    }
    return $values;
  }

  public static function isHttpsUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== FALSE
      && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
      && (string) parse_url($url, PHP_URL_HOST) !== '';
  }

}
