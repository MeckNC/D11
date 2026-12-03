<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\Core\Site\Settings;
use Drupal\meck_historic_property_cards\HistoricPropertySource;
use Drupal\meck_listing_filter\ListingSourceInterface;
use Drupal\meck_listing_filter\Query;
use Drupal\search_api_solr\Utility\Utility;

/**
 * Historic properties, one per property.
 *
 * Hl.mecknc.gov's landmarks and this site's Meck Historic Property pages,
 * as Meck Historic Property Cards lists them.
 *
 * Facets: Region (the larger area, as hl.mecknc.gov groups landmarks),
 * Property type and Neighborhood (from the county GIS; this site's pages
 * only, closed until opened). Laid out as the Park Search design, without
 * icons.
 */
class HistoricPropertyListingSource implements ListingSourceInterface {

  /**
   * Short designation labels for the card tag.
   */
  public const TAGS = [
    'designated' => 'Historic Landmark',
    'district' => 'Historic District',
    'study_list' => 'Study List',
    'former' => 'Former Landmark',
  ];

  public function __construct(
    protected HistoricPropertySource $properties,
    protected ?LocalNodes $nodes = NULL,
  ) {}

  /**
   * TRUE on hl.mecknc.gov, the home of historic properties.
   *
   * There the listing reads this site's Meck Historic Property pages from
   * the database. Elsewhere it reads hl.mecknc.gov's from the index.
   * settings.php can force it: $settings['meck_listing_filter_historic_local'].
   */
  public function isLocal(): bool {
    $forced = Settings::get('meck_listing_filter_historic_local');
    if (is_bool($forced)) {
      return $forced && $this->nodes !== NULL;
    }
    if ($this->nodes === NULL) {
      return FALSE;
    }
    try {
      return class_exists(Utility::class) && Utility::getSiteHash() === HistoricPropertySource::SOURCE_HASH;
    }
    catch (\Throwable) {
      return FALSE;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'historic_properties';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Historic properties';
  }

  /**
   * {@inheritdoc}
   */
  public function nouns(): array {
    return ['historic property', 'historic properties'];
  }

  /**
   * {@inheritdoc}
   */
  public function facets(): array {
    return [
      'region' => ['label' => 'Location'],
      'type' => ['label' => 'Property type'],
      'neighborhood' => ['label' => 'Neighborhood', 'closed' => TRUE],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function cardLayout(): string {
    return 'grid';
  }

  /**
   * {@inheritdoc}
   */
  public function items(): array {
    if ($this->isLocal()) {
      return $this->localItems();
    }
    // The data service is shared with the card blocks: set its mode for
    // this read only.
    $mode = $this->properties->mode;
    $this->properties->mode = 'properties';
    try {
      $cards = $this->properties->cards(['all', 'all', 'all', 'all'], 0, TRUE);
    }
    finally {
      $this->properties->mode = $mode;
    }
    return static::itemsFromCards($cards);
  }

  /**
   * Snapshot items from this site's Meck Historic Property pages.
   */
  public function localItems(): array {
    $out = [];
    foreach ($this->nodes->published('meck_historic_property') as $node) {
      $item = LocalNodes::base($node);
      if ($item['url'] === '') {
        continue;
      }
      $status = $node->hasField('field_designation_status') ? (string) $node->get('field_designation_status')->value : '';
      $item['address'] = LocalNodes::address($node);
      $item['tag'] = self::TAGS[$status] ?? '';
      $item['facets'] = array_filter([
        'region' => LocalNodes::termOptions($node, 'field_historic_area'),
        'type' => LocalNodes::termOptions($node, 'field_historic_property_type'),
        'neighborhood' => $node->hasField('field_historic_neighborhood') ? LocalNodes::termOptions($node, 'field_historic_neighborhood') : [],
      ]);
      $words = [];
      foreach (['field_year_built', 'field_architect', 'field_architectural_style'] as $field) {
        if ($node->hasField($field)) {
          $words[] = trim((string) $node->get($field)->value);
        }
      }
      $item['text'] = trim(implode(' ', $words));
      $out[] = $item;
    }
    return $out;
  }

  /**
   * Snapshot items from Meck Historic Property Cards cards.
   */
  public static function itemsFromCards(array $cards): array {
    $areas = [];
    foreach ($cards as $card) {
      $name = trim((string) ($card['department']['name'] ?? ''));
      if ($name !== '') {
        $areas[] = mb_strtolower($name);
      }
    }
    $areas = array_values(array_unique($areas));
    $out = [];
    foreach ($cards as $card) {
      $facets = ['region' => [], 'type' => []];
      $region = trim((string) ($card['department']['name'] ?? ''));
      if ($region !== '') {
        $facets['region'][Query::optionKey($region)] = $region;
      }
      foreach (HistoricPropertySource::types($card, $areas) as $type) {
        $facets['type'][Query::optionKey($type)] = $type;
      }
      $image = $card['image'] ?? NULL;
      $out[] = [
        'id' => HistoricPropertySource::normUrl((string) $card['url']),
        'title' => (string) $card['title'],
        'url' => (string) $card['url'],
        'summary' => (string) ($card['summary'] ?? ''),
        'image' => is_array($image) && !empty($image['src']) ? [
          'src' => (string) $image['src'],
          'alt' => (string) ($image['alt'] ?? ''),
        ] : NULL,
        'address' => '',
        'tag' => '',
        'icons' => [],
        'facets' => array_filter($facets),
        'text' => trim((string) ($card['year_built'] ?? '')),
      ];
    }
    return $out;
  }

}
