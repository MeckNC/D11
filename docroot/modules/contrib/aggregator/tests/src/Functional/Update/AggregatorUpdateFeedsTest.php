<?php

namespace Drupal\Tests\aggregator\Functional\Update;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\FunctionalTests\Update\UpdatePathTestBase;

/**
 * Tests updates to Feed entities.
 *
 * @group Update
 * @group aggregator
 */
#[Group('Update')]
#[Group('aggregator')]
#[RunTestsInSeparateProcesses]
class AggregatorUpdateFeedsTest extends UpdatePathTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setDatabaseDumpFiles(): void {
    if (version_compare(\Drupal::VERSION, '12.0-dev', '>=')) {
      $this->markTestSkipped('The database dumps are too old for D12.');
    }
    $this->databaseDumpFiles = [
      $this->root . '/core/modules/system/tests/fixtures/update/drupal-10.3.0.filled.standard.php.gz',
      __DIR__ . '/../../../fixtures/update/aggregator.php',
    ];
  }

  /**
   * @covers aggregator_update_8605
   */
  public function testUpdateHookN(): void {
    $this->runUpdates();
    $update_manager = \Drupal::entityDefinitionUpdateManager();
    $this->assertNull($update_manager->getFieldStorageDefinition('hash', 'aggregator_feed'));

  }

}
