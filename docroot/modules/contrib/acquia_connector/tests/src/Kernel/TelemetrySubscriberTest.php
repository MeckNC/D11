<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_connector\Kernel;

use Drupal\acquia_connector\EventSubscriber\KernelTerminate\AcquiaTelemetry;
use Drupal\acquia_connector\Services\AcquiaTelemetryService;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Tests the kernel terminate subscriber that triggers the daily report.
 *
 * @group acquia_connector
 */
#[Group('acquia_connector')]
#[RunTestsInSeparateProcesses]
class TelemetrySubscriberTest extends TelemetryTestBase {

  /**
   * Fires the terminate event on a subscriber built for the given SAPI.
   *
   * @param string|null $sapi
   *   The SAPI name the subscriber should assume, or NULL for PHP_SAPI.
   */
  protected function terminate(?string $sapi): void {
    $subscriber = new AcquiaTelemetry($this->telemetry(), $sapi);
    $event = new TerminateEvent($this->container->get('http_kernel'), Request::create('/'), new Response());
    $subscriber->onTerminateEvent($event);
  }

  /**
   * The subscriber listens to kernel terminate.
   */
  public function testSubscribedEvents(): void {
    $this->assertArrayHasKey(KernelEvents::TERMINATE, AcquiaTelemetry::getSubscribedEvents());
    $this->assertInstanceOf(AcquiaTelemetry::class, $this->container->get('acquia_connector.telemetry'));
  }

  /**
   * CLI processes never send automatically, even on production.
   */
  public function testCliNeverSends(): void {
    $this->goProd();

    $this->terminate('cli');
    // PHPUnit itself runs under the cli SAPI, so the default behaves the same.
    $this->terminate(NULL);

    $this->assertSame([], $this->records());
    $this->assertNull($this->state()->get($this->timestampKey()));
  }

  /**
   * A web request on production sends the five category lines.
   */
  public function testWebSapiSends(): void {
    $this->goProd();
    $this->fixTime();

    $this->terminate('fpm-fcgi');

    $this->assertCount(5, $this->records('drupal_module_statistics'));
    $this->assertSame(self::NOW, $this->state()->get($this->timestampKey()));
  }

  /**
   * A web request outside production sends nothing.
   */
  public function testWebSapiNonProdDoesNotSend(): void {
    $this->goNonProd();

    $this->terminate('fpm-fcgi');

    $this->assertSame([], $this->records());
  }

  /**
   * Failures never escape the subscriber, even with the loud flag set.
   */
  public function testSubscriberSwallowsExceptions(): void {
    $this->goProd();
    $this->logger()->throw = TRUE;
    $this->state()->set(AcquiaTelemetryService::STATE_LOUD, TRUE);

    $this->terminate('fpm-fcgi');

    $this->assertSame([], $this->records());
  }

}
