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
    // 1.8.0: Region and Amenities (meck_service_categories 1.1.0), shown
    // once facilities carry them.
    return [
      'category' => ['label' => 'Category'],
      'region' => ['label' => 'Region'],
      'amenities' => ['label' => 'Amenities'],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function cardLayout(): string {
    // 1.8.0: a grid with grid / list icons, as on Park Search.
    return 'grid';
  }

  /**
   * {@inheritdoc}
   */
  public function items(): array {
    $out = [];
    // Every facility: a Meck Facility Listing block on the same page may
    // have narrowed the shared source.
    $this->facilities->amenities = [];
    $this->facilities->regions = [];
    foreach ($this->facilities->cards(['all', 'all', 'all', 'all'], 0, TRUE) as $card) {
      $categories = [];
      foreach ((array) ($card['categories'] ?? []) as $name) {
        if (trim((string) $name) !== '') {
          $categories[Query::optionKey((string) $name)] = (string) $name;
        }
      }
      $facets = ['category' => $categories];
      foreach (['region', 'amenities'] as $key) {
        foreach ((array) ($card[$key] ?? []) as $name) {
          if (trim((string) $name) !== '') {
            $facets[$key][Query::optionKey((string) $name)] = (string) $name;
          }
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
        'facets' => array_filter($facets),
        'text' => '',
      ];
    }
    return $out;
  }

}
