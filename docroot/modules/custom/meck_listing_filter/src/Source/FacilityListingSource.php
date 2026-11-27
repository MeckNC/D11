<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\meck_facility_cards\FacilitySource;
use Drupal\meck_listing_filter\ListingSourceInterface;
use Drupal\meck_listing_filter\Query;

/**
 * Facilities, one per building, as Meck Facility Cards lists them.
 *
 * Copies of a building on several sites are merged into one.
 * Also the list services pick their locations from (Meck Service
 * Locations), so that picker never queries SearchStax either.
 */
class FacilityListingSource implements ListingSourceInterface {

  public function __construct(protected FacilitySource $facilities) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'facilities';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Facilities';
  }

  /**
   * {@inheritdoc}
   */
  public function nouns(): array {
    return ['facility', 'facilities'];
  }

  /**
   * {@inheritdoc}
   */
  public function facets(): array {
    return ['category' => ['label' => 'Category']];
  }

  /**
   * {@inheritdoc}
   */
  public function cardLayout(): string {
    return 'wide';
  }

  /**
   * {@inheritdoc}
   */
  public function items(): array {
    $out = [];
    foreach ($this->facilities->cards(['all', 'all', 'all', 'all'], 0, TRUE) as $card) {
      $categories = [];
      foreach ((array) ($card['categories'] ?? []) as $name) {
        if (trim((string) $name) !== '') {
          $categories[Query::optionKey((string) $name)] = (string) $name;
        }
      }
      $image = $card['image'] ?? NULL;
      $out[] = [
        'id' => FacilitySource::normUrl((string) $card['url']),
        'title' => (string) $card['title'],
        'url' => (string) $card['url'],
        'summary' => (string) ($card['summary'] ?? ''),
        'image' => is_array($image) && !empty($image['src']) ? [
          'src' => (string) $image['src'],
          'alt' => (string) ($image['alt'] ?? ''),
        ] : NULL,
        'address' => (string) ($card['address'] ?? ''),
        'tag' => '',
        'icons' => [],
        'facets' => array_filter(['category' => $categories]),
        'text' => '',
      ];
    }
    return $out;
  }

}
