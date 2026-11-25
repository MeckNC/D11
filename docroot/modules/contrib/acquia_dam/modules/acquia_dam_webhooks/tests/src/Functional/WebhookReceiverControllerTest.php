<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Functional;

use Drupal\acquia_dam_webhooks\Service\WebhookProcessor;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Functional tests for WebhookReceiverController.
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class WebhookReceiverControllerTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam',
    'acquia_dam_test',
    'acquia_dam_webhooks',
  ];

  /**
   * The default event type used in test payloads.
   */
  const EVENT_TYPE = 'asset_deleted';

  /**
   * State key prefix for per-event-type HMAC secrets.
   */
  const SECRET_PREFIX = 'acquia_dam_webhooks.webhook_secret.';

  /**
   * Header carrying the HMAC-SHA256 hex digest of the raw request body.
   */
  const SIGNATURE_HEADER = 'x-widen-webhook-delivery-signature-sha256';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::state()->set(self::SECRET_PREFIX . 'asset_deleted', 'test-secret-asset-deleted');
    \Drupal::state()->set(self::SECRET_PREFIX . 'asset_created', 'test-secret-asset-created');
  }

  /**
   * Computes the HMAC-SHA256 signature for the given body.
   *
   * @param string $body
   *   The raw request body.
   *
   * @return string
   *   The lowercase hex HMAC-SHA256 digest.
   */
  private function signBody(string $body): string {
    $payload    = json_decode($body, TRUE);
    $event_type = $payload['event_type'] ?? '';
    $secret     = \Drupal::state()->get(self::SECRET_PREFIX . $event_type, '');
    return hash_hmac('sha256', $body, $secret);
  }

  /**
   * Builds a JSON webhook payload with optional field overrides.
   *
   * @param array $overrides
   *   Fields to override in the default payload.
   *
   * @return string
   *   A JSON-encoded payload string.
   */
  private function buildPayload(array $overrides = []): string {
    return json_encode($overrides + [
      'event_type'               => self::EVENT_TYPE,
      'asset_id'                 => 'asset-uuid-001',
      'webhook_configuration_id' => 'config-uuid-001',
      'webhook_delivery_id'      => 'delivery-uuid-001',
      'date_created'             => '2026-06-03T10:00:00Z',
      'event_context'            => [],
    ]);
  }

  /**
   * Posts a webhook request and returns the HTTP response status code.
   *
   * @param string $body
   *   The raw request body to send.
   * @param array $extra_server
   *   Additional server/header parameters to include in the request.
   * @param bool $sign
   *   Whether to attach a valid HMAC signature header. Defaults to TRUE.
   *
   * @return int
   *   The HTTP status code of the response.
   */
  private function postWebhook(string $body, array $extra_server = [], bool $sign = TRUE): int {
    if ($sign) {
      $extra_server[self::SIGNATURE_HEADER] = $this->signBody($body);
    }
    $server = $extra_server + ['CONTENT_TYPE' => 'application/json'];
    $normalised = [];
    foreach ($server as $key => $value) {
      if (str_contains($key, '-') && !str_starts_with($key, 'HTTP_')) {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
      }
      $normalised[$key] = $value;
    }
    $client = $this->getSession()->getDriver()->getClient();
    $client->request('POST', $this->buildUrl('/acquia-dam/webhook'), [], [], $normalised, $body);
    return $client->getInternalResponse()->getStatusCode();
  }

  /**
   * Provides data for testWebhookResponse.
   *
   * Each entry contains a request body and the expected HTTP status code.
   *
   * @return array<string, array{body: string, expectedStatus: int}>
   *   An associative array of test cases.
   */
  public static function webhookResponseProvider(): array {
    return [
      'valid payload returns 200' => [
        'body'           => json_encode([
          'event_type'               => self::EVENT_TYPE,
          'asset_id'                 => 'asset-uuid-001',
          'webhook_configuration_id' => 'config-uuid-001',
          'webhook_delivery_id'      => 'delivery-uuid-001',
          'date_created'             => '2026-06-03T10:00:00Z',
          'event_context'            => [],
        ]),
        'expectedStatus' => 200,
      ],
      'empty body returns 400' => [
        'body'           => '',
        'expectedStatus' => 400,
      ],
      'missing event_type returns 400' => [
        'body'           => json_encode(['asset_id' => 'uuid-abc']),
        'expectedStatus' => 400,
      ],
      'missing asset_id returns 400' => [
        'body'           => json_encode([
          'event_type'               => self::EVENT_TYPE,
          'asset_id'                 => '',
          'webhook_configuration_id' => 'config-uuid-001',
          'webhook_delivery_id'      => 'delivery-uuid-001',
          'date_created'             => '2026-06-03T10:00:00Z',
          'event_context'            => [],
        ]),
        'expectedStatus' => 400,
      ],
      'ping returns 200' => [
        'body'           => json_encode(['event_type' => 'ping']),
        'expectedStatus' => 200,
      ],
    ];
  }

  /**
   * Tests webhook HTTP response codes for various payloads.
   *
   * @param string $body
   *   The raw JSON request body.
   * @param int $expectedStatus
   *   The expected HTTP response status code.
   *
   * @dataProvider webhookResponseProvider
   */
  #[DataProvider('webhookResponseProvider')]
  public function testWebhookResponse(string $body, int $expectedStatus): void {
    $this->assertSame($expectedStatus, $this->postWebhook($body));
  }

  /**
   * Tests that a valid payload without a signature header is rejected.
   */
  public function testUnsignedWebhookReturns403(): void {
    $this->assertSame(403, $this->postWebhook($this->buildPayload(), [], FALSE));
  }

  /**
   * Tests that a payload with an invalid signature is rejected.
   */
  public function testWrongSignatureReturns403(): void {
    $this->assertSame(403, $this->postWebhook($this->buildPayload(), [
      self::SIGNATURE_HEADER => str_repeat('0', 64),
    ], FALSE));
  }

  /**
   * Tests that a ping event returns 200 without adding items to the queue.
   */
  public function testPingReturns200WithoutQueuing(): void {
    $body   = json_encode(['event_type' => 'ping']);
    $before = \Drupal::queue(WebhookProcessor::QUEUE_NAME)->numberOfItems();
    $this->assertSame(200, $this->postWebhook($body));
    $this->assertSame($before, \Drupal::queue(WebhookProcessor::QUEUE_NAME)->numberOfItems());
  }

  /**
   * Tests that a queueable event is added to the processing queue.
   *
   * Asset_deleted and the other synchronous event types are handled inline in
   * WebhookReceiverController and never enqueued, so asset_created is used to
   * exercise the queue path.
   */
  public function testValidPayloadIsEnqueued(): void {
    $body = $this->buildPayload([
      'event_type'          => 'asset_created',
      'webhook_delivery_id' => 'unique-delivery-abc',
    ]);
    $queue = \Drupal::service('queue')->get(WebhookProcessor::QUEUE_NAME);
    $before = $queue->numberOfItems();
    $this->assertSame(200, $this->postWebhook($body));
    // Re-fetch the queue to get an updated count from the database.
    $queue = \Drupal::service('queue')->get(WebhookProcessor::QUEUE_NAME);
    $this->assertSame($before + 1, $queue->numberOfItems());
  }

}
