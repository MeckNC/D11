<?php

declare(strict_types=1);

namespace Drupal\meck_facility_cards;

use Drupal\meck_services_cards\ServiceSource;
use Drupal\search_api\Entity\Index;
use Drupal\views\ResultRow;

/**
 * Facility data for the Meck Facility Cards block.
 *
 * Reads the shared Search API index "content" the way Meck Services Cards
 * reads services: every published Facility on every county site, plus this
 * site's Meck Facility pages; hl.mecknc.gov's landmarks (site hash "hlc")
 * are left out (Meck Historic Property Cards lists them).
 *
 * Prod stores facilities unevenly, so the cards clean them up:
 * - copies of one building on several sites (the Community Resource Centers
 *   are on up to five) show once: the copy most services point to (then the
 *   one with an address, an image), with every copy's services;
 * - hub pages (a facility with other facilities under its address, such as
 *   dcr.mecknc.gov's "Community Resource Centers") are left out;
 * - categories are cleaned ("PRK - Nature Centers" and "Nature Centers - Cloned"
 *   become "Nature Centers"), and facilities whose only categories are
 *   projects or studies (Park Project, Greenway Project, Planning Study,
 *   Facility Project) are left out unless asked for.
 *
 * Each card has the ServiceSource card keys plus: address, location (the
 * place name, for example "Freedom Park"), categories, and facilities: the
 * services that name this facility (in the shape of the services' facility
 * links), for "Services offered here:". The department key holds the first
 * category, for grouping and the Category filter.
 */
class FacilitySource extends ServiceSource {

  public const INDEX = 'content';

  /**
   * Facility types: the county sites' and this site's.
   */
  public const TYPES = ['facility', 'meck_facility'];

  /**
   * Service types whose Facility field links services to facilities.
   */
  public const SERVICE_TYPES = ['service', 'meck_service'];

  /**
   * Site hash of hl.mecknc.gov, whose facilities are historic landmarks.
   */
  public const LANDMARK_HASH = 'hlc';

  /**
   * Index fields read for facilities and the services that name them,
   * beyond the service card fields (see ServiceSource::cardFieldIds()).
   */
  public const CARD_FIELDS = ['title', 'url', 'type', 'site', 'parent_name', 'field_address', 'field_location', 'field_image_url_name', 'node__image_style__node_fid__277x177', 'field_service_facility_absolute_url', 'meck_amenity_name', 'meck_region_name'];

  /**
   * Facility fields for Amenities and Region (meck_service_categories 1.1.0)
   * and the index fields that carry their names to every site
   * (scripts/meck-facility-index-fields.php).
   */
  public const FILTER_FIELDS = [
    'amenities' => ['field_facility_amenities', 'meck_amenity_name'],
    'region' => ['field_facility_region', 'meck_region_name'],
  ];

  /**
   * Categories that are projects or studies, not places.
   */
  public const PROJECT_CATEGORIES = ['Park Project', 'Greenway Project', 'Planning Study', 'Facility Project'];

  /**
   * Categories of partner sites, not county facilities.
   *
   * The Ryan White clinics are listed with the Location directory and map
   * block (Property map) instead.
   */
  public const PARTNER_CATEGORIES = ['Ryan White Part A Subrecipients'];

  /**
   * Categories too general to show as a tag or group by.
   */
  public const GENERIC_CATEGORIES = ['County Facility'];

  /**
   * Group heading for facilities with no category.
   */
  public const OTHER = 'Other facilities';

  /**
   * Sites whose copy of a shared building wins a tie, best first.
   */
  public const SITE_ORDER = ['dcr.mecknc.gov', 'health.mecknc.gov', 'parkandrec.mecknc.gov', 'wipeoutwaste.mecknc.gov'];

  /**
   * Whether cards() keeps projects and studies when not told.
   *
   * The block sets this from its "Include projects and studies" setting.
   */
  public bool $projects = FALSE;

  /**
   * Whether cards() keeps partner sites when not told.
   *
   * The block sets this from its "Include partner sites" setting.
   */
  public bool $partners = FALSE;

  /**
   * 1.3.0: only facilities with any of these amenities (names; [] = all).
   *
   * @var string[]
   */
  public array $amenities = [];

  /**
   * 1.3.0: only facilities in any of these regions (names; [] = all).
   *
   * @var string[]
   */
  public array $regions = [];

  /**
   * 1.4.0: only facilities whose Parent location is this page (node UUID;
   * NULL = any). Read from this site's own facility pages.
   */
  public ?string $parent = NULL;

