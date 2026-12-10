<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book\EventSubscriber;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sends the budget book's public pages to the site it moved to (1.20.0).
 *
 * Mike, Dec. 9, 2026: County's /budget moved to OMB's /budget. When
 * meck_budget_book.settings:moved_to holds an https:// address (for
 * example https://budget.mecknc.gov), every public budget page (/budget,
 * /budget/... and the JSON under /budget/api) answers 301 to the same path
 * there, query included. Admin pages (/admin/...) stay, so the site's own
 * data can still be managed. Empty (the default): nothing changes.
 */
final class MovedRedirectSubscriber implements EventSubscriberInterface {

  public function __construct(private readonly ConfigFactoryInterface $configFactory) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Before routing (32), so a visitor without access to the old pages is
    // sent on too.
    return [KernelEvents::REQUEST => ['onRequest', 33]];
  }

  /**
   * Redirects a public budget page when the book has moved.
   */
  public function onRequest(RequestEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $base = rtrim(trim((string) $this->configFactory->get('meck_budget_book.settings')->get('moved_to')), '/');
    if ($base === '' || !preg_match('#^https://[a-z0-9.-]+(:\d+)?$#i', $base)) {
      return;
    }
    $request = $event->getRequest();
    $path = $request->getPathInfo();
    if (!preg_match('#^/budget(/|$)#', $path)) {
      return;
    }
    if (strcasecmp((string) parse_url($base, PHP_URL_HOST), $request->getHost()) === 0) {
      return;
    }
    $query = (string) $request->getQueryString();
    $response = new TrustedRedirectResponse($base . $path . ($query !== '' ? '?' . $query : ''), 301);
    $response->getCacheableMetadata()->addCacheTags(['config:meck_budget_book.settings'])->addCacheContexts(['url']);
    $event->setResponse($response);
  }

}
