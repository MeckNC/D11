<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_tabs\Unit;

use Drupal\meck_tabs\Plugin\Block\TabsBlock;
use Drupal\meck_tabs\TabsData;
use Drupal\meck_tabs\TabsListing;
use Drupal\Tests\UnitTestCase;

/**
 * A tab's own News or Events listing (1.5.0).
 *
 * @group meck_tabs
 * @coversDefaultClass \Drupal\meck_tabs\TabsListing
 */
final class TabsListingTest extends UnitTestCase {

  private const CAT_A = '4705ef1f-b989-4d42-97e1-4eaeba0ecbf2';
  private const CAT_B = '868b3db5-6ccb-414e-bb79-bf38780770f2';
  private const DEPT = '6276cd8f-6ee5-4b5e-8de3-4d27662bc8fe';

  /**
   * No type means no listing, whatever else is set.
   */
  public function testNoType(): void {
    $this->assertSame(TabsListing::empty(), TabsListing::normalize(['type' => 'blog', 'categories' => [self::CAT_A]]));
    $this->assertSame(TabsListing::empty(), TabsListing::normalize(NULL));
    $this->assertNull(TabsListing::configuration(['type' => '']));
    $this->assertSame('', TabsListing::summary([]));
  }

  /**
   * News: categories and departments kept, count checked.
   */
  public function testNews(): void {
    $l = TabsListing::normalize([
      'type' => 'news',
      'categories' => [self::CAT_A, 'not-a-uuid', strtoupper(self::CAT_B), self::CAT_A],
      'departments' => [self::DEPT => self::DEPT, 'x' => 0],
      'count' => '5',
      'display_images' => 0,
      'extra' => 'dropped',
    ]);
    $this->assertSame([
      'type' => 'news',
      'categories' => [self::CAT_A, self::CAT_B],
      'departments' => [self::DEPT],
      'facilities' => [],
      'age_groups' => [],
      'program_types' => [],
      'count' => 6,
      'display_images' => FALSE,
      'display_address' => TRUE,
      'show_search' => FALSE,
    ], $l);
    // 1.6.0: tabs saved with 6 newest now page through 6 at a time.
    [$plugin, $c] = TabsListing::configuration($l);
    $this->assertSame('meck_news_listing', $plugin);
    $this->assertSame([self::CAT_A, self::CAT_B], $c['news_categories']);
    $this->assertSame([self::DEPT], $c['departments']);
    $this->assertSame('block_1', $c['layout']);
    $this->assertSame(6, $c['per_page']);
    $this->assertTrue($c['show_count']);
    $this->assertFalse($c['display_title']);
    $this->assertFalse($c['show_link']);
    $this->assertSame('News: 2 categories, 1 department, 6 a page', TabsListing::summary($l));

    [, $three] = TabsListing::configuration(['type' => 'news', 'count' => 3, 'facilities' => [self::CAT_B], 'show_search' => TRUE]);
    $this->assertSame(3, $three['per_page']);
    $this->assertSame([self::CAT_B], $three['facilities']);
    $this->assertTrue($three['show_search']);
    // Saved before 1.6.0: 4 newest stays a fixed 2x2; 10 stays paged by 10.
    [, $four] = TabsListing::configuration(['type' => 'news', 'count' => 4]);
    $this->assertSame(['block_2', 0], [$four['layout'], $four['per_page']]);
    [, $paged] = TabsListing::configuration(['type' => 'news', 'count' => 10]);
    $this->assertSame(['block_1', 0], [$paged['layout'], $paged['per_page']]);
  }

