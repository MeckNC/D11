<?php

namespace Drupal\Tests\meck_cache\Kernel;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_cache\EventSubscriber\ShortLifetimeSubscriber;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests the Meck Cache Policy lifetimes.
 *
 * @group meck_cache
 */
class ShortLifetimeTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'meck_cache'];

  /**
   * The rule: site lifetime, component lifetime, homepage.
   */
  public function testLimit(): void {
    $this->assertSame(86400, ShortLifetimeSubscriber::limit(86400, -1, FALSE));
    $this->assertSame(900, ShortLifetimeSubscriber::limit(86400, -1, TRUE));
    $this->assertSame(900, ShortLifetimeSubscriber::limit(86400, 900, FALSE));
    $this->assertSame(300, ShortLifetimeSubscriber::limit(86400, 300, TRUE));
    // Max-age 0 is left to Cache Control Override.
    $this->assertSame(86400, ShortLifetimeSubscriber::limit(86400, 0, FALSE));
    // Never longer than the site's.
    $this->assertSame(600, ShortLifetimeSubscriber::limit(600, 900, TRUE));
  }

  /**
   * Headers on public and private responses.
   */
  public function testHeaders(): void {
    $this->config('system.performance')->set('cache.page.max_age', 86400)->save();
    $subscriber = $this->container->get('meck_cache.response_subscriber');
    $kernel = $this->container->get('http_kernel');

    // A public page whose listing asks for 15 minutes.
    $response = new CacheableResponse('x');
    $response->headers->set('Cache-Control', 'public, max-age=86400');
    $response->addCacheableDependency((new CacheableMetadata())->setCacheMaxAge(900));
    $subscriber->onResponse(new ResponseEvent($kernel, Request::create('/news'), HttpKernelInterface::MAIN_REQUEST, $response));
    $this->assertSame('900', $response->headers->getCacheControlDirective('max-age'));
    $this->assertTrue($response->headers->hasCacheControlDirective('public'));
    $this->assertNotNull($response->getExpires());
    $this->assertGreaterThan(time(), $response->getExpires()->getTimestamp());

    // A public page with no short-lived content keeps the site's lifetime.
    $response = new CacheableResponse('x');
    $response->headers->set('Cache-Control', 'public, max-age=86400');
    $subscriber->onResponse(new ResponseEvent($kernel, Request::create('/about'), HttpKernelInterface::MAIN_REQUEST, $response));
    $this->assertSame('86400', $response->headers->getCacheControlDirective('max-age'));

    // Cache Control Override already lowered max-age: Expires is still set.
    $response = new CacheableResponse('x');
    $response->headers->set('Cache-Control', 'public, max-age=900');
    $response->addCacheableDependency((new CacheableMetadata())->setCacheMaxAge(900));
    $subscriber->onResponse(new ResponseEvent($kernel, Request::create('/news'), HttpKernelInterface::MAIN_REQUEST, $response));
    $this->assertSame('900', $response->headers->getCacheControlDirective('max-age'));
    $this->assertGreaterThan(time(), $response->getExpires()->getTimestamp());

    // Private (logged-in) responses are not touched.
    $response = new CacheableResponse('x');
    $response->headers->set('Cache-Control', 'must-revalidate, no-cache, private');
    $response->addCacheableDependency((new CacheableMetadata())->setCacheMaxAge(900));
    $subscriber->onResponse(new ResponseEvent($kernel, Request::create('/news'), HttpKernelInterface::MAIN_REQUEST, $response));
    $this->assertFalse($response->headers->hasCacheControlDirective('public'));
    $this->assertNull($response->headers->getCacheControlDirective('max-age'));
  }

}
