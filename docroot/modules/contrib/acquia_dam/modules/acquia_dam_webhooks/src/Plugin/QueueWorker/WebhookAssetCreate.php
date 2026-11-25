<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Plugin\QueueWorker;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Service\AssetMediaImportService;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Processes inbound Acquia DAM webhook events.
 *
 * Note: asset_deleted, asset_expiration_date_updated,
 * asset_metadata_value_updated, asset_release_date_updated and
 * asset_version_added are handled synchronously in WebhookReceiverController
 * and will never be enqueued here. This worker handles asset_created only.
 *
 * @QueueWorker(
 *   id = "acquia_dam_webhook_asset_create",
 *   title = @Translation("Acquia DAM Webhook Asset Creator"),
 *   cron = {"time" = 30}
 * )
 */
#[QueueWorker(
  id: "acquia_dam_webhook_asset_create",
  title: new TranslatableMarkup("Acquia DAM Webhook Asset Creator"),
  cron: ["time" => 30],
)]
class WebhookAssetCreate extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  use StringTranslationTrait;

  const DELIVERY_ID_KV_COLLECTION = 'acquia_dam_webhooks.webhook_delivery_ids';
  const DELIVERY_ID_TTL = 86400;

  /**
   * Constructs a WebhookAssetCreate instance.
   *
   * @param array $configuration
   *   Plugin configuration array.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Logger\LoggerChannelInterface $logger
   *   Logger channel for the webhooks submodule.
   * @param \Drupal\Core\KeyValueStore\KeyValueExpirableFactoryInterface $keyValueExpirableFactory
   *   Expirable key-value factory used for delivery-ID deduplication.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory for reading webhook import settings.
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $clientFactory
   *   DAM client factory for fetching full asset data.
   * @param \Drupal\acquia_dam\Service\AssetMediaImportService $assetMediaImportService
   *   Shared service for checking and creating media entities.
   */
  public function __construct(
    array $configuration,
    string $plugin_id,
    mixed $plugin_definition,
    private readonly LoggerChannelInterface $logger,
    private readonly KeyValueExpirableFactoryInterface $keyValueExpirableFactory,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly AssetMediaImportService $assetMediaImportService,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('logger.factory')->get('acquia_dam_webhooks'),
      $container->get('keyvalue.expirable'),
      $container->get('config.factory'),
      $container->get('acquia_dam.client.factory'),
      $container->get('acquia_dam.asset_media_import'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data): void {
    $event_type  = $data['event_type'] ?? NULL;
    $asset_id    = $data['asset_id'] ?? NULL;
    $delivery_id = $data['webhook_delivery_id'] ?? NULL;

    if (!$event_type || !$asset_id) {
      $this->logger->warning('Webhook queue item missing event_type or asset_id. Discarding. Data: @data', ['@data' => json_encode($data)]);
      return;
    }

    if ($delivery_id && $this->isDuplicateDelivery($delivery_id)) {
      $this->logger->info('Duplicate delivery @id for "@type" / @asset discarded.', [
        '@id' => $delivery_id,
        '@type' => $event_type,
        '@asset' => $asset_id,
      ]);
      return;
    }

    $this->logger->info('Processing webhook "@type" for asset @id (delivery: @delivery).', [
      '@type' => $event_type,
      '@id' => $asset_id,
      '@delivery' => $delivery_id ?? 'unknown',
    ]);

    if ($event_type === 'asset_created') {
      $this->processAssetCreated($asset_id);
    }
    else {
      $this->logger->notice('Unrecognised webhook event type "@type" for @id. Ignoring.', [
        '@type' => $event_type,
        '@id' => $asset_id,
      ]);
    }

    if ($delivery_id) {
      $this->markDeliveryIdSeen($delivery_id);
    }
  }

  /**
   * Helper method to handles asset_created events.
   *
   * Creates a Drupal media entity when configured to do so via allow-all
   * or asset-group filtering.
   *
   * Three branches (evaluated in order):
   *  1. webhook_asset_created_allow_all = TRUE  → import unconditionally.
   *  2. webhook_asset_created_groups configured → import only when the asset
   *     belongs to a configured group (matched by name).
   *  3. No config → log + no-op (backward compat).
   *
   * @param string $asset_id
   *   The DAM asset UUID.
   */
  private function processAssetCreated(string $asset_id): void {
    $config    = $this->configFactory->get('acquia_dam_webhooks.settings');
    $allow_all = (bool) $config->get('webhook_asset_created_allow_all');
    $groups    = (array) ($config->get('webhook_asset_created_groups') ?? []);

    if (!$allow_all && empty($groups)) {
      $this->logger->info('asset_created for @id: no import config. Skipping.', ['@id' => $asset_id]);
      return;
    }

    // Fetch full asset data — required for availability check, bundle
    // resolution, and (for grouped path) asset group membership.
    $asset_data = $this->clientFactory->getSiteClient()->getAsset($asset_id);

    if (empty($asset_data)) {
      $this->logger->warning('asset_created for @id: asset not found in DAM (may have been deleted). Skipping.', ['@id' => $asset_id]);
      return;
    }

    // Determine which media bundles are allowed for this asset.
    $bundles = [];

    if (!$allow_all) {
      // Find the matching configured group by comparing the asset's
      // security.asset_groups (array of group names) against stored names.
      $asset_group_names = $asset_data['security']['asset_groups'] ?? [];
      $matched_group     = NULL;

      foreach ($groups as $group_config) {
        $stored_name = $group_config['name'] ?? '';
        if (in_array($stored_name, $asset_group_names, TRUE)) {
          $matched_group = $group_config;
          break;
        }
      }

      if ($matched_group === NULL) {
        $this->logger->info('asset_created for @id: no matching asset group. Skipping.', ['@id' => $asset_id]);
        return;
      }

      $bundles = array_filter((array) ($matched_group['media_types'] ?? []));
    }

    // Delegate availability check, deduplication, and bundle resolution.
    $item = $this->assetMediaImportService->prepareImportItem($asset_data, $bundles);

    // Skip when the import service returned nothing (unavailable, already
    // imported, or no matching bundle), or when the resolved bundle is not
    // among the group's allowed media types. The resolver can fall back to the
    // generic media type, which would otherwise bypass the group's media_type
    // restriction. An empty $bundles means "all types allowed" (allow-all,
    // or a group with no media_type restriction),
    // so the second check is a no-op then.
    if ($item === NULL ||
      (!empty($bundles) && !in_array($item['target_bundle'], $bundles, TRUE))) {
      return;
    }

    $media_entity = $this->assetMediaImportService->createMediaEntity($item);
    $this->logger->info('asset_created for @id: imported as media entity @mid.', [
      '@id'  => $asset_id,
      '@mid' => $media_entity->id(),
    ]);
  }

  /**
   * Returns TRUE if this delivery ID has already been processed.
   *
   * Protects against DAM retrying the same HTTP POST after a timeout.
   * The controller enqueues every incoming delivery without checking IDs,
   * so a retry creates a second queue item; this guard discards it early.
   *
   * @param string $delivery_id
   *   The unique delivery UUID from the webhook payload.
   *
   * @return bool
   *   TRUE if the delivery was already seen within the TTL window.
   */
  private function isDuplicateDelivery(string $delivery_id): bool {
    return $this->keyValueExpirableFactory->get(self::DELIVERY_ID_KV_COLLECTION)->has($delivery_id);
  }

  /**
   * Records a delivery ID as seen so subsequent retries are discarded.
   *
   * The TTL is DELIVERY_ID_TTL seconds (default 24 h), which covers the
   * typical DAM retry window.
   *
   * @param string $delivery_id
   *   The unique delivery UUID from the webhook payload.
   */
  private function markDeliveryIdSeen(string $delivery_id): void {
    $this->keyValueExpirableFactory->get(self::DELIVERY_ID_KV_COLLECTION)->setWithExpire($delivery_id, TRUE, self::DELIVERY_ID_TTL);
  }

}
