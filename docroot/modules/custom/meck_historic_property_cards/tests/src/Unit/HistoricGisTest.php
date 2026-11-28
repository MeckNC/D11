<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_historic_property_cards\Unit;

use Drupal\meck_historic_property_cards\HistoricGis;
use Drupal\Tests\UnitTestCase;

/**
 * County GIS details for historic property pages.
 *
 * @group meck_historic_property_cards
 */
final class HistoricGisTest extends UnitTestCase {

  /**
   * A few layer rows, one landmark on two parcels.
   */
  private function features(): array {
    $rows = [
      [
        'name' => 'Charles Alexander House',
        'address' => '203 Church St',
        'location' => 'Huntersvillle',
        'type' => 'Farmhouse',
        'year' => 1880,
      ],
      [
        'name' => 'Highland Park Mill No. 3',
        'address' => '2901 N Davidson St',
        'location' => 'North Charlotte',
        'type' => 'mill',
      ],
      [
        'name' => 'Highland Park Mill No. 3',
        'archstyle' => 'Romanesque  Revival',
        'latitude' => 35.2412346,
        'longitude' => -80.8098765,
      ],
      [
        'name' => 'Potts Barber Shop',
        'address' => '21324 Catawba Ave',
        'location' => 'Cornelius',
        'type' => 'Barbershop',
        'desigdate' => 946702800000,
      ],
      ['name' => 'Smith House', 'location' => 'Charlotte'],
    ];
    $blank = [
      'address' => '',
      'location' => '',
      'type' => '',
      'archstyle' => '',
      'year' => NULL,
      'desigdate' => NULL,
      'latitude' => NULL,
      'longitude' => NULL,
    ];
    return array_map(static fn(array $a): array => ['attributes' => $a + $blank], $rows);
  }

  /**
   * Names, looser names and addresses for matching.
   */
  public function testKeys(): void {
    $this->assertSame('charles alexander house', HistoricGis::norm('Alexander House, Charles'));
    $this->assertSame('cemeteries 1 and 2 of sugaw creek', HistoricGis::norm('The Cemeteries #1 & #2 of Sugaw Creek'));
    $this->assertSame('hajoca', HistoricGis::loose('Hajoca Building'));
    $this->assertSame('2901 DAVIDSON', HistoricGis::addressKey('2901 N. Davidson St.'));
    $this->assertSame('318 CHAIRMAN', HistoricGis::addressKey('318 & 312 Chairman Blake Ln'));
    $this->assertSame('4431 NECK', HistoricGis::addressKey('4431, 4100, 4598, 4198  Neck Rd'));
    $this->assertSame('', HistoricGis::addressKey('Neck Rd'));
  }

  /**
   * One record per landmark; match by name, looser name, then address.
   */
  public function testIndexAndMatch(): void {
    $index = HistoricGis::index($this->features());
    $this->assertCount(4, $index['records']);
    $mill = $index['records']['highland park mill no 3'];
    $this->assertSame('2901 N Davidson St', $mill['address']);
    $this->assertSame('Romanesque  Revival', $mill['archstyle']);

    $this->assertSame('Charles Alexander House', HistoricGis::match($index, 'Alexander House, Charles', '')['name']);
    $this->assertSame('Highland Park Mill No. 3', HistoricGis::match($index, 'Highland Park Mill No. 3', '')['name']);
    $this->assertSame('Potts Barber Shop', HistoricGis::match($index, 'Potts Barbershop', '21324 and 21328 Catawba Ave')['name']);
    $this->assertNull(HistoricGis::match($index, 'Somewhere Else', '1 Main St'));
  }

  /**
   * Neighborhood: fixed spelling; none when broad, an address or the region.
   */
  public function testNeighborhood(): void {
    $this->assertSame('Huntersville', HistoricGis::neighborhood(['location' => 'Huntersvillle']));
    $this->assertSame('', HistoricGis::neighborhood(['location' => 'Huntersville'], 'Huntersville'));
    $this->assertSame('Fourth Ward', HistoricGis::neighborhood(['location' => 'Fourth Ward'], 'Uptown'));
    $this->assertSame('', HistoricGis::neighborhood(['location' => 'Charlotte']));
    $this->assertSame('', HistoricGis::neighborhood(['location' => '529 North Poplar St']));
    $this->assertSame('', HistoricGis::neighborhood(['location' => NULL]));
  }

  /**
   * Types sorted into hl.mecknc.gov's ten.
   */
  public function testTypes(): void {
    $this->assertSame('House', HistoricGis::type(['type' => 'Farmhouse']));
    $this->assertSame('Mill', HistoricGis::type(['type' => 'mill']));
    $this->assertSame('Building', HistoricGis::type(['type' => 'Post Office']));
    $this->assertSame('Stadium', HistoricGis::type(['type' => 'Coliseum']));
    $this->assertSame('Miscellaneous', HistoricGis::type(['type' => 'Stone Gates']));
    $this->assertSame('House', HistoricGis::type(['type' => NULL, 'name' => 'R Kent and Gertrude N Blair House']));
    $this->assertSame('', HistoricGis::type(['type' => 'Spaceship']));
    $ten = [
      'House', 'Building', 'School', 'Church', 'Mill',
      'Cemetery', 'Fire Station', 'Store', 'Stadium', 'Miscellaneous',
    ];
    $this->assertSame([], array_diff(array_unique(HistoricGis::TYPES), $ten));
  }

  /**
   * Year, designation date, map location and style.
   */
  public function testValues(): void {
    $this->assertSame('1880', HistoricGis::year(['year' => 1880]));
    $this->assertSame('', HistoricGis::year(['year' => 0]));
    $this->assertSame('2000-01-01', HistoricGis::designationDate(['desigdate' => 946702800000]));
    $this->assertSame('', HistoricGis::designationDate(['desigdate' => NULL]));
    $point = ['latitude' => 35.2412346, 'longitude' => -80.8098765];
    $this->assertSame('35.241235, -80.809877', HistoricGis::location($point));
    $this->assertSame('', HistoricGis::location(['latitude' => 0, 'longitude' => 0]));
    $this->assertSame('Romanesque Revival', HistoricGis::style(['archstyle' => ' Romanesque  Revival ']));
  }

}
