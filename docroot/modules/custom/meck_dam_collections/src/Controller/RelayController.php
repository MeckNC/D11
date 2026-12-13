<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\meck_dam_collections\Relay;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Takes a DAM event relayed by the environment's receiving site.
 *
 * Checks the signature and age, answers at once, and applies the event
 * after the answer (kernel.terminate, see WebhookSubscriber): Acquia DAM's
 * own processing for this site's media (if acquia_dam_webhooks is on), then
 * the collections that hold the asset. A relayed event is never relayed on.
 */
final class RelayController extends ControllerBase {

  public function __construct(protected Relay $relay) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('meck_dam_collections.relay'));
  }

  public function receive(Request $request): Response {
    $body = (string) $request->getContent();
    if (strlen($body) > 8192 || !$this->relay->verify($body, (string) $request->headers->get(Relay::TIME_HEADER, ''), (string) $request->headers->get(Relay::SIGNATURE_HEADER, ''))) {
      return new Response('Forbidden', 403);
    }
    $payload = json_decode($body, TRUE);
    if (!is_array($payload) || empty($payload['event_type']) || empty($payload['asset_id']) || !is_string($payload['asset_id'])) {
      return new Response('Bad Request', 400);
    }
    $request->attributes->set('meck_dam_relayed_event', $payload);
    return new Response('Accepted', 202);
  }

}
