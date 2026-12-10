<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search_suggest\Unit;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\MemoryBackend;
use Drupal\Core\Flood\FloodInterface;
use Drupal\meck_search_suggest\Controller\SearchStaxProxy;
use Drupal\meck_search_suggest\Env;
use Drupal\meck_search_suggest\SuggestSettings;
use Drupal\Tests\UnitTestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;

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

  /**
   * @covers ::query
   */
  public function testQueryDropsAlternateQuery(): void {
    $this->assertSame('q=&rows=10', SearchStaxProxy::query('q=&q.alt=*:*&rows=10'));
  }

  /**
   * @covers ::blankSearch
   */
  public function testBlankSearch(): void {
    $blank = [
      '',
      'language=en',
      'q=&language=en&rows=100',
      'q=+&language=en',
      'q=*&language=en',
      'q=*%3A*&language=en&start=4000',
      'q=*:*+&language=en',
    ];
    foreach ($blank as $raw) {
      $this->assertSame(str_contains($raw, 'language') ? 'q=&rows=0&language=en' : 'q=&rows=0', SearchStaxProxy::blankSearch($raw), $raw);
    }
    // An odd language is left out rather than passed on.
    $this->assertSame('q=&rows=0', SearchStaxProxy::blankSearch('q=&language=en%26qt%3Dx'));
    foreach (['q=pay+taxes&language=en', 'q=a*&language=en', 'q=title:*', 'q=*tax*'] as $raw) {
      $this->assertNull(SearchStaxProxy::blankSearch($raw), $raw);
    }
  }

  /**
   * Searches with no words reach SearchStax once, as a blank search.
   *
   * @covers ::select
   */
  public function testBlankSearchesAskSearchStaxOnce(): void {
    $sent = [];
    $stack = HandlerStack::create(new MockHandler([
      new Response(200, [], '{"response":{"numFound":0,"docs":[]},"metadata":{}}'),
      new Response(200, [], '{"response":{"numFound":149,"docs":[]}}'),
    ]));
    $stack->push(Middleware::history($sent));
    $settings = $this->createMock(SuggestSettings::class);
    $settings->method('search')->willReturn(['url' => 'https://ss.example/emselect', 'token' => 't']);
    $env = $this->createMock(Env::class);
    $env->method('floodOn')->willReturn(FALSE);
    $time = $this->createMock(TimeInterface::class);
    $time->method('getRequestTime')->willReturn(1000);
    $time->method('getCurrentTime')->willReturn(1000);
    $proxy = new SearchStaxProxy($settings, new Client(['handler' => $stack]), $this->createMock(FloodInterface::class), $env, $time, new NullLogger(), new MemoryBackend($time));

    foreach (['q=&language=en', 'q=*&rows=100&start=4000&language=en', 'q=*:*&language=en', 'language=en'] as $raw) {
      $response = $proxy->select(Request::create('/meck-search/emselect?' . $raw));
      $this->assertSame(200, $response->getStatusCode(), $raw);
      $this->assertStringContainsString('"numFound":0', (string) $response->getContent(), $raw);
    }
    $response = $proxy->select(Request::create('/meck-search/emselect?q=pay+taxes&language=en'));
    $this->assertStringContainsString('"numFound":149', (string) $response->getContent());

    $this->assertCount(2, $sent);
    $this->assertSame('q=&rows=0&language=en', $sent[0]['request']->getUri()->getQuery());
    $this->assertSame('q=pay%20taxes&language=en', $sent[1]['request']->getUri()->getQuery());
  }

}
