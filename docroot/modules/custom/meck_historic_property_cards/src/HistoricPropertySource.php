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
   * Cards, A to Z; hub pages left out, each card with its town or area.
   *
   * The arguments match ServiceSource::cards(); the view arguments are not
   * used (historic properties have no service terms).
   */
  public function cards(array $args, int $limit = 0, bool $images = FALSE, bool $preview = FALSE, array $departments = [], bool $full_summary = FALSE): array {
    $all = [];
    foreach ($this->rows($args, $preview) as $row) {
      if ($card = $this->rowToCard($row, $images, $full_summary)) {
        $all[] = $card;
      }
    }
    $wanted = array_map(static fn(string $n): string => mb_strtolower(trim($n)), $departments);
    $out = [];
    foreach (static::preferLocal(static::withAreas($all)) as $card) {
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
      if (isset($hubs[$parent])) {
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
        $card['department'] = $kept['department']['name'] !== '' ? $kept['department'] : $card['department'];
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
   * hl.mecknc.gov indexes its images as paths on its own site
   * ("/sites/hlc/files/..."); the card needs a full address.
   */
  public function rowToCard(ResultRow $row, bool $images = FALSE, bool $full_summary = FALSE): ?array {
    $card = parent::rowToCard($row, $images, $full_summary);
    if (!$card || !$images || $card['image']) {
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
    $key = (int) $images . (int) $full_summary;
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
    foreach ($this->cards([]) as $card) {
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
