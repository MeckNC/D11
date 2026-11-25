<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Webhook;

use Drupal\acquia_dam\Exception\DamClientException;
use Drupal\acquia_dam\Exception\DamConnectException;
use Drupal\acquia_dam\Exception\DamServerException;
use Drupal\acquia_dam_webhooks\Client\AcquiaDamWebhookClient;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\Url;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates webhook registration with the Acquia DAM API.
 */
class WebhookManager {

  /**
   * State key holding registered webhook IDs keyed by event type.
   */
  const STATE_KEY_IDS = 'acquia_dam_webhooks.webhook_ids';

  /**
   * State key prefix for per-event-type HMAC secrets.
   */
  const STATE_KEY_SECRET_PREFIX = 'acquia_dam_webhooks.webhook_secret.';

  /**
   * All supported DAM event types.
   *
   * @var string[]
   */
  private const EVENT_TYPES = [
    'asset_created',
    'asset_deleted',
    'asset_expiration_date_updated',
    'asset_metadata_value_updated',
    'asset_release_date_updated',
    'asset_version_added',
  ];

  /**
   * Essential event types — directly affect content already in Drupal.
   *
   * Registered by default. Customers are strongly recommended to keep all
   * three enabled. Each is processed synchronously inline by the receiver.
   *
   * @var string[]
   */
  private const EVENT_TYPES_ESSENTIAL = [
    'asset_deleted',
    'asset_metadata_value_updated',
    'asset_version_added',
  ];

  /**
   * Optional event types — require an explicit opt-in decision.
   *
   * Two distinct behaviours live here:
   * - asset_release_date_updated and asset_expiration_date_updated are
   *   low-volume events affecting existing media. They are opt-in because the
   *   parent module's cron polling already reflects release/expiration changes
   *   (and cron must run for time-based expiry regardless); enabling them only
   *   reduces latency from "next cron run" to "seconds". When enabled they are
   *   processed synchronously inline, exactly like the essential events.
   * - asset_created fires for every upload in the DAM account and is processed
   *   via the background queue with configurable filtering. Most customers
   *   prefer editorial control over what enters Drupal rather than auto-pulling
   *   every new asset.
   *
   * @var string[]
   */
  private const EVENT_TYPES_OPTIONAL = [
    'asset_created',
    'asset_expiration_date_updated',
    'asset_release_date_updated',
  ];

  /**
   * Per-event-type registration failures from the most recent call.
   *
   * @var array<string, string>
   */
  private array $lastErrors = [];

  /**
   * Constructs a WebhookManager.
   */
  public function __construct(
    private readonly AcquiaDamWebhookClient $webhookClient,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly StateInterface $state,
    private readonly LoggerInterface $logger,
  ) {}

  /**
   * Registers one webhook per enabled event type for this site.
   *
   * Registration is per-site: in a multisite setup every site shares the same
   * DAM account, so remote webhooks cannot be attributed to a site (the list
   * API does not return the delivery URL). A webhook is only ever reused when
   * its configuration ID is stored in this site's State; any configuration not
   * stored here is treated as belonging to another site and is never claimed
   * or deleted.
   *
   * 1. If a stored ID for the event type is still alive in DAM → keep it
   *   (unless forced).
   * 2. When forcing, the stored webhook is deleted first to free a slot
   *   against the DAM 10-configuration cap.
   * 3. Otherwise a new webhook is created for this site's delivery URL.
   */
  public function register(bool $force = FALSE): array {
    $this->lastErrors = [];

    $config       = $this->configFactory->get('acquia_dam_webhooks.settings');
    $event_types  = $config->get('webhook_event_types') ?? self::EVENT_TYPES_ESSENTIAL;
    $delivery_url = $this->getDeliveryUrl();
    $stored_ids   = $this->state->get(self::STATE_KEY_IDS, []);
    $registered   = [];

    // Fetch the full list once upfront so we avoid repeated API calls.
    $remote_by_type = $this->fetchRemoteByEventType();

    foreach ($event_types as $event_type) {
      // 1. Stored ID still present in DAM — nothing to do (unless forced).
      if (!$force
          && !empty($stored_ids[$event_type])
          && $this->idExistsInRemote($stored_ids[$event_type], $remote_by_type)) {
        $this->logger->info('Webhook for "@type" already registered (ID: @id). Skipping.', [
          '@type' => $event_type,
          '@id'   => $stored_ids[$event_type],
        ]);
        $registered[$event_type] = $stored_ids[$event_type];
        continue;
      }

      // 2. Forcing — release the slot occupied by this site's stored webhook
      //    before creating a replacement, so the cap is never exceeded.
      if ($force && !empty($stored_ids[$event_type])) {
        try {
          $this->webhookClient->deleteWebhook($stored_ids[$event_type]);
          $this->logger->info('Deleted existing DAM webhook for "@type" (ID: @id) before re-registering.', [
            '@type' => $event_type,
            '@id'   => $stored_ids[$event_type],
          ]);
        }
        catch (DamClientException | DamServerException | DamConnectException $e) {
          $this->logger->warning('Could not delete webhook @id for "@type" before re-registering: @msg', [
            '@id'   => $stored_ids[$event_type],
            '@type' => $event_type,
            '@msg'  => $e->getMessage(),
          ]);
        }
        unset($stored_ids[$event_type]);
      }

      // 3. No stored webhook for this site — create a new one.
      try {
        $secret     = $this->getOrCreateSecret($event_type);
        $result     = $this->webhookClient->createWebhook($event_type, $delivery_url, $secret);
        $webhook_id = $result['webhook_configuration_id'] ?? $result['id'] ?? NULL;

        if (!$webhook_id) {
          $this->lastErrors[$event_type] = 'DAM API did not return a webhook ID. Response: ' . json_encode($result);
          $this->logger->error(
            'DAM API did not return a webhook_configuration_id for "@type". Response: @response',
            ['@type' => $event_type, '@response' => json_encode($result)],
          );
          continue;
        }

        $stored_ids[$event_type] = $webhook_id;
        $registered[$event_type] = $webhook_id;

        $this->logger->info('Created new DAM webhook for "@type" (ID: @id).', [
          '@type' => $event_type,
          '@id'   => $webhook_id,
        ]);
      }
      catch (DamClientException | DamServerException | DamConnectException $e) {
        $this->lastErrors[$event_type] = $e->getMessage();
        $this->logger->error('Failed to register DAM webhook for "@type": @msg', [
          '@type' => $event_type,
          '@msg'  => $e->getMessage(),
        ]);
      }
    }

    $this->state->set(self::STATE_KEY_IDS, $stored_ids);
    return $registered;
  }

