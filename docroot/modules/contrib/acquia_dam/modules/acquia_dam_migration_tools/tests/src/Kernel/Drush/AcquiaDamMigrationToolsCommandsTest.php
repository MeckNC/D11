<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Kernel\Drush;

use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\CommandError;
use Drupal\acquia_dam_migration_tools\Drush\Commands\AcquiaDamMigrationToolsCommands;
use Drupal\acquia_dam_migration_tools\Services\MigrationQueueService;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Tests\acquia_dam\Kernel\AcquiaDamKernelTestBase;
use Drush\Log\DrushLoggerManager;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Kernel tests for Acquia DAM migration Drush commands.
 *
 * @group acquia_dam
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Drush\Commands\AcquiaDamMigrationToolsCommands
 */
#[Group('acquia_dam')]
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
class AcquiaDamMigrationToolsCommandsTest extends AcquiaDamKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'acquia_dam_migration_tools',
    'taxonomy',
  ];

  /**
   * Captured logger messages keyed by level.
   *
   * @var array
   */
  protected array $loggerMessages = [];

  /**
   * The buffered output for capturing writeln() calls.
   *
   * @var \Symfony\Component\Console\Output\BufferedOutput
   */
  protected BufferedOutput $bufferedOutput;

  /**
   * The mocked migration queue service.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\MigrationQueueService|\PHPUnit\Framework\MockObject\MockObject
   */
  protected MigrationQueueService|MockObject $migrationQueueService;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->loggerMessages = [];
    $this->bufferedOutput = new BufferedOutput();
    $this->migrationQueueService = $this->createMock(MigrationQueueService::class);
  }

  /**
   * Creates the command instance with real services and mocked queue service.
   */
  protected function createCommand(
    ?ModuleHandlerInterface $moduleHandler = NULL,
  ): AcquiaDamMigrationToolsCommands {
    $command = new AcquiaDamMigrationToolsCommands(
      $this->container->get('config.factory'),
      $this->container->get('state'),
      $moduleHandler ?? $this->container->get('module_handler'),
      $this->migrationQueueService,
      $this->container->get('acquia_dam_migration_tools.utility'),
    );

    // Inject a capturing DrushLoggerManager.
    $logger = $this->createMock(DrushLoggerManager::class);
    $messages = &$this->loggerMessages;
    $logger->method('log')
      ->willReturnCallback(function ($level, $message) use (&$messages) {
        $messages[] = [$level => (string) $message];
      });
    $logger->method('notice')
      ->willReturnCallback(function ($message) use (&$messages) {
        $messages[] = ['notice' => (string) $message];
      });
    $logger->method('info')
      ->willReturnCallback(function ($message) use (&$messages) {
        $messages[] = ['info' => (string) $message];
      });
    $logger->method('warning')
      ->willReturnCallback(function ($message) use (&$messages) {
        $messages[] = ['warning' => (string) $message];
      });
    $logger->method('error')
      ->willReturnCallback(function ($message) use (&$messages) {
        $messages[] = ['error' => (string) $message];
      });
    $logger->method('success')
      ->willReturnCallback(function ($message) use (&$messages) {
        $messages[] = ['success' => (string) $message];
      });

    $reflection = new \ReflectionClass($command);
    $loggerProperty = $reflection->getProperty('logger');
    $loggerProperty->setAccessible(TRUE);
    $loggerProperty->setValue($command, $logger);

    // Inject buffered output so writeln() calls don't fail.
    $outputProperty = $reflection->getProperty('output');
    $outputProperty->setAccessible(TRUE);
    $outputProperty->setValue($command, $this->bufferedOutput);

    return $command;
  }

  /**
   * Asserts that the logger has a message containing the given substring.
   */
  protected function assertLoggerHasMessage(string $level, string $substring): void {
    $found = FALSE;
    foreach ($this->loggerMessages as $entry) {
      if (isset($entry[$level]) && str_contains($entry[$level], $substring)) {
        $found = TRUE;
        break;
      }
    }
    $this->assertTrue($found, "Expected a '{$level}' log message containing '{$substring}'.");
  }

  /**
   * @covers ::validateMigrationCommands
   * @dataProvider validateProvider
   */
  public function testValidateMigrationCommands(
    bool $acquia_dam_enabled,
    ?array $stored_values,
    ?string $expected_message_substring,
  ): void {
    // For the "disabled" case, inject a mocked moduleHandler.
    $moduleHandler = NULL;
    if (!$acquia_dam_enabled) {
      $moduleHandler = $this->createMock(ModuleHandlerInterface::class);
      $moduleHandler->method('moduleExists')
        ->willReturnMap([
          ['acquia_dam', FALSE],
        ]);
    }

    // Set migration config.
    $config_name = $this->container->get('acquia_dam_migration_tools.utility')
      ->getModuleSettingsName();
    if ($stored_values !== NULL) {
      $this->config($config_name)
        ->set('stored_values', $stored_values)
        ->save();
    }

    $command = $this->createCommand($moduleHandler);
    $command_data = $this->createMock(CommandData::class);

    $error = $command->validateMigrationCommands($command_data);

    if ($expected_message_substring === NULL) {
      $this->assertNull($error, 'Expected validation to pass (no CommandError).');
    }
    else {
      $this->assertInstanceOf(CommandError::class, $error);
      $this->assertStringContainsString(
        $expected_message_substring,
        (string) $error->getOutputData(),
        'Expected validation error message to contain the given substring.'
      );
    }
  }

  /**
   * Data provider for validate command.
   */
  public static function validateProvider(): array {
    return [
      'acquia_dam disabled' => [
        FALSE,
        [],
        'The Acquia DAM module must be enabled',
      ],
      'no stored_values' => [
        TRUE,
        [],
        'Migration preferences are not configured',
      ],
      'stored_values but no migrateable types' => [
        TRUE,
        [
          'core_media_types' => [
            'image' => [
              'include' => FALSE,
              'target_media_type' => '',
            ],
          ],
        ],
        'No core media types are configured for migration',
      ],
      'valid configuration' => [
        TRUE,
        [
          'core_media_types' => [
            'image' => [
              'include' => TRUE,
              'target_media_type' => 'dam_image',
            ],
          ],
        ],
        NULL,
      ],
    ];
  }

  /**
   * Validate migration preferences not set.
   */
  public function testSyncVocabularyWithNoConfiguration(): void {
    $command = $this->createCommand();
    $command->syncVocabulary();

    $this->assertLoggerHasMessage('error', 'Migration preferences are not configured');
  }

  /**
   * @covers ::syncVocabulary
   */
  public function testSyncVocabularyWithSuccess(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'include' => TRUE,
          'target_media_type' => 'dam_image',
        ],
      ],
    ];

    $config_name = $this->container->get('acquia_dam_migration_tools.utility')
      ->getModuleSettingsName();
    $this->config($config_name)
      ->set('stored_values', $stored_values)
      ->save();

    $vocab_result = [
      'processed' => 2,
      'added' => 5,
      'failed' => 0,
      'details' => [
        'keywords' => ['added' => 3, 'failed' => 0],
        'category' => ['added' => 2, 'failed' => 0],
      ],
    ];

    $this->migrationQueueService->expects(self::once())
      ->method('syncControlledVocabularyValues')
      ->with($stored_values)
      ->willReturn($vocab_result);

    $command = $this->createCommand();
    $command->syncVocabulary();

    $this->assertLoggerHasMessage('info', 'Synced 2 fields, added 5 values to DAM');

    // Verify state was set.
    $state_value = $this->container->get('state')
      ->get('acquia_dam.vocabulary_sync_last');
    $this->assertNotNull($state_value);
    $this->assertArrayHasKey('timestamp', $state_value);
    $this->assertSame($vocab_result, $state_value['result']);
  }

  /**
   * @covers ::syncVocabulary
   */
  public function testSyncVocabularyWithPartialFailures(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'include' => TRUE,
          'target_media_type' => 'dam_image',
        ],
      ],
    ];

    $config_name = $this->container->get('acquia_dam_migration_tools.utility')
      ->getModuleSettingsName();
    $this->config($config_name)
      ->set('stored_values', $stored_values)
      ->save();

    $vocab_result = [
      'processed' => 1,
      'added' => 2,
      'failed' => 1,
      'details' => [
        'keywords' => ['added' => 2, 'failed' => 1],
      ],
    ];

    $this->migrationQueueService->expects(self::once())
      ->method('syncControlledVocabularyValues')
      ->with($stored_values)
      ->willReturn($vocab_result);

    $command = $this->createCommand();
    $command->syncVocabulary();

    $this->assertLoggerHasMessage('info', 'Synced 1 fields, added 2 values to DAM');
    $this->assertLoggerHasMessage('warning', 'Failed to add 1 values');
  }

  /**
   * @covers ::queueMigration
   */
  public function testQueueMigrationWithValidConfiguration(): void {
    $stored_values = [
      'core_media_types' => [
        'image' => [
          'include' => TRUE,
          'target_media_type' => 'dam_image',
          'media_type_label' => 'Image',
        ],
      ],
    ];

    $config_name = $this->container->get('acquia_dam_migration_tools.utility')
      ->getModuleSettingsName();
    $this->config($config_name)
      ->set('stored_values', $stored_values)
      ->save();

    $this->migrationQueueService->expects(self::once())
      ->method('performMediaTypeOperations')
      ->with($stored_values);

    $stats = [
      [
        'media_type_label' => 'Image',
        'queued' => 10,
        'skipped' => 2,
      ],
    ];

    $this->migrationQueueService->expects(self::once())
      ->method('queueMediaForMigration')
      ->with($stored_values)
      ->willReturn($stats);

    $command = $this->createCommand();
    $command->queueMigration();

    $this->assertLoggerHasMessage('notice', 'Starting migration queue process');
    $this->assertLoggerHasMessage('notice', 'Step 1: Performing media type operations');
    $this->assertLoggerHasMessage('notice', 'Step 2: Queuing media items');
    $this->assertLoggerHasMessage('info', 'Queued 10 items');
  }

  /**
   * @covers ::migrationStatus
   */
  public function testMigrationStatusWithNoMigration(): void {
    $this->migrationQueueService->method('getQueueStatus')
      ->willReturn([
        'queue_count' => 0,
        'state' => [],
        'progress' => [],
      ]);

    $command = $this->createCommand();
    $command->migrationStatus();

    $this->assertLoggerHasMessage('notice', 'Run "drush acquia-dam:queue-migration" to start');
  }

  /**
   * @covers ::migrationStatus
   */
  public function testMigrationStatusWithInProgressMigration(): void {
    $queue_status = [
      'queue_count' => 5,
      'state' => [
        'status' => 'in_progress',
        'started' => 1700000000,
        'media_types' => [
          'dam_image' => ['media_type_label' => 'Image'],
        ],
      ],
      'progress' => [
        'dam_image' => [
          'total' => 20,
          'queued' => 5,
          'processed' => 2,
          'successful' => 2,
          'failed' => 0,
        ],
      ],
    ];

    $this->migrationQueueService->method('getQueueStatus')
      ->willReturn($queue_status);

    $command = $this->createCommand();
    $command->migrationStatus();

    $this->assertLoggerHasMessage('notice', 'Run "drush acquia-dam:process-migration" to continue processing');
  }

  /**
   * @covers ::migrationStatus
   */
  public function testMigrationStatusWithCompletedMigration(): void {
    $queue_status = [
      'queue_count' => 0,
      'state' => [
        'status' => 'completed',
        'started' => 1700000000,
        'media_types' => [],
      ],
      'progress' => [],
    ];

    $this->migrationQueueService->method('getQueueStatus')
      ->willReturn($queue_status);

    // Set migration finished state.
    $this->container->get('state')
      ->set('acquia_dam.migration_process_finished', 1700001000);

    $command = $this->createCommand();
    $command->migrationStatus();

    $this->assertLoggerHasMessage('info', 'Migration completed');
  }

  /**
   * @covers ::retryFailedUploads
   */
  public function testRetryFailedUploadsIsNoOp(): void {
    $command = $this->createCommand();
    $command->retryFailedUploads();

    $this->assertLoggerHasMessage('notice', 'Automatic retries are handled by the queue worker');
  }

  /**
   * @covers ::migrationReset
   */
  public function testMigrationResetWithNoMigration(): void {
    $this->migrationQueueService->method('getQueueStatus')
      ->willReturn([
        'queue_count' => 0,
        'state' => [],
      ]);

    $command = $this->createCommand();
    $command->migrationReset();

    $this->assertLoggerHasMessage('warning', 'No migration found to reset');
  }

  /**
   * @covers ::migrationClearConfig
   */
  public function testMigrationClearConfigWithNoConfiguration(): void {
    $command = $this->createCommand();
    $command->migrationClearConfig();

    $this->assertLoggerHasMessage('warning', 'No configuration found to clear');
  }

}
