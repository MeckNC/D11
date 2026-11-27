<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\meck_historic_property_cards\HistoricPropertySource;
use Drupal\meck_listing_filter\ListingSourceInterface;
use Drupal\meck_listing_filter\Query;

/**
 * Historic properties, one per property.
 *
 * Hl.mecknc.gov's landmarks and this site's Meck Historic Property pages,
 * as Meck Historic Property Cards lists them.
 *
 * Facets: Region (the property's town or district) and Property type. Laid
 * out as the Park Search design, without icons.
 */
class HistoricPropertyListingSource implements ListingSourceInterface {

  public function __construct(protected HistoricPropertySource $properties) {}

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
      'region' => ['label' => 'Region'],
      'type' => ['label' => 'Property type'],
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
