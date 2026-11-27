<?php

declare(strict_types=1);

namespace Drupal\meck_listing_search;

/**
 * The listing sources on this site.
 *
 * Services tagged "meck_listing_search.source".
 */
final class SourceManager {

  /**
   * The sources, by id.
   *
   * @var array<string, \Drupal\meck_listing_search\ListingSourceInterface>
   */
  protected array $sources = [];

  /**
   * Adds a source (service collector).
   */
  public function addSource(ListingSourceInterface $source): void {
    $this->sources[$source->id()] = $source;
  }

  /**
   * Every source, by id.
   *
   * @return array<string, \Drupal\meck_listing_search\ListingSourceInterface>
   *   The sources.
   */
  public function all(): array {
    return $this->sources;
  }

  /**
   * One source, or NULL.
   */
  public function get(string $id): ?ListingSourceInterface {
    return $this->sources[$id] ?? NULL;
  }

  /**
   * Source labels by id, for a select list.
   *
   * @return array<string, string>
   *   Id => label.
   */
  public function options(): array {
    return array_map(static fn(ListingSourceInterface $s): string => $s->label(), $this->sources);
  }

}
