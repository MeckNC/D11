<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listing_filter\Unit;

use Drupal\meck_listing_filter\Pager;
use Drupal\meck_listing_filter\Query;
use Drupal\meck_listing_filter\RefreshWindow;
use Drupal\meck_listing_filter\Searcher;
use Drupal\meck_listing_filter\Source\HistoricPropertyListingSource;
use Drupal\meck_listing_filter\Plugin\Block\MeckListingFilterBlock;
use Drupal\meck_listing_filter\Source\ServiceListingSource;
use Drupal\meck_listing_filter\Suggestions;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Search, facets, paging and the refresh window, with no index involved.
 */
#[Group('meck_listing_filter')]
#[CoversClass(Searcher::class)]
#[CoversClass(Query::class)]
#[CoversClass(Pager::class)]
#[CoversClass(RefreshWindow::class)]
#[CoversClass(Suggestions::class)]
class SearcherTest extends UnitTestCase {

  /**
   * The facet groups used below.
   */
  protected const FACETS = [
    'department' => ['label' => 'Department'],
    'facility' => ['label' => 'Facility'],
  ];

  /**
   * Four services.
   */
  protected function items(): array {
    return [
      static::item('a', 'Immunizations', 'Shots for children and adults.', ['public-health' => 'Public Health'], ['northwest' => 'Northwest Health Department']),
      static::item('b', 'Solid Waste Drop-off', 'Bring household trash and recycling.', ['solid-waste' => 'Solid Waste'], ['foxhole' => 'Foxhole Landfill']),
      static::item('c', 'Dental Clinic', 'Dental care for children.', ['public-health' => 'Public Health'], [
        'southeast' => 'Southeast Health Department',
        'northwest' => 'Northwest Health Department',
      ]),
      static::item('d', 'Voter Registration', 'Register to vote.', ['elections' => 'Board of Elections'], []),
    ];
  }

  /**
   * One item.
   */
  protected static function item(string $id, string $title, string $summary, array $departments, array $facilities): array {
    return [
      'id' => $id,
      'title' => $title,
      'summary' => $summary,
      'facets' => array_filter(['department' => $departments, 'facility' => $facilities]),
    ];
  }

  /**
   * No query lists everything A to Z with counts.
   */
  public function testEmptyQuery(): void {
    $result = Searcher::run($this->items(), self::FACETS, new Query());
    $this->assertSame(4, $result['total']);
    $this->assertSame('az', $result['sort']);
    $this->assertSame(['Dental Clinic', 'Immunizations', 'Solid Waste Drop-off', 'Voter Registration'], array_column($result['items'], 'title'));
    $departments = array_column($result['facets']['department']['options'], 'count', 'label');
    $this->assertSame(['Board of Elections' => 1, 'Public Health' => 2, 'Solid Waste' => 1], $departments);
    $facilities = array_column($result['facets']['facility']['options'], 'count', 'label');
    $this->assertSame(2, $facilities['Northwest Health Department']);
  }

  /**
   * Options widen within a group and narrow across groups.
   *
   * A group's own counts ignore its own ticks.
   */
  public function testFacets(): void {
    $query = new Query('', ['department' => ['public-health', 'elections']]);
    $result = Searcher::run($this->items(), self::FACETS, $query);
    $this->assertSame(3, $result['total']);
    // Department counts still show every department.
    $this->assertCount(3, $result['facets']['department']['options']);
    $this->assertSame(2, $result['facets']['department']['selected']);

    $query = new Query('', ['department' => ['public-health'], 'facility' => ['southeast']]);
    $result = Searcher::run($this->items(), self::FACETS, $query);
    $this->assertSame(['Dental Clinic'], array_column($result['items'], 'title'));
    // Department counts are for Southeast only: just Public Health (1).
    $this->assertSame(['Public Health' => 1], array_column($result['facets']['department']['options'], 'count', 'label'));
  }

  /**
   * A ticked option with no results stays listed with 0.
   *
   * So it can be unticked; unknown groups and options are ignored.
   */
  public function testTickedOptionStays(): void {
    $query = new Query('dental', ['department' => ['elections'], 'nope' => ['x']]);
    $result = Searcher::run($this->items(), self::FACETS, $query);
    $this->assertSame(0, $result['total']);
    $options = array_column($result['facets']['department']['options'], NULL, 'key');
    $this->assertSame(0, $options['elections']['count']);
    $this->assertTrue($options['elections']['selected']);
  }

