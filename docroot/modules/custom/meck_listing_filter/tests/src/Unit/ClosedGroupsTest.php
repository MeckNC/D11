<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Unit;

use Drupal\meck_listing_filter\ListingSourceInterface;
use Drupal\meck_listing_filter\Plugin\Block\MeckListingFilterBlock;
use Drupal\Tests\UnitTestCase;

/**
 * Filter groups that start closed.
 *
 * @group meck_listing_filter
 */
final class ClosedGroupsTest extends UnitTestCase {

  /**
   * A listing's 'closed' groups apply until the block's form is saved.
   */
  public function testDefaultsUntilSaved(): void {
    $source = $this->createMock(ListingSourceInterface::class);
    $source->method('facets')->willReturn([
      'region' => ['label' => 'Region'],
      'type' => ['label' => 'Property type'],
      'neighborhood' => ['label' => 'Neighborhood', 'closed' => TRUE],
    ]);
    $defaults = MeckListingFilterBlock::DEFAULTS;
    $this->assertSame(['neighborhood'], MeckListingFilterBlock::closedGroups($defaults, [$source]));
    // Saved with nothing ticked: every group open.
    $this->assertSame([], MeckListingFilterBlock::closedGroups(['collapsed_saved' => TRUE] + $defaults, [$source]));
    // Saved with Region ticked.
    $saved = ['collapsed' => ['region'], 'collapsed_saved' => TRUE] + $defaults;
    $this->assertSame(['region'], MeckListingFilterBlock::closedGroups($saved, [$source]));
    // A block saved before 'collapsed_saved' existed keeps its list.
    $this->assertSame(['type'], MeckListingFilterBlock::closedGroups(['collapsed' => ['type']] + $defaults, [$source]));
  }

}
