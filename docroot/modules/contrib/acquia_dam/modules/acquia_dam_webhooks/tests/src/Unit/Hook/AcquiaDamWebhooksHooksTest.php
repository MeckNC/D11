<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Unit\Hook;

use Drupal\acquia_dam_webhooks\Hook\AcquiaDamWebhooksHooks;
use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ImmutableConfig;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Unit tests for AcquiaDamWebhooksHooks.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Hook\AcquiaDamWebhooksHooks
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class AcquiaDamWebhooksHooksTest extends UnitTestCase {

  /**
   * The config factory mock.
   */
  private ConfigFactoryInterface $configFactory;

  /**
   * The config mock.
   */
  private ImmutableConfig $config;

  /**
   * The state service mock.
   */
  private StateInterface $state;

  /**
   * The logger channel mock.
   */
  private LoggerChannelInterface $logger;

  /**
   * The webhook manager mock.
   */
  private WebhookManager $webhookManager;

  /**
   * The hooks service under test.
   */
  private AcquiaDamWebhooksHooks $hooks;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->configFactory  = $this->createMock(ConfigFactoryInterface::class);
    $this->config         = $this->createMock(ImmutableConfig::class);
    $this->state          = $this->createMock(StateInterface::class);
    $this->logger         = $this->createMock(LoggerChannelInterface::class);
    $this->webhookManager = $this->createMock(WebhookManager::class);

    $this->configFactory->method('get')->with('acquia_dam_webhooks.settings')->willReturn($this->config);

    $this->hooks = new AcquiaDamWebhooksHooks(
      $this->configFactory,
      $this->state,
      $this->logger,
      $this->webhookManager,
    );
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    \Drupal::unsetContainer();
    parent::tearDown();
  }

  /**
   * Registers mocked services for the static form submit callbacks.
   */
  private function setMockContainer(): void {
    $container = new ContainerBuilder();
    $container->set('state', $this->state);
    $container->set('config.factory', $this->configFactory);
    $container->set('acquia_dam_webhooks.webhook_manager', $this->webhookManager);
    $container->set('logger.factory', $this->createMock(LoggerChannelFactoryInterface::class));
    \Drupal::setContainer($container);
  }

  /**
   * Tests that the submit handlers are prepended and appended to the form.
   */
  public function testFormAlterPrependsPreSubmitAndAppendsPostSubmit(): void {
    $form = ['#submit' => ['original_submit_handler']];
    $form_state = $this->createMock(FormStateInterface::class);

    $this->hooks->formAcquiaDamConfigAlter($form, $form_state, 'acquia_dam_config');

    $this->assertSame([
      [AcquiaDamWebhooksHooks::class, 'configFormPreSubmit'],
      'original_submit_handler',
      [AcquiaDamWebhooksHooks::class, 'configFormPostSubmit'],
    ], $form['#submit']);
  }

  /**
   * Tests that cron returns early when webhooks are disabled.
   */
  public function testCronReturnsEarlyWhenWebhooksDisabled(): void {
    $this->config->method('get')->with('webhook_enabled')->willReturn(FALSE);

    $this->webhookManager->expects($this->never())->method('syncFromDam');
    $this->state->expects($this->never())->method('set');

    $this->hooks->cron();
  }

  /**
   * Tests that cron syncs webhooks once the interval has elapsed.
   */
  public function testCronSyncsWhenIntervalElapsed(): void {
    $time = $this->createMock(TimeInterface::class);
    $time->method('getRequestTime')->willReturn(100000);
    $container = new ContainerBuilder();
    $container->set('datetime.time', $time);
    \Drupal::setContainer($container);

    $this->config->method('get')->willReturnMap([
      ['webhook_enabled', TRUE],
      ['webhook_sync_frequency', NULL],
    ]);
    $this->state->method('get')->with('acquia_dam_webhooks.webhook_last_sync', 0)->willReturn(0);

    $this->webhookManager->expects($this->once())->method('syncFromDam');
    $this->state->expects($this->once())->method('set')->with('acquia_dam_webhooks.webhook_last_sync', 100000);

    $this->hooks->cron();
  }

  /**
   * Tests that cron skips syncing while still within the interval.
   */
  public function testCronSkipsWhenWithinInterval(): void {
    $time = $this->createMock(TimeInterface::class);
    $time->method('getRequestTime')->willReturn(90000);
    $container = new ContainerBuilder();
    $container->set('datetime.time', $time);
    \Drupal::setContainer($container);

    $this->config->method('get')->willReturnMap([
      ['webhook_enabled', TRUE],
      ['webhook_sync_frequency', NULL],
    ]);
    $this->state->method('get')->with('acquia_dam_webhooks.webhook_last_sync', 0)->willReturn(86400);

    $this->webhookManager->expects($this->never())->method('syncFromDam');
    $this->state->expects($this->never())->method('set');

    $this->hooks->cron();
  }

  /**
   * Tests that the pre-submit handler deregisters webhooks on token change.
   */
  public function testConfigFormPreSubmitDeregistersOnTokenChange(): void {
    $this->setMockContainer();

    $this->state->method('get')->with('acquia_dam_token', '')->willReturn('old-token');
    $this->config->method('get')->with('webhook_enabled')->willReturn(TRUE);
    $this->webhookManager->method('getStoredWebhookIds')->willReturn(['asset_created' => 'webhook-id']);

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('getValue')->with('access_token')->willReturn('new-token');
    $form_state->expects($this->once())->method('set')->with('acquia_dam_webhooks_token_rotated', TRUE);

    $this->webhookManager->expects($this->once())->method('deregisterAll');

    AcquiaDamWebhooksHooks::configFormPreSubmit($form, $form_state);
  }

  /**
   * Tests that the pre-submit handler skips when the token is unchanged.
   */
  public function testConfigFormPreSubmitSkipsWhenTokenUnchanged(): void {
    $this->setMockContainer();

    $this->state->method('get')->with('acquia_dam_token', '')->willReturn('same-token');

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('getValue')->with('access_token')->willReturn('same-token');

    $form_state->expects($this->never())->method('set');
    $this->webhookManager->expects($this->never())->method('deregisterAll');

    AcquiaDamWebhooksHooks::configFormPreSubmit($form, $form_state);
  }

  /**
   * Tests that the pre-submit handler skips when webhooks are disabled.
   */
  public function testConfigFormPreSubmitSkipsWhenWebhooksDisabled(): void {
    $this->setMockContainer();

    $this->state->method('get')->with('acquia_dam_token', '')->willReturn('old-token');
    $this->config->method('get')->with('webhook_enabled')->willReturn(FALSE);

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('getValue')->with('access_token')->willReturn('new-token');

    $form_state->expects($this->never())->method('set');
    $this->webhookManager->expects($this->never())->method('getStoredWebhookIds');
    $this->webhookManager->expects($this->never())->method('deregisterAll');

    AcquiaDamWebhooksHooks::configFormPreSubmit($form, $form_state);
  }

  /**
   * Tests that the pre-submit handler skips when no webhooks are stored.
   */
  public function testConfigFormPreSubmitSkipsWhenNoStoredWebhooks(): void {
    $this->setMockContainer();

    $this->state->method('get')->with('acquia_dam_token', '')->willReturn('old-token');
    $this->config->method('get')->with('webhook_enabled')->willReturn(TRUE);
    $this->webhookManager->method('getStoredWebhookIds')->willReturn([]);

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('getValue')->with('access_token')->willReturn('new-token');

    $form_state->expects($this->never())->method('set');
    $this->webhookManager->expects($this->never())->method('deregisterAll');

    AcquiaDamWebhooksHooks::configFormPreSubmit($form, $form_state);
  }

  /**
   * Tests that the post-submit handler registers webhooks on rotation.
   */
  public function testConfigFormPostSubmitRegistersOnRotation(): void {
    $this->setMockContainer();

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('get')->with('acquia_dam_webhooks_token_rotated')->willReturn(TRUE);

    $this->webhookManager->expects($this->once())->method('register');

    AcquiaDamWebhooksHooks::configFormPostSubmit($form, $form_state);
  }

  /**
   * Tests that the post-submit handler skips when the token was not rotated.
   */
  public function testConfigFormPostSubmitSkipsWhenNotRotated(): void {
    $this->setMockContainer();

    $form = [];
    $form_state = $this->createMock(FormStateInterface::class);
    $form_state->method('get')->with('acquia_dam_webhooks_token_rotated')->willReturn(FALSE);

    $this->webhookManager->expects($this->never())->method('register');

    AcquiaDamWebhooksHooks::configFormPostSubmit($form, $form_state);
  }

}
