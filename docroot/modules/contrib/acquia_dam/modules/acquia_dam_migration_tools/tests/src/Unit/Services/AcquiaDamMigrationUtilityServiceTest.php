<?php

declare(strict_types=1);

namespace Drupal\Tests\acquia_dam_migration_tools\Unit\Services;

use Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the AcquiaDamMigrationUtilityService.
 *
 * @group acquia_dam_migration_tools
 *
 * @coversDefaultClass \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
 */
#[Group('acquia_dam_migration_tools')]
#[RunTestsInSeparateProcesses]
final class AcquiaDamMigrationUtilityServiceTest extends UnitTestCase {

  /**
   * The utility service under test.
   *
   * @var \Drupal\acquia_dam_migration_tools\Services\AcquiaDamMigrationUtilityService
   */
  protected AcquiaDamMigrationUtilityService $service;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->service = new AcquiaDamMigrationUtilityService();
  }

  /**
   * @covers ::getModuleSettingsName
   */
  public function testGetModuleSettingsName(): void {
    self::assertSame(
      'acquia_dam_migration_tools.migration_preferences',
      $this->service->getModuleSettingsName()
    );
  }

  /**
   * @covers ::getQueueName
   */
  public function testGetQueueName(): void {
    self::assertSame('acquia_dam_media_migration', $this->service->getQueueName());
  }

  /**
   * @covers ::getQueueMapTable
   */
  public function testGetQueueMapTable(): void {
    self::assertSame('acquia_dam_migration_queue_map', $this->service->getQueueMapTable());
  }

  /**
   * @covers ::getLockName
   */
  public function testGetLockName(): void {
    self::assertSame('acquia_dam_migration_progress', $this->service->getLockName());
  }

  /**
   * @covers ::getAltTextField
   */
  public function testGetAltTextField(): void {
    self::assertSame('alt_text', $this->service->getAltTextField());
  }

  /**
   * @covers ::getVocabFieldTypes
   */
  public function testGetVocabFieldTypes(): void {
    self::assertSame([
      'selection_list',
      'selection_list_multi',
      'checkboxes',
    ], $this->service->getVocabFieldTypes());
  }

  /**
   * @covers ::getStateQueueKey
   */
  public function testGetStateQueueKey(): void {
    self::assertSame('acquia_dam.migration_queue_state', $this->service->getStateQueueKey());
  }

  /**
   * @covers ::getStateProgressKey
   */
  public function testGetStateProgressKey(): void {
    self::assertSame('acquia_dam.migration_progress', $this->service->getStateProgressKey());
  }

  /**
   * @covers ::getStateProcessFinishedKey
   */
  public function testGetStateProcessFinishedKey(): void {
    self::assertSame('acquia_dam.migration_process_finished', $this->service->getStateProcessFinishedKey());
  }

  /**
   * @covers ::getStateMigratedDataKey
   */
  public function testGetStateMigratedDataKey(): void {
    self::assertSame('acquia_dam.migrated_data', $this->service->getStateMigratedDataKey());
  }

  /**
   * @covers ::getStateFailedUploadsKey
   */
  public function testGetStateFailedUploadsKey(): void {
    self::assertSame('acquia_dam.failed_uploads', $this->service->getStateFailedUploadsKey());
  }

  /**
   * @covers ::getResetStateKeys
   */
  public function testGetResetStateKeys(): void {
    self::assertSame([
      'acquia_dam.migration_queue_state',
      'acquia_dam.migration_progress',
      'acquia_dam.migration_process_finished',
      'acquia_dam.migrated_data',
      'acquia_dam.failed_uploads',
    ], $this->service->getResetStateKeys());
  }

}