  /**
   * Deregisters all webhooks from DAM and clears stored State.
   */
  public function deregisterAll(): void {
    $stored_ids = $this->state->get(self::STATE_KEY_IDS, []);

    if (empty($stored_ids)) {
      $this->logger->info('No registered DAM webhooks to deregister.');
      return;
    }

    foreach ($stored_ids as $event_type => $webhook_id) {
      try {
        $this->webhookClient->deleteWebhook($webhook_id);
        $this->logger->info('Deleted DAM webhook for "@type" (ID: @id).', [
          '@type' => $event_type,
          '@id'   => $webhook_id,
        ]);
      }
      catch (DamClientException | DamServerException | DamConnectException $e) {
        $this->logger->warning('Could not delete DAM webhook @id for "@type": @msg.', [
          '@id'   => $webhook_id,
          '@type' => $event_type,
          '@msg'  => $e->getMessage(),
        ]);
      }
    }

    $this->state->delete(self::STATE_KEY_IDS);
    foreach (self::EVENT_TYPES as $event_type) {
      $this->state->delete(self::STATE_KEY_SECRET_PREFIX . $event_type);
    }
  }

  /**
   * Reconciles stored webhook IDs with what is registered in DAM.
   *
   * Multisite-safe: remote configurations that are not stored in this site's
   * State belong to another site and are never claimed or deleted. A stored ID
   * that vanished from DAM is replaced by creating a new webhook for this
   * site's delivery URL.
   */
  public function syncFromDam(): array {
    $this->lastErrors = [];

    $stored_ids = $this->state->get(self::STATE_KEY_IDS, []);
    $summary    = ['ok' => [], 'repaired' => [], 'failed' => []];

    try {
      $remote_by_type = $this->fetchRemoteByEventType();
    }
    catch (DamClientException | DamServerException | DamConnectException $e) {
      $this->logger->error('Webhook sync: failed to list webhooks from DAM: @msg', [
        '@msg' => $e->getMessage(),
      ]);
      return $summary;
    }

    $delivery_url = $this->getDeliveryUrl();

    // Only sync the event types selected in config — respect user's choice.
    $config      = $this->configFactory->get('acquia_dam_webhooks.settings');
    $event_types = $config->get('webhook_event_types') ?? self::EVENT_TYPES;

    foreach ($event_types as $event_type) {
      $stored_id = $stored_ids[$event_type] ?? NULL;

      // Stored ID still alive in DAM — all good.
      if ($stored_id && $this->idExistsInRemote($stored_id, $remote_by_type)) {
        $summary['ok'][] = $event_type;
        continue;
      }

      // No webhook for this site's stored ID — create a new one. Existing
      // remote configurations are never claimed: they may belong to another
      // site sharing this DAM account.
      $this->logger->warning('Webhook for "@type" (stored ID: @id) not found in DAM. Re-registering.', [
        '@type' => $event_type,
        '@id'   => $stored_id ?? 'none',
      ]);

      try {
        $result = $this->webhookClient->createWebhook(
          $event_type,
          $delivery_url,
          $this->getOrCreateSecret($event_type),
        );
        $new_id = $result['webhook_configuration_id'] ?? $result['id'] ?? NULL;

        if ($new_id) {
          $stored_ids[$event_type] = $new_id;
          $summary['repaired'][]   = $event_type;
          $this->logger->info('Sync: created new webhook for "@type" (ID: @id).', [
            '@type' => $event_type,
            '@id'   => $new_id,
          ]);
        }
        else {
          $this->lastErrors[$event_type] = 'DAM API did not return a webhook ID. Response: ' . json_encode($result);
          $summary['failed'][] = $event_type;
        }
      }
      catch (DamClientException | DamServerException | DamConnectException $e) {
        $this->lastErrors[$event_type] = $e->getMessage();
        $this->logger->error('Sync: failed to re-register webhook for "@type": @msg', [
          '@type' => $event_type,
          '@msg'  => $e->getMessage(),
        ]);
        $summary['failed'][] = $event_type;
      }
    }

    $this->state->set(self::STATE_KEY_IDS, $stored_ids);
    return $summary;
  }

