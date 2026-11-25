<?php

declare(strict_types=1);

namespace Drupal\acquia_dam_webhooks\Controller;

use Drupal\acquia_dam_webhooks\Service\WebhookProcessor;
use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\State\StateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Receives inbound webhook push events from Acquia DAM.
 *
 * The controller is intentionally just the receiving end: it validates the
 * request (signature + JSON structure) and delegates all processing to the
 * WebhookProcessor service.
 *
 * Security layers (outermost → innermost):
 *  1. Signature validation — HMAC-SHA256 header verified in access() before
 *     the controller is reached; invalid or missing signatures get 403.
 *  2. JSON structure       — rejects malformed payloads.
 *  3. Async queue          — fast 200 ACK; processing deferred to cron.
 *
 * asset_deleted, asset_expiration_date_updated, asset_metadata_value_updated,
 * asset_release_date_updated and asset_version_added are handled
 * synchronously (inline) so changes are reflected immediately, regardless of
 * cron frequency.
 */
final class WebhookReceiverController extends ControllerBase {

  /**
   * Header carrying the HMAC-SHA256 hex digest of the raw request body.
   *
   * Set by the DAM webhook delivery service when a signing key (secret_key)
   * was provided during webhook creation.
   */
  const SIGNATURE_HEADER = 'x-widen-webhook-delivery-signature-sha256';

  /**
   * Constructs a WebhookReceiverController.
   *
   * @param \Drupal\acquia_dam_webhooks\Service\WebhookProcessor $webhookProcessor
   *   The webhook processor service.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    private readonly WebhookProcessor $webhookProcessor,
    private readonly StateInterface $state,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('acquia_dam_webhooks.webhook_processor'),
      $container->get('state'),
    );
  }

  /**
   * Enforces HMAC signature validation before the receiver can be reached.
   *
   * Fail-closed: any actionable event without a valid signature is rejected
   * with a 403. Ping events and payloads that are not valid JSON (or lack an
   * event_type) are allowed through so the controller's own 400 responses
   * still fire.
   */
  public function access(Request $request): AccessResultInterface {
    $payload = json_decode($request->getContent(), TRUE);
    if (!is_array($payload) || empty($payload['event_type'])) {
      return AccessResult::allowed();
    }

    $event_type = $payload['event_type'];

    // Ping is a connectivity check sent by the DAM webhook delivery service
    // and never requires a signature.
    if ($event_type === 'ping') {
      return AccessResult::allowed();
    }

    $received = $request->headers->get(self::SIGNATURE_HEADER, '');
    $secret   = $this->state->get(WebhookManager::STATE_KEY_SECRET_PREFIX . $event_type, '');

    if (empty($received) || empty($secret)) {
      $this->getLogger('acquia_dam_webhooks')->warning(
        'Rejected webhook for "@type": missing signature or secret.',
        ['@type' => $event_type],
      );
      return AccessResult::forbidden('Invalid webhook signature.');
    }

    $raw_body = $request->getContent();
    $expected = hash_hmac('sha256', $raw_body, $secret);
    if (!hash_equals($expected, strtolower($received))) {
      $this->getLogger('acquia_dam_webhooks')->warning(
        'Rejected webhook for "@type": signature mismatch.',
        ['@type' => $event_type],
      );
      return AccessResult::forbidden('Invalid webhook signature.');
    }

    return AccessResult::allowed();
  }

  /**
   * Receives a single inbound webhook event from Acquia DAM.
   */
  public function receive(Request $request): Response {
    // 1. Raw body.
    $raw_body = $request->getContent();
    if (empty($raw_body)) {
      return new Response('Bad Request: empty body.', Response::HTTP_BAD_REQUEST);
    }

    // 2. JSON decode to get event_type.
    $payload = json_decode($raw_body, TRUE);
    if (json_last_error() !== JSON_ERROR_NONE || empty($payload['event_type'])) {
      $this->getLogger('acquia_dam_webhooks')->warning(
        'Malformed webhook payload: @error', ['@error' => json_last_error_msg()],
      );
      return new Response('Bad Request: invalid JSON or missing event_type.', Response::HTTP_BAD_REQUEST);
    }

    // 3. Ping — respond immediately, no queue item.
    if ($payload['event_type'] === 'ping') {
      return new Response('OK', Response::HTTP_OK);
    }

    // 4. asset_id required for actionable events.
    if (empty($payload['asset_id'])) {
      $this->getLogger('acquia_dam_webhooks')->warning(
        'Webhook event "@type" missing asset_id.', ['@type' => $payload['event_type']],
      );
      return new Response('Bad Request: missing asset_id.', Response::HTTP_BAD_REQUEST);
    }

    // 5. Delegate all processing to the webhook processor service.
    $this->webhookProcessor->processWebhook($payload);

    return new Response('OK', Response::HTTP_OK);
  }

}
