<?php

declare(strict_types=1);

namespace Drupal\meck_dam_collections\EventSubscriber;

use Drupal\meck_dam_collections\AssetEventHandler;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * After the DAM webhook receiver answered, refreshes affected collections.
 *
 * Acquia DAM's own receiver (acquia_dam_webhooks, route
 * acquia_dam_webhooks.webhook_receiver) checks the signature and updates
 * media. Its processor is a final class, so this runs after the response
 * has been sent (kernel.terminate) for an accepted delivery (200): the DAM
 * gets its quick answer, and the collections that hold the asset are read
 * again.
 */
final class WebhookSubscriber implements EventSubscriberInterface {

  public function __construct(protected AssetEventHandler $handler) {}

  public static function getSubscribedEvents(): array {
    return [KernelEvents::TERMINATE => ['onTerminate', 0]];
  }

  public function onTerminate(TerminateEvent $event): void {
    $request = $event->getRequest();
    if ($request->attributes->get('_route') !== 'acquia_dam_webhooks.webhook_receiver' || $event->getResponse()->getStatusCode() !== 200) {
      return;
    }
    $payload = json_decode((string) $request->getContent(), TRUE);
    if (is_array($payload)) {
      $this->handler->handle($payload);
    }
  }

}