  /**
   * Pings each registered webhook to verify the delivery URL is reachable.
   */
  public function pingAll(): array {
    $stored_ids = $this->state->get(self::STATE_KEY_IDS, []);
    $results    = [];

    foreach ($stored_ids as $event_type => $webhook_id) {
      try {
        $results[$event_type] = $this->webhookClient->pingWebhook($webhook_id);
      }
      catch (DamClientException | DamServerException | DamConnectException $e) {
        $this->logger->warning('Ping failed for "@type" (ID: @id): @msg', [
          '@type' => $event_type,
          '@id'   => $webhook_id,
          '@msg'  => $e->getMessage(),
        ]);
        $results[$event_type] = FALSE;
      }
    }

    return $results;
  }

  /**
   * Returns stored webhook IDs keyed by event type.
   */
  public function getStoredWebhookIds(): array {
    return $this->state->get(self::STATE_KEY_IDS, []);
  }

  /**
   * Returns all supported DAM event types.
   *
   * @return string[]
   *   All supported event type machine names.
   */
  public function getEventTypes(): array {
    return self::EVENT_TYPES;
  }

  /**
   * Returns the essential event types.
   *
   * @return string[]
   *   The essential event type machine names.
   */
  public function getEssentialEventTypes(): array {
    return self::EVENT_TYPES_ESSENTIAL;
  }

  /**
   * Returns the optional event types.
   *
   * @return string[]
   *   The optional event type machine names.
   */
  public function getOptionalEventTypes(): array {
    return self::EVENT_TYPES_OPTIONAL;
  }

  /**
   * Returns per-event-type failure reasons from the most recent call.
   *
   * @return array<string, string>
   *   Keyed by event type, value is the failure message.
   */
  public function getLastErrors(): array {
    return $this->lastErrors;
  }

  /**
   * Builds the fully qualified public URL for the webhook receiver endpoint.
   */
  public function getDeliveryUrl(): string {
    return Url::fromRoute('acquia_dam_webhooks.webhook_receiver', [], ['absolute' => TRUE])->toString();
  }

  /**
   * Returns the HMAC secret for an event type, generating one if needed.
   */
  public function getOrCreateSecret(string $event_type): string {
    $key    = self::STATE_KEY_SECRET_PREFIX . $event_type;
    $secret = $this->state->get($key);

    if (empty($secret)) {
      $secret = bin2hex(random_bytes(32));
      $this->state->set($key, $secret);
    }

    return $secret;
  }

  /**
   * Rotates secrets and re-registers all webhooks with the new secrets.
   */
  public function rotateAndReregister(): void {
    foreach (self::EVENT_TYPES as $event_type) {
      $this->state->delete(self::STATE_KEY_SECRET_PREFIX . $event_type);
    }
    $this->state->delete(self::STATE_KEY_IDS);
    $this->register();
  }

  /**
   * Lists all remote webhook configurations grouped by event type.
   *
   * Items within each group are sorted newest-first (by created_date desc).
   *
   * @return array<string, array<int, array<string, mixed>>>
   *   Keyed by event_type, each value is an array of webhook item arrays.
   */
  private function fetchRemoteByEventType(): array {
    $remote  = $this->webhookClient->listWebhooks();
    $items   = $remote['items'] ?? [];
    $by_type = [];

    foreach ($items as $item) {
      $event_type = $item['event_type'] ?? NULL;
      $id         = $item['webhook_configuration_id'] ?? NULL;

      if (!$event_type || !$id) {
        continue;
      }

      $by_type[$event_type][] = $item;
    }

    foreach ($by_type as &$group) {
      usort($group, static function (array $a, array $b): int {
        return strcmp($b['created_date'] ?? '', $a['created_date'] ?? '');
      });
    }

    return $by_type;
  }

  /**
   * Returns TRUE if the given ID is present in any group of the remote map.
   */
  private function idExistsInRemote(string $id, array $remote_by_type): bool {
    foreach ($remote_by_type as $items) {
      foreach ($items as $item) {
        if (($item['webhook_configuration_id'] ?? NULL) === $id) {
          return TRUE;
        }
      }
    }
    return FALSE;
  }

}
