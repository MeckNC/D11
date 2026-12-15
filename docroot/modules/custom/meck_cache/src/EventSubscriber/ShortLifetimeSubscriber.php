<?php

namespace Drupal\meck_cache\EventSubscriber;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Path\PathMatcherInterface;
use Drupal\meck_cache\ListingPages;
use Drupal\meck_cache\Notifier;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Shortens the page lifetime of public pages that show content from elsewhere.
 *
 * Every site caches pages for the "Browser and proxy cache maximum age" in
 * Performance (1 day). Saves on the same site purge the pages they affect by
 * cache tag, but news and events from other sites (County News, SearchStax)
 * do not, so:
 *
 * - The homepage lives at most 15 minutes.
 * - Any page whose render cache asks for less than the site's lifetime (the
 *   Meck News and Meck Events listings ask for 15 minutes, also inside Meck
 *   Tabbed) lives that long.
 *
 * Both Cache-Control (Varnish, Cloudflare, browsers) and Expires are set:
 * Drupal's internal page cache ignores max-age but honours Expires, so
 * without it Varnish would refetch a stale copy from the internal cache.
 * Bubbled max-age 0 is left alone (Cache Control Override handles it).
 */
class ShortLifetimeSubscriber implements EventSubscriberInterface {

  /**
   * Homepage lifetime, in seconds.
   */
  public const FRONT_MAX_AGE = 900;

  public function __construct(
    protected PathMatcherInterface $pathMatcher,
    protected TimeInterface $time,
    protected ConfigFactoryInterface $configFactory,
    protected ?ListingPages $listingPages = NULL,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    // After core's FinishResponseSubscriber (0) and Cache Control Override,
    // which set Cache-Control first.
    return [KernelEvents::RESPONSE => ['onResponse', -2048]];
  }

  /**
   * Lowers max-age and sets Expires on cacheable public pages.
   */
  public function onResponse(ResponseEvent $event): void {
    if (!$event->isMainRequest()) {
      return;
    }
    $request = $event->getRequest();
    $response = $event->getResponse();
    if (!$request->isMethodCacheable() || !$response instanceof CacheableResponseInterface) {
      return;
    }
    $headers = $response->headers;
    $current = (int) $headers->getCacheControlDirective('max-age');
    // Only public pages (anonymous) with a lifetime; private and no-cache
    // responses are left as they are.
    if (!$headers->hasCacheControlDirective('public') || $current <= 0) {
      return;
    }
    // Compared with the site's lifetime, not the header: Cache Control
    // Override may already have lowered max-age, but it sets no Expires.
    // 1.1.0: remember pages with a news or events listing, so a change
    // clears exactly those addresses from Cloudflare.
    if ($this->listingPages && $response->isSuccessful()) {
      $tags = $response->getCacheableMetadata()->getCacheTags();
      foreach (['news', 'events'] as $type) {
        if (in_array(Notifier::tag($type), $tags, TRUE)) {
          $this->listingPages->record($type, $request->getPathInfo());
        }
      }
    }
    $site = (int) $this->configFactory->get('system.performance')->get('cache.page.max_age');
    $limit = min($current, static::limit($site, $response->getCacheableMetadata()->getCacheMaxAge(), $this->pathMatcher->isFrontPage()));
    if ($limit <= 0 || $limit >= $site) {
      return;
    }
    $headers->set('Cache-Control', 'public, max-age=' . $limit);
    $response->setExpires(new \DateTime('@' . ($this->time->getRequestTime() + $limit)));
  }

  /**
   * The lifetime for a page: the site's, the components', the homepage's.
   */
  public static function limit(int $current, int $bubbled, bool $front): int {
    $limit = $current;
    if ($bubbled !== Cache::PERMANENT && $bubbled > 0) {
      $limit = min($limit, $bubbled);
    }
    if ($front) {
      $limit = min($limit, self::FRONT_MAX_AGE);
    }
    return $limit;
  }

}
