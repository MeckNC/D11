<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam\Unit\Service;

use Drupal\acquia_dam\IntegrationLinkRegister;
use Drupal\acquia_dam\MediaTypeResolver;
use Drupal\acquia_dam\Service\IntegrationLinksBatchProcessor;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Unit tests for IntegrationLinksBatchProcessor service.
 *
 * @group acquia_dam_unit
 * @coversDefaultClass \Drupal\acquia_dam\Service\IntegrationLinksBatchProcessor
 */
#[Group('acquia_dam_unit')]
class IntegrationLinksBatchProcessorTest extends UnitTestCase {

  /**
   * The integration link register mock.
   *
   * @var \Drupal\acquia_dam\IntegrationLinkRegister|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $integrationLinkRegister;

  /**
   * The entity type manager mock.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $entityTypeManager;

  /**
   * The database mock.
   *
   * @var \Drupal\Core\Database\Connection|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $database;

  /**
   * The module handler mock.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $moduleHandler;

  /**
   * The logger factory mock.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $loggerFactory;

  /**
   * A real MediaTypeResolver instance, injected into the batch processor.
   *
   * MediaTypeResolver is a final class, so it cannot be mocked directly; its
   * getDamMediaTypes() is exercised through the mocked entity type manager
   * instead.
   *
   * @var \Drupal\acquia_dam\MediaTypeResolver
   */
  protected $mediaTypeResolver;

  /**
   * The batch processor under test.
   *
   * @var \Drupal\acquia_dam\Service\IntegrationLinksBatchProcessor
   */
  protected $batchProcessor;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->integrationLinkRegister = $this->createMock(IntegrationLinkRegister::class);
    $this->entityTypeManager = $this->createMock(EntityTypeManagerInterface::class);
    $this->database = $this->createMock(Connection::class);
    $this->moduleHandler = $this->createMock(ModuleHandlerInterface::class);
    $this->loggerFactory = $this->createMock(LoggerChannelFactoryInterface::class);

    $this->mediaTypeResolver = new MediaTypeResolver($this->entityTypeManager);

    // Setup logger.
    $logger = $this->createMock(LoggerChannelInterface::class);
    $this->loggerFactory->method('get')->willReturn($logger);

    $this->batchProcessor = new IntegrationLinksBatchProcessor(
      $this->integrationLinkRegister,
      $this->entityTypeManager,
      $this->database,
      $this->moduleHandler,
      $this->loggerFactory,
      $this->mediaTypeResolver
    );
  }

  /**
   * @covers ::isEnhancedModeEnabled
   */
  public function testIsEnhancedModeEnabledTrue(): void {
    $this->moduleHandler->method('moduleExists')
      ->with('acquia_dam_integration_links')
      ->willReturn(TRUE);

    $result = $this->batchProcessor->isEnhancedModeEnabled();
    $this->assertTrue($result);
  }

  /**
   * @covers ::isEnhancedModeEnabled
   */
  public function testIsEnhancedModeEnabledFalse(): void {
    $this->moduleHandler->method('moduleExists')
      ->with('acquia_dam_integration_links')
      ->willReturn(FALSE);

    $result = $this->batchProcessor->isEnhancedModeEnabled();
    $this->assertFalse($result);
  }

  /**
   * @covers ::processMediaEntities
   */
  public function testProcessMediaEntitiesEmpty(): void {
    // Mock the media_type storage to return no media types with DAM source.
    $storage = $this->createMock(EntityStorageInterface::class);
    $storage->method('loadMultiple')->willReturn([]);

    $this->entityTypeManager->method('getStorage')
      ->willReturnCallback(function ($entity_type) use ($storage) {
        if ($entity_type === 'media_type') {
          return $storage;
        }
        return $this->createMock(EntityStorageInterface::class);
      });

    // Mock destruct method exists.
    $this->integrationLinkRegister->method('destruct');

    $results = $this->batchProcessor->processMediaEntities();

    $this->assertSame(0, $results['total_queued']);
    $this->assertSame(0, $results['total_processed']);
    $this->assertEmpty($results['media_types']);
  }

  /**
   * @covers ::processContentEntities
   */
  public function testProcessContentEntitiesWithEnhancedModeDisabled(): void {
    $this->moduleHandler->method('moduleExists')->willReturn(FALSE);

    // Mock destruct method.
    $this->integrationLinkRegister->method('destruct');

    $results = $this->batchProcessor->processContentEntities();

    $this->assertSame(0, $results['content_queued']);
    $this->assertSame(0, $results['content_processed']);
  }

}
