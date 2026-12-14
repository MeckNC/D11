<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_facility_cards\Unit;

use Drupal\meck_facility_cards\FacilitySource;
use Drupal\meck_facility_cards\Plugin\Block\MeckFacilityCardsBlock;
use Drupal\Tests\UnitTestCase;

/**
 * Copies, hubs, categories, addresses and settings.
 *
 * @group meck_facility_cards
 */
final class FacilityCardsTest extends UnitTestCase {

  /**
   * A facility card as FacilitySource::rowToCard() makes it.
   */
  private function card(string $title, string $url, string $address = '', array $categories = [], bool $image = FALSE): array {
    $card = FacilitySource::card(['title' => $title, 'url' => $url, 'summary' => "About $title."], FALSE);
    $card['address'] = $address;
    $card['location'] = '';
    $card['categories'] = FacilitySource::categories($categories);
    $card['department'] = [
      'name' => FacilitySource::primaryCategory($card['categories']),
      'url' => '',
      'description' => '',
      'image' => '',
    ];
    $card['has_image_source'] = $image;
    $card['facilities'] = [];
    return $card;
  }

  /**
   * Copies of one building on several sites become one card.
   */
  public function testCopiesMerge(): void {
    $cards = [
      $this->card('Ella B. Scarborough Community Resource Center', 'https://cfas.mecknc.gov/ebs', '430 Stitt Road, Charlotte', ['County Facility']),
      $this->card('Ella B. Scarborough Community Resource Center', 'https://dcr.mecknc.gov/crc/ebs', '430 Stitt Road, Charlotte', ['County Facility'], TRUE),
      $this->card('Ella B. Scarborough Community Resource Center (EBS)', 'https://health.mecknc.gov/ebs', '', ['Community Resource Center']),
      $this->card('Northwest Public Health Department', 'https://health.mecknc.gov/facility/northwest-public-health-department', '2845 Beatties Ford Road', ['Public Health']),
      $this->card('North West Public Health Department - new title', 'https://ada.mecknc.gov/nw', '', []),
    ];
    $medicaid = ['title' => 'Medicaid', 'url' => 'https://dcr.mecknc.gov/medicaid'];
    $support = ['title' => 'Child Support', 'url' => 'https://dcr.mecknc.gov/cs'];
    $shots = ['title' => 'Immunizations', 'url' => 'https://health.mecknc.gov/imm'];
    $services = [
      'https://dcr.mecknc.gov/crc/ebs' => [$medicaid, $support],
      'https://health.mecknc.gov/ebs' => [$shots, $medicaid],
    ];
    $out = FacilitySource::merge($cards, $services);
    $this->assertCount(2, $out);
    // The copy most services point to wins, with every copy's services.
    $this->assertSame('https://dcr.mecknc.gov/crc/ebs', $out[0]['url']);
    $this->assertSame(['Child Support', 'Immunizations', 'Medicaid'], array_column($out[0]['facilities'], 'title'));
    $this->assertSame('430 Stitt Road, Charlotte', $out[0]['address']);
    // Every copy's categories; the general one does not name the group.
    $this->assertSame(['County Facility', 'Community Resource Center'], $out[0]['categories']);
    $this->assertSame('Community Resource Center', $out[0]['department']['name']);
    $this->assertSame('https://health.mecknc.gov/facility/northwest-public-health-department', $out[1]['url']);
    $this->assertArrayNotHasKey('has_image_source', $out[0]);
    $this->assertSame('https://dcr.mecknc.gov/crc/ebs', $out[0]['source_url']);

    // This site's page, once built, is the card; it is still built from
    // the same county copy.
    $local = $this->card('Ella B. Scarborough Community Resource Center', 'https://meck.example.gov/facility/ella-b-scarborough-community-resource-center');
    $local['local'] = TRUE;
    $out = FacilitySource::merge([...$cards, $local], $services);
    $this->assertSame('https://meck.example.gov/facility/ella-b-scarborough-community-resource-center', $out[0]['url']);
    $this->assertSame('https://dcr.mecknc.gov/crc/ebs', $out[0]['source_url']);
    $this->assertContains('https://meck.example.gov/facility/ella-b-scarborough-community-resource-center', $out[0]['copies']);
    $this->assertContains('https://dcr.mecknc.gov/crc/ebs', $out[0]['copies']);
    $this->assertSame(['Child Support', 'Immunizations', 'Medicaid'], array_column($out[0]['facilities'], 'title'));
    $this->assertArrayNotHasKey('local', $out[0]);
  }

