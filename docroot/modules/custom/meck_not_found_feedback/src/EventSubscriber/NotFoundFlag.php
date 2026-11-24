<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Marks the main request as "page not found" for the block.
 *
 * The 404 page is rendered in a subrequest (system.404 or the site's
 * configured 404 page). The block reads this flag from the main request,
 * which also works when its placeholder is rendered later (BigPipe).
 */
final class NotFoundFlag implements EventSubscriberInterface {

  public const ATTRIBUTE = '_meck_not_found';

  /**
   * Flags the request.
   */
  public function onException(ExceptionEvent $event): void {
    if ($event->isMainRequest() && $event->getThrowable() instanceof NotFoundHttpException) {
      $event->getRequest()->attributes->set(self::ATTRIBUTE, TRUE);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Before core's exception subscribers (which make the subrequest).
    return [KernelEvents::EXCEPTION => ['onException', 200]];
  }

}
