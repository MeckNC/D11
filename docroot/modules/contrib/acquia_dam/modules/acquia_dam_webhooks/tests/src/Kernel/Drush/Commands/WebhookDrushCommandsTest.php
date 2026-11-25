<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_webhooks\Kernel\Drush\Commands;

use Drupal\acquia_dam_webhooks\Drush\Commands\WebhookDrushCommands;
use Drupal\acquia_dam_webhooks\Webhook\WebhookManager;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Kernel tests for the Acquia DAM webhook Drush commands.
 *
 * @coversDefaultClass \Drupal\acquia_dam_webhooks\Drush\Commands\WebhookDrushCommands
 *
 * @group acquia_dam_webhooks
 */
#[Group('acquia_dam_webhooks')]
#[RunTestsInSeparateProcesses]
class WebhookDrushCommandsTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['acquia_dam_webhooks'];

  /**
   * All supported event types.
   *
   * @var string[]
   */
  private const EVENT_TYPES = [
    'asset_deleted',
    'asset_expiration_date_updated',
    'asset_metadata_value_updated',
    'asset_release_date_updated',
    'asset_version_added',
    'asset_created',
  ];

  /**
   * Essential event types.
   *
   * @var string[]
   */
  private const ESSENTIAL_TYPES = [
    'asset_deleted',
    'asset_metadata_value_updated',
    'asset_version_added',
  ];

  /**
   * The mocked webhook manager.
   *
   * @var \Drupal\acquia_dam_webhooks\Webhook\WebhookManager|\PHPUnit\Framework\MockObject\MockObject
   */
  protected WebhookManager $webhookManager;

  /**
   * The command under test.
   *
   * @var \Drupal\acquia_dam_webhooks\Drush\Commands\WebhookDrushCommands
   */
  protected WebhookDrushCommands $command;

  /**
   * Captured console output.
   *
   * @var \Symfony\Component\Console\Output\BufferedOutput
   */
  protected BufferedOutput $output;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['acquia_dam_webhooks']);

    $this->webhookManager = $this->createMock(WebhookManager::class);
    $this->webhookManager->method('getEventTypes')->willReturn(self::EVENT_TYPES);
    $this->webhookManager->method('getEssentialEventTypes')->willReturn(self::ESSENTIAL_TYPES);

    $this->command = new WebhookDrushCommands($this->webhookManager, \Drupal::configFactory());
    $this->output  = new BufferedOutput();
    $this->command->setOutput($this->output);
    $this->command->setInput(new ArrayInput([]));
  }

  /**
   * Returns the currently configured webhook event types.
   *
   * @return string[]
   *   The configured event type machine names.
   */
  private function webhookEventTypes(): array {
    return \Drupal::configFactory()
      ->get('acquia_dam_webhooks.settings')
      ->get('webhook_event_types') ?? [];
  }

  /**
   * Data provider for testRegisterOptionResolution().
   *
   * @return array<string, array{options: array, expectedForce: bool, expectedConfigDuring: array|null}>
   *   Options to pass, the expected $force argument for register(), and the
   *   config value the command must write before calling register() (NULL when
   *   the config must be left untouched).
   */
  public static function providerRegisterOptions(): array {
    return [
      'default' => [
        'options'            => ['force' => FALSE, 'type' => NULL, 'essential' => FALSE, 'all_events' => FALSE],
        'expectedForce'      => FALSE,
        'expectedConfigDuring' => NULL,
      ],
      'force' => [
        'options'            => ['force' => TRUE, 'type' => NULL, 'essential' => FALSE, 'all_events' => FALSE],
        'expectedForce'      => TRUE,
        'expectedConfigDuring' => NULL,
      ],
      'essential' => [
        'options'            => ['force' => FALSE, 'type' => NULL, 'essential' => TRUE, 'all_events' => FALSE],
        'expectedForce'      => FALSE,
        'expectedConfigDuring' => self::ESSENTIAL_TYPES,
      ],
      'all_events' => [
        'options'            => ['force' => FALSE, 'type' => NULL, 'essential' => FALSE, 'all_events' => TRUE],
        'expectedForce'      => FALSE,
        'expectedConfigDuring' => self::EVENT_TYPES,
      ],
      'selected types' => [
        'options'              => [
          'force' => FALSE,
          'type' => 'asset_deleted, asset_version_added',
          'essential' => FALSE,
          'all_events' => FALSE,
        ],
        'expectedForce'        => FALSE,
        'expectedConfigDuring' => ['asset_deleted', 'asset_version_added'],
      ],
    ];
  }

  /**
   * Tests the register command option resolution and config handling.
   *
   * @param array $options
   *   The command options.
   * @param bool $expectedForce
   *   The expected $force argument passed to register().
   * @param array|null $expectedConfigDuring
   *   The webhook_event_types config value expected while register() runs, or
   *   NULL when the config must be left untouched.
   *
   * @dataProvider providerRegisterOptions
   */
  #[DataProvider('providerRegisterOptions')]
  public function testRegisterOptionResolution(array $options, bool $expectedForce, ?array $expectedConfigDuring): void {
    $this->config('acquia_dam_webhooks.settings')
      ->set('webhook_event_types', ['asset_created'])
      ->save();

    $this->webhookManager->expects($this->once())
      ->method('register')
      ->with($expectedForce)
      ->willReturnCallback(function () use ($expectedConfigDuring): array {
        if ($expectedConfigDuring !== NULL) {
          $this->assertSame($expectedConfigDuring, $this->webhookEventTypes());
        }
        return [];
      });

    $this->command->register($options);

    $expectedAfter = $expectedConfigDuring === NULL ? ['asset_created'] : self::EVENT_TYPES;
    $this->assertSame($expectedAfter, $this->webhookEventTypes());
  }

  /**
   * Data provider for testRegisterResultHandling().
   *
   * @return array<string, array{registered: array, expectedOutput: string}>
   *   The register() result and the console output it must produce.
   */
  public static function providerRegisterResults(): array {
    return [
      'empty result warns' => [
        'registered'     => [],
        'expectedOutput' => 'No webhooks registered',
      ],
      'non-empty result shows table' => [
        'registered'     => ['asset_deleted' => 'id-1'],
        'expectedOutput' => 'Registered 1 webhook(s).',
      ],
    ];
  }

  /**
   * Tests the register command output for empty and non-empty results.
   *
   * @param array $registered
   *   The register() result keyed by event type.
   * @param string $expectedOutput
   *   The console output substring to expect.
   *
   * @dataProvider providerRegisterResults
   */
  #[DataProvider('providerRegisterResults')]
  public function testRegisterResultHandling(array $registered, string $expectedOutput): void {
    $this->webhookManager->expects($this->once())->method('register')->willReturn($registered);

    $this->command->register();

    $this->assertStringContainsString($expectedOutput, $this->output->fetch());
  }

  /**
   * Tests the register command aborts on unknown event types.
   *
   * @covers ::register
   */
  public function testRegisterUnknownTypeAborts(): void {
    $this->webhookManager->expects($this->never())->method('register');

    $this->command->register(['force' => FALSE, 'type' => 'bogus_type', 'essential' => FALSE, 'all_events' => FALSE]);

    $this->assertStringContainsString('Unknown event type', $this->output->fetch());
  }

  /**
   * Data provider for testDelegatingCommands().
   *
   * @return array<string, array{command: string, storedIds: array, delegatedMethod: string, expectsDelegation: bool, methodReturnValue: array|null, expectedOutput: string}>
   *   The command to invoke, stored webhook IDs, the delegated manager method,
   *   whether delegation must happen, the value for the method to return (NULL
   *   for void methods), and the expected console output.
   */
  public static function providerDelegatingCommands(): array {
    return [
      'deregister: no stored ids' => [
        'command'          => 'deregister',
        'storedIds'        => [],
        'delegatedMethod'  => 'deregisterAll',
        'expectsDelegation' => FALSE,
        'methodReturnValue' => NULL,
        'expectedOutput'   => 'No registered webhooks',
      ],
      'deregister: delegates' => [
        'command'          => 'deregister',
        'storedIds'        => ['asset_deleted' => 'id-1'],
        'delegatedMethod'  => 'deregisterAll',
        'expectsDelegation' => TRUE,
        'methodReturnValue' => NULL,
        'expectedOutput'   => 'All webhooks deregistered',
      ],
      'ping: no stored ids' => [
        'command'          => 'ping',
        'storedIds'        => [],
        'delegatedMethod'  => 'pingAll',
        'expectsDelegation' => FALSE,
        'methodReturnValue' => ['asset_deleted' => TRUE],
        'expectedOutput'   => 'No registered webhooks',
      ],
      'ping: delegates' => [
        'command'          => 'ping',
        'storedIds'        => ['asset_deleted' => 'id-1'],
        'delegatedMethod'  => 'pingAll',
        'expectsDelegation' => TRUE,
        'methodReturnValue' => ['asset_deleted' => TRUE],
        'expectedOutput'   => 'All webhooks responded to ping',
      ],
    ];
  }

  /**
   * Tests commands that delegate to the manager only when webhooks exist.
   *
   * @param string $command
   *   The command method to invoke.
   * @param array $storedIds
   *   The stored webhook IDs to return.
   * @param string $delegatedMethod
   *   The manager method that must (or must not) be invoked.
   * @param bool $expectsDelegation
   *   Whether delegation is expected.
   * @param array|null $methodReturnValue
   *   The value for the delegated method to return, or NULL for void methods.
   * @param string $expectedOutput
   *   The console output substring to expect.
   *
   * @dataProvider providerDelegatingCommands
   */
  #[DataProvider('providerDelegatingCommands')]
  public function testDelegatingCommands(string $command, array $storedIds, string $delegatedMethod, bool $expectsDelegation, ?array $methodReturnValue, string $expectedOutput): void {
    $this->webhookManager->method('getStoredWebhookIds')->willReturn($storedIds);
    $invocationMocker = $this->webhookManager->expects($expectsDelegation ? $this->once() : $this->never())
      ->method($delegatedMethod);
    if ($methodReturnValue !== NULL) {
      $invocationMocker->willReturn($methodReturnValue);
    }

    if ($command === 'deregister' && $expectsDelegation) {
      $this->config('acquia_dam_webhooks.settings')
        ->set('webhook_event_types', ['asset_deleted'])
        ->save();
    }

    $this->command->{$command}();

    $this->assertStringContainsString($expectedOutput, $this->output->fetch());

    // Deregistering must also clear the enabled event types from configuration,
    // otherwise cron / sync would silently re-register the webhooks.
    if ($command === 'deregister') {
      $this->assertSame(
        [],
        $this->config('acquia_dam_webhooks.settings')->get('webhook_event_types')
      );
    }
  }

  /**
   * Data provider for testSync().
   *
   * @return array<string, array{summary: array, expectedSubstrings: string[]}>
   *   The syncFromDam() summary and the console output substrings to expect.
   */
  public static function providerSync(): array {
    return [
      'all healthy' => [
        'summary'            => [
          'ok'       => ['asset_deleted'],
          'repaired' => [],
          'failed'   => [],
        ],
        'expectedSubstrings' => ['OK: asset_deleted', 'Sync complete.'],
      ],
      'repaired' => [
        'summary'            => [
          'ok'       => [],
          'repaired' => ['asset_version_added'],
          'failed'   => [],
        ],
        'expectedSubstrings' => ['Re-registered: asset_version_added', 'Sync complete.'],
      ],
      'failed' => [
        'summary'            => [
          'ok'       => [],
          'repaired' => [],
          'failed'   => ['asset_deleted'],
        ],
        'expectedSubstrings' => ['FAILED: asset_deleted', 'Some webhooks could not be re-registered'],
      ],
    ];
  }

  /**
   * Tests the sync command reports each syncFromDam() outcome.
   *
   * @param array $summary
   *   The syncFromDam() summary.
   * @param string[] $expectedSubstrings
   *   The console output substrings to expect.
   *
   * @dataProvider providerSync
   */
  #[DataProvider('providerSync')]
  public function testSync(array $summary, array $expectedSubstrings): void {
    $this->webhookManager->expects($this->once())->method('syncFromDam')->willReturn($summary);

    $this->command->sync();

    $output = $this->output->fetch();
    foreach ($expectedSubstrings as $expected) {
      $this->assertStringContainsString($expected, $output);
    }
  }

  /**
   * Data provider for testStatus().
   *
   * @return array<string, array{storedIds: array, expectedSubstrings: string[]}>
   *   The stored webhook IDs and the console output substrings to expect.
   */
  public static function providerStatus(): array {
    return [
      'registered rows' => [
        'storedIds'        => ['asset_deleted' => 'id-1'],
        'expectedSubstrings' => ['asset_deleted', 'id-1'],
      ],
      'empty' => [
        'storedIds'        => [],
        'expectedSubstrings' => ['No webhooks registered'],
      ],
    ];
  }

  /**
   * Tests the status command rendering.
   *
   * @param array $storedIds
   *   The stored webhook IDs to return.
   * @param string[] $expectedSubstrings
   *   The console output substrings to expect.
   *
   * @dataProvider providerStatus
   */
  #[DataProvider('providerStatus')]
  public function testStatus(array $storedIds, array $expectedSubstrings): void {
    $this->webhookManager->method('getStoredWebhookIds')->willReturn($storedIds);

    $this->command->status();

    $output = $this->output->fetch();
    foreach ($expectedSubstrings as $expected) {
      $this->assertStringContainsString($expected, $output);
    }
  }

}
