<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\meck_listing_filter\ListingSourceInterface;

/**
 * Parks: this site's Meck Park pages (parkandrec.mecknc.gov).
 *
 * Read straight from the database, never from the search index. Facets:
 * Region and Amenities (with icons). Laid out as the Figma Park Search.
 */
class ParkListingSource implements ListingSourceInterface {

  public function __construct(protected LocalNodes $nodes) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'parks';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Parks';
  }

  /**
   * {@inheritdoc}
   */
  public function nouns(): array {
    return ['park', 'parks'];
  }

  /**
   * {@inheritdoc}
   */
  public function facets(): array {
    $amenities = $this->nodes->vocabulary('meck_park_amenity');
    return [
      'region' => [
        'label' => 'Region',
        'order' => array_keys($this->nodes->vocabulary('meck_park_region')),
      ],
      'type' => [
        'label' => 'Park Type',
        'order' => array_keys($this->nodes->vocabulary('meck_park_type')),
      ],
      'amenities' => [
        'label' => 'Amenities',
        'icons' => TRUE,
        'order' => array_keys($amenities),
        'option_icons' => array_filter(array_map(static fn(array $a): string => $a['icon'], $amenities)),
      ],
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
    $order = $this->nodes->vocabulary('meck_park_amenity');
    $out = [];
    foreach ($this->nodes->published('meck_park') as $node) {
      $item = LocalNodes::base($node);
      if ($item['url'] === '') {
        continue;
      }
      $amenities = LocalNodes::termOptions($node, 'field_park_amenities');
      // Icons in vocabulary order, as on the park page.
      $icons = [];
      foreach ($order as $key => $term) {
        if (isset($amenities[$key])) {
          $icons[] = ['label' => $term['label'], 'icon' => $term['icon']];
        }
      }
      $item['address'] = LocalNodes::address($node);
      $item['tag'] = $node->hasField('field_park_tag') ? trim((string) $node->get('field_park_tag')->value) : '';
      $item['icons'] = $icons;
      $item['facets'] = array_filter([
        'region' => LocalNodes::termOptions($node, 'field_park_region'),
        'type' => $node->hasField('field_park_type') ? LocalNodes::termOptions($node, 'field_park_type') : [],
        'amenities' => $amenities,
      ]);
      $out[] = $item;
    }
    return $out;
  }

}
