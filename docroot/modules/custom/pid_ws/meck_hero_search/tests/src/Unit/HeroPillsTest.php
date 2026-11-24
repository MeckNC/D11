<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_hero_search\HeroPills;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\meck_hero_search\Suggestion\SuggestionStore;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Settings since 1.2.0: sort pills, Top N, time range; old blocks unchanged.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class HeroPillsTest extends UnitTestCase {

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
   * A 1.1.0 block (no new keys) reads as My order + pick by hand.
   */
  public function testOldBlocksUnchanged(): void {
    $d = HeroSearchData::normalize(['pills' => [['label' => 'A', 'term' => 'a']]]);
    $this->assertSame('manual', $d['pills_sort']);
    $this->assertSame('manual', $d['pills_source']);
    $this->assertSame('8', $d['auto_count']);
    $this->assertSame('', $d['range_days']);
    $this->assertFalse(HeroPills::readsStore($d));
    $this->assertSame(30, HeroPills::days($d, 30));
  }

  /**
   * Bad values fall back; N clamps to 4-12; range 1-730 or site default.
   */
  public function testNormalize(): void {
    $cases = [
      [['pills_sort' => 'x', 'pills_source' => 'y'], 'manual', 'manual'],
      [['pills_sort' => 'popular', 'pills_source' => 'auto'], 'popular', 'auto'],
    ];
    foreach ($cases as [$in, $sort, $source]) {
      $d = HeroSearchData::normalize($in);
      $this->assertSame([$sort, $source], [$d['pills_sort'], $d['pills_source']]);
    }
    foreach (['1' => '4', '4' => '4', '9' => '9', '12' => '12', '13' => '12', 'abc' => '8', '' => '8'] as $in => $out) {
      $this->assertSame($out, HeroSearchData::normalize(['auto_count' => (string) $in])['auto_count'], "N $in");
    }
    $this->assertSame('12', HeroSearchData::normalize(['auto_count' => 12])['auto_count']);
    foreach (['7' => '7', '730' => '730', '731' => '', '0' => '', 'bad' => '', '45' => '45'] as $in => $out) {
      $this->assertSame($out, HeroSearchData::normalize(['range_days' => (string) $in])['range_days'], "days $in");
    }
    $this->assertSame(45, HeroPills::days(HeroSearchData::normalize(['range_days' => '45']), 30));
  }

  /**
   * Most popular first: count desc, ties and no-count keep saved order.
   */
  public function testSortByCount(): void {
    $pills = HeroSearchData::cleanPills([
      ['label' => 'Pay taxes', 'type' => 'term', 'term' => 'Pay  Taxes'],
      ['label' => 'Parks', 'type' => 'link', 'link' => 'https://parkandrec.mecknc.gov/'],
      ['label' => 'Jobs', 'type' => 'term', 'term' => 'jobs'],
      ['label' => 'Deeds', 'type' => 'link', 'link' => '/deeds'],
      ['label' => 'Voting', 'type' => 'term', 'term' => 'voting'],
    ]);
    $sorted = HeroPills::sortByCount($pills, ['jobs' => 10, 'deeds' => 10, 'pay taxes' => 50]);
    $this->assertSame(['Pay taxes', 'Jobs', 'Deeds', 'Parks', 'Voting'], array_column($sorted, 'label'));
    // The input (saved order) is not changed.
    $this->assertSame(['Pay taxes', 'Parks', 'Jobs', 'Deeds', 'Voting'], array_column($pills, 'label'));
  }

  /**
   * Counts per range; personal-data filter; term pills.
   */
  public function testStoreHelpers(): void {
    $row = ['count' => 5, 'counts' => [30 => 9, 90 => 0]];
    $this->assertSame(9, SuggestionStore::countFor($row, 30));
    $this->assertSame(0, SuggestionStore::countFor($row, 90));
    $this->assertSame(5, SuggestionStore::countFor($row, 7));
    $this->assertSame(3, SuggestionStore::countFor(['count' => 3], 30), '1.1.0 rows (no counts map)');
    foreach (['john@x.com', '704-555-1234', 'parcel 12345678', 'case 2026CV001234'] as $t) {
      $this->assertTrue(SuggestionStore::looksPrivate($t), $t);
    }
    foreach (['pay taxes', '2026 tax bill', 'w-2 form', '311'] as $t) {
      $this->assertFalse(SuggestionStore::looksPrivate($t), $t);
    }
    $this->assertSame(['label' => 'Sample ballot', 'type' => 'term', 'term' => 'sample ballot', 'link' => ''], HeroPills::termPill('sample ballot'));
  }

}
