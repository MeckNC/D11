<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search_suggest\Unit;

use Drupal\meck_search_suggest\Autosuggest;
use Drupal\meck_search_suggest\PopularTerms;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Input and output rules of the suggest route and the popular reader.
 *
 * @group meck_search_suggest
 */
#[Group('meck_search_suggest')]
class AutosuggestTest extends UnitTestCase {

  /**
   * Trim, collapse spaces, drop control characters, max 128.
   */
  public function testClean(): void {
    $this->assertSame('pay taxes', Autosuggest::clean("  pay \t\n taxes  "));
    $this->assertSame('pay taxes', Autosuggest::clean("pay\x00\x07taxes"));
    $this->assertSame(128, mb_strlen(Autosuggest::clean(str_repeat('a', 300))));
    $this->assertSame('', Autosuggest::clean("\xff\xfe"));
    $this->assertSame('<b>x</b>', Autosuggest::clean('<b>x</b>'));
  }

  /**
   * Plain text, deduped case-insensitively, at most 8 and 100 characters.
   */
  public function testTerms(): void {
    $terms = Autosuggest::terms(['<b>pay</b>ment', 'Payment', 'PAYMENT', '<script>x</script>y', '', 42, str_repeat('z', 150)]);
    $this->assertSame(['payment', 'xy', str_repeat('z', 100)], $terms);
    $many = array_map(static fn(int $i): string => 'term ' . $i, range(1, 20));
    $this->assertCount(Autosuggest::MAX, Autosuggest::terms($many));
    $this->assertSame(['a & b'], Autosuggest::terms(['a &amp; b']));
  }

  /**
   * Reads the nested emsuggest answer like the contrib suggester.
   */
  public function testExtract(): void {
    $data = [
      'responseHeader' => ['status' => 0],
      'suggest' => ['studio_suggestor_en' => ['pay' => ['numFound' => 2, 'suggestions' => [['term' => '<b>pay</b> taxes'], ['term' => 'payroll']]]]],
    ];
    $this->assertSame(['<b>pay</b> taxes', 'payroll'], Autosuggest::extract($data));
    $this->assertSame([], Autosuggest::extract('nope'));
    $this->assertSame([], Autosuggest::extract(['suggest' => []]));
  }

  /**
   * Popular Search API answers: rows with a term and a count.
   */
  public function testPopularParse(): void {
    $data = ['data' => ['popular' => [
      ['query' => 'Permits', 'count' => '1234'],
      ['query' => 'permits', 'count' => 6],
      ['term' => 'jobs', 'views' => 900],
      ['query' => '<i>taxes</i>', 'searches' => 50],
      ['nothing' => 'x'],
    ]]];
    $this->assertSame([
      ['term' => 'Permits', 'count' => 1240],
      ['term' => 'jobs', 'count' => 900],
      ['term' => 'taxes', 'count' => 50],
    ], PopularTerms::parse($data));
    $this->assertSame([], PopularTerms::parse(['status' => 'ok']));
  }

  /**
   * The app ID fills a placeholder or is added as a query parameter.
   */
  public function testRequestUrl(): void {
    $this->assertSame('https://app.searchstax.com/api/v1/123/popular', PopularTerms::requestUrl('https://app.searchstax.com/api/v1/{app_id}/popular', '123'));
    $this->assertSame('https://app.searchstax.com/p?x=1&app_id=123', PopularTerms::requestUrl('https://app.searchstax.com/p?x=1', '123'));
    $this->assertSame('https://app.searchstax.com/p?app_id=123', PopularTerms::requestUrl('https://app.searchstax.com/p', '123'));
  }

}
