<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_news_page\Unit;

use Drupal\meck_news_page\NewsBlockRestrictions;
use PHPUnit\Framework\TestCase;

/**
 * The Responsive Table Builder block on Meck News pages (1.5.2).
 *
 * @group meck_news_page
 */
class NewsBlockRestrictionsTest extends TestCase {

  /**
   * The Meck News settings as saved on the sites.
   */
  private function saved(): array {
    return [
      'allowed_block_categories' => ['Content fields', 'Lists (Views)', 'System', 'core'],
      'entity_view_mode_restriction' => [
        'allowed_layouts' => ['meck_one_column'],
        'denylisted_blocks' => [],
        'allowlisted_blocks' => [
          'Content fields' => ['field_block:node:news:field_details', 'field_block:node:news:field_image'],
          'Lists (Views)' => ['views_block:news_listing-block_1'],
        ],
        'restricted_categories' => ['System', 'core'],
      ],
    ];
  }

  /**
   * A blocked category opens for the table block only; old field names fixed.
   */
  public function testBlockedCategoryAllowsOnlyTheTable(): void {
    $s = NewsBlockRestrictions::allowTableBuilder($this->saved());
    $this->assertContains('Mecklenburg Components', $s['allowed_block_categories']);
    $this->assertSame(['responsive_table_builder'], $s['entity_view_mode_restriction']['allowlisted_blocks']['Mecklenburg Components']);
    $this->assertNotContains('Mecklenburg Components', $s['entity_view_mode_restriction']['restricted_categories']);
    $this->assertSame(['field_block:node:meck_news:field_details', 'field_block:node:meck_news:field_image'], $s['entity_view_mode_restriction']['allowlisted_blocks']['Content fields']);
    $this->assertSame(['meck_one_column'], $s['entity_view_mode_restriction']['allowed_layouts']);
    // Running it again changes nothing.
    $this->assertSame($s, NewsBlockRestrictions::allowTableBuilder($s));
  }

  /**
   * A restricted category, and an existing allowlist.
   */
  public function testRestrictedCategoryAndAllowlist(): void {
    $in = $this->saved();
    $in['allowed_block_categories'][] = 'Mecklenburg Components';
    $in['entity_view_mode_restriction']['restricted_categories'][] = 'Mecklenburg Components';
    $s = NewsBlockRestrictions::allowTableBuilder($in);
    $this->assertNotContains('Mecklenburg Components', $s['entity_view_mode_restriction']['restricted_categories']);
    $this->assertSame(['responsive_table_builder'], $s['entity_view_mode_restriction']['allowlisted_blocks']['Mecklenburg Components']);

    $in = $this->saved();
    $in['allowed_block_categories'][] = 'Mecklenburg Components';
    $in['entity_view_mode_restriction']['allowlisted_blocks']['Mecklenburg Components'] = ['meck_text'];
    $s = NewsBlockRestrictions::allowTableBuilder($in);
    $this->assertSame(['meck_text', 'responsive_table_builder'], $s['entity_view_mode_restriction']['allowlisted_blocks']['Mecklenburg Components']);
  }

  /**
   * A category whose every block is allowed is left as it is.
   */
  public function testFullyAllowedCategoryStaysOpen(): void {
    $in = $this->saved();
    $in['allowed_block_categories'][] = 'Mecklenburg Components';
    $s = NewsBlockRestrictions::allowTableBuilder($in);
    $this->assertArrayNotHasKey('Mecklenburg Components', $s['entity_view_mode_restriction']['allowlisted_blocks']);
  }

}