  /**
   * Keywords: every word must match; title matches rank first; synonyms.
   */
  public function testKeywords(): void {
    $result = Searcher::run($this->items(), self::FACETS, new Query('children'));
    $this->assertSame(['Dental Clinic', 'Immunizations'], array_column($result['items'], 'title'));
    $this->assertSame('relevance', $result['sort']);

    $result = Searcher::run($this->items(), self::FACETS, new Query('dental children'));
    $this->assertSame(['Dental Clinic'], array_column($result['items'], 'title'));

    $synonyms = Searcher::parseSynonyms("garbage: trash, solid waste\nshots: immunizations");
    $result = Searcher::run($this->items(), self::FACETS, new Query('garbage'), 10, $synonyms);
    $this->assertSame(['Solid Waste Drop-off'], array_column($result['items'], 'title'));
    // Two-way: "immunizations" also finds text saying "shots".
    $this->assertContains('shots', $synonyms['immunizations']);

    // Facet labels are searched too.
    $result = Searcher::run($this->items(), self::FACETS, new Query('elections'));
    $this->assertSame(['Voter Registration'], array_column($result['items'], 'title'));
  }

  /**
   * Sorting and paging.
   */
  public function testSortAndPages(): void {
    $result = Searcher::run($this->items(), self::FACETS, new Query('', [], 'za', 1), 3);
    $this->assertSame(2, $result['pages']);
    $this->assertSame(1, $result['page']);
    $this->assertSame(4, $result['from']);
    $this->assertSame(4, $result['to']);
    $this->assertSame(['Dental Clinic'], array_column($result['items'], 'title'));
    // A page past the end shows the last page.
    $result = Searcher::run($this->items(), self::FACETS, new Query('', [], '', 99), 3);
    $this->assertSame(1, $result['page']);
  }

  /**
   * Address parameters are cleaned.
   */
  public function testQueryFromParameters(): void {
    $query = Query::fromParameters([
      'keys' => "  Parks \n and  rec ",
      'f' => ['department' => ['public-health', 'Bad Key', ['x']], '../x' => ['a'], 'facility' => 'northwest'],
      'sort' => 'drop table',
      'page' => '-2',
    ]);
    $this->assertSame('Parks and rec', $query->keys);
    $this->assertSame(['department' => ['public-health'], 'facility' => ['northwest']], $query->facets);
    $this->assertSame('', $query->sort);
    $this->assertSame(0, $query->page);
    $expected = [
      'keys' => 'Parks and rec',
      'f' => ['department' => ['public-health'], 'facility' => ['northwest']],
      'page' => 2,
    ];
    $this->assertSame($expected, $query->parameters(['page' => 2]));
    $this->assertSame('board-of-elections', Query::optionKey('Board of Elections'));
    $this->assertSame('cafe-and-more', Query::optionKey('Café & More'));
  }

  /**
   * The numbered pager.
   */
  public function testPager(): void {
    $this->assertSame([], Pager::links(0, 1));
    $links = Pager::links(0, 25);
    $this->assertSame(['First', 'Back', '1', '2', '3', '…', '25', 'Next', 'Last'], array_column($links, 'label'));
    $this->assertTrue($links[0]['disabled']);
    $this->assertTrue($links[2]['current']);
    $links = Pager::links(4, 25);
    // Page 2 is the only gap before 3: shown as its number.
    $expected = ['First', 'Back', '1', '2', '3', '4', '5', '6', '7', '…', '25', 'Next', 'Last'];
    $this->assertSame($expected, array_column($links, 'label'));
  }

  /**
   * The refresh window: weekdays 8am to 6pm Eastern, hourly.
   */
  public function testRefreshWindow(): void {
    $window = RefreshWindow::fromSettings([]);
    // Wednesday 26 Nov 2025, 10:00 Eastern = 15:00 UTC.
    $wed10 = strtotime('2025-11-26 15:00:00 UTC');
    $this->assertTrue($window->isOpen($wed10));
    $this->assertFalse($window->isOpen($wed10 + 9 * 3600));
    // Saturday.
    $this->assertFalse($window->isOpen($wed10 + 3 * 86400));
    $this->assertTrue($window->isDue($wed10, $wed10 - 3600));
    $this->assertFalse($window->isDue($wed10, $wed10 - 1200));
    // Never built: always due, even at night.
    $this->assertTrue($window->isDue($wed10 + 9 * 3600, 0));
    $weekend = RefreshWindow::fromSettings([
      'weekdays_only' => FALSE,
      'interval' => 5,
      'start_hour' => 20,
      'end_hour' => 3,
    ]);
    $this->assertSame(15, $weekend->interval);
    $this->assertSame(21, $weekend->end);
    $this->assertStringContainsString('every day', $weekend->describe());
  }

