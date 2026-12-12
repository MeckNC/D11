<?php

declare(strict_types=1);

namespace Drupal\meck_historic_property_cards;

use Drupal\meck_services_cards\ServiceSource;
use Drupal\search_api\Entity\Index;
use Drupal\views\ResultRow;

/**
 * Historic property data for the Meck Historic Property Cards block.
 *
 * Reads the shared Search API index "content" the way Meck Services Cards
 * reads services, and turns each result into the same card data:
 * - hl.mecknc.gov's landmarks: Facility items from that site (site hash
 *   "hlc"), where the Historic Landmarks Commission keeps them today;
 * - Meck Historic Property pages on this site.
 *
 * hl.mecknc.gov also stores its town and neighborhood pages (Matthews,
 * Plaza Midwood and so on) as Facilities. A result with other results under
 * its address is such a hub: it is left out, and its title becomes the
 * "Town or area" of the properties under it (the block's grouping and filter,
 * in place of services' Department; its heading links to the hub page).
 */
class HistoricPropertySource extends ServiceSource {

  public const INDEX = 'content';

  /**
   * Site hash of hl.mecknc.gov in the shared index.
   */
  public const SOURCE_HASH = 'hlc';

  /**
   * Type of the landmarks on hl.mecknc.gov.
   */
  public const SOURCE_TYPE = 'facility';

  /**
   * This site's own historic property type.
   */
  public const LOCAL_TYPE = 'meck_historic_property';

  /**
   * The hl.mecknc.gov categories that are not property types.
   *
   * The rest (House, Church, Cemetery…) are shown as property types, unless
   * they name an area.
   */
  public const NOT_TYPES = ['Designated Historic Landmarks', 'Historic Landmark', 'Charlotte', 'County Facility'];

  /**
   * What cards() lists: "properties", or "areas" (towns and districts).
   *
   * The block sets this from its Show setting.
   */
  public string $mode = 'properties';

  /**
   * Cards, A to Z; hub pages left out, each card with its town or area.
   *
   * The arguments match ServiceSource::cards(); the view arguments are not
   * used (historic properties have no service terms).
   */
  public function cards(array $args, int $limit = 0, bool $images = FALSE, bool $preview = FALSE, array $departments = [], bool $full_summary = FALSE, array $locations = []): array {
    $all = [];
    foreach ($this->rows($args, $preview) as $row) {
      if ($card = $this->rowToCard($row, $images, $full_summary)) {
        $all[] = $card;
      }
    }
    $wanted = array_map(static fn(string $n): string => mb_strtolower(trim($n)), $departments);
    $out = [];
    $list = $this->mode === 'areas' ? static::areas($all) : static::preferLocal(static::withAreas($all));
    foreach ($list as $card) {
      if ($wanted && !in_array(mb_strtolower($card['department']['name']), $wanted, TRUE)) {
        continue;
      }
      $out[] = $card;
      if ($limit > 0 && count($out) >= $limit) {
        break;
      }
    }
    return $out;
  }

  /**
   * Cards without the hub pages, each with its town or area as department.
   *
   * A card whose address has another card's address under it is a hub. A
   * property's area is the hub just above its address (its title, and its
   * address as the heading link); else the last folder of its address, in
   * words. Properties on this site (no folders) have no area.
   *
   * @param array[] $cards
   *   Card data from ServiceSource::card().
   *
   * @return array[]
   *   The property cards, in the same order.
   */
  public static function withAreas(array $cards): array {
    $paths = [];
    foreach ($cards as $i => $card) {
      $paths[$i] = static::normUrl($card['url']);
    }
    $hubs = [];
    foreach ($paths as $i => $path) {
      foreach ($paths as $other) {
        if (str_starts_with($other, $path . '/')) {
          $hubs[$path] = $cards[$i];
          break;
        }
      }
    }
    $out = [];
    foreach ($cards as $i => $card) {
      if (isset($hubs[$paths[$i]])) {
        continue;
      }
      $parent = static::parentUrl($paths[$i]);
      $name = '';
      $url = '';
      if (!empty($card['area_local'])) {
        // This site's page: its own Area field.
        $name = $card['area_local'];
      }
      elseif (isset($hubs[$parent])) {
        $name = $hubs[$parent]['title'];
        $url = $hubs[$parent]['url'];
      }
      elseif ($parent !== '' && !preg_match('~/(designated-historic-landmarks|properties|historic-properties)$~', $parent) && substr_count((string) parse_url($parent, PHP_URL_PATH), '/') >= 1) {
        $name = static::words(basename($parent));
      }
      $card['department'] = ['name' => $name, 'url' => $url, 'description' => '', 'image' => ''];
      $out[] = $card;
    }
    return $out;
  }

