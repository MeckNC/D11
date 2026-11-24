<?php

namespace Drupal\Tests\aggregator\Functional\Update;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\FunctionalTests\Update\UpdatePathTestBase;

/**
 * @covers aggregator_update_8606
 * @group Update
 * @group aggregator
 */
#[Group('Update')]
#[Group('aggregator')]
#[RunTestsInSeparateProcesses]
class AggregatorUpdateBrokenRssFeedViewTest extends UpdatePathTestBase {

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
      __DIR__ . '/../../../fixtures/update/aggregator_2_1_0.php',
    ];
  }

  /**
   * Ensure views.view.aggregator_rss_feed is updated.
   */
  public function testUpdateHookN(): void {
    $old_view_config = \Drupal::config('views.view.aggregator_rss_feed');
    $this->assertSame([
      'row' => [
        'type' => 'aggregator_rss',
        'options' => [
          'relationship' => 'none',
          'view_mode' => 'summary',
        ],
      ],
    ], $old_view_config->get('display.feed_items.display_options'));

    $this->runUpdates();

    $new_view_config = \Drupal::config('views.view.aggregator_rss_feed');
    $this->assertSame([
      'row' => [
        'type' => 'aggregator_rss',
        'options' => [
          'relationship' => 'none',
          'view_mode' => 'summary',
        ],
      ],
      'defaults' => [
        'arguments' => TRUE,
      ],
      'display_description' => '',
      'display_extenders' => [],
      'path' => 'aggregator/rss',
    ], $new_view_config->get('display.feed_items.display_options'));
  }

}
