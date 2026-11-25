<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Client;

use Drupal\acquia_dam\Client\AcquiaDamClientFactory;
use Drupal\acquia_dam\Exception\DamExceptionHandler;
use Drupal\Component\Serialization\Json;

/**
 * Provides webhook-specific API calls against the Acquia DAM v2 webhook API.
 *
 * Webhook methods are intentionally owned by the acquia_dam_webhooks submodule
 * so the parent acquia_dam module stays free of webhook concerns. HTTP
 * transport is delegated to the site-level AcquiaDamClient supplied by the
 * parent factory; exception translation is handled by the shared
 * DamExceptionHandler service.
 */
class AcquiaDamWebhookClient {

  /**
   * DAM v2 API endpoint for webhook configurations.
   */
  private const WEBHOOKS_ENDPOINT = '/v2/webhooks/configurations';

  /**
   * Maximum number of webhook configurations returned per list request.
   *
   * The DAM list API caps the "limit" query parameter at 10, so listings must
   * be fetched page-by-page using "offset" until the total count is reached.
   */
  private const LIST_PAGE_SIZE = 10;

  /**
   * Constructs an AcquiaDamWebhookClient.
   *
   * @param \Drupal\acquia_dam\Client\AcquiaDamClientFactory $clientFactory
   *   The DAM client factory (provides authenticated Guzzle client).
   * @param \Drupal\acquia_dam\Exception\DamExceptionHandler $exceptionHandler
   *   Translates Guzzle exceptions into typed DAM exceptions.
   */
  public function __construct(
    private readonly AcquiaDamClientFactory $clientFactory,
    private readonly DamExceptionHandler $exceptionHandler,
  ) {}

  /**
   * Creates a webhook configuration in Acquia DAM.
   *
   * @param string $event_type
   *   DAM event type (e.g. asset_created, asset_deleted).
   * @param string $delivery_url
   *   Fully-qualified public URL of the Drupal receiver endpoint.
   * @param string $secret_key
   *   HMAC-SHA256 shared secret for payload signing.
   *
   * @return array
   *   Response body containing 'webhook_configuration_id'.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function createWebhook(string $event_type, string $delivery_url, string $secret_key): array {
    try {
      $response = $this->clientFactory->getSiteClient()->post(self::WEBHOOKS_ENDPOINT, [
        'json' => [
          'event_type'   => $event_type,
          'delivery_url' => $delivery_url,
          'secret_key'   => $secret_key,
        ],
      ]);
      $result = Json::decode((string) $response->getBody()) ?? [];

      // The DAM create endpoint returns the configuration ID under "id",
      // whereas the list/get endpoints use "webhook_configuration_id".
      // Normalize so callers can rely on a single key.
      if (!isset($result['webhook_configuration_id']) && isset($result['id'])) {
        $result['webhook_configuration_id'] = $result['id'];
      }

      return $result;
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

  /**
   * Lists all registered webhook configurations.
   *
   * The DAM list API caps "limit" at LIST_PAGE_SIZE per request, so this
   * method pages through the full result set using "offset" until the total
   * count reported by the API has been reached. Pagination stops early (after
   * a short or empty page) when the API omits "total_count".
   *
   * @return array
   *   The aggregated list response keyed by 'items' (all configurations),
   *   'total_count', 'limit' and the final 'offset'.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function listWebhooks(): array {
    try {
      $items       = [];
      $offset      = 0;
      $total_count = NULL;

      while (TRUE) {
        $response   = $this->clientFactory->getSiteClient()->get(
          self::WEBHOOKS_ENDPOINT . '?limit=' . self::LIST_PAGE_SIZE . '&offset=' . $offset,
        );
        $page       = Json::decode((string) $response->getBody()) ?? [];
        $page_items = $page['items'] ?? [];
        $items      = array_merge($items, $page_items);

        $total_count = $page['total_count'] ?? $total_count;

        $fetched = count($page_items);
        $offset += $fetched;

        // Stop once the full result set has been collected.
        if ($total_count !== NULL && $offset >= $total_count) {
          break;
        }
        // Fallback for APIs that omit "total_count": a page that returned
        // fewer items than requested is the last page.
        if ($fetched < self::LIST_PAGE_SIZE) {
          break;
        }
      }

      return [
        'items'       => $items,
        'total_count' => $total_count,
        'limit'       => self::LIST_PAGE_SIZE,
        'offset'      => $offset,
      ];
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

  /**
   * Retrieves a single webhook configuration.
   *
   * @param string $webhook_configuration_id
   *   The webhook configuration UUID.
   *
   * @return array
   *   The webhook configuration data.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function getWebhook(string $webhook_configuration_id): array {
    try {
      $response = $this->clientFactory->getSiteClient()->get(self::WEBHOOKS_ENDPOINT . '/' . $webhook_configuration_id);
      return Json::decode((string) $response->getBody()) ?? [];
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

  /**
   * Updates an existing webhook configuration.
   *
   * @param string $webhook_configuration_id
   *   The webhook configuration UUID.
   * @param array $data
   *   Fields to update (e.g. delivery_url, secret_key, event_type).
   *
   * @return array
   *   The updated webhook configuration data.
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function updateWebhook(string $webhook_configuration_id, array $data): array {
    try {
      $response = $this->clientFactory->getSiteClient()->put(self::WEBHOOKS_ENDPOINT . '/' . $webhook_configuration_id, [
        'json' => $data,
      ]);
      return Json::decode((string) $response->getBody()) ?? [];
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

  /**
   * Deletes a webhook configuration.
   *
   * @param string $webhook_configuration_id
   *   The webhook configuration UUID.
   *
   * @return bool
   *   TRUE if the webhook was successfully deleted (HTTP 204).
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function deleteWebhook(string $webhook_configuration_id): bool {
    try {
      $response = $this->clientFactory->getSiteClient()->delete(self::WEBHOOKS_ENDPOINT . '/' . $webhook_configuration_id);
      return $response->getStatusCode() === 204;
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

  /**
   * Sends a ping to verify the delivery URL is reachable.
   *
   * @param string $webhook_configuration_id
   *   The webhook configuration UUID.
   *
   * @return bool
   *   TRUE if DAM acknowledged the ping (HTTP 200).
   *
   * @throws \Drupal\acquia_dam\Exception\DamClientException
   * @throws \Drupal\acquia_dam\Exception\DamServerException
   * @throws \Drupal\acquia_dam\Exception\DamConnectException
   */
  public function pingWebhook(string $webhook_configuration_id): bool {
    try {
      $response = $this->clientFactory->getSiteClient()->get(self::WEBHOOKS_ENDPOINT . '/' . $webhook_configuration_id . '/ping');
      return $response->getStatusCode() === 200;
    }
    catch (\Exception $e) {
      $this->exceptionHandler->handle($e);
    }
  }

}
