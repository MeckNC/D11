<?php

declare(strict_types=1);

namespace Drupal\meck_search;

/**
 * Which county sites a shared listing shows content from.
 *
 * The search index marks every item with its site's name in the "hash"
 * field (the Site Factory name: www, countynews, calendar, health, …).
 * The rules (Mike, Dec. 3, 2026):
 * - www shows news only from countynews and events only from calendar;
 * - every other site shows news from itself and countynews, and events
 *   from itself and calendar (news_event_listing: itself, countynews and
 *   calendar);
 * - search, facilities and services listings show every site.
 *
 * Other views keep Configuration > Search > Listing settings. The site's
 * own name comes from its address (meck_meo_site_key()), since MEO has no
 * Site Factory site ID.
 */
final class SiteScope {

  public const NEWS_SITE = 'countynews';
  public const EVENTS_SITE = 'calendar';
  public const WWW = 'www';

  /**
   * Site key => the name the index uses, where they differ.
   */
  public const INDEX_NAMES = ['parkandrec' => 'parks', 'hl' => 'hlc'];

  /**
   * Views that always show every site.
   */
  public const ALL_SITES = ['search', 'facilities_listing', 'services_listing'];

  /**
   * View => the shared sites it adds to the site's own content.
   */
  public const SHARED = [
    'news_listing' => [self::NEWS_SITE],
    'event_listing' => [self::EVENTS_SITE],
    'news_event_listing' => [self::NEWS_SITE, self::EVENTS_SITE],
  ];

  /**
   * The site names a view shows, or NULL for every site.
   *
   * @param string $view_id
   *   The view.
   * @param string $own
   *   This site's name ('' when unknown).
   * @param array $config
   *   The view's listing settings (all_sites, include).
   *
   * @return string[]|null
   *   Site names, or NULL for no site condition.
   */
  public static function sites(string $view_id, string $own, array $config = []): ?array {
    if (in_array($view_id, self::ALL_SITES, TRUE)) {
      return NULL;
    }
    if (isset(self::SHARED[$view_id])) {
      $sites = self::SHARED[$view_id];
      if ($own !== '' && $own !== self::WWW) {
        array_unshift($sites, $own);
      }
      return array_values(array_unique($sites));
    }
    if (!empty($config['all_sites'])) {
      return NULL;
    }
    $sites = [];
    foreach ((array) ($config['include'] ?? []) as $site) {
      if (is_string($site) && $site !== '' && $site !== '0') {
        $sites[] = $site;
      }
    }
    if ($own !== '') {
      $sites[] = $own;
    }
    $sites = array_values(array_unique($sites));
    return $sites ?: NULL;
  }

  /**
   * This site's name in the index.
   */
  public static function own(): string {
    if (isset($GLOBALS['gardens_site_settings']['conf']['gardens_site_id'])) {
      return (string) $GLOBALS['gardens_site_settings']['conf']['gardens_site_id'];
    }
    if (function_exists('meck_meo_site_key')) {
      try {
        $key = (string) meck_meo_site_key(\Drupal::request()->getHost());
        return self::INDEX_NAMES[$key] ?? $key;
      }
      catch (\Throwable $e) {
      }
    }
    return '';
  }

  /**
   * The sites for a view on this site.
   */
  public static function forView(string $view_id): ?array {
    $config = \Drupal::config('meck_search.listing_settings')->get('views')[$view_id] ?? [];
    return self::sites($view_id, self::own(), (array) $config);
  }

}
