<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\EventSubscriber;

use Drupal\meck_dam_collections\AssetEventHandler;
use Drupal\meck_dam_collections\Relay;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Applies DAM webhook events after the answer has been sent.
 *
 * Two kinds of request:
 * - Acquia DAM's own receiver (acquia_dam_webhooks, route
 *   acquia_dam_webhooks.webhook_receiver) accepted a delivery (200, signature
 *   checked there). Its processor is a final class, so this runs at
 *   kernel.terminate: the collections here that hold the asset are read again
 *   and, on the receiving site, the event is relayed to every other site.
 * - A relayed event (route meck_dam_collections.relay, 202, signature checked
 *   by the controller): Acquia DAM's processor updates this site's media for
 *   the asset (when acquia_dam_webhooks is on here), then the collections are
 *   read again. Never relayed on.
 */
final class WebhookSubscriber implements EventSubscriberInterface {

  public function __construct(
    protected AssetEventHandler $handler,
    protected Relay $relay,
    protected ContainerInterface $container,
    protected string $sitePath,
  ) {}

  public static function getSubscribedEvents(): array {
    return [KernelEvents::TERMINATE => ['onTerminate', 0]];
  }

  public function onTerminate(TerminateEvent $event): void {
    $request = $event->getRequest();
    $route = $request->attributes->get('_route');
    $status = $event->getResponse()->getStatusCode();
    if ($route === 'acquia_dam_webhooks.webhook_receiver' && $status === 200) {
      $payload = json_decode((string) $request->getContent(), TRUE);
      if (!is_array($payload) || empty($payload['asset_id'])) {
        return;
      }
      $this->handler->handle($payload);
      if ($this->relay->isReceiver()) {
        $this->relay->relay($payload, basename($this->sitePath));
      }
      return;
    }
    if ($route === 'meck_dam_collections.relay' && $status === 202) {
      $payload = (array) $request->attributes->get('meck_dam_relayed_event', []);
      if ($this->container->has('acquia_dam_webhooks.webhook_processor')) {
        try {
          $this->container->get('acquia_dam_webhooks.webhook_processor')->processWebhook($payload);
        }
        catch (\Throwable) {
          // Media sync failures are logged by acquia_dam_webhooks; the
          // collections below are still refreshed.
        }
      }
      $this->handler->handle($payload);
    }
  }

}
