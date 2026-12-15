<?php

namespace Drupal\meck_cache;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;

/**
 * Remembers which paths show a Meck News or Meck Events listing.
 *
 * Recorded when such a page is built for a visitor; used to clear exactly
 * those addresses from Cloudflare when news or events change.
 */
class ListingPages {

  /**
   * Most paths kept per type.
   */
  const MAX = 300;

  /**
   * Paths not seen for this long are dropped (30 days).
   */
  const STALE = 2592000;

  public function __construct(
    protected KeyValueFactoryInterface $keyValue,
    protected TimeInterface $time,
  ) {}

  /**
   * Records a path for a type ('news' or 'events'), at most once an hour.
   */
  public function record(string $type, string $path): void {
    $store = $this->keyValue->get('meck_cache.listing_pages');
    $paths = (array) $store->get($type, []);
    $now = $this->time->getRequestTime();
    if (isset($paths[$path]) && $now - $paths[$path] < 3600) {
      return;
    }
    $paths[$path] = $now;
    $paths = array_filter($paths, static fn ($t) => $now - $t < self::STALE);
    arsort($paths);
    $store->set($type, array_slice($paths, 0, self::MAX, TRUE));
  }

  /**
   * The recorded paths for a type, newest first.
   *
   * @return string[]
   */
  public function paths(string $type): array {
    return array_keys((array) $this->keyValue->get('meck_cache.listing_pages')->get($type, []));
  }

}