  /**
   * The towns and districts: hub pages, each with its property count.
   *
   * A hub is a card with other cards under its address (hl.mecknc.gov's
   * Matthews, Plaza Midwood…). Each gets details.count (properties directly
   * under it) and, as department, the hub above it (Plaza Midwood is in
   * Charlotte), for grouping. Hubs with no properties of their own (only
   * other hubs under them, such as Charlotte) are left out.
   *
   * @param array[] $cards
   *   Card data for every hl.mecknc.gov item and local page.
   *
   * @return array[]
   *   The area cards, A to Z.
   */
  public static function areas(array $cards): array {
    $properties = static::withAreas($cards);
    $counts = [];
    foreach ($properties as $card) {
      if ($card['department']['url'] !== '') {
        $key = static::normUrl($card['department']['url']);
        $counts[$key] = ($counts[$key] ?? 0) + 1;
      }
    }
    $by_path = [];
    foreach ($cards as $card) {
      $by_path[static::normUrl($card['url'])] = $card;
    }
    $out = [];
    foreach ($by_path as $path => $card) {
      if (empty($counts[$path])) {
        continue;
      }
      $parent = static::parentUrl($path);
      $card['count'] = $counts[$path];
      $card['department'] = [
        'name' => isset($by_path[$parent]) ? $by_path[$parent]['title'] : '',
        'url' => isset($by_path[$parent]) ? $by_path[$parent]['url'] : '',
        'description' => '',
        'image' => '',
      ];
      $out[] = $card;
    }
    usort($out, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));
    return $out;
  }

  /**
   * The property types to show on a card.
   *
   * This site's pages use their Property type field; hl.mecknc.gov's use
   * its categories, less NOT_TYPES and area names.
   *
   * @param array $card
   *   A property card.
   * @param string[] $areas
   *   Every area name (lower case).
   *
   * @return string[]
   *   The types.
   */
  public static function types(array $card, array $areas): array {
    if (!empty($card['types_local'])) {
      return $card['types_local'];
    }
    $skip = [...array_map('mb_strtolower', self::NOT_TYPES), ...$areas];
    $out = [];
    foreach ((array) ($card['categories'] ?? []) as $name) {
      if ($name !== '' && !in_array(mb_strtolower($name), $skip, TRUE)) {
        $out[mb_strtolower($name)] ??= $name;
      }
    }
    return array_values($out);
  }

  /**
   * One card per property: this site's page wins over hl.mecknc.gov's.
   *
   * A property imported onto this site (scripts/meck-www-sync.php) and
   * still on hl.mecknc.gov shows once, in the place of the first copy, with
   * this site's link and the town or area of the hl.mecknc.gov copy.
   * Copies are matched by title; two properties of the same name on one
   * site both show.
   *
   * @param array[] $cards
   *   Cards from withAreas().
   *
   * @return array[]
   *   The cards, in order, one per title.
   */
  public static function preferLocal(array $cards): array {
    $out = [];
    foreach ($cards as $card) {
      $key = mb_strtolower(trim($card['title']));
      if (!isset($out[$key])) {
        $out[$key] = $card;
        continue;
      }
      $kept = $out[$key];
      if (static::isSource($kept['url']) === static::isSource($card['url'])) {
        // Two properties of the same name on one site: both show.
        $out[$key . '|' . static::normUrl($card['url'])] = $card;
        continue;
      }
      if (static::isSource($kept['url'])) {
        // This site's Area wins; the same name keeps the hub page link.
        $mine = $card['department']['name'];
        if ($mine === '' || mb_strtolower($mine) === mb_strtolower($kept['department']['name'])) {
          $card['department'] = $kept['department']['name'] !== '' ? $kept['department'] : $card['department'];
        }
        $card['categories'] = ($card['categories'] ?? []) ?: ($kept['categories'] ?? []);
        $out[$key] = $card;
      }
      elseif ($kept['department']['name'] === '') {
        $out[$key]['department'] = $card['department'];
      }
    }
    return array_values($out);
  }

  /**
   * Whether a page address is on hl.mecknc.gov.
   */
  public static function isSource(string $url): bool {
    return strtolower((string) parse_url($url, PHP_URL_HOST)) === 'hl.mecknc.gov';
  }

  /**
   * The address one folder up, or '' at the top of a site.
   */
  public static function parentUrl(string $url): string {
    $path = (string) parse_url($url, PHP_URL_PATH);
    if (substr_count(rtrim($path, '/'), '/') < 2) {
      return '';
    }
    return substr($url, 0, (int) strrpos($url, '/'));
  }

  /**
   * An address part in words: "plaza-midwood" => "Plaza Midwood".
   */
  public static function words(string $slug): string {
    return ucwords(trim(preg_replace('/[-_]+/', ' ', rawurldecode($slug)) ?? ''));
  }

  /**
   * Card data from one row, with hl.mecknc.gov's image paths made absolute.
   *
   * The hl.mecknc.gov site indexes its images as paths on its own site
   * ("/sites/hlc/files/..."); the card needs a full address.
   */
  public function rowToCard(ResultRow $row, bool $images = FALSE, bool $full_summary = FALSE): ?array {
    $card = parent::rowToCard($row, $images, $full_summary);
    if (!$card) {
      return NULL;
    }
    $card['categories'] = array_values(array_filter(array_map(
      static fn($name): string => static::plain((string) $name),
      static::rowValues($row, [], 'parent_name'),
    )));
    // This site's page: its own details. Only for this site's own type, as
    // another site's item can share a node ID with an unrelated local node.
    $entity = static::rowValue($row, [], 'type') === self::LOCAL_TYPE ? static::rowEntity($row) : NULL;
    if ($entity && $entity->bundle() === self::LOCAL_TYPE && $entity->hasField('field_historic_area')) {
      $card['area_local'] = (string) ($entity->get('field_historic_area')->entity?->label() ?? '');
      $card['types_local'] = [];
      foreach ($entity->get('field_historic_property_type') as $item) {
        if ($item->entity) {
          $card['types_local'][] = (string) $item->entity->label();
        }
      }
      $card['year_built'] = trim((string) $entity->get('field_year_built')->value);
    }
    if (!$images || $card['image']) {
      return $card;
    }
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
    return $card;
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
   * Every property by normalized page address, for hand-picked rows.
   */
  public function byUrl(bool $images = FALSE, bool $full_summary = FALSE): array {
    static $memo = [];
    $key = $this->mode . (int) $images . (int) $full_summary;
    if (!isset($memo[$key])) {
      $memo[$key] = [];
      foreach ($this->cards([], 0, $images, FALSE, [], $full_summary) as $card) {
        $memo[$key][static::normUrl($card['url'])] ??= $card;
      }
    }
    return $memo[$key];
  }

  /**
   * Every town or area with properties, A to Z (for the filter and colors).
   */
  public function departmentNames(): array {
    $cid = 'meck_historic_property_cards:areas';
    $cache = \Drupal::cache();
    if ($hit = $cache->get($cid)) {
      return $hit->data;
    }
    $names = [];
    $mode = $this->mode;
    $this->mode = 'properties';
    $cards = $this->cards([]);
    $this->mode = $mode;
    foreach ($cards as $card) {
      $name = $card['department']['name'];
      if ($name !== '') {
        $names[$name] = $name;
      }
    }
    uksort($names, 'strnatcasecmp');
    $cache->set($cid, $names, time() + 3600, ['search_api_list:' . self::INDEX]);
    return $names;
  }

  /**
   * No local terms for areas: colors come from the block only.
   */
  public function localDepartments(): array {
    return [];
  }

  /**
   * Every matching index item, A to Z, as view-style rows, read in pages.
   *
   * @return \Drupal\views\ResultRow[]
   *   The rows (each with the index item as _item).
   */
  protected function rows(array $args, bool $preview = FALSE): array {
    $rows = [];
    try {
      $index = Index::load(self::INDEX);
    }
    catch (\Throwable) {
      $index = NULL;
    }
    if (!$index || !$index->status()) {
      return $rows;
    }
    for ($page = 0; $page < self::MAX_PAGES; $page++) {
      try {
        $query = $index->query();
        $query->addCondition('published', TRUE);
        $either = $query->createConditionGroup('OR');
        $landmarks = $query->createConditionGroup('AND');
        $landmarks->addCondition('type', self::SOURCE_TYPE);
        $landmarks->addCondition('hash', self::SOURCE_HASH);
        $either->addConditionGroup($landmarks);
        $either->addCondition('type', self::LOCAL_TYPE);
        $query->addConditionGroup($either);
        $query->sort('title', 'ASC');
        $query->range($page * self::PAGE_SIZE, self::PAGE_SIZE);
        // 1.2.2: only the fields the cards read, not each item's rendered
        // page.
        $query->setOption('search_api_retrieved_field_values', static::cardFieldIds(['title', 'url', 'type', 'site', 'parent_name', 'field_image_url_name', 'node__image_style__node_fid__277x177']));
        $results = $query->execute();
      }
      catch (\Throwable $e) {
        \Drupal::logger('meck_historic_property_cards')->warning('Historic property search failed: @m', ['@m' => $e->getMessage()]);
        return $rows;
      }
      $items = $results->getResultItems();
      foreach ($items as $item) {
        $rows[] = new ResultRow(['_item' => $item]);
      }
      if (count($items) < self::PAGE_SIZE) {
        break;
      }
    }
    return $rows;
  }

}