  /**
   * Cards become snapshot items with facet options.
   */
  public function testSourceItems(): void {
    $item = ServiceListingSource::item([
      'title' => 'Dental Clinic',
      'url' => 'https://health.mecknc.gov/services/dental/',
      'summary' => 'Care.',
      'image' => ['src' => 'https://x/y.jpg', 'alt' => 'A clinic', 'tags' => ['media:1']],
      'facilities' => [['title' => 'Southeast Health Department', 'url' => 'https://x/se']],
      'department' => ['name' => 'Public Health'],
      'audiences' => ['families' => 'Families & children', 'Bad Key' => 'x'],
    ]);
    $this->assertSame('https://health.mecknc.gov/services/dental', $item['id']);
    $this->assertSame(['src' => 'https://x/y.jpg', 'alt' => 'A clinic'], $item['image']);
    $this->assertSame([
      'department' => ['public-health' => 'Public Health'],
      'facility' => ['southeast-health-department' => 'Southeast Health Department'],
      'audience' => ['families' => 'Families & children'],
    ], $item['facets']);

    // Indexed keys (scripts/meck-service-index-fields.php), labelled from
    // the shared lists; unknown or hidden keys are left out; Online too.
    $item = ServiceListingSource::item([
      'title' => 'Food Assistance',
      'url' => 'https://dss.mecknc.gov/services/food',
      'facilities' => [],
      'online' => TRUE,
      'audience_keys' => ['seniors', 'gone'],
      'category_keys' => ['food'],
    ], ['audience' => ['seniors' => 'Seniors'], 'category' => ['food' => 'Food & nutrition']]);
    $this->assertSame([
      'facility' => ['online' => 'Online'],
      'audience' => ['seniors' => 'Seniors'],
      'category' => ['food' => 'Food & nutrition'],
    ], $item['facets']);

    // 1.4.2: no shared category keys: Service type names fill Category.
    $item = ServiceListingSource::item([
      'title' => 'Burn Permits',
      'url' => 'https://aq.mecknc.gov/burn-permits',
      'department' => ['name' => 'Air Quality'],
      'service_types' => ['Permits', 'Licenses and Permits'],
    ]);
    $this->assertSame([
      'department' => ['air-quality' => 'Air Quality'],
      'category' => ['permits' => 'Permits', 'licenses-and-permits' => 'Licenses and Permits'],
    ], $item['facets']);

    $items = HistoricPropertyListingSource::itemsFromCards([
      [
        'title' => 'Victoria',
        'url' => 'https://hl.mecknc.gov/charlotte/plaza-midwood/victoria',
        'summary' => '',
        'department' => ['name' => 'Plaza Midwood'],
        'categories' => ['House', 'Plaza Midwood', 'Charlotte'],
      ],
    ]);
    $this->assertSame(['region' => ['plaza-midwood' => 'Plaza Midwood'], 'type' => ['house' => 'House']], $items[0]['facets']);
  }

  /**
   * Suggestions: names, then filter options, then synonyms; no duplicates.
   */
  public function testSuggestions(): void {
    $items = $this->items();
    foreach ($items as &$item) {
      $item['url'] = 'https://example.com/' . $item['id'];
    }
    unset($item);
    $items[] = ['id' => 'x', 'title' => 'No page', 'url' => 'javascript:alert(1)', 'facets' => []];
    $list = Suggestions::build($items, self::FACETS, Searcher::parseSynonyms('garbage: trash'));
    $this->assertSame(['item', 'item', 'item', 'item'], array_column(array_slice($list, 0, 4), 'type'));
    $this->assertSame('Dental Clinic', $list[0]['label']);
    $this->assertNotContains('No page', array_column($list, 'label'));
    $options = array_values(array_filter($list, static fn(array $s): bool => $s['type'] === 'option'));
    // Public Health appears once although two services have it.
    $this->assertSame(1, count(array_keys(array_column($options, 'label'), 'Public Health')));
    $health = $options[array_search('Public Health', array_column($options, 'label'), TRUE)];
    $expected = ['group' => 'department', 'group_label' => 'Department', 'key' => 'public-health'];
    $this->assertSame($expected, array_intersect_key($health, $expected));
    $this->assertSame([['type' => 'word', 'label' => 'garbage'], ['type' => 'word', 'label' => 'trash']], array_slice($list, -2));
  }

  /**
   * Synonyms in our format and the SearchStax (Solr) formats.
   */
  public function testSynonymFormats(): void {
    $map = Searcher::parseSynonyms("trash: solid waste\nlaptop,notebook , computer\nbill => invoice, statement\n# comment, ignored\nlonely");
    $this->assertSame(['solid waste'], $map['trash']);
    $this->assertSame(['trash'], $map['solid waste']);
    $this->assertSame(['notebook', 'computer'], $map['laptop']);
    $this->assertSame(['invoice', 'statement'], $map['bill']);
    $this->assertArrayNotHasKey('invoice', $map);
    $this->assertArrayNotHasKey('# comment', $map);
    $this->assertArrayNotHasKey('lonely', $map);
  }

  /**
   * Options before "Show more": 20 for parks, 8 otherwise, or the saved one.
   */
  public function testShowMore(): void {
    $this->assertSame(20, MeckListingFilterBlock::showMore(0, 'parks'));
    $this->assertSame(8, MeckListingFilterBlock::showMore(0, 'services'));
    $this->assertSame(12, MeckListingFilterBlock::showMore(12, 'parks'));
    $this->assertSame(50, MeckListingFilterBlock::showMore(90, 'parks'));
  }

}
