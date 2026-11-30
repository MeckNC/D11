<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_listings_date\Unit;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_listings_date\EventSubscriber\ListingYearExpirySubscriber;
use Drupal\meck_listings_date\ListingDateFormatter;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Caps max-age at the New York year boundary without a type error.
 */
#[Group('meck_listings_date')]
final class ListingYearExpirySubscriberTest extends UnitTestCase {

  /**
   * A long max-age is cut to the time left in the year, as text.
   */
  public function testCapsMaxAge(): void {
    // Dec. 31, 2026, 23:00 in New York: one hour to the boundary.
    $now = (new \DateTimeImmutable('2026-12-31 23:00:00', new \DateTimeZone('America/New_York')))->getTimestamp();
    $clock = $this->createMock(TimeInterface::class);
    $clock->method('getRequestTime')->willReturn($now);
    $clock->method('getCurrentTime')->willReturn($now);
    $subscriber = new ListingYearExpirySubscriber(new ListingDateFormatter($clock), $clock);

    $response = new CacheableResponse('listing');
    $response->addCacheableDependency((new CacheableMetadata())->setCacheTags([ListingDateFormatter::CACHE_TAG]));
    $response->headers->addCacheControlDirective('max-age', '86400');
    $response->headers->addCacheControlDirective('s-maxage', '86400');
    $event = new ResponseEvent($this->createMock(HttpKernelInterface::class), new Request(), HttpKernelInterface::MAIN_REQUEST, $response);

    $subscriber->expireListings($event);

    $this->assertSame('3600', (string) $response->headers->getCacheControlDirective('max-age'));
    $this->assertSame('3600', (string) $response->headers->getCacheControlDirective('s-maxage'));
  }

}
