<?php

declare(strict_types=1);

namespace Drupal\meck_search;

/**
 * Which county sites a shared listing shows content from.
 *
 * Every item in the search index carries its site's name in the "hash"
 * field: county (www), countynews, calendar, parks, hlc, health and so on.
 * Each listing's sites are set on Configuration > Search > Mecklenburg
 * search > Listing settings ("all sites", or a list of site names); this
 * site's own content is always included. The site's own name comes from
 * its address (meck_meo_site_key()), since MEO has no Site Factory ID.
 *
 * defaults() holds the county's rules (Dec. 3, 2026), which update 10101
 * saves on every site: www shows news only from countynews and events only
 * from calendar; other sites add their own; search, facilities and
 * services show every site; the department listing reads www's
 * departments. The news_event_listing view is retired.
 */
final class SiteScope {

  public const NEWS_SITE = 'countynews';
  public const EVENTS_SITE = 'calendar';
  public const WWW = 'county';

  /**
   * Site key (meck_meo_site_key()) => the name the index uses.
   */
  public const INDEX_NAMES = ['www' => 'county', 'parkandrec' => 'parks', 'hl' => 'hlc'];

  /**
   * Views no longer offered on the settings page.
   */
  public const RETIRED = ['news_event_listing'];

  /**
   * The site names a view shows, or NULL for every site.
   *
   * @param string $own
   *   This site's index name ('' when unknown).
   * @param array $config
   *   The view's listing settings (all_sites, include).
   *
   * @return string[]|null
   *   Site names, or NULL for no site condition.
   */
  public static function sites(string $own, array $config): ?array {
    if (!empty($config['all_sites'])) {
      return NULL;
    }
    $sites = self::includeList($config['include'] ?? []);
    if ($own !== '') {
      $sites[] = $own;
    }
    $sites = array_values(array_unique($sites));
    return $sites ?: NULL;
  }

  /**
   * The ticked site names from a checkboxes value or a list.
   *
   * Skips Site Factory leftovers (0, "0" and numeric IDs).
   */
  public static function includeList($include): array {
    $out = [];
    foreach ((array) $include as $key => $value) {
      $name = is_string($value) ? $value : (is_string($key) && $value ? $key : '');
      $name = strtolower(trim($name));
      if ($name !== '' && !ctype_digit($name) && preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
        $out[] = $name;
      }
    }
    return array_values(array_unique($out));
  }

  /**
   * The county's rules for a view on a site.
   *
   * @return array{all_sites: int, include: string[]}|null
   *   The settings, or NULL to leave the view's settings alone.
   */
  public static function defaults(string $view_id, string $own): ?array {
    $www = $own === self::WWW;
    return match ($view_id) {
      'news_listing' => ['all_sites' => 0, 'include' => [self::NEWS_SITE]],
      'event_listing' => ['all_sites' => 0, 'include' => [self::EVENTS_SITE]],
      'search', 'facilities_listing', 'services_listing' => ['all_sites' => 1, 'include' => []],
      'department_listing' => ['all_sites' => 0, 'include' => $www ? [] : [self::WWW]],
      default => NULL,
    };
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
   * Makes this site index under its own name (the index's "hash" field).
   *
   * Search API Solr marks each document with a site hash, random per site
   * unless set; Site Factory set it to the site name (meck_acsf). On MEO it
   * is set here to own(), so listings can choose sites by name.
   *
   * @return bool
   *   TRUE when it changed.
   */
  public static function ensureSiteHash(): bool {
    $own = self::own();
    if ($own === '' || isset($GLOBALS['gardens_site_settings']['conf']['acsf_site_id'])) {
      return FALSE;
    }
    $state = \Drupal::state();
    if ($state->get('search_api_solr.site_hash') === $own) {
      return FALSE;
    }
    $state->set('search_api_solr.site_hash', $own);
    return TRUE;
  }

  /**
   * The sites for a view on this site.
   */
  public static function forView(string $view_id): ?array {
    $config = \Drupal::config('meck_search.listing_settings')->get('views')[$view_id] ?? [];
    return self::sites(self::own(), (array) $config);
  }

  /**
   * Site names in the search index, with item counts (cached a day).
   *
   * @return array<string, int>
   *   Name => items, by name.
   */
  public static function indexSites(): array {
    $cache = \Drupal::cache();
    if ($hit = $cache->get('meck_search:index_sites')) {
      return $hit->data;
    }
    $sites = [];
    try {
      $index = \Drupal::entityTypeManager()->getStorage('search_api_index')->load('content');
      if ($index && $index->status()) {
        $q = $index->query();
        $q->range(0, 0);
        $q->setOption('search_api_facets', ['h' => ['field' => 'hash', 'limit' => 500, 'min_count' => 1, 'missing' => FALSE, 'operator' => 'and']]);
        foreach ($q->execute()->getExtraData('search_api_facets', [])['h'] ?? [] as $v) {
          $name = trim((string) $v['filter'], '"');
          if (self::includeList([$name])) {
            $sites[$name] = (int) $v['count'];
          }
        }
      }
    }
    catch (\Throwable $e) {
      \Drupal::logger('meck_search')->warning('Could not list the sites in the search index: @m', ['@m' => $e->getMessage()]);
      return [];
    }
    ksort($sites);
    $cache->set('meck_search:index_sites', $sites, \Drupal::time()->getRequestTime() + 86400);
    return $sites;
  }

}
