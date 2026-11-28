<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_park\Unit;

use Drupal\meck_park\ParkImport;
use Drupal\meck_park\ParkTerms;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The park import rules, on records shaped like the county layer's.
 */
#[Group('meck_park')]
class ParkImportTest extends UnitTestCase {

  /**
   * A layer feature.
   */
  protected function feature(string $name, string $region, array $attributes = [], array $point = []): array {
    $point = $point ?: ['x' => -80.84, 'y' => 35.19];
    return [
      'attributes' => $attributes + [
        'prkname' => $name,
        'prkdist' => $region,
        'prktype' => 'Neighborhood',
        'prkaddr' => '1900 EAST BLVD',
        'city' => 'CHARLOTTE',
        'state' => 'NC',
        'zip' => '28203',
        'operdays' => 'Sun-Sat',
        'operhours' => 'Daylight',
        'reservfac' => 'No',
        'resvation' => 'https://apm.activecommunities.com/mecklenburgparks/Home',
      ],
      'geometry' => $point,
    ];
  }

  /**
   * Matching, titles, amenities, hours and reservations.
   */
  public function testPlan(): void {
    $list = [
      ['name' => 'Freedom Park', 'region' => 'Central', 'parkland' => FALSE],
      ['name' => 'Veterans Park', 'region' => 'Central', 'parkland' => FALSE],
      ['name' => 'Clarks Creek Park and Nature Preserve', 'region' => 'North', 'parkland' => FALSE],
      ['name' => 'Wilmore Centennial Park', 'region' => 'Central', 'parkland' => FALSE],
      ['name' => 'Back Creek Park', 'region' => 'North', 'parkland' => TRUE],
      ['name' => 'Nowhere Park', 'region' => 'South', 'parkland' => FALSE],
      ['name' => 'Jeff Adams Tennis Center', 'region' => 'South', 'parkland' => FALSE],
    ];
    $features = [
      $this->feature('Freedom Park', 'Central', [
        'playground' => 'Yes',
        'playswings' => 'Yes',
        'walking' => 'Yes',
        'trlrunning' => 'Yes',
        'restroom' => 'No',
        'adacomply' => 'Yes',
        'fitness' => 'Yes',
        'reservfac' => 'Yes',
      ]),
      $this->feature('Veterans Park', 'North', ['dogpark' => 'Yes', 'city' => 'HUNTERSVILLE']),
      $this->feature('Veterans Park', 'Central', ['tennis' => 'Yes']),
      $this->feature('Clarks Creek Park', 'North', ['bicycleltr' => 'Yes']),
      $this->feature('Clarks Creek Nature Preserve', 'North', ['prktype' => 'Nature Preserve', 'mtbcycle' => 'Yes']),
      $this->feature('Wilmore Centennial Park at Southend', 'Central'),
      $this->feature('Back Creek Park', 'North'),
    ];
    $plan = ParkImport::plan($list, $features);
    $this->assertSame(['Nowhere Park'], $plan['unmatched']);
    $parks = array_column($plan['parks'], NULL, 'list_name');
    $this->assertArrayNotHasKey('Back Creek Park', $parks, 'Parkland without facilities is left out.');
    $this->assertArrayNotHasKey('Jeff Adams Tennis Center', $parks, 'Built as its own page.');
    $this->assertSame('Neighborhood', $parks['Freedom Park']['type']);

    $freedom = $parks['Freedom Park'];
    $this->assertSame(['Playground', 'Swings', 'Walking and Running Trails'], $freedom['amenities']);
    $this->assertSame('Daily, dawn to dusk', $freedom['hours']);
    $this->assertSame('35.190000, -80.840000', $freedom['location']);
    $this->assertSame([
      'country_code' => 'US',
      'address_line1' => '1900 East Blvd',
      'locality' => 'Charlotte',
      'administrative_area' => 'NC',
      'postal_code' => '28203',
    ], $freedom['address']);
    $this->assertSame([
      'uri' => 'https://apm.activecommunities.com/mecklenburgparks/Home',
      'title' => 'Make a Reservation',
    ], $freedom['reserve']);

    // The Charlotte Veterans Park (by region), without reservations.
    $this->assertSame(['Tennis'], $parks['Veterans Park']['amenities']);
    $this->assertNull($parks['Veterans Park']['reserve']);

    // Two points: both amenities, the preserve, the list name as title.
    $clarks = $parks['Clarks Creek Park and Nature Preserve'];
    $this->assertSame('Clarks Creek Park and Nature Preserve', $clarks['title']);
    $this->assertSame(['Nature Preserve', 'Mountain Biking Trails'], $clarks['amenities']);
    $this->assertSame('Neighborhood', $clarks['type'], 'The main point (the park) gives the type.');
    $preserve = ParkImport::park(['name' => 'Latta Nature Preserve', 'region' => 'North'], [$this->feature('Latta Nature Preserve', 'North', ['prktype' => 'Nature Preserve'])]);
    $this->assertSame('Community', $preserve['type']);
    $this->assertContains('Nature Preserve', $preserve['amenities']);

    // The longer name wins.
    $this->assertSame('Wilmore Centennial Park at Southend', $parks['Wilmore Centennial Park']['title']);

    // Every amenity the import can set is a seeded term.
    foreach (ParkImport::FLAGS as $amenity) {
      $this->assertArrayHasKey($amenity, ParkTerms::AMENITIES, $amenity);
    }
    $this->assertArrayHasKey('Nature Preserve', ParkTerms::AMENITIES);
  }

  /**
   * Hours, names and addresses.
   */
  public function testHelpers(): void {
    $this->assertSame('Hours vary', ParkImport::hours(['operdays' => 'Other', 'operhours' => 'Varies']));
    $this->assertSame('', ParkImport::hours(['operdays' => 'Non-Operational', 'operhours' => 'Non-Operational']));
    $this->assertSame('Mon-Fri, 8 a.m. to 5 p.m.', ParkImport::hours(['operdays' => 'Mon-Fri', 'operhours' => '8-5']));
    $this->assertSame(ParkImport::norm('R.C. Bradford Park'), ParkImport::norm('RC  Bradford park'));
    $this->assertSame(ParkImport::norm('Ferrelltown Park & Preserve'), ParkImport::norm('Ferrelltown Park and Preserve'));
    $this->assertSame('10012 Moores Chapel Lp', ParkImport::titleCase('10012 MOORES CHAPEL LP'));
    $this->assertNull(ParkImport::address(['prkaddr' => '']));
    $this->assertSame('', ParkImport::location(['x' => 1450000, 'y' => 550000]));
  }

}