  /**
   * Cards, A to Z, one per building.
   *
   * @param string[] $args
   *   Not used (facilities have no service terms).
   * @param int $limit
   *   Most cards; 0 for all.
   * @param bool $images
   *   Whether cards get their image.
   * @param bool $preview
   *   Whether this is a Layout Builder preview.
   * @param string[] $departments
   *   Category names to keep (any of the facility's categories); empty keeps
   *   every facility.
   * @param bool $full_summary
   *   Whole summaries instead of short.
   * @param string[] $locations
   *   Not used (Where offered keys, for services; keeps the arguments the
   *   same as ServiceSource::cards()).
   * @param bool|null $projects
   *   Whether to keep projects and studies; NULL for $this->projects.
   * @param bool|null $partners
   *   Whether to keep partner sites; NULL for $this->partners.
   */
  public function cards(array $args, int $limit = 0, bool $images = FALSE, bool $preview = FALSE, array $departments = [], bool $full_summary = FALSE, array $locations = [], ?bool $projects = NULL, ?bool $partners = NULL): array {
    $projects ??= $this->projects;
    $partners ??= $this->partners;
    $all = [];
    foreach ($this->rows($args, $preview) as $row) {
      if ($card = $this->rowToCard($row, $images, $full_summary)) {
        $all[] = $card;
      }
    }
    $cards = static::merge(static::withoutHubs($all), $this->servicesByFacility());
    $wanted = array_map(static fn(string $n): string => mb_strtolower(trim($n)), $departments);
    $out = [];
    foreach ($cards as $card) {
      if (!$projects && static::onlyProjects($card['categories'])) {
        continue;
      }
      if (!$partners && static::onlyPartners($card['categories'])) {
        continue;
      }
      if ($wanted && !array_intersect($wanted, array_map('mb_strtolower', $card['categories']))) {
        continue;
      }
      if ($this->parent !== NULL && ($card['parent'] ?? '') !== $this->parent) {
        continue;
      }
      foreach (['amenities' => $this->amenities, 'region' => $this->regions] as $key => $names) {
        if ($names && !array_intersect(array_map('mb_strtolower', $names), array_map('mb_strtolower', (array) ($card[$key] ?? [])))) {
          continue 2;
        }
      }
      $out[] = $card;
      if ($limit > 0 && count($out) >= $limit) {
        break;
      }
    }
    return $out;
  }

  /**
   * Card data from one row, with the facility's own fields.
   */
  public function rowToCard(ResultRow $row, bool $images = FALSE, bool $full_summary = FALSE): ?array {
    $card = parent::rowToCard($row, $images, $full_summary);
    if (!$card) {
      return NULL;
    }
    if ($images && !$card['image']) {
      $path = '';
      foreach (['node__image_style__node_fid__277x177', 'field_image_url_name'] as $field_id) {
        $path = (string) static::rowValue($row, [], $field_id);
        if ($path !== '') {
          break;
        }
      }
      $site = (string) static::rowValue($row, [], 'site');
      if ($src = static::absoluteImage($path, $site !== '' ? $site : $card['url'])) {
        $card['image'] = ['src' => $src, 'alt' => '', 'width' => NULL, 'height' => NULL];
      }
    }
    $card['address'] = static::address((string) static::rowValue($row, [], 'field_address'));
    $card['location'] = static::plain((string) static::rowValue($row, [], 'field_location'));
    $card['categories'] = static::categories(static::rowValues($row, [], 'parent_name'));
    // This site's own Meck Facility page (built by
    // scripts/meck-facility-pages.php) rather than a county site's.
    $card['local'] = static::rowValue($row, [], 'type') === 'meck_facility';
    // 1.3.0: Amenities and Region, from the index; this site's own
    // facilities read them from the page itself until the index has them.
    $entity = NULL;
    foreach (self::FILTER_FIELDS as $key => [$field, $index_field]) {
      $names = static::rowValues($row, [], $index_field);
      if (!$names && $card['local']) {
        $entity ??= static::localFacility($row, (string) $card['url']) ?? FALSE;
        if ($entity && $entity->hasField($field)) {
          foreach ($entity->get($field)->referencedEntities() as $term) {
            if (!method_exists($term, 'isPublished') || $term->isPublished()) {
              $names[] = (string) $term->label();
            }
          }
        }
      }
      $card[$key] = static::names($names);
    }
    // 1.4.0: the Parent location (meck_service_categories 1.3.0), as the
    // parent page's UUID; parents are pages on this site.
    $card['parent'] = '';
    if ($card['local']) {
      $entity ??= static::localFacility($row, (string) $card['url']) ?? FALSE;
      if ($entity && $entity->hasField('field_parent_location') && ($parent = $entity->get('field_parent_location')->entity)) {
        $card['parent'] = (string) $parent->uuid();
      }
    }
    $card['has_image_source'] = (bool) static::rowValue($row, [], 'field_image_url_name');
    $card['department'] = [
      'name' => static::primaryCategory($card['categories']),
      'url' => '',
      'description' => '',
      'image' => '',
    ];
    $card['facilities'] = [];
    return $card;
  }

