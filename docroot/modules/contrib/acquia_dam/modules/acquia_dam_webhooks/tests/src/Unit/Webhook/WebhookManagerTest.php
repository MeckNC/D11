<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Unit\Webhook;

use Drupal\acquia_dam\Exception\DamClientException;
use Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient;
use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\State\StateInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Psr\Log\LoggerInterface;

/**
 * Unit tests for WebhookManager.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Webhook\WebhookManager
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class WebhookManagerTest extends UnitTestCase {

  /**
   * The Acquia DAM Webhook Client service.
   *
   * @var \Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient
   */
  private AcquiaDamWebhookClient $webhookClient;

  /**
   * The config factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  private ConfigFactoryInterface $configFactory;

  /**
   * The Immutable config service.
   *
   * @var \Drupal\Core\Config\ImmutableConfig
   */
  private ImmutableConfig $config;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  private StateInterface $state;

  /**
   * The logger service.
   *
   * @var \Psr\Log\LoggerInterface
   */
  private LoggerInterface $logger;

  /**
   * The webhook manager service.
   *
   * @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager
   */

  /**
   * The webhook manager service.
   *
   * @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager
   */
  private WebhookManager $manager;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->webhookClient = $this->createMock(AcquiaDamWebhookClient::class);
    $this->configFactory = $this->createMock(ConfigFactoryInterface::class);
    $this->config        = $this->createMock(ImmutableConfig::class);
    $this->state         = $this->createMock(StateInterface::class);
    $this->logger        = $this->createMock(LoggerInterface::class);

    $this->configFactory->method('get')->with('acquia_dam_webhooks.settings')->willReturn($this->config);

    $this->manager = new class (
      $this->webhookClient, $this->configFactory, $this->state, $this->logger,
    ) extends WebhookManager {

      /**
       * Validate getDeliveryUrl returns the correct delivery URL.
       */
      public function getDeliveryUrl(): string {
        return 'https://example.com/webhook/receiver';
      }

    };
  }

  /**
   * Validate getOrCreateSecret generates a new secret when missing.
   */
  public function testGetOrCreateSecretGeneratesWhenMissing(): void {
    $this->state->method('get')->with(WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated')->willReturn(NULL);
    $this->state->expects($this->once())->method('set')->with(WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated', $this->matchesRegularExpression('/^[0-9a-f]{64}$/'));
    $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $this->manager->getOrCreateSecret('asset_updated'));
  }

  /**
   * Validate getOrCreateSecret returns existing without generating a new.
   */
  public function testGetOrCreateSecretReturnsExisting(): void {
    $existing = str_repeat('ab', 32);
    $this->state->method('get')->with(WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated')->willReturn($existing);
    $this->state->expects($this->never())->method('set');
    $this->assertSame($existing, $this->manager->getOrCreateSecret('asset_updated'));
  }

  /**
   * Validate register webhooks skips existing registered webhooks.
   */
  public function testRegisterSkipsExisting(): void {
    $stored = [
      'asset_created' => 'uuid-c',
      'asset_deleted' => 'uuid-d',
      'asset_expiration_date_updated' => 'uuid-edu',
      'asset_metadata_value_updated' => 'uuid-mv',
      'asset_release_date_updated' => 'uuid-rdu',
      'asset_version_added' => 'uuid-va',
    ];
    $this->config->method('get')->with('webhook_event_types')->willReturn($this->manager->getEventTypes());
    $this->state->method('get')->willReturnMap([[WebhookManager::STATE_KEY_IDS, [], $stored]]);
    // listWebhooks returns items that include all stored IDs
    // so they're "found".
    $this->webhookClient->method('listWebhooks')->willReturn([
      'items' => [
        [
          'webhook_configuration_id' => 'uuid-c',
          'event_type' => 'asset_created',
        ],
        [
          'webhook_configuration_id' => 'uuid-d',
          'event_type' => 'asset_deleted',
        ],
        [
          'webhook_configuration_id' => 'uuid-edu',
          'event_type' => 'asset_expiration_date_updated',
        ],
        [
          'webhook_configuration_id' => 'uuid-mv',
          'event_type' => 'asset_metadata_value_updated',
        ],
        [
          'webhook_configuration_id' => 'uuid-rdu',
          'event_type' => 'asset_release_date_updated',
        ],
        [
          'webhook_configuration_id' => 'uuid-va',
          'event_type' => 'asset_version_added',
        ],
      ],
    ]);
    $this->webhookClient->expects($this->never())->method('createWebhook');
    $result = $this->manager->register(FALSE);
    $this->assertSame($stored, $result);
  }

  /**
   * Validate force flag registers webhooks.
   */
  public function testRegisterForceReregisters(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_updated']);
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], ['asset_updated' => 'old-uuid']],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated', NULL, 'secret123'],
    ]);
    // listWebhooks returns empty so force path goes to createWebhook. The
    // create endpoint returns the ID under "id",
    // not "webhook_configuration_id".
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    // Force releases this site's stored webhook before creating a replacement.
    $this->webhookClient->expects($this->once())->method('deleteWebhook')->with('old-uuid');
    $this->webhookClient->expects($this->once())->method('createWebhook')->willReturn(['id' => 'new-uuid']);
    $this->state->expects($this->once())->method('set')->with(WebhookManager::STATE_KEY_IDS, ['asset_updated' => 'new-uuid']);
    $this->assertSame(['asset_updated' => 'new-uuid'], $this->manager->register(TRUE));
    $this->assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Tests that register() never claims another site's webhook.
   *
   * In a multisite setup every site shares the same DAM account and remote
   * webhooks cannot be attributed to a site (the list API does not return the
   * delivery URL). A configuration not stored in this site's State must not be
   * claimed or deleted — a new webhook is created instead.
   */
  public function testRegisterDoesNotClaimAnotherSitesWebhook(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_updated']);
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], []],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated', NULL, 'secret123'],
    ]);
    // DAM already has a webhook for this event type, but it is not stored in
    // this site's State — it belongs to another site.
    $this->webhookClient->method('listWebhooks')->willReturn([
      'items' => [
        [
          'webhook_configuration_id' => 'other-site-uuid',
          'event_type' => 'asset_updated',
          'created_date' => '2026-01-01T00:00:00Z',
        ],
      ],
    ]);
    $this->webhookClient->expects($this->never())->method('deleteWebhook');
    $this->webhookClient->expects($this->once())->method('createWebhook')->willReturn(['id' => 'our-uuid']);
    $this->state->expects($this->once())->method('set')->with(WebhookManager::STATE_KEY_IDS, ['asset_updated' => 'our-uuid']);
    $this->assertSame(['asset_updated' => 'our-uuid'], $this->manager->register());
    $this->assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Validate syncFromDam method.
   *
   * Tests that syncFromDam() repairs a missing stored webhook by creating a
   * new one instead of claiming an unowned remote configuration.
   */
  public function testSyncFromDamDoesNotClaimOrDeleteUnowned(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_updated']);
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], []],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_updated', NULL, 'secret123'],
    ]);
    // Another site owns the only remote webhook for this event type.
    $this->webhookClient->method('listWebhooks')->willReturn([
      'items' => [
        [
          'webhook_configuration_id' => 'other-site-uuid',
          'event_type' => 'asset_updated',
          'created_date' => '2026-01-01T00:00:00Z',
        ],
      ],
    ]);
    $this->webhookClient->expects($this->never())->method('deleteWebhook');
    $this->webhookClient->expects($this->once())->method('createWebhook')->willReturn(['id' => 'our-uuid']);
    $this->state->expects($this->once())->method('set')->with(WebhookManager::STATE_KEY_IDS, ['asset_updated' => 'our-uuid']);

    $summary = $this->manager->syncFromDam();

    self::assertSame(['asset_updated'], $summary['repaired']);
    self::assertSame([], $summary['failed']);
    self::assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Tests that register() records the ID returned by the create endpoint.
   *
   * The DAM create endpoint returns the configuration ID under "id", not
   * "webhook_configuration_id" — regression guard for the orphaned-config bug.
   */
  public function testRegisterRecordsIdFromCreateResponse(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_created']);
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], []],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_created', NULL, 'secret123'],
    ]);
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    $this->webhookClient->expects($this->once())->method('createWebhook')->willReturn(['id' => 'created-uuid']);
    $this->state->expects($this->once())->method('set')->with(WebhookManager::STATE_KEY_IDS, ['asset_created' => 'created-uuid']);
    $this->assertSame(['asset_created' => 'created-uuid'], $this->manager->register());
  }

  /**
   * Tests that register() reports per-type failures via getLastErrors().
   */
  public function testRegisterReportsPerTypeErrors(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_deleted']);
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], []],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_deleted', NULL, 'secret123'],
    ]);
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    $this->webhookClient->expects($this->once())
      ->method('createWebhook')
      ->willThrowException(new DamClientException('Cap limit reached.'));
    $this->assertSame([], $this->manager->register());
    $this->assertSame(['asset_deleted' => 'Cap limit reached.'], $this->manager->getLastErrors());
  }

  /**
   * Tests that register() does nothing when no event types are configured.
   *
   * The install default is an empty array (not NULL) so the EVENT_TYPES
   * fallback must not kick in — nothing may be created until the admin
   * selects types in the settings form.
   */
  public function testRegisterNoOpWhenNoTypesConfigured(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn([]);
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn([]);
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    $this->webhookClient->expects($this->never())->method('createWebhook');
    $this->assertSame([], $this->manager->register());
    $this->assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Tests that syncFromDam() is a no-op when no event types are configured.
   */
  public function testSyncFromDamNoOpWhenNoTypesConfigured(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn([]);
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn([]);
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    $this->webhookClient->expects($this->never())->method('createWebhook');
    $this->assertSame(['ok' => [], 'repaired' => [], 'failed' => []], $this->manager->syncFromDam());
    $this->assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Tests that deregisterAll deletes all stored webhooks and clears the state.
   */
  public function testDeregisterAllDeletesAndClearsState(): void {
    $stored = ['asset_created' => 'uuid-c', 'asset_deleted' => 'uuid-d', 'asset_updated' => 'uuid-u'];
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn($stored);
    $this->webhookClient->expects($this->exactly(3))->method('deleteWebhook');
    // 1 for STATE_KEY_IDS + 6 for each EVENT_TYPES secret = 7 total.
    $this->state->expects($this->exactly(7))->method('delete');
    $this->manager->deregisterAll();
  }

  /**
   * Tests that deregisterAll() is a no-op when no webhooks are stored.
   */
  public function testDeregisterAllNoOpWhenEmpty(): void {
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn([]);
    $this->webhookClient->expects($this->never())->method('deleteWebhook');
    $this->manager->deregisterAll();
  }

  /**
   * Tests that syncFromDam() reports all registered event types as OK.
   */
  public function testSyncFromDamReportsOkWhenAllPresent(): void {
    $stored = [
      'asset_created' => 'uuid-c',
      'asset_deleted' => 'uuid-d',
      'asset_expiration_date_updated' => 'uuid-edu',
      'asset_metadata_value_updated' => 'uuid-mv',
      'asset_release_date_updated' => 'uuid-rdu',
      'asset_version_added' => 'uuid-va',
    ];
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn($stored);
    $this->webhookClient->method('listWebhooks')->willReturn([
      'items' => [
      ['webhook_configuration_id' => 'uuid-c', 'event_type' => 'asset_created'],
      ['webhook_configuration_id' => 'uuid-d', 'event_type' => 'asset_deleted'],
      ['webhook_configuration_id' => 'uuid-edu', 'event_type' => 'asset_expiration_date_updated'],
      ['webhook_configuration_id' => 'uuid-mv', 'event_type' => 'asset_metadata_value_updated'],
      ['webhook_configuration_id' => 'uuid-rdu', 'event_type' => 'asset_release_date_updated'],
      ['webhook_configuration_id' => 'uuid-va', 'event_type' => 'asset_version_added'],
      ],
    ]);
    $summary = $this->manager->syncFromDam();
    $this->assertEqualsCanonicalizing($this->manager->getEventTypes(), $summary['ok']);
    $this->assertEmpty($summary['repaired']);
    $this->assertEmpty($summary['failed']);
  }

  /**
   * Tests that syncFromDam() leaves unowned duplicate configurations alone.
   *
   * Even when DAM holds multiple webhooks for an event type, only this site's
   * stored configuration is trusted. Other configurations are not deleted —
   * they may belong to another site sharing the DAM account.
   */
  public function testSyncFromDamDoesNotDeleteUnownedDuplicates(): void {
    $this->config->method('get')->with('webhook_event_types')->willReturn(['asset_updated']);
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn(['asset_updated' => 'our-uuid']);
    $this->webhookClient->method('listWebhooks')->willReturn([
      'items' => [
      ['webhook_configuration_id' => 'our-uuid', 'event_type' => 'asset_updated'],
      ['webhook_configuration_id' => 'other-site-uuid', 'event_type' => 'asset_updated'],
      ],
    ]);
    $this->webhookClient->expects($this->never())->method('deleteWebhook');
    $this->webhookClient->expects($this->never())->method('createWebhook');

    $summary = $this->manager->syncFromDam();

    self::assertSame(['asset_updated'], $summary['ok']);
    self::assertSame([], $summary['repaired']);
    self::assertSame([], $summary['failed']);
  }

  /**
   * Tests that syncFromDam() repairs missing webhooks.
   */
  public function testSyncFromDamRepairsMissing(): void {
    $this->state->method('get')->willReturnMap([
      [WebhookManager::STATE_KEY_IDS, [], ['asset_version_added' => 'stale-uuid']],
      [WebhookManager::STATE_KEY_SECRET_PREFIX . 'asset_version_added', NULL, 'secret'],
    ]);
    $this->webhookClient->method('listWebhooks')->willReturn(['items' => []]);
    $this->webhookClient->expects($this->atLeastOnce())->method('createWebhook')->willReturn(['id' => 'new-uuid']);
    $summary = $this->manager->syncFromDam();
    $this->assertNotEmpty($summary['repaired']);
    $this->assertSame([], $this->manager->getLastErrors());
  }

  /**
   * Tests that getStoredWebhookIds() returns the stored webhook IDs.
   */
  public function testGetStoredWebhookIds(): void {
    $stored = ['asset_version_added' => 'some-uuid'];
    $this->state->method('get')->with(WebhookManager::STATE_KEY_IDS, [])->willReturn($stored);
    $this->assertSame($stored, $this->manager->getStoredWebhookIds());
  }

  /**
   * Tests that grtEventTypes() returns all supported events.
   */
  public function testGetEventTypesReturnsAllSupportedTypes(): void {
    $expected = [
      'asset_created',
      'asset_deleted',
      'asset_expiration_date_updated',
      'asset_metadata_value_updated',
      'asset_release_date_updated',
      'asset_version_added',
    ];
    $this->assertSame($expected, $this->manager->getEventTypes());
  }

  /**
   * Tests that getEssentialEventType() return essential webhooks events.
   */
  public function testGetEssentialEventTypesReturnsInlineExistingEventTypes(): void {
    $expected = [
      'asset_deleted',
      'asset_metadata_value_updated',
      'asset_version_added',
    ];
    $this->assertSame($expected, $this->manager->getEssentialEventTypes());
  }

  /**
   * Tests that getOptionalEventTypes() returns optional webhooks events.
   */
  public function testGetOptionalEventTypesReturnsCreatedAndDateEvents(): void {
    $expected = [
      'asset_created',
      'asset_expiration_date_updated',
      'asset_release_date_updated',
    ];
    $this->assertSame($expected, $this->manager->getOptionalEventTypes());
  }

}
