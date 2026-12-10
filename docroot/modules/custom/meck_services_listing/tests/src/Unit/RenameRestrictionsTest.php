<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_services_listing\Unit;

use Drupal\Tests\UnitTestCase;

/**
 * Update 10101: category renamed, Latest Blogs dropped from restrictions.
 *
 * @group meck_services_listing
 */
final class RenameRestrictionsTest extends UnitTestCase {

  public function testRestrictions(): void {
    require_once dirname(__DIR__, 3) . '/meck_services_listing.install';
    $in = [
      'allowed_block_categories' => ['Content fields', 'Meck Services Listing', 'Mecklenburg Components'],
      'entity_view_mode_restriction' => [
        'allowlisted_blocks' => [
          'Meck Services Listing' => ['latest_news_views_block', 'latest_blogs_views_block', 'news_views_block'],
          'Mecklenburg Components' => ['responsive_table_builder'],
        ],
        'denylisted_blocks' => [],
        'restricted_categories' => ['Devel', 'Meck Services Listing'],
      ],
    ];
    $out = _meck_services_listing_restrictions($in);
    $this->assertSame(['Content fields', 'Meck Listings', 'Mecklenburg Components'], $out['allowed_block_categories']);
    $this->assertSame(['latest_news_views_block', 'news_views_block'], $out['entity_view_mode_restriction']['allowlisted_blocks']['Meck Listings']);
    $this->assertArrayNotHasKey('Meck Services Listing', $out['entity_view_mode_restriction']['allowlisted_blocks']);
    $this->assertSame(['Devel', 'Meck Listings'], $out['entity_view_mode_restriction']['restricted_categories']);
    $this->assertSame([], $out['entity_view_mode_restriction']['denylisted_blocks']);
    // Nothing to change: the same value back.
    $same = ['allowed_block_categories' => ['Content fields']];
    $this->assertSame($same, _meck_services_listing_restrictions($same));
  }

}