  /**
   * This site's Meck Facility behind a row, only when its page is the card's.
   *
   * The shared index holds every site's items, so a node ID alone could name
   * another site's page: the page path must match too.
   */
  protected static function localFacility(ResultRow $row, string $url): ?\Drupal\Core\Entity\FieldableEntityInterface {
    $entity = static::rowEntity($row);
    if (!$entity || $entity->getEntityTypeId() !== 'node' || $entity->bundle() !== 'meck_facility' || $url === '') {
      return NULL;
    }
    try {
      $own = $entity->toUrl()->toString();
    }
    catch (\Throwable) {
      return NULL;
    }
    // Paths only: the index may hold a site's public address while this
    // copy runs on another host (Stage).
    $path = static fn(string $u): string => strtolower(rtrim((string) parse_url($u, PHP_URL_PATH), '/'));
    return $path($own) !== '' && $path($own) === $path($url) ? $entity : NULL;
  }

  /**
   * Trimmed, unique names, A to Z.
   *
   * @param string[] $names
   *   Term names.
   *
   * @return string[]
   *   The names.
   */
  public static function names(array $names): array {
    $out = [];
    foreach ($names as $name) {
      $name = trim(strip_tags((string) $name));
      if ($name !== '') {
        $out[mb_strtolower($name)] = $name;
      }
    }
    uksort($out, 'strnatcasecmp');
    return array_values($out);
  }

  /**
   * Cards without hub pages (with other facilities under their address).
   *
   * @param array[] $cards
   *   Facility cards.
   *
   * @return array[]
   *   The cards that are not hubs, in order.
   */
  public static function withoutHubs(array $cards): array {
    $paths = array_map(static fn(array $c): string => static::normUrl($c['url']), $cards);
    $out = [];
    foreach ($cards as $i => $card) {
      foreach ($paths as $other) {
        if (str_starts_with($other, $paths[$i] . '/')) {
          continue 2;
        }
      }
      $out[] = $card;
    }
    return $out;
  }

