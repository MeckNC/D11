<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Unit\Client;

use Drupal\acquia_dam\Client\AcquiaDamClient;
use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Exception\DamClientException;
use Drupal\acquia_dam\Exception\DamExceptionHandler;
use Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient;
use Drupal\Component\Datetime\Time;
use Drupal\Component\Serialization\Json;
use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Tests\UnitTestCase;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Http\Message\RequestInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Unit tests for AcquiaDamWebhookClient.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamWebhookClientTest extends UnitTestCase {

  /**
   * Tests that createWebhook() POSTs the expected payload and decodes the body.
   */
  public function testCreateWebhookSendsPayloadAndDecodesResponse(): void {
    $captured_request = NULL;
    $client = $this->createApiClient(new MockHandler([
      function (RequestInterface $request) use (&$captured_request) {
        $captured_request = $request;
        return new Response(201, [], Json::encode(['webhook_configuration_id' => 'uuid-1']));
      },
    ]));

    $result = $client->createWebhook('asset_created', 'https://example.com/receiver', 's3cr3t');

    self::assertNotNull($captured_request);
    self::assertSame('POST', $captured_request->getMethod());
    self::assertSame('/v2/webhooks/configurations', $captured_request->getUri()->getPath());
    self::assertSame([
      'event_type'   => 'asset_created',
      'delivery_url' => 'https://example.com/receiver',
      'secret_key'   => 's3cr3t',
    ], Json::decode((string) $captured_request->getBody()));
    self::assertSame(['webhook_configuration_id' => 'uuid-1'], $result);
  }

  /**
   * Tests that createWebhook() normalizes the DAM "id" field.
   *
   * The create endpoint returns the configuration ID under "id" while the
   * list/get endpoints use "webhook_configuration_id". Callers must be able
   * to rely on a single key.
   */
  public function testCreateWebhookNormalizesIdField(): void {
    $client = $this->createApiClient(new MockHandler([
      new Response(201, [], Json::encode(['id' => 'uuid-created'])),
    ]));

    $result = $client->createWebhook('asset_created', 'https://example.com/receiver', 's3cr3t');

    self::assertSame('uuid-created', $result['webhook_configuration_id']);
    self::assertSame('uuid-created', $result['id']);
  }

  /**
   * Tests that listWebhooks() decodes the returned items.
   */
  public function testListWebhooksDecodesItems(): void {
    $client = $this->createApiClient(new MockHandler([
      new Response(200, [], Json::encode([
        'items' => [
          ['webhook_configuration_id' => 'uuid-1', 'event_type' => 'asset_created'],
          ['webhook_configuration_id' => 'uuid-2', 'event_type' => 'asset_deleted'],
        ],
      ])),
    ]));

    $result = $client->listWebhooks();

    self::assertSame('uuid-1', $result['items'][0]['webhook_configuration_id']);
    self::assertSame('uuid-2', $result['items'][1]['webhook_configuration_id']);
  }

  /**
   * Tests that listWebhooks() pages through the full result set.
   *
   * The DAM list API caps "limit" at 10, so more than 10 configurations must
   * be fetched with successive "offset" values until total_count is reached.
   */
  public function testListWebhooksPaginatesUntilTotalCount(): void {
    $requests = [];
    $client = $this->createApiClient(new MockHandler([
      function (RequestInterface $request) use (&$requests) {
        $requests[] = $request->getUri()->getQuery();
        $items = [];
        for ($i = 0; $i < 10; $i++) {
          $items[] = ['webhook_configuration_id' => 'uuid-' . $i, 'event_type' => 'asset_created'];
        }
        return new Response(200, [], Json::encode(['items' => $items, 'total_count' => 15]));
      },
      function (RequestInterface $request) use (&$requests) {
        $requests[] = $request->getUri()->getQuery();
        $items = [];
        for ($i = 10; $i < 15; $i++) {
          $items[] = ['webhook_configuration_id' => 'uuid-' . $i, 'event_type' => 'asset_created'];
        }
        return new Response(200, [], Json::encode(['items' => $items, 'total_count' => 15]));
      },
    ]));

    $result = $client->listWebhooks();

    self::assertSame(['limit=10&offset=0', 'limit=10&offset=10'], $requests);
    self::assertCount(15, $result['items']);
    self::assertSame(15, $result['total_count']);
    self::assertSame('uuid-14', $result['items'][14]['webhook_configuration_id']);
  }

  /**
   * Tests that listWebhooks() stops after a short page.
   *
   * When the API omits "total_count", a page returning fewer than 10 items
   * marks the end of the result set.
   */
  public function testListWebhooksStopsOnShortPage(): void {
    $requests = [];
    $client = $this->createApiClient(new MockHandler([
      function (RequestInterface $request) use (&$requests) {
        $requests[] = $request->getUri()->getQuery();
        $items = [];
        for ($i = 0; $i < 10; $i++) {
          $items[] = ['webhook_configuration_id' => 'uuid-' . $i, 'event_type' => 'asset_deleted'];
        }
        return new Response(200, [], Json::encode(['items' => $items]));
      },
      function (RequestInterface $request) use (&$requests) {
        $requests[] = $request->getUri()->getQuery();
        $items = [];
        for ($i = 10; $i < 13; $i++) {
          $items[] = ['webhook_configuration_id' => 'uuid-' . $i, 'event_type' => 'asset_deleted'];
        }
        return new Response(200, [], Json::encode(['items' => $items]));
      },
    ]));

    $result = $client->listWebhooks();

    self::assertSame(['limit=10&offset=0', 'limit=10&offset=10'], $requests);
    self::assertCount(13, $result['items']);
  }

  /**
   * Tests that getWebhook() appends the ID to the URI path.
   */
  public function testGetWebhookUsesIdInPath(): void {
    $captured_request = NULL;
    $client = $this->createApiClient(new MockHandler([
      function (RequestInterface $request) use (&$captured_request) {
        $captured_request = $request;
        return new Response(200, [], Json::encode(['webhook_configuration_id' => 'uuid-42']));
      },
    ]));

    $result = $client->getWebhook('uuid-42');

    self::assertNotNull($captured_request);
    self::assertSame('GET', $captured_request->getMethod());
    self::assertSame('/v2/webhooks/configurations/uuid-42', $captured_request->getUri()->getPath());
    self::assertSame(['webhook_configuration_id' => 'uuid-42'], $result);
  }

  /**
   * Tests that updateWebhook() PUTs the supplied data and decodes the body.
   */
  public function testUpdateWebhookSendsDataAndDecodesResponse(): void {
    $captured_request = NULL;
    $client = $this->createApiClient(new MockHandler([
      function (RequestInterface $request) use (&$captured_request) {
        $captured_request = $request;
        return new Response(200, [], Json::encode([
          'webhook_configuration_id' => 'uuid-7',
          'delivery_url'             => 'https://example.com/new-receiver',
        ]));
      },
    ]));

    $data = [
      'delivery_url' => 'https://example.com/new-receiver',
      'secret_key'   => 'new-secret',
    ];
    $result = $client->updateWebhook('uuid-7', $data);

    self::assertNotNull($captured_request);
    self::assertSame('PUT', $captured_request->getMethod());
    self::assertSame('/v2/webhooks/configurations/uuid-7', $captured_request->getUri()->getPath());
    self::assertSame($data, Json::decode((string) $captured_request->getBody()));
    self::assertSame('uuid-7', $result['webhook_configuration_id']);
    self::assertSame('https://example.com/new-receiver', $result['delivery_url']);
  }

  /**
   * Tests that deleteWebhook() returns TRUE on an HTTP 204 response.
   */
  public function testDeleteWebhookReturnsTrueOn204(): void {
    $client = $this->createApiClient(new MockHandler([new Response(204)]));
    self::assertTrue($client->deleteWebhook('uuid-9'));
  }

  /**
   * Tests that deleteWebhook() returns FALSE on a non-204 response.
   */
  public function testDeleteWebhookReturnsFalseOnNon204(): void {
    $client = $this->createApiClient(new MockHandler([new Response(200)]));
    self::assertFalse($client->deleteWebhook('uuid-9'));
  }

  /**
   * Tests that pingWebhook() returns TRUE on an HTTP 200 response.
   */
  public function testPingWebhookReturnsTrueOn200(): void {
    $client = $this->createApiClient(new MockHandler([new Response(200)]));
    self::assertTrue($client->pingWebhook('uuid-9'));
  }

  /**
   * Tests that pingWebhook() returns FALSE on a non-200 response.
   */
  public function testPingWebhookReturnsFalseOnNon200(): void {
    $client = $this->createApiClient(new MockHandler([new Response(404)]));
    self::assertFalse($client->pingWebhook('uuid-9'));
  }

  /**
   * Tests that a client error is delegated to DamExceptionHandler and rethrown.
   */
  public function testCreateWebhookRethrowsTypedException(): void {
    $client = $this->createApiClient(new MockHandler([
      new ClientException(
        'Unauthorized',
        new Request('POST', 'https://api.widencollective.com/v2/webhooks/configurations'),
        new Response(401),
      ),
    ]));

    $this->expectException(DamClientException::class);
    $client->createWebhook('asset_created', 'https://example.com/receiver', 's3cr3t');
  }

  /**
   * Builds an mock handler AcquiaDamWebhookClient backed by a AcquiaDamClient.
   *
   * @param \GuzzleHttp\Handler\MockHandler $handler
   *   Mock handler providing scripted responses or exceptions.
   *
   * @return \Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient
   *   Ready-to-use client instance.
   */
  private function createApiClient(MockHandler $handler): AcquiaDamWebhookClient {
    $factory = $this->createMock(AcquiaDamClientFactory::class);
    $factory->method('getSiteClient')->willReturn($this->createSiteClient($handler));

    return new AcquiaDamWebhookClient(
      $factory,
      new DamExceptionHandler($this->createMock(LoggerInterface::class)),
    );
  }

  /**
   * Builds a real AcquiaDamClient wired to the given mock handler.
   *
   * @param \GuzzleHttp\Handler\MockHandler $handler
   *   Mock handler providing scripted responses or exceptions.
   *
   * @return \Drupal\acquia_dam\Client\AcquiaDamClient
   *   Ready-to-use DAM client.
   */
  private function createSiteClient(MockHandler $handler): AcquiaDamClient {
    return new AcquiaDamClient(
      $this->createMock(CacheBackendInterface::class),
      new Time(new RequestStack()),
      $this->createMock(ImmutableConfig::class),
      ['handler' => $handler],
      $this->createMock(LoggerInterface::class),
      $this->createMock(MessengerInterface::class),
      $this->createMock(DateFormatterInterface::class),
      $this->createMock(DamExceptionHandler::class),
      'laser.widencollective.com',
    );
  }

}
