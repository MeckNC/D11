<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search_suggest\Unit;

use Drupal\meck_search_suggest\Controller\SearchStaxProxy;
use Drupal\Tests\UnitTestCase;

/**
 * The search page proxy's query filter (1.4.0).
 *
 * @coversDefaultClass \Drupal\meck_search_suggest\Controller\SearchStaxProxy
 * @group meck_search_suggest
 */
final class SearchStaxProxyTest extends UnitTestCase {

  /**
   * @covers ::query
   */
  public function testQueryKeepsSearchParameters(): void {
    $this->assertSame(
      'q=tax%20bill&fq=site%3A%22a%22&fq=type%3Ab&start=10&rows=10&language=en',
      SearchStaxProxy::query('q=tax+bill&fq=site%3A%22a%22&fq=type:b&start=10&rows=10&language=en'),
    );
  }

  /**
   * @covers ::query
   */
  public function testQueryDropsBlockedParametersAndCapsRows(): void {
    $this->assertSame(
      'q=x&rows=100',
      SearchStaxProxy::query('q=x&qt=%2Fupdate&shards=evil&stream.body=x&wt=xml&debugQuery=true&rows=5000'),
    );
  }

}
