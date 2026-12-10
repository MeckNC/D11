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
   * The index field with an item's department IDs (field_departments UUIDs).
   */
  public const DEPARTMENTS_FIELD = 'departments_uuid';

  /**
   * Views whose County News / Calendar items can be kept to departments.
   */
  public const DEPARTMENT_VIEWS = ['news_listing', 'event_listing'];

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
   * Splits a listing's sites for a department rule (Dec. 5, 2026).
   *
   * County News and Calendar publish for every department; a department
   * site shows only their items tagged with its department(s), plus all of
   * its own (and any other site it includes).
   *
   * @param string[] $sites
   *   The listing's site names.
   *
   * @return array{0: string[], 1: string[]}
   *   [sites shown in full, shared sites kept to the departments].
   */
  public static function splitForDepartments(array $sites): array {
    $shared = array_values(array_intersect($sites, [self::NEWS_SITE, self::EVENTS_SITE]));
    return [array_values(array_diff($sites, $shared)), $shared];
  }

  /**
   * Department IDs a news or events listing keeps County News to, or NULL.
   *
   * The block's Departments setting when set; otherwise, on a department
   * site (not County, County News or Calendar), this site's department
   * (Meck Regions). NULL: no department rule.
   *
   * @param object $view
   *   The view (\Drupal\views\ViewExecutable); the blocks set
   *   $view->meck_departments.
   */
  public static function departmentsFor(object $view): ?array {
    $explicit = $view->meck_departments ?? NULL;
    if (is_array($explicit) && $explicit) {
      $ids = array_values(array_unique(array_filter($explicit, static fn($v) => is_string($v) && preg_match('/^[0-9a-f-]{36}$/i', $v))));
      return $ids ?: NULL;
    }
    $id = method_exists($view, 'id') ? $view->id() : ($view->storage?->id() ?? '');
    if (!in_array($id, self::DEPARTMENT_VIEWS, TRUE)) {
      return NULL;
    }
    $own = self::own();
    if (in_array($own, ['', self::WWW, self::NEWS_SITE, self::EVENTS_SITE], TRUE) || !\Drupal::hasService('meck_regions.site_department')) {
      return NULL;
    }
    $department = (string) \Drupal::service('meck_regions.site_department')->value();
    return preg_match('/^[0-9a-f-]{36}$/i', $department) ? [$department] : NULL;
  }

  /**
   * Index field with an event's Event Category UUIDs (field_event_category).
   */
  public const EVENT_CATEGORY_FIELD = 'uuid_9';

  /**
   * Index field with each listing view's category IDs (1.9.2).
   */
  public const CATEGORY_FIELDS = [
    'event_listing' => 'uuid_9',
    'news_listing' => 'uuid_6',
  ];

  /**
   * The category field of a listing view (events when not listed).
   */
  public static function categoryField(string $view_id): string {
    return self::CATEGORY_FIELDS[$view_id] ?? self::EVENT_CATEGORY_FIELD;
  }

  /**
   * This site's own department (Meck Regions) UUID, or '' (1.9.2).
   */
  public static function siteDepartment(): string {
    if (!\Drupal::hasService('meck_regions.site_department')) {
      return '';
    }
    $department = (string) \Drupal::service('meck_regions.site_department')->value();
    return preg_match('/^[0-9a-f-]{36}$/i', $department) ? $department : '';
  }

  /**
   * Event Category IDs a listing adds Calendar events from, or NULL (1.9.1).
   *
   * Mike, Dec. 10, 2026: an events block's Departments add to its Event
   * Categories rather than narrowing them. The block hands its categories
   * over as $view->meck_categories (instead of the view's category
   * argument), and MeckSiteHash shows Calendar events in those categories
   * OR in the departments. 1.9.2 (Mike, Dec. 10, 2026): the filters are
   * inclusive everywhere: an item is listed when it has any ticked category
   * or any ticked department, this site's own items included, and news
   * listings work the same way.
   *
   * @param object $view
   *   The view (\Drupal\views\ViewExecutable).
   */
  public static function categoriesFor(object $view): ?array {
    $ids = array_filter((array) ($view->meck_categories ?? []), static fn($v) => is_string($v) && preg_match('/^[0-9a-f-]{36}$/i', $v));
    return $ids ? array_values(array_unique($ids)) : NULL;
  }

  /**
   * Index field with a news story's category names (1.8.8).
   */
  public const NEWS_CATEGORY_FIELD = 'news_category_name';

  /**
   * Names of Department terms by UUID (1.8.8), in the given order.
   *
   * @param string[] $uuids
   *   Department term UUIDs.
   *
   * @return string[]
   *   Their names; unknown UUIDs are skipped.
   */
  public static function departmentNames(array $uuids): array {
    $names = [];
    try {
      $repository = \Drupal::service('entity.repository');
      foreach ($uuids as $uuid) {
        $term = $repository->loadEntityByUuid('taxonomy_term', (string) $uuid);
        if ($term && $term->bundle() === 'department') {
          $names[] = (string) $term->label();
        }
      }
    }
    catch (\Throwable) {
    }
    return array_values(array_unique(array_filter($names)));
  }

  /**
   * Department options for the listing blocks: UUID => name, programs
   * indented under their department (the shared Department list).
   *
   * @return array<string, string>
   *   In the list's order.
   */
  public static function departmentOptions(): array {
    $out = [];
    try {
      foreach (\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('department', 0, NULL, TRUE) as $term) {
        if ($term->isPublished()) {
          $out[$term->uuid()] = str_repeat('— ', (int) ($term->depth ?? 0)) . $term->label();
        }
      }
    }
    catch (\Throwable) {
    }
    return $out;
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
   * 1.8.2: the index names of the sites on this platform, or [] when unknown.
   *
   * Mike, Dec. 7, 2026: the Stage index also holds thousands of old items
   * from earlier site ids (random six-letter hashes), duplicates of today's
   * pages without today's fields. "Every site" means these sites, so the old
   * items never show. Read from the platform's sites list (MEO).
   *
   * @return string[]
   *   Names, for example county, parks, hlc.
   */
  public static function currentSites(): array {
    static $names = NULL;
    if ($names !== NULL) {
      return $names;
    }
    $names = [];
    $cache = \Drupal::cache();
    if ($hit = $cache->get('meck_search:current_sites')) {
      return $names = $hit->data;
    }
    $group = (string) ($_ENV['AH_SITE_GROUP'] ?? getenv('AH_SITE_GROUP'));
    $file = $group !== '' ? "/var/www/site-php/$group/$group-sites.inc" : '';
    $hosts = [];
    if ($file !== '' && is_readable($file)) {
      $hosts = (static function (string $file): array {
        $sites = [];
        include $file;
        return is_array($sites) ? array_keys($sites) : [];
      })($file);
    }
    if ($hosts && function_exists('meck_meo_site_key')) {
      foreach ($hosts as $host) {
        try {
          $key = (string) meck_meo_site_key((string) $host);
        }
        catch (\Throwable) {
          $key = '';
        }
        if ($key !== '') {
          $names[] = self::INDEX_NAMES[$key] ?? $key;
        }
      }
    }
    $names = self::includeList(array_values(array_unique($names)));
    $cache->set('meck_search:current_sites', $names, time() + 3600);
    return $names;
  }

  /**
   * 1.8.0: whether the search asks for this site only (?scope=site).
   */
  public static function searchThisSite(): bool {
    $request = \Drupal::request();
    return $request && $request->query->get('scope') === 'site';
  }

  /**
   * This site's name in the index ('' when unknown).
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
