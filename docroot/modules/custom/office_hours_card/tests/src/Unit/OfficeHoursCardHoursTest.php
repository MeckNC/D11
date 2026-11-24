<?php

declare(strict_types=1);

namespace Drupal\Tests\office_hours_card\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Tests\UnitTestCase;
use Drupal\office_hours_card\OfficeHoursCardHours;

/**
 * Tests the display rows for grouped and ungrouped weekly hours.
 *
 * @group office_hours_card
 */
final class OfficeHoursCardHoursTest extends UnitTestCase {

  private const WEEKDAY_RANGES = [[480, 1020]];
  private const WEEKEND_RANGES = [[540, 720]];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * A closed weekend pair becomes two rows after the weekday range.
   */
  public function testGroupedClosedWeekend(): void {
    $week = array_fill(1, 5, self::WEEKDAY_RANGES) + [6 => [], 7 => []];
    $rows = OfficeHoursCardHours::rows($week, TRUE);

    $this->assertSame(['1,2,3,4,5', '6', '7'], array_column($rows, 'days'));
    $this->assertSame([5, 1, 1], array_column($rows, 'count'));
    $this->assertSame(['Monday', 'Saturday', 'Sunday'], array_column($rows, 'first'));
    $this->assertSame(['Friday', 'Saturday', 'Sunday'], array_column($rows, 'last'));
    $this->assertSame([FALSE, TRUE, TRUE], array_column($rows, 'closed'));
  }

  /**
   * Both weekend rows retain the shared open hours.
   */
  public function testGroupedOpenWeekend(): void {
    $week = array_fill(1, 5, self::WEEKDAY_RANGES) + array_fill(6, 2, self::WEEKEND_RANGES);
    $weekend = array_slice(OfficeHoursCardHours::rows($week, TRUE), 1);
    $ranges = [['a' => '9 a.m.', 'b' => 'noon']];

    $this->assertSame(['6', '7'], array_column($weekend, 'days'));
    $this->assertSame([FALSE, FALSE], array_column($weekend, 'closed'));
    $this->assertSame([$ranges, $ranges], array_column($weekend, 'ranges'));
  }

  /**
   * Ungrouped hours produce one row per day.
   */
  public function testUngroupedWeek(): void {
    $week = array_fill(1, 7, self::WEEKDAY_RANGES);
    $rows = OfficeHoursCardHours::rows($week, FALSE);

    $this->assertSame(['1', '2', '3', '4', '5', '6', '7'], array_column($rows, 'days'));
    $this->assertSame(array_fill(0, 7, 1), array_column($rows, 'count'));
  }

  /**
   * Friday through Sunday stays grouped when all three days share hours.
   */
  public function testGroupedFridayThroughSunday(): void {
    $week = array_fill(1, 4, self::WEEKDAY_RANGES) + array_fill(5, 3, self::WEEKEND_RANGES);
    $rows = OfficeHoursCardHours::rows($week, TRUE);

    $this->assertSame(['1,2,3,4', '5,6,7'], array_column($rows, 'days'));
    $this->assertSame([4, 3], array_column($rows, 'count'));
  }

}
