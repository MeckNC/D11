<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

/**
 * Something a Meck Listing Filter page lists.
 *
 * Services, historic properties or parks.
 * A source is a service tagged "meck_listing_filter.source". Each content
 * type has its own source, facets and data; sources never mix content.
 */
interface ListingSourceInterface {

  /**
   * Machine name, for example "services".
   */
  public function id(): string;

  /**
   * Name shown to editors, for example "Services".
   */
  public function label(): string;

  /**
   * What one and several items are called: ["service", "services"].
   *
   * For "Showing 1 - 10 of 36 services".
   *
   * @return string[]
   *   Singular and plural, lower case.
   */
  public function nouns(): array;

  /**
   * The facet groups, in display order.
   *
   * @return array<string, array{label: string, order?: string[], icons?: bool}>
   *   Group key => label, optional option order (option keys) and whether
   *   options carry an icon.
   */
  public function facets(): array;

  /**
   * How cards are laid out: "wide" or "grid".
   *
   * Wide: image left, one column (Services Search design). Grid: image on
   * top, two columns (Park Search design).
   */
  public function cardLayout(): string;

  /**
   * Every item to list, read from the search index.
   *
   * This is the only call that queries SearchStax; Snapshot calls it on the
   * refresh schedule.
   *
   * @return array[]
   *   Each item, plain data that can be stored:
   *   - id: unique within the source;
   *   - title, url, summary (plain text);
   *   - image: NULL or [src, alt];
   *   - address: plain text or '';
   *   - tag: a short label shown on the card, or '';
   *   - icons: [[label, icon]] for the card's icon row (parks only);
   *   - facets: group key => [option key => option label];
   *   - text: extra words a keyword may match.
   *
   * @throws \RuntimeException
   *   When the index cannot be read (the last good snapshot is kept).
   */
  public function items(): array;

}
