<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\Address;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Addresses are in AP style (Mike's rule, Jan. 2, 2027).
 */
#[Group('meck_component_base')]
final class AddressTest extends UnitTestCase {

  public function testFormat(): void {
    foreach ([
      '2145 Suttle Ave. Charlotte, NC 28208 United States' => '2145 Suttle Ave., Charlotte, NC 28208',
      '2145 Suttle Avenue Charlotte, NC 28208' => '2145 Suttle Ave., Charlotte, NC 28208',
      '2145 Suttle Avenue, Charlotte, NC 28208, which is open' => '2145 Suttle Ave., Charlotte, NC 28208, which is open',
      '600 East 4th Street' => '600 E. Fourth St.',
      '600 E. Fourth St., 4th floor' => '600 E. Fourth St., fourth floor',
      '2145 Suttle Avenue, Charlotte, NC 28208, 4th floor Pine and Fraser Fir Rooms, Charlotte, NC 28208' => '2145 Suttle Ave., fourth floor Pine and Fraser Fir Rooms, Charlotte, NC 28208',
      "Rozzelle Building\n2145 Suttle Avenue\nCharlotte, NC 28208" => "Rozzelle Building\n2145 Suttle Ave.\nCharlotte, NC 28208",
      '2145 Suttle Ave., Hal Marshall Conference Room, Fourth Floor, Charlotte, NC 28208' => '2145 Suttle Ave., Hal Marshall Conference Room, fourth floor, Charlotte, NC 28208',
      '2900 W Trade St., Charlotte' => '2900 W. Trade St., Charlotte',
      '4850 Equipment Dr, Charlotte, NC 28269' => '4850 Equipment Drive, Charlotte, NC 28269',
      '1801 Yorkmont Rd., Charlotte, North Carolina 28217' => '1801 Yorkmont Road, Charlotte, NC 28217',
      '1130 EASTWAY DRIVE' => '1130 Eastway Drive',
      '3205 Freedom Drive, Suite 6000 Charlotte, NC 28208' => '3205 Freedom Drive, Suite 6000, Charlotte, NC 28208',
      '100 East Boulevard, Charlotte NC 28203' => '100 East Blvd., Charlotte, NC 28203',
      '100 St. John Street' => '100 St. John St.',
      '900 Martin Luther King Jr. Boulevard' => '900 Martin Luther King Jr. Blvd.',
      'Go to 5 Beatties Ford Road. Then park.' => 'Go to 5 Beatties Ford Road. Then park.',
      '<p>600 E 4th St<br>Charlotte, NC&nbsp;28202<br />United States</p>' => '<p>600 E. Fourth St.<br>Charlotte, NC 28202</p>',
      '<span class="postal-code">NC 28202</span><br><span class="country">United States</span></p>' => '<span class="postal-code">NC 28202</span></p>',
      // Not addresses, or not for people to read.
      'I-85 Equipment Drive Monitoring Station' => 'I-85 Equipment Drive Monitoring Station',
      'The 2026 Main Street Festival' => 'The 2026 Main Street Festival',
      'on Suttle Avenue, near 3 Road crews' => 'on Suttle Avenue, near 3 Road crews',
      'In 2026 we drive to 10 places' => 'In 2026 we drive to 10 places',
      'made in the United States since 2020' => 'made in the United States since 2020',
      '<a href="https://a.org/?q=2145 Suttle Avenue">Map</a>' => '<a href="https://a.org/?q=2145 Suttle Avenue">Map</a>',
      '<script>var a="2145 Suttle Avenue";</script> 1' => '<script>var a="2145 Suttle Avenue";</script> 1',
    ] as $old => $new) {
      $this->assertSame($new, Address::format($old));
      $this->assertSame($new, Address::format($new));
    }
  }

  /**
   * The street and the city are on their own lines.
   */
  public function testLines(): void {
    $this->assertSame("4850 Equipment Drive\nCharlotte, NC 28269", Address::lines('4850 Equipment Dr, Charlotte, NC 28269'));
    $this->assertSame("Rozzelle Building\n2145 Suttle Ave.\nCharlotte, NC 28208", Address::lines("Rozzelle Building\n2145 Suttle Ave.\nCharlotte, NC 28208"));
    $this->assertSame('Bryant Park', Address::lines('Bryant Park'));
  }

}
