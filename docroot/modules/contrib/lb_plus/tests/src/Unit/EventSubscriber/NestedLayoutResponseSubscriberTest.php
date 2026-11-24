<?php

declare(strict_types=1);

namespace Drupal\Tests\lb_plus\Unit\EventSubscriber;

use Drupal\Tests\UnitTestCase;
use Drupal\Core\Ajax\AjaxResponse;
use Prophecy\PhpUnit\ProphecyTrait;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelEvents;
use PHPUnit\Framework\Attributes\CoversClass;
use Drupal\layout_builder\SectionStorageInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Drupal\lb_plus\EventSubscriber\NestedLayoutResponseSubscriber;

/**
 * Unit tests for NestedLayoutResponseSubscriber.
 */
#[CoversClass(NestedLayoutResponseSubscriber::class)]
#[Group('lb_plus')]
class NestedLayoutResponseSubscriberTest extends UnitTestCase {

  use ProphecyTrait;

  /**
   * Mock request stack.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack|\Prophecy\Prophecy\ObjectProphecy
   */
  protected $requestStack;

  /**
   * The subscriber under test.
   *
   * @var \Drupal\lb_plus\EventSubscriber\NestedLayoutResponseSubscriber
   */
  protected $subscriber;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->requestStack = $this->prophesize(RequestStack::class);
    $this->subscriber = new NestedLayoutResponseSubscriber(
      $this->requestStack->reveal()
    );
  }

  public function testGetSubscribedEvents(): void {
    $events = NestedLayoutResponseSubscriber::getSubscribedEvents();

    $this->assertArrayHasKey(KernelEvents::RESPONSE, $events);
    $this->assertEquals(['onResponse', -50], $events[KernelEvents::RESPONSE]);
  }

  public function testOnResponseIgnoresNonAjaxResponse(): void {
    $response = new Response('Hello');
    $event = $this->createResponseEvent($response);

    $this->subscriber->onResponse($event);

    // Response should be unchanged.
    $this->assertSame($response, $event->getResponse());
    $this->assertEquals('Hello', $event->getResponse()->getContent());
  }

  public function testOnResponseIgnoresWhenNoSectionStorage(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Original</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $request = $this->createRequest();
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    // Commands should be unchanged.
    $commands = $response->getCommands();
    $this->assertEquals('#layout-builder', $commands[0]['selector']);
  }

  public function testOnResponseIgnoresNonMatchingCommands(): void {
    $response = new AjaxResponse();
    // Add a command that doesn't match.
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#some-other-element',
      'data' => '<div>Original</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'layout_block_uuid' => 'test-layout-uuid',
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals('#some-other-element', $commands[0]['selector']);
    $this->assertEquals('<div>Original</div>', $commands[0]['data']);
  }

  public function testOnResponseRetargetsSelectorForNestedContext(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Layout content</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'layout_block_uuid' => 'test-layout-uuid',
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals("[data-nested-storage-uuid='test-layout-uuid']", $commands[0]['selector']);
    // Data is unchanged — rendering is handled by the element info alter.
    $this->assertEquals('<div>Layout content</div>', $commands[0]['data']);
  }

  public function testOnResponseDoesNotRetargetForRootContext(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Layout content</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    // No layout_block_uuid — root level.
    $request = $this->createRequest([
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    // Selector stays #layout-builder for root level.
    $this->assertEquals('#layout-builder', $commands[0]['selector']);
    $this->assertEquals('<div>Layout content</div>', $commands[0]['data']);
  }

  public function testOnResponseOnlyTransformsMatchingCommands(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'settings',
      'settings' => ['some' => 'setting'],
    ]));
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Original layout</div>',
    ]));
    $response->addCommand(new TestAjaxCommand([
      'command' => 'invoke',
      'selector' => '#dialog',
      'method' => 'close',
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'layout_block_uuid' => 'test-layout-uuid',
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();

    // First command unchanged.
    $this->assertEquals('settings', $commands[0]['command']);

    // Second command: selector retargeted.
    $this->assertEquals("[data-nested-storage-uuid='test-layout-uuid']", $commands[1]['selector']);

    // Third command unchanged.
    $this->assertEquals('invoke', $commands[2]['command']);
    $this->assertEquals('#dialog', $commands[2]['selector']);
  }

  public function testOnResponseIgnoresNonReplaceWithInsertCommands(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'append',
      'selector' => '#layout-builder',
      'data' => '<div>Append content</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'layout_block_uuid' => 'test-layout-uuid',
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals('#layout-builder', $commands[0]['selector']);
    $this->assertEquals('<div>Append content</div>', $commands[0]['data']);
  }

  public function testOnResponseTransformsOffCanvasCloseCommand(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'closeDialog',
      'selector' => '#drupal-off-canvas',
      'persist' => FALSE,
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals('closeDialog', $commands[0]['command']);
    $this->assertEquals('.ui-dialog-content', $commands[0]['selector']);
  }

  public function testOnResponseIgnoresOtherCloseDialogCommands(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'closeDialog',
      'selector' => '#drupal-modal',
      'persist' => FALSE,
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals('closeDialog', $commands[0]['command']);
    $this->assertEquals('#drupal-modal', $commands[0]['selector']);
  }

  public function testOnResponseTransformsBothSelectorAndCloseDialog(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Layout</div>',
    ]));
    $response->addCommand(new TestAjaxCommand([
      'command' => 'closeDialog',
      'selector' => '#drupal-off-canvas',
      'persist' => FALSE,
    ]));
    $event = $this->createResponseEvent($response);

    $storage = $this->prophesize(SectionStorageInterface::class)->reveal();
    $request = $this->createRequest([
      'layout_block_uuid' => 'test-layout-uuid',
      'section_storage' => $storage,
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();

    // Replace command: selector retargeted for nested.
    $this->assertEquals("[data-nested-storage-uuid='test-layout-uuid']", $commands[0]['selector']);

    // Close dialog: selector retargeted for Edit Mode.
    $this->assertEquals('closeDialog', $commands[1]['command']);
    $this->assertEquals('.ui-dialog-content', $commands[1]['selector']);
  }

  public function testOnResponseIgnoresNonSectionStorageObjects(): void {
    $response = new AjaxResponse();
    $response->addCommand(new TestAjaxCommand([
      'command' => 'insert',
      'method' => 'replaceWith',
      'selector' => '#layout-builder',
      'data' => '<div>Original</div>',
    ]));
    $event = $this->createResponseEvent($response);

    $request = $this->createRequest([
      'section_storage' => 'not-a-storage-object',
    ]);
    $this->requestStack->getCurrentRequest()->willReturn($request);

    $this->subscriber->onResponse($event);

    $commands = $response->getCommands();
    $this->assertEquals('#layout-builder', $commands[0]['selector']);
  }

  /**
   * Creates a ResponseEvent for testing.
   *
   * @param \Symfony\Component\HttpFoundation\Response $response
   *   The response.
   *
   * @return \Symfony\Component\HttpKernel\Event\ResponseEvent
   *   The event.
   */
  protected function createResponseEvent(Response $response): ResponseEvent {
    $kernel = $this->prophesize(HttpKernelInterface::class);
    $request = new Request();
    return new ResponseEvent(
      $kernel->reveal(),
      $request,
      HttpKernelInterface::MAIN_REQUEST,
      $response
    );
  }

  /**
   * Creates a Request with attributes set.
   *
   * @param array $attributes
   *   The request attributes.
   *
   * @return \Symfony\Component\HttpFoundation\Request
   *   The request.
   */
  protected function createRequest(array $attributes = []): Request {
    $request = new Request();
    foreach ($attributes as $key => $value) {
      $request->attributes->set($key, $value);
    }
    return $request;
  }

}

/**
 * Test AJAX command that returns raw array.
 */
class TestAjaxCommand implements \Drupal\Core\Ajax\CommandInterface {

  /**
   * The command array.
   *
   * @var array
   */
  protected array $command;

  /**
   * Constructs a TestAjaxCommand.
   *
   * @param array $command
   *   The command array.
   */
  public function __construct(array $command) {
    $this->command = $command;
  }

  /**
   * {@inheritdoc}
   */
  public function render(): array {
    return $this->command;
  }

}
