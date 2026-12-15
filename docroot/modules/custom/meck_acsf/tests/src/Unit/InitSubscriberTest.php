<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_acsf\Unit;

use Drupal\Core\State\StateInterface;
use Drupal\meck_acsf\EventSubscriber\InitSubscriber;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

/**
 * Tests that the Solr site hash is only forced on Site Factory.
 *
 * @coversDefaultClass \Drupal\meck_acsf\EventSubscriber\InitSubscriber
 * @group meck_acsf
 */
class InitSubscriberTest extends UnitTestCase {

  /**
   * The environment name before the test.
   */
  protected string|false $env;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->env = getenv('AH_SITE_ENVIRONMENT');
    putenv('AH_SITE_ENVIRONMENT=test');
    unset($GLOBALS['gardens_site_settings']);
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    putenv($this->env === FALSE ? 'AH_SITE_ENVIRONMENT' : 'AH_SITE_ENVIRONMENT=' . $this->env);
    unset($GLOBALS['gardens_site_settings']);
    parent::tearDown();
  }

  /**
   * Off Site Factory the hash set by meck_search is kept.
   */
  public function testHashIsKeptOffSiteFactory(): void {
    $state = $this->createMock(StateInterface::class);
    $state->method('get')->willReturn('parks');
    $state->expects($this->never())->method('set');
    $this->dispatch($state);
  }

  /**
   * On Site Factory the hash is the site id.
   */
  public function testHashIsSetOnSiteFactory(): void {
    $GLOBALS['gardens_site_settings']['conf']['acsf_site_id'] = '123';
    $state = $this->createMock(StateInterface::class);
    $state->method('get')->willReturn('parks');
    $state->expects($this->once())->method('set')->with('search_api_solr.site_hash', '123');
    $this->dispatch($state);
  }

  /**
   * Runs the subscriber with the given state.
   */
  protected function dispatch(StateInterface $state): void {
    $event = new RequestEvent($this->createMock(HttpKernelInterface::class), Request::create('/'), HttpKernelInterface::MAIN_REQUEST);
    (new InitSubscriber($state))->onKernelRequest($event);
  }

}
