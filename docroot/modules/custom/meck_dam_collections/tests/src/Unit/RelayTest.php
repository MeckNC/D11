<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_dam_collections\Unit;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\meck_dam_collections\Relay;
use Drupal\Tests\UnitTestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;

/**
 * The webhook relay: signing, freshness, targets and delivery.
 *
 * @group meck_dam_collections
 * @coversDefaultClass \Drupal\meck_dam_collections\Relay
 */
final class RelayTest extends UnitTestCase {

  const KEY = '0123456789abcdef0123456789abcdef0123456789abcdef';

  protected array $sent = [];

  protected function relay(?string $key = self::KEY, array $responses = [], string $role = 'auto', bool $parent = TRUE): Relay {
    $config = $this->getConfigFactoryStub(['meck_dam_collections.settings' => ['relay_role' => $role]]);
    $time = $this->createMock(TimeInterface::class);
    $time->method('getCurrentTime')->willReturn(1797120000);
    $stack = HandlerStack::create(new MockHandler($responses ?: [new Response(202)]));
    $stack->push(Middleware::history($this->sent));
    $keys = new class($key, $parent) {

      public function __construct(protected ?string $key, protected bool $parent) {}

      public function get(string $id): ?string {
        return $id === Relay::KEY_ID ? $this->key : NULL;
      }

      public function isParent(): bool {
        return $this->parent;
      }

    };
    return new Relay($config, new Client(['handler' => $stack]), $time, new NullLogger(), $keys);
  }

  /**
   * @covers ::verify
   */
  public function testVerify(): void {
    $relay = $this->relay();
    $body = '{"event_type":"asset_deleted","asset_id":"a1"}';
    $now = '1797120000';
    $this->assertTrue($relay->verify($body, $now, Relay::sign(self::KEY, $now, $body)));
    $this->assertFalse($relay->verify($body . ' ', $now, Relay::sign(self::KEY, $now, $body)), 'Changed body.');
    $old = (string) (1797120000 - 301);
    $this->assertFalse($relay->verify($body, $old, Relay::sign(self::KEY, $old, $body)), 'Too old (replay).');
    $this->assertFalse($relay->verify($body, $now, Relay::sign('another-key-another-key-another-key', $now, $body)), 'Wrong key.');
    $this->assertFalse($this->relay('short')->verify($body, $now, Relay::sign('short', $now, $body)), 'A short key is no key.');
    $this->assertFalse($this->relay(NULL)->verify($body, $now, ''), 'No key: nothing is accepted.');
  }

  /**
   * @covers ::isReceiver
   */
  public function testReceiver(): void {
    $this->assertTrue($this->relay()->isReceiver(), 'auto: the meck_keys parent site.');
    $this->assertFalse($this->relay(self::KEY, [], 'auto', FALSE)->isReceiver());
    $this->assertTrue($this->relay(self::KEY, [], 'receiver', FALSE)->isReceiver());
    $this->assertFalse($this->relay(self::KEY, [], 'member', TRUE)->isReceiver());
  }

  /**
   * @covers ::targetsFrom
   */
  public function testTargets(): void {
    $sites = [
      'county-mecklenburgmeostage.prod.acquia-sites.com' => 'county',
      'parks.example.gov' => 'parks',
      'parks-mecklenburgmeostage.prod.acquia-sites.com' => 'parks',
      'health-mecklenburgmeostage.prod.acquia-sites.com' => 'health',
      'bad host' => 'x',
      'www.mecknc.gov' => 'county',
      'oed.mecknc.gov' => 'oed',
      'jobs-mecklenburgmeo.prod.acquia-sites.com' => 'jobs',
    ];
    $this->assertSame([
      'https://health-mecklenburgmeostage.prod.acquia-sites.com',
      'https://parks-mecklenburgmeostage.prod.acquia-sites.com',
    ], Relay::targetsFrom($sites, 'county'), 'Same environment, Acquia addresses only; no custom domains (they can still point at D10).');
    $this->assertSame([], Relay::targetsFrom(['www.mecknc.gov' => 'county'], 'county'), 'No Acquia address of its own: relay to nobody.');
  }

  /**
   * Only the event's own fields are sent, signed; failures are reported.
   *
   * @covers ::relay
   */
  public function testRelaySendsSignedEvents(): void {
    $relay = $this->getMockBuilder(Relay::class)
      ->setConstructorArgs([
        $this->getConfigFactoryStub(['meck_dam_collections.settings' => ['relay_role' => 'auto']]),
        new Client(['handler' => (function () {
          $stack = HandlerStack::create(new MockHandler([new Response(202), new Response(403)]));
          $stack->push(Middleware::history($this->sent));
          return $stack;
        })()]),
        $this->time(),
        new NullLogger(),
        new class {

          public function get(string $id): ?string {
            return RelayTest::KEY;
          }

        },
      ])
      ->onlyMethods(['targets'])
      ->getMock();
    $relay->method('targets')->willReturn(['https://a.example', 'https://b.example']);
    $result = $relay->relay(['event_type' => 'asset_deleted', 'asset_id' => 'a1', 'secret' => 'never sent'], 'county');
    $this->assertSame(1, $result['sent']);
    $this->assertSame(['https://b.example (403)'], $result['failed']);
    $this->assertCount(2, $this->sent);
    $request = $this->sent[0]['request'];
    $this->assertSame('/meck-dam-collections/relay', $request->getUri()->getPath());
    $body = (string) $request->getBody();
    $this->assertStringNotContainsString('never sent', $body);
    $time = $request->getHeaderLine(Relay::TIME_HEADER);
    $this->assertSame(Relay::sign(self::KEY, $time, $body), $request->getHeaderLine(Relay::SIGNATURE_HEADER));
  }

  protected function time(): TimeInterface {
    $time = $this->createMock(TimeInterface::class);
    $time->method('getCurrentTime')->willReturn(1797120000);
    return $time;
  }

}