  /**
   * Same address and first words merge; a shared park address does not.
   */
  public function testSameAddress(): void {
    $out = FacilitySource::merge([
      $this->card('Valerie C. Woodard Community Resource Center', 'https://dcr.mecknc.gov/crc/vcw', '3205 Freedom Drive, Charlotte, NC, 28208', ['Community Resource Center']),
      $this->card('Mecklenburg County Public Health', 'https://health.mecknc.gov/mcph', '3205 Freedom Drive Suite 8000, Charlotte, NC, 28208'),
      $this->card('Valerie C. Woodard Center', 'https://ada.mecknc.gov/facility/valerie-c-woodard-center', '3205 Freedom Drive, Charlotte, NC, 28208'),
      $this->card('Mahlon Adams Indoor Pavilion at Freedom Park', 'https://parkandrec.mecknc.gov/a', '2435 Cumberland Ave., Charlotte, NC, 28203'),
      $this->card('Freedom Park Outdoor Pavilion', 'https://parkandrec.mecknc.gov/b', '2435 Cumberland Ave., Charlotte, NC, 28203'),
    ], []);
    $this->assertSame([
      'Valerie C. Woodard Community Resource Center',
      'Mecklenburg County Public Health',
      'Mahlon Adams Indoor Pavilion at Freedom Park',
      'Freedom Park Outdoor Pavilion',
    ], array_column($out, 'title'));
    // No category: grouped under "Other facilities".
    $this->assertSame('Other facilities', $out[1]['department']['name']);
  }

  /**
   * Hub pages with facilities under them are left out.
   */
  public function testHubsLeftOut(): void {
    $out = FacilitySource::withoutHubs([
      $this->card('Community Resource Centers', 'https://dcr.mecknc.gov/CRC'),
      $this->card('Valerie C. Woodard Community Resource Center', 'https://dcr.mecknc.gov/crc/vcw'),
    ]);
    $this->assertSame(['Valerie C. Woodard Community Resource Center'], array_column($out, 'title'));
  }

  /**
   * Categories, projects, addresses and directions.
   */
  public function testCategoriesAndAddresses(): void {
    $names = ['PRK - Nature Centers', 'Nature Centers - Cloned', 'Fitness Centers - Cloned'];
    $this->assertSame(['Nature Centers', 'Fitness Centers'], FacilitySource::categories($names));
    $this->assertSame('Public Health', FacilitySource::primaryCategory(['County Facility', 'Public Health']));
    $this->assertSame('County Facility', FacilitySource::primaryCategory(['County Facility']));
    $this->assertTrue(FacilitySource::onlyProjects(['Park Project', 'Greenway Project']));
    $this->assertFalse(FacilitySource::onlyProjects(['Park Project', 'Pavilions']));
    $this->assertFalse(FacilitySource::onlyProjects([]));
    $this->assertTrue(FacilitySource::onlyPartners(['Ryan White Part A Subrecipients']));
    $this->assertTrue(FacilitySource::onlyPartners(['County Facility', 'Ryan White Part A Subrecipients']));
    $this->assertFalse(FacilitySource::onlyPartners(['Public Health', 'Ryan White Part A Subrecipients']));
    $this->assertFalse(FacilitySource::onlyPartners([]));
    $this->assertSame('1801 Rozzelles Ferry E Road, Charlotte', FacilitySource::address('1801 Rozzelles Ferry E\\Road , Charlotte'));
    $this->assertSame('https://www.google.com/maps/search/?api=1&query=430%20Stitt%20Road%2C%20Charlotte', FacilitySource::directionsUrl('430 Stitt Road, Charlotte'));
    $this->assertSame('northwestpublichealthdepartment', FacilitySource::nameKey('North West Public Health Department - new title'));
    $this->assertSame('ellabscarboroughcommunityresourcecenter', FacilitySource::nameKey('Ella B. Scarborough Community Resource Center (EBS)'));
  }