  /**
   * Events: count 1 to 12, else the default 4.
   */
  public function testEvents(): void {
    [$plugin, $c] = TabsListing::configuration(['type' => 'events', 'categories' => [self::CAT_A], 'count' => 8]);
    $this->assertSame('meck_events_listing', $plugin);
    $this->assertSame([self::CAT_A], $c['event_categories']);
    $this->assertSame(8, $c['num_display']);
    $this->assertSame('none', $c['pagination']);
    $this->assertTrue($c['show_count']);
    $this->assertSame([], $c['departments']);
    $this->assertSame(6, TabsListing::normalize(['type' => 'events', 'count' => 40])['count']);
    $this->assertSame("Events: 1 category, this site's departments, 6 shown", TabsListing::summary(['type' => 'events', 'categories' => [self::CAT_A]]));
    // 1.6.0: age groups and program types (events only), address.
    [, $e] = TabsListing::configuration(['type' => 'events', 'count' => 3, 'age_groups' => [self::CAT_B], 'program_types' => [self::DEPT], 'display_address' => FALSE]);
    $this->assertSame([[self::CAT_B], [self::DEPT], FALSE, 3], [$e['age_groups'], $e['program_types'], $e['display_address'], $e['num_display']]);
    $this->assertSame([], TabsListing::normalize(['type' => 'news', 'age_groups' => [self::CAT_B]])['age_groups']);
  }

  /**
   * The form's fields become saved data; only the picked type's fields count.
   */
  public function testListingValues(): void {
    $l = TabsBlock::listingValues([
      'type' => 'events',
      'news_categories' => [self::CAT_B => self::CAT_B],
      'events_categories' => [self::CAT_A => self::CAT_A, self::CAT_B => 0],
      'departments' => [self::DEPT => self::DEPT],
      'age_groups' => [self::CAT_B => self::CAT_B],
      'count' => '3',
      'display_images' => 1,
      'display_address' => 0,
      'show_search' => 1,
    ]);
    $this->assertSame([
      'type' => 'events',
      'categories' => [self::CAT_A],
      'departments' => [self::DEPT],
      'facilities' => [],
      'age_groups' => [self::CAT_B],
      'program_types' => [],
      'count' => 3,
      'display_images' => TRUE,
      'display_address' => FALSE,
      'show_search' => TRUE,
    ], $l);
    // Forms from before 1.6.0 (news_count / events_count).
    $this->assertSame(4, TabsBlock::listingValues(['type' => 'events', 'events_count' => '4'])['count']);
    $this->assertSame(TabsListing::empty(), TabsBlock::listingValues(['type' => '', 'news_categories' => [self::CAT_B => self::CAT_B]]));
  }

  /**
   * The grouped fields of 1.7.0 save the same data as the flat ones.
   */
  public function testListingValuesGrouped(): void {
    $flat = [
      'events_categories' => [self::CAT_A => self::CAT_A, self::CAT_B => 0],
      'departments' => [self::DEPT => self::DEPT],
      'program_types' => [self::CAT_B => self::CAT_B],
    ];
    $display = ['count' => '3', 'display_images' => 0, 'display_address' => 0, 'show_search' => 1];
    $this->assertSame(
      TabsBlock::listingValues(['type' => 'events'] + $flat + $display),
      TabsBlock::listingValues(['type' => 'events', 'filters' => $flat, 'display' => $display]),
    );
    // "Other content" is no listing, whatever is ticked.
    $this->assertSame(TabsListing::empty(), TabsBlock::listingValues(['type' => 'other', 'filters' => $flat, 'display' => $display]));
  }

  /**
   * Shared Views listings that a tab can replace with its own (1.7.0).
   */
  public function testSharedType(): void {
    $this->assertSame('news', TabsListing::sharedType('views:news_listing:block_3'));
    $this->assertSame('events', TabsListing::sharedType('views:event_listing:block_2'));
    $this->assertSame('', TabsListing::sharedType('views:services_listing:block_1'));
    $this->assertSame('', TabsListing::sharedType('block:news_listing'));
  }

  /**
   * Saved tabs keep their listing; tabs saved before 1.5.0 get none.
   */
  public function testTabData(): void {
    $d = TabsData::normalize(['tabs' => [
      ['label' => 'Parks news', 'items' => [], 'listing' => ['type' => 'news', 'categories' => [self::CAT_A], 'count' => 4]],
      ['label' => 'Old', 'items' => ['block:meck_home_events']],
    ]]);
    $this->assertSame('news', $d['tabs'][0]['listing']['type']);
    $this->assertSame([self::CAT_A], $d['tabs'][0]['listing']['categories']);
    $this->assertSame(TabsListing::empty(), $d['tabs'][1]['listing']);
  }

}