  /**
   * One card per building, with every copy's services.
   *
   * Copies are matched by name (case, spacing, punctuation, a trailing
   * "(VCW)" and "- new title" ignored). This site's own Meck Facility page
   * wins; else the copy most services point to, then one with an address,
   * then an image, then by SITE_ORDER. The card takes the first address,
   * location and image any copy has, and every copy's categories.
   * source_url is the best county site copy (the one a Meck Facility page
   * is built from), even when this site's page wins. copies lists every
   * copy's address. A card's position is its first copy's (A to Z).
   *
   * @param array[] $cards
   *   Facility cards.
   * @param array<string, array> $services
   *   normUrl(facility address) => list of service links (title, url).
   *
   * @return array[]
   *   The merged cards.
   */
  public static function merge(array $cards, array $services): array {
    $groups = [];
    $by_place = [];
    foreach ($cards as $card) {
      $key = static::nameKey($card['title']);
      // The same address and the same first two words of the name: one
      // building under another name (ada's "Valerie C. Woodard Center").
      $place = static::placeKey($card);
      if (!isset($groups[$key]) && $place !== '' && isset($by_place[$place])) {
        $key = $by_place[$place];
      }
      if ($place !== '') {
        $by_place[$place] ??= $key;
      }
      $groups[$key][] = $card;
    }
    $out = [];
    foreach ($groups as $copies) {
      $links = [];
      $scored = [];
      foreach ($copies as $i => $copy) {
        $mine = $services[static::normUrl($copy['url'])] ?? [];
        foreach ($mine as $link) {
          $links[mb_strtolower($link['title'])] ??= $link;
        }
        $site = (string) parse_url($copy['url'], PHP_URL_HOST);
        $rank = array_search($site, self::SITE_ORDER, TRUE);
        $scored[$i] = [
          !empty($copy['local']) ? 1 : 0,
          count($mine),
          $copy['address'] !== '' ? 1 : 0,
          ($copy['image'] || !empty($copy['has_image_source'])) ? 1 : 0,
          $rank === FALSE ? -99 : -$rank,
        ];
      }
      $best = 0;
      $source = NULL;
      foreach ($scored as $i => $score) {
        if ($score > $scored[$best]) {
          $best = $i;
        }
        if (empty($copies[$i]['local']) && ($source === NULL || $score > $scored[$source])) {
          $source = $i;
        }
      }
      $card = $copies[$best];
      $card['source_url'] = $source !== NULL ? $copies[$source]['url'] : '';
      // Every copy's address (used by scripts/meck-facility-archive.php).
      $card['copies'] = array_values(array_unique(array_filter(array_column($copies, 'url'))));
      foreach ($copies as $copy) {
        foreach (['address', 'location'] as $key) {
          if ($card[$key] === '' && $copy[$key] !== '') {
            $card[$key] = $copy[$key];
          }
        }
        if (!$card['image'] && $copy['image']) {
          $card['image'] = $copy['image'];
        }
        if (($card['parent'] ?? '') === '' && !empty($copy['parent'])) {
          $card['parent'] = $copy['parent'];
        }
        $card['categories'] = static::categories([...$card['categories'], ...$copy['categories']]);
        foreach (array_keys(self::FILTER_FIELDS) as $key) {
          $card[$key] = static::names([...($card[$key] ?? []), ...($copy[$key] ?? [])]);
        }
      }
      $card['department']['name'] = static::primaryCategory($card['categories']);
      uasort($links, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));
      $card['facilities'] = array_values($links);
      unset($card['has_image_source'], $card['local']);
      $out[] = $card;
    }
    return $out;
  }

  /**
   * A building's address and first two name words, or '' without address.
   *
   * Two facilities in one park share an address but not their first words
   * ("Mahlon Adams Indoor Pavilion…", "Cordelia Park Indoor Pavilion…").
   */
  public static function placeKey(array $card): string {
    $address = (string) preg_replace('/[^a-z0-9]+/', '', mb_strtolower((string) ($card['address'] ?? '')));
    if ($address === '') {
      return '';
    }
    $words = preg_split('/[^a-z0-9]+/', mb_strtolower(static::plain((string) $card['title'])), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return $address . '|' . implode(' ', array_slice($words, 0, 2));
  }

  /**
   * A building's name as compared across sites.
   */
  public static function nameKey(string $title): string {
    $title = mb_strtolower(static::plain($title));
    $title = (string) preg_replace('/\s*-\s*new title$/', '', $title);
    $title = (string) preg_replace('/\s*\([^)]*\)\s*$/', '', $title);
    return (string) preg_replace('/[^a-z0-9]+/', '', $title);
  }

  /**
   * Category names, cleaned: no "PRK - " or " - Cloned", each once.
   *
   * @param string[] $names
   *   Facility Category names from the index.
   *
   * @return string[]
   *   The names, in order.
   */
  public static function categories(array $names): array {
    $out = [];
    foreach ($names as $name) {
      $name = static::plain((string) $name);
      $name = (string) preg_replace('/^PRK\s*-\s*/i', '', $name);
      $name = trim((string) preg_replace('/\s*-\s*Cloned$/i', '', $name));
      if ($name !== '') {
        $out[mb_strtolower($name)] ??= $name;
      }
    }
    return array_values($out);
  }

  /**
   * The category to group by: the first that is not too general.
   */
  public static function primaryCategory(array $categories): string {
    foreach ($categories as $name) {
      if (!in_array($name, self::GENERIC_CATEGORIES, TRUE)) {
        return $name;
      }
    }
    return $categories[0] ?? self::OTHER;
  }

  /**
   * Whether every category is a project or study (none: not a project).
   */
  public static function onlyProjects(array $categories): bool {
    return $categories && !array_diff($categories, self::PROJECT_CATEGORIES);
  }

  /**
   * Whether every category is a partner site's (none: not a partner).
   */
  public static function onlyPartners(array $categories): bool {
    $categories = array_diff($categories, self::GENERIC_CATEGORIES);
    return $categories && !array_diff($categories, self::PARTNER_CATEGORIES);
  }

  /**
   * An indexed address, tidied.
   *
   * "1801 Rozzelles Ferry E\Road , Charlotte" becomes
   * "1801 Rozzelles Ferry E Road, Charlotte".
   */
  public static function address(string $value): string {
    $value = static::plain(str_replace('\\', ' ', $value));
    $value = (string) preg_replace('/\s+,/', ',', $value);
    $value = (string) preg_replace('/\s{2,}/', ' ', $value);
    return trim($value, " ,");
  }

  /**
   * A Google Maps directions link for an address.
   */
  public static function directionsUrl(string $address): string {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
  }

  /**
   * An image path made absolute against a site or page address, or ''.
   */
  public static function absoluteImage(string $path, string $base): string {
    $path = trim($path);
    if (preg_match('#^https?://\S+$#i', $path)) {
      return $path;
    }
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
      return '';
    }
    $scheme = parse_url($base, PHP_URL_SCHEME);
    $host = parse_url($base, PHP_URL_HOST);
    if (!in_array($scheme, ['http', 'https'], TRUE) || !$host) {
      return '';
    }
    return 'https://' . $host . str_replace(' ', '%20', $path);
  }

  /**
   * Services that name each facility, by normalized facility address.
   *
   * @return array<string, array<int, array{title: string, url: string}>>
   *   The service links.
   */
  public function servicesByFacility(): array {
    static $memo = NULL;
    if ($memo !== NULL) {
      return $memo;
    }
    $memo = [];
    foreach ($this->search(self::SERVICE_TYPES, FALSE) as $item) {
      $row = new ResultRow(['_item' => $item]);
      $title = static::plain((string) static::rowValue($row, [], 'title'));
      $url = trim((string) static::rowValue($row, [], 'url'));
      if ($title === '' || !preg_match('#^https?://#i', $url)) {
        continue;
      }
      foreach (static::rowValues($row, [], 'field_service_facility_absolute_url') as $facility) {
        $memo[static::normUrl($facility)][$url] = ['title' => $title, 'url' => $url];
      }
    }
    $memo = array_map('array_values', $memo);
    return $memo;
  }

  /**
   * Every town or category with facilities, A to Z (filter and colors).
   */
  public function departmentNames(): array {
    $cid = 'meck_facility_cards:categories';
    $cache = \Drupal::cache();
    if ($hit = $cache->get($cid)) {
      return $hit->data;
    }
    $names = [];
    foreach ($this->cards([], projects: TRUE, partners: TRUE) as $card) {
      foreach ($card['categories'] as $name) {
        $names[$name] = $name;
      }
    }
    uksort($names, 'strnatcasecmp');
    $cache->set($cid, $names, time() + 3600, ['search_api_list:' . self::INDEX]);
    return $names;
  }

  /**
   * Every facility by normalized page address, for hand-picked rows.
   */
  public function byUrl(bool $images = FALSE, bool $full_summary = FALSE): array {
    static $memo = [];
    $key = (int) $images . (int) $full_summary;
    if (!isset($memo[$key])) {
      $memo[$key] = [];
      foreach ($this->cards([], images: $images, full_summary: $full_summary, projects: TRUE, partners: TRUE) as $card) {
        $memo[$key][static::normUrl($card['url'])] ??= $card;
      }
    }
    return $memo[$key];
  }

  /**
   * No local terms for categories: colors come from the block only.
   */
  public function localDepartments(): array {
    return [];
  }

  /**
   * Every facility in the index, A to Z, as view-style rows.
   */
  protected function rows(array $args, bool $preview = FALSE): array {
    return array_map(static fn($item): ResultRow => new ResultRow(['_item' => $item]), $this->search(self::TYPES, TRUE));
  }

  /**
   * Published index items of the given types, A to Z, read in pages.
   *
   * @param string[] $types
   *   Content types.
   * @param bool $skip_landmarks
   *   Whether to leave out hl.mecknc.gov's items.
   *
   * @return \Drupal\search_api\Item\ItemInterface[]
   *   The items.
   */
  protected function search(array $types, bool $skip_landmarks): array {
    $items = [];
    try {
      $index = Index::load(self::INDEX);
    }
    catch (\Throwable) {
      $index = NULL;
    }
    if (!$index || !$index->status()) {
      return $items;
    }
    for ($page = 0; $page < self::MAX_PAGES; $page++) {
      try {
        $query = $index->query();
        $query->addCondition('published', TRUE);
        $query->addCondition('type', $types, 'IN');
        if ($skip_landmarks) {
          $query->addCondition('hash', self::LANDMARK_HASH, '<>');
        }
        $query->sort('title', 'ASC');
        $query->range($page * self::PAGE_SIZE, self::PAGE_SIZE);
        // 1.0.5: only the fields the cards read, not each item's rendered
        // page (every facility and service in the county is read).
        $query->setOption('search_api_retrieved_field_values', static::cardFieldIds(self::CARD_FIELDS));
        $found = array_values($query->execute()->getResultItems());
      }
      catch (\Throwable $e) {
        \Drupal::logger('meck_facility_cards')->warning('Facility search failed: @m', ['@m' => $e->getMessage()]);
        return $items;
      }
      array_push($items, ...$found);
      if (count($found) < self::PAGE_SIZE) {
        break;
      }
    }
    return $items;
  }

}
