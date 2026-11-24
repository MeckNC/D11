<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Unit;

use Drupal\meck_hero_search\Ga4\Ga4Client;
use Drupal\meck_hero_search\Ga4\Ga4Range;
use Drupal\meck_hero_search\Ga4\Ga4Settings;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Time-range picker values, the runReport body and duplicate merging.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class Ga4RangeMergeTest extends UnitTestCase {

  /**
   * Presets and custom 1-730 only.
   */
  public function testRange(): void {
    // Nov 16, 2026 3:00 AM ET: last 30 days = Oct 17 through Nov 15.
    $span = Ga4Range::span(30, 1794816000, 'America/New_York');
    $this->assertSame(['from' => '2026-10-17', 'to' => '2026-11-15'], $span);
    $this->assertSame(['from' => '2026-11-15', 'to' => '2026-11-15'], Ga4Range::span(1, 1794816000, 'America/New_York'));
    $this->assertSame('2024-11-16', Ga4Range::span(730, 1794816000, 'America/New_York')['from']);
    $this->assertSame('Oct 17, 2026', Ga4Range::label('2026-10-17'));
    $this->assertSame('Nov 16, 2026 3:00 AM EST', Ga4Range::when(1794816000, 'America/New_York'));
    $this->assertSame('Nov 16, 2026 8:00 AM UTC', Ga4Range::when(1794816000, 'not/a-zone'));
    foreach ([7, 30, 90, 365] as $d) {
      $this->assertSame($d, Ga4Range::fromChoice((string) $d, NULL));
      $this->assertSame((string) $d, Ga4Range::choice($d));
    }
    $this->assertSame(1, Ga4Range::fromChoice('custom', '1'));
    $this->assertSame(730, Ga4Range::fromChoice('custom', ' 730 '));
    $this->assertSame(45, Ga4Range::fromChoice('custom', 45));
    foreach (['0', '731', '-5', '12.5', 'abc', '', NULL, '1e2', '1000'] as $bad) {
      $this->assertNull(Ga4Range::fromChoice('custom', $bad), var_export($bad, TRUE));
    }
    $this->assertNull(Ga4Range::fromChoice('14', NULL));
    $this->assertSame('custom', Ga4Range::choice(45));
    $this->assertSame(['startDate' => '30daysAgo', 'endDate' => 'yesterday'], Ga4Range::dateRange(30));
    $this->assertSame(['startDate' => '730daysAgo', 'endDate' => 'yesterday'], Ga4Range::dateRange(9999));
    $this->assertTrue(Ga4Settings::validProperty('307552172'));
    $this->assertFalse(Ga4Settings::validProperty('properties/307552172'));
    $this->assertFalse(Ga4Settings::validProperty('12'));
  }

  /**
   * The request body matches the brief.
   */
  public function testBody(): void {
    $body = Ga4Client::body(90, 100);
    $this->assertSame([['startDate' => '90daysAgo', 'endDate' => 'yesterday']], $body['dateRanges']);
    $this->assertSame([['name' => 'searchTerm']], $body['dimensions']);
    $this->assertSame([['name' => 'eventCount']], $body['metrics']);
    $this->assertSame('eventName', $body['dimensionFilter']['filter']['fieldName']);
    $this->assertSame('view_search_results', $body['dimensionFilter']['filter']['stringFilter']['value']);
    $this->assertTrue($body['orderBys'][0]['desc']);
    $this->assertSame('100', $body['limit']);
  }

  /**
   * Trim + case-insensitive; the most common spelling wins; counts add up.
   */
  public function testMerge(): void {
    $merged = SuggestionStore::merge([
      ['term' => 'jobs', 'count' => 30],
      ['term' => 'Jobs', 'count' => 50],
      ['term' => 'Careers ', 'count' => 20],
      ['term' => ' careers', 'count' => 5],
      ['term' => 'sample  ballot', 'count' => 70],
      ['term' => '   ', 'count' => 900],
      ['term' => 'JOBS', 'count' => 1],
    ]);
    $this->assertSame([
      ['term' => 'Jobs', 'count' => 81],
      ['term' => 'sample ballot', 'count' => 70],
      ['term' => 'Careers', 'count' => 25],
    ], $merged);
    // Tie: the first spelling seen.
    $this->assertSame([['term' => 'Forms', 'count' => 4]], SuggestionStore::merge([
      ['term' => 'Forms', 'count' => 2],
      ['term' => 'forms', 'count' => 2],
    ]));
  }

}
