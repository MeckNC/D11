<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ApDate;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * #586: AP event dates and times (ApDate 1.6.8).
 */
#[Group('meck_component_base')]
class ApDateEventTest extends UnitTestCase {

  /**
   * Noon, Dec. 7, 2026, New York.
   */
  protected const NOW = 1796662800;

  /**
   * Every month: AP abbreviations, the year only when not this year.
   */
  public function testDateThisYear(): void {
    $expected = [1 => 'Jan.', 'Feb.', 'March', 'April', 'May', 'June', 'July', 'Aug.', 'Sept.', 'Oct.', 'Nov.', 'Dec.'];
    foreach ($expected as $m => $month) {
      $ts = (new \DateTimeImmutable(sprintf('2026-%02d-08 18:00', $m), new \DateTimeZone('America/New_York')))->getTimestamp();
      $this->assertStringEndsWith(", $month 8", ApDate::dateThisYear($ts, TRUE, 'America/New_York', self::NOW));
    }
    $dec8 = (new \DateTimeImmutable('2026-12-08 18:00', new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame('Tuesday, Dec. 8', ApDate::dateThisYear($dec8, TRUE, 'America/New_York', self::NOW));
    $jan5 = (new \DateTimeImmutable('2027-01-05 18:00', new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame('Tuesday, Jan. 5, 2027', ApDate::dateThisYear($jan5, TRUE, 'America/New_York', self::NOW));
    $this->assertStringNotContainsString('th', ApDate::dateThisYear($jan5, FALSE, 'America/New_York', self::NOW));
  }

  /**
   * Times and ranges: on the hour, half hours, noon, midnight, shared suffix.
   */
  public function testTimeSpan(): void {
    $this->assertSame('6 p.m.', ApDate::minutes(18 * 60));
    $this->assertSame('6:30 p.m.', ApDate::minutes(18 * 60 + 30));
    $this->assertSame('noon', ApDate::minutes(720));
    $this->assertSame('midnight', ApDate::minutes(0));
    $this->assertSame('6 to 8 p.m.', ApDate::timeSpan(18 * 60, 20 * 60));
    $this->assertSame('6:30 to 8 p.m.', ApDate::timeSpan(18 * 60 + 30, 20 * 60));
    $this->assertSame('11:30 a.m. to 1 p.m.', ApDate::timeSpan(11 * 60 + 30, 13 * 60));
    $this->assertSame('noon to 1:30 p.m.', ApDate::timeSpan(720, 13 * 60 + 30));
    $this->assertSame('10 a.m. to noon', ApDate::timeSpan(600, 720));
    $this->assertSame('9 p.m. to midnight', ApDate::timeSpan(21 * 60, 1440));
    $this->assertSame('9 a.m.', ApDate::timeSpan(540, 540));
  }

  /**
   * The cache never outlives Dec. 31.
   */
  public function testSecondsToYearEnd(): void {
    $jan1 = (new \DateTimeImmutable('2027-01-01 00:00', new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame($jan1 - self::NOW, ApDate::secondsToYearEnd('America/New_York', self::NOW));
    $this->assertSame(60, ApDate::secondsToYearEnd('America/New_York', $jan1 - 10));
  }


  /**
   * #570: "Dec. 7, 1:20 a.m.", the year only when not this year.
   */
  public function testStamp(): void {
    $t = (new \DateTimeImmutable('2026-12-07 01:20:03', new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame('Dec. 7, 1:20 a.m.', ApDate::stamp($t, 'America/New_York', self::NOW));
    $old = (new \DateTimeImmutable('2025-09-30 12:00', new \DateTimeZone('America/New_York')))->getTimestamp();
    $this->assertSame('Sept. 30, 2025, noon', ApDate::stamp($old, 'America/New_York', self::NOW));
  }

}