  /**
   * Settings: services offered on by default; service-only settings off.
   */
  public function testSettings(): void {
    $c = MeckFacilityCardsBlock::normalize([]);
    $this->assertTrue($c['show_facilities']);
    $this->assertTrue($c['show_address']);
    $this->assertTrue($c['show_tags']);
    $this->assertFalse($c['include_projects']);
    $this->assertFalse($c['include_partners']);
    $c = MeckFacilityCardsBlock::normalize([
      'show_facilities' => FALSE,
      'include_projects' => 1,
      'service_types' => ['0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d'],
      'show_department_image' => TRUE,
    ]);
    $this->assertFalse($c['show_facilities']);
    $this->assertTrue($c['include_projects']);
    $this->assertSame([], $c['service_types']);
    $this->assertFalse($c['show_department_image']);
  }

  /**
   * Index queries ask for the card fields only, never the rendered page.
   */
  public function testCardFieldIds(): void {
    $ids = FacilitySource::cardFieldIds(FacilitySource::CARD_FIELDS);
    foreach (['title', 'url', 'type', 'site', 'parent_name', 'field_address', 'field_location', 'field_summary', 'field_service_facility_absolute_url', 'node__image_style__node_fid__277x177'] as $id) {
      $this->assertContains($id, $ids);
    }
    $this->assertNotContains('rendered_item', $ids);
    $this->assertSame(count($ids), count(array_unique($ids)));
  }


  /**
   * 1.1.3: the color pickers offer every Meck Colors group (NULL).
   */
  public function testAllColorsOffered(): void {
    $this->assertNull(\Drupal\meck_facility_cards\Plugin\Block\MeckFacilityCardsBlock::ACCENT_GROUPS);
    $this->assertNull(\Drupal\meck_services_cards\Plugin\Block\MeckServicesCardsBlock::ACCENT_GROUPS);
  }


  /**
   * 1.3.0: Amenities and Region merge across copies; names are cleaned.
   */
  public function testAmenitiesAndRegion(): void {
    $this->assertSame(['Parking', 'Restrooms'], FacilitySource::names(['Restrooms', ' parking ', 'Parking', '']));
    $a = $this->card('Marion Diehl Center', 'https://parkandrec.mecknc.gov/a', '2219 Tyvola Rd');
    $a['amenities'] = ['Gymnasium'];
    $a['region'] = [];
    $b = $this->card('Marion Diehl Center', 'https://www.mecknc.gov/b', '2219 Tyvola Rd');
    $b['amenities'] = ['Restrooms', 'Gymnasium'];
    $b['region'] = ['Central'];
    $out = FacilitySource::merge([$a, $b], []);
    $this->assertCount(1, $out);
    $this->assertSame(['Gymnasium', 'Restrooms'], $out[0]['amenities']);
    $this->assertSame(['Central'], $out[0]['region']);
    $this->assertContains('meck_amenity_name', FacilitySource::CARD_FIELDS);
    $this->assertContains('meck_region_name', FacilitySource::CARD_FIELDS);
  }

  /**
   * 1.4.0: Parent location setting, and merged cards keep the parent.
   */
  public function testParentLocation(): void {
    $this->assertSame('', MeckFacilityCardsBlock::normalize([])['parent_location']);
    $this->assertSame('current', MeckFacilityCardsBlock::normalize(['parent_location' => 'current'])['parent_location']);
    $uuid = '0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d';
    $this->assertSame($uuid, MeckFacilityCardsBlock::normalize(['parent_location' => " $uuid "])['parent_location']);
    $this->assertSame('', MeckFacilityCardsBlock::normalize(['parent_location' => 'node/5'])['parent_location']);
    $county = $this->card('Barkingham Park', 'https://parkandrec.mecknc.gov/barkingham', '2900 Rocky River Rd', ['Dog Parks']) + ['parent' => ''];
    $local = $this->card('Barkingham Park', 'https://parks.example/node/1881', '2900 Rocky River Rd', ['Dog Parks']) + ['parent' => $uuid, 'local' => TRUE];
    $out = FacilitySource::merge([$county, $local], []);
    $this->assertCount(1, $out);
    $this->assertSame($uuid, $out[0]['parent']);
  }

}
