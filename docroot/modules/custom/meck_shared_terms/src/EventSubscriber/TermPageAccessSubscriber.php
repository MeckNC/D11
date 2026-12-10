<?php

declare(strict_types=1);

namespace Drupal\meck_shared_terms\EventSubscriber;

use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Site\Settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Hides Drupal's raw taxonomy term pages from visitors (1.3.0, D-16).
 *
 * Mike, Dec. 10, 2026: /taxonomy/term/{id} (and its RSS feed) is Drupal's
 * unthemed term listing, with "Read more" links and an RSS icon. The sites
 * never link to it, but search engines and visitors could reach it. For
 * anonymous visitors it is now "Page not found"; signed-in editors and
 * administrators still see it. A site that wants public term pages sets
 * $settings['meck_public_term_pages'] = TRUE in settings.php.
 */
final class TermPageAccessSubscriber implements EventSubscriberInterface {

  /**
   * The routes of the raw term page and its feed.
   */
  public const ROUTES = [
    'entity.taxonomy_term.canonical',
    'entity.taxonomy_term.feed',
    'view.taxonomy_term.page_1',
    'view.taxonomy_term.feed_1',
  ];

  public function __construct(private readonly AccountInterface $currentUser) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After routing (32), before the page is built.
    return [KernelEvents::REQUEST => ['onRequest', 30]];
  }

  /**
   * Answers "Page not found" to anonymous visitors on a raw term page.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest() || !$this->currentUser->isAnonymous() || Settings::get('meck_public_term_pages', FALSE)) {
      return;
    }
    if (in_array((string) $event->getRequest()->attributes->get('_route'), self::ROUTES, TRUE)) {
      throw new NotFoundHttpException();
    }
  }

}
