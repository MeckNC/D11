<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Settings cleaning, pill links, search URL, heading warnings, CSV parsing.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class HeroSearchDataTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * Defaults match the brief: /search, keyword, H1 / H2, labels.
   */
  public function testDefaults(): void {
    $d = HeroSearchData::normalize([]);
    $this->assertSame('/search', $d['search_path']);
    $this->assertSame('keyword', $d['search_param']);
    $this->assertSame('1', $d['heading_level']);
    $this->assertSame('2', $d['pills_heading_level']);
    $this->assertSame('2', $d['card_heading_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('', $d['pills_heading_display']);
    $this->assertSame('', $d['card_heading_display']);
    $this->assertSame('Search mecknc.gov', $d['search_label']);
    $this->assertSame('Search', $d['search_button']);
    $this->assertSame('Popular searches', $d['pills_heading']);
    $this->assertSame([], $d['pills']);
    $this->assertFalse($d['card_enabled']);
    $this->assertSame('county_2020/teal', $d['pill_color']);
    $this->assertSame('county_2027/light_orange', $d['button_color']);
    // Bad values fall back.
    $bad = HeroSearchData::normalize([
      'heading_level' => '7',
      'search_param' => 'a b',
      'pill_color' => '#00768a',
      'card_alt_mode' => 'decorative',
    ]);
    $this->assertSame('1', $bad['heading_level']);
    // 1.13.0: heading styles keep only allowed values; no hidden card heading.
    $styles = HeroSearchData::normalize([
      'heading_display' => 'hidden',
      'pills_heading_display' => 4,
      'card_heading_display' => 'hidden',
    ]);
    $this->assertSame('hidden', $styles['heading_display']);
    $this->assertSame('4', $styles['pills_heading_display']);
    $this->assertSame('', $styles['card_heading_display']);
    $this->assertSame('', HeroSearchData::normalize(['heading_display' => '7'])['heading_display']);
    $this->assertSame('', HeroSearchData::headingClass(''));
    $this->assertSame('meckco-heading-3', HeroSearchData::headingClass('3'));
    $this->assertSame('visually-hidden', HeroSearchData::headingClass('hidden'));
    $this->assertSame('keyword', $bad['search_param']);
    $this->assertSame('county_2020/teal', $bad['pill_color']);
    $this->assertSame('media', $bad['card_alt_mode']);
  }

  /**
   * Pills: order by weight, empty rows dropped, at most 8, term or link.
   */
  public function testPills(): void {
    $rows = [];
    for ($i = 0; $i < 10; $i++) {
      $rows[] = ['label' => "P$i", 'type' => 'term', 'term' => "t$i", 'link' => 'x', 'weight' => 10 - $i];
    }
    $rows[] = ['label' => '', 'type' => 'term', 'term' => '', 'link' => ''];
    $clean = HeroSearchData::cleanPills($rows);
    $this->assertCount(8, $clean);
    $this->assertSame('P9', $clean[0]['label']);
    $this->assertSame('', $clean[0]['link']);
    $data = HeroSearchData::normalize(['search_path' => '/search', 'search_param' => 'keyword']);
    $this->assertSame('/search?keyword=pay%20property%20taxes', HeroSearchData::searchUrl($data, 'pay property taxes'));
    $this->assertSame('/search?keyword=A%26B%3F', HeroSearchData::searchUrl($data, 'A&B?'));
    $pill = static fn(string $label, string $type, string $term, string $link): array => [
      'label' => $label,
      'type' => $type,
      'term' => $term,
      'link' => $link,
    ];
    $this->assertSame('https://vote.mecknc.gov', HeroSearchData::pillHref($data, $pill('Voting', 'link', '', 'https://vote.mecknc.gov')));
    $this->assertNull(HeroSearchData::pillHref($data, $pill('Bad', 'link', '', 'javascript:alert(1)')));
    $this->assertArrayHasKey('link', HeroSearchData::pillErrors($pill('Bad', 'link', '', 'javascript:alert(1)')));
    $this->assertArrayHasKey('term', HeroSearchData::pillErrors($pill('Jobs', 'term', '', '')));
    $this->assertSame([], HeroSearchData::pillErrors($pill('Jobs', 'term', 'jobs', '')));
  }

  /**
   * Search page: a site path or an https address, no query or fragment.
   */
  public function testSearchPath(): void {
    $this->assertTrue(HeroSearchData::searchPathOk('/search'));
    $this->assertTrue(HeroSearchData::searchPathOk('https://www.mecknc.gov/search'));
    $this->assertFalse(HeroSearchData::searchPathOk('//evil.example/search'));
    $this->assertFalse(HeroSearchData::searchPathOk('/search?keyword=x'));
    $this->assertFalse(HeroSearchData::searchPathOk('javascript:alert(1)'));
    $this->assertFalse(HeroSearchData::searchPathOk('http://www.mecknc.gov/search'));
  }

  /**
   * A sub-heading at a higher level than the main heading is warned about.
   */
  public function testHeadingWarnings(): void {
    $d = HeroSearchData::normalize(['pills' => [['label' => 'Jobs', 'term' => 'jobs']]]);
    $this->assertSame([], HeroSearchData::headingWarnings($d));
    $d['heading_level'] = '2';
    $d['pills_heading_level'] = '1';
    $this->assertCount(1, HeroSearchData::headingWarnings($d));
    $d['card_enabled'] = TRUE;
    $d['card_heading'] = 'HOMES';
    $d['card_heading_level'] = '1';
    $this->assertCount(2, HeroSearchData::headingWarnings($d));
    // No pills shown: no warning for their heading.
    $d['pills'] = [];
    $this->assertCount(1, HeroSearchData::headingWarnings($d));
  }

  /**
   * GA4 / SearchStax CSV exports and plain lists parse into terms.
   */
  public function testParse(): void {
    $ga = "# GA4 export\n# Start date: 20261101\nSearch term,Event count,Total users\npay taxes,\"1,204\",900\nbirth certificate,833,700\n";
    $this->assertSame([['term' => 'pay taxes', 'count' => 1204], ['term' => 'birth certificate', 'count' => 833]], SuggestionStore::parse($ga));
    $this->assertSame([['term' => 'jobs', 'count' => 0], ['term' => 'voting', 'count' => 0]], SuggestionStore::parse("jobs\n\nvoting\n"));
    $this->assertSame('pay taxes', SuggestionStore::key('  Pay   Taxes '));
  }

}
