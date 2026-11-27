<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter\Source;

use Drupal\meck_listing_filter\ListingSourceInterface;
use Drupal\meck_listing_filter\Query;
use Drupal\meck_services_cards\ServiceSource;

/**
 * Services, from the services listing search.
 *
 * This site or every county site, as Services listing is set in
 * meck_search.
 *
 * Facets: Department, Facility, Audience and Category. Department and
 * Facility come from the index today. Audience and Category appear once
 * services carry the shared keys from Appearance > Meck Service Categories
 * (the index fields meck_audience_key/name and meck_category_key/name);
 * until then those groups have no options and are not shown.
 */
class ServiceListingSource implements ListingSourceInterface {

  public function __construct(protected ServiceSource $services) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'services';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Services';
  }

  /**
   * {@inheritdoc}
   */
  public function nouns(): array {
    return ['service', 'services'];
  }

  /**
   * {@inheritdoc}
   */
  public function facets(): array {
    return [
      'department' => ['label' => 'Department'],
      'facility' => ['label' => 'Facility'],
      'audience' => ['label' => 'Audience'],
      'category' => ['label' => 'Category'],
    ];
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
    foreach ($this->services->cards(['all', 'all', 'all', 'all'], 0, TRUE) as $card) {
      $out[] = static::item($card);
    }
    return $out;
  }

  /**
   * A snapshot item from a Meck Services Cards card.
   */
  public static function item(array $card): array {
    $facets = ['department' => [], 'facility' => [], 'audience' => [], 'category' => []];
    $department = trim((string) ($card['department']['name'] ?? ''));
    if ($department !== '') {
      $facets['department'][Query::optionKey($department)] = $department;
    }
    foreach ((array) ($card['facilities'] ?? []) as $facility) {
      $title = trim((string) ($facility['title'] ?? ''));
      if ($title !== '') {
        $facets['facility'][Query::optionKey($title)] = $title;
      }
    }
    // Shared keys from Meck Service Categories, when the card has them.
    foreach (['audience' => 'audiences', 'category' => 'categories_shared'] as $group => $field) {
      foreach ((array) ($card[$field] ?? []) as $key => $label) {
        if (is_string($key) && preg_match(Query::KEY_PATTERN, $key) && trim((string) $label) !== '') {
          $facets[$group][$key] = trim((string) $label);
        }
      }
    }
    $image = $card['image'] ?? NULL;
    return [
      'id' => ServiceSource::normUrl((string) $card['url']),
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
      'text' => '',
    ];
  }

}
