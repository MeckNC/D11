<?php

declare(strict_types=1);

namespace Drupal\meck_listings_date\EventSubscriber;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\meck_listings_date\ListingDateFormatter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Expires listing pages in Drupal's anonymous cache and downstream caches.
 */
final class ListingYearExpirySubscriber implements EventSubscriberInterface {

  public function __construct(
    private readonly ListingDateFormatter $formatter,
    private readonly TimeInterface $clock,
  ) {}

  /**
   * Caps response freshness at the New York year boundary.
   */
  public function expireListings(ResponseEvent $event): void {
    $response = $event->getResponse();
    if (!$event->isMainRequest() || !$response instanceof CacheableResponseInterface ||
        !in_array(ListingDateFormatter::CACHE_TAG, $response->getCacheableMetadata()->getCacheTags(), TRUE)) {
      return;
    }
    $boundary = $this->formatter->yearBoundary();
    // Internal Page Cache reads Expires and ignores render cache contexts.
    $expiry = $response->getExpires();
    if ($expiry === NULL || $expiry->getTimestamp() <= $this->clock->getRequestTime() || $expiry->getTimestamp() > $boundary) {
      $response->setExpires(new \DateTimeImmutable('@' . $boundary));
    }
    $remaining = max(0, $boundary - $this->clock->getCurrentTime());
    foreach (['max-age', 's-maxage'] as $directive) {
      $age = $response->headers->getCacheControlDirective($directive);
      if ($age !== NULL && (int) $age > $remaining) {
        $response->headers->addCacheControlDirective($directive, (string) $remaining);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // Run after core sets Cache-Control and Expires.
    return [KernelEvents::RESPONSE => ['expireListings', -10]];
  }

}
