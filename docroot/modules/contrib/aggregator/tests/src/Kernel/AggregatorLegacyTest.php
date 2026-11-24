<?php

namespace Drupal\Tests\aggregator\Kernel;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\Component\Utility\DeprecationHelper;
use Drupal\aggregator\Entity\Feed;
use Drupal\KernelTests\Core\Entity\EntityKernelTestBase;

/**
 * Tests the deprecations of Aggregator.
 *
 * @group legacy
 * @group aggregator
 */
#[IgnoreDeprecations]
#[Group('aggregator')]
#[RunTestsInSeparateProcesses]
class AggregatorLegacyTest extends EntityKernelTestBase {

  /**
   * Modules to install.
   *
   * @var array
   */
  protected static $modules = ['aggregator', 'options'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('aggregator_feed');
  }

  /**
   * @covers \Drupal\aggregator\Entity\Feed::__get
   */
  public function testDeprecationFeedProperties() {
    $feed = Feed::create([]);
    // @phpstan-ignore-next-line
    DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.4.0', fn() => $this->expectUserDeprecationMessage('The $items property is deprecated in aggregator:2.1.0 and will be removed from aggregator:3.0.0. See https://www.drupal.org/node/3386012'), fn() => $this->expectDeprecation('The $items property is deprecated in aggregator:2.1.0 and will be removed from aggregator:3.0.0. See https://www.drupal.org/node/3386012'));
    $feed->items = [];
    $this->assertSame([], $feed->items);
    // @phpstan-ignore-next-line
    DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.4.0', fn() => $this->expectUserDeprecationMessage('The $source_string property is deprecated in aggregator:2.1.0 and will be removed from aggregator:3.0.0. See https://www.drupal.org/node/3386012'), fn() => $this->expectDeprecation('The $source_string property is deprecated in aggregator:2.1.0 and will be removed from aggregator:3.0.0. See https://www.drupal.org/node/3386012'));
    $feed->source_string = 'abcde';
    $this->assertSame('abcde', $feed->source_string);
  }

}
