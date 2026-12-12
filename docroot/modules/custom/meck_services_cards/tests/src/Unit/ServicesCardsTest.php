<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_services_cards\Unit;

use Drupal\meck_services_cards\Plugin\Block\MeckServicesCardsBlock;
use Drupal\meck_services_cards\ServiceSource;
use Drupal\Tests\UnitTestCase;

/**
 * Settings, view arguments and card data.
 *
 * @group meck_services_cards
 */
final class ServicesCardsTest extends UnitTestCase {

  public function testNormalizeDefaultsAndLimits(): void {
    $c = MeckServicesCardsBlock::normalize([]);
    $this->assertSame('list', $c['layout']);
    $this->assertSame(6, $c['limit']);
    $this->assertFalse($c['display_images']);

    $c = MeckServicesCardsBlock::normalize(['layout' => 'grid', 'columns' => 7, 'limit' => 5, 'title_tag' => '1', 'service_types' => ['not-a-uuid', '0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d']]);
    $this->assertSame('list', $c['layout']);
    $this->assertSame(3, $c['columns']);
    $this->assertSame(6, $c['limit']);
    $this->assertSame('2', $c['title_tag']);
    $this->assertSame(['0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d'], $c['service_types']);

    $this->assertSame(0, MeckServicesCardsBlock::normalize(['limit' => 0])['limit']);
    $this->assertSame('cards', MeckServicesCardsBlock::normalize(['layout' => 'cards'])['layout']);

    // Default image is a media UUID; the card color a palette ref.
    $c = MeckServicesCardsBlock::normalize(['default_image' => 'media:12', 'accent' => 'red; background:url(x)']);
    $this->assertSame('', $c['default_image']);
    $this->assertSame('county_2027/county_blue', $c['accent']);
    $c = MeckServicesCardsBlock::normalize(['default_image' => '0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d', 'accent' => 'county_2027/teal']);
    $this->assertSame('0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d', $c['default_image']);
    $this->assertSame('county_2027/teal', $c['accent']);
  }

  /**
   * Heading styles: '' by default; card and group titles are never hidden.
   */
  public function testHeadingStyles(): void {
    $c = MeckServicesCardsBlock::normalize([]);
    foreach (['title_tag_style', 'card_title_tag_style', 'group_title_tag_style'] as $key) {
      $this->assertSame('', $c[$key]);
    }
    $c = MeckServicesCardsBlock::normalize([
      'title_tag_style' => 'hidden',
      'card_title_tag_style' => '5',
      'group_title_tag_style' => 'hidden',
    ]);
    $this->assertSame('hidden', $c['title_tag_style']);
    $this->assertSame('5', $c['card_title_tag_style']);
    // Card and group titles cannot be hidden.
    $this->assertSame('', $c['group_title_tag_style']);
    $this->assertSame('', MeckServicesCardsBlock::normalize(['title_tag_style' => '7'])['title_tag_style']);
    $this->assertSame('', MeckServicesCardsBlock::styleClass(''));
    $this->assertSame('meckco-heading-4', MeckServicesCardsBlock::styleClass('4'));
    $this->assertSame('visually-hidden', MeckServicesCardsBlock::styleClass('hidden'));
  }

  public function testViewArgumentsOrder(): void {
    $a = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    $b = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    $c = MeckServicesCardsBlock::normalize(['age_groups' => [$a], 'service_types' => [$a, $b]]);
    $this->assertSame([$a, 'all', 'all', "$a+$b"], MeckServicesCardsBlock::viewArguments($c));
  }

  public function testCardCleansOldSiteMarkup(): void {
    $card = ServiceSource::card([
      'title' => 'Builder Property Tax Exemptions',
      'url' => 'https://tax.mecknc.gov/builder',
      'summary' => '<p>Property tax exemptions are available for qualifying residential and commercial builders.&nbsp;</p>',
    ]);
    $this->assertSame('Property tax exemptions are available for qualifying residential and commercial builders.', $card['summary']);
    $this->assertNull($card['image']);
    $this->assertNull(ServiceSource::card(['title' => '', 'url' => '/x']));
    $this->assertNull(ServiceSource::card(['title' => 'X', 'url' => '']));
  }

  public function testLongSummaryIsCut(): void {
    $card = ServiceSource::card(['title' => 'T', 'url' => '/t', 'summary' => str_repeat('word ', 100)]);
    $this->assertLessThanOrEqual(ServiceSource::SUMMARY_LENGTH, mb_strlen($card['summary']));
    $this->assertStringEndsWith('…', $card['summary']);
  }

  public function testGroupingAndDepartmentSettings(): void {
    $c = MeckServicesCardsBlock::normalize([]);
    $this->assertSame('none', $c['group_by']);
    $this->assertSame('2', $c['group_title_tag']);
    $this->assertSame('short', $c['summary']);
    $this->assertFalse($c['show_facilities']);
    $this->assertFalse($c['show_department_description']);
    $this->assertFalse($c['show_department_image']);
    $this->assertSame([], $c['departments']);
    $this->assertSame([], $c['department_colors']);

    $c = MeckServicesCardsBlock::normalize([
      'group_by' => 'site',
      'group_title_tag' => '9',
      'summary' => 'long',
      'show_facilities' => 1,
      'departments' => ['Public Health', ' public health ', '<b>Initiatives</b>', '', ['x']],
      'department_colors' => [
        ['department' => 'Initiatives', 'color' => 'county_2020/gold'],
        ['department' => 'initiatives', 'color' => 'county_2020/teal'],
        ['department' => 'Public Health', 'color' => '#ff0000'],
        ['department' => '', 'color' => 'county_2020/gold'],
      ],
    ]);
    $this->assertSame('none', $c['group_by']);
    $this->assertSame('2', $c['group_title_tag']);
    $this->assertSame('short', $c['summary']);
    $this->assertTrue($c['show_facilities']);
    $this->assertSame(['Public Health', 'Initiatives'], $c['departments']);
    $this->assertSame([['department' => 'Initiatives', 'color' => 'county_2020/gold']], $c['department_colors']);
    $this->assertSame('department', MeckServicesCardsBlock::normalize(['group_by' => 'department'])['group_by']);
    $this->assertSame('full', MeckServicesCardsBlock::normalize(['summary' => 'full'])['summary']);
    $this->assertSame('county_2020/poppy_red_adjusted', MeckServicesCardsBlock::normalize(['accent' => 'county_2020/poppy_red_adjusted'])['accent']);
  }

  public function testFacilitiesArePairedAndSafe(): void {
    $links = ServiceSource::facilities(
      ['Ella B. Scarborough Community Resource Center', 'Bad', 'Valerie C. Woodard Community Resource Center', 'Ella again', 'No URL'],
      ['https://dcr.mecknc.gov/ella', 'javascript:alert(1)', 'https://dcr.mecknc.gov/valerie', 'https://dcr.mecknc.gov/ella'],
    );
    $this->assertSame([
      ['title' => 'Ella B. Scarborough Community Resource Center', 'url' => 'https://dcr.mecknc.gov/ella'],
      ['title' => 'Valerie C. Woodard Community Resource Center', 'url' => 'https://dcr.mecknc.gov/valerie'],
    ], $links);
    $this->assertSame([], ServiceSource::card(['title' => 'X', 'url' => '/x'])['facilities']);
  }

  public function testLocationsAndSharedKeys(): void {
    // Meck Service Locations, when indexed, replace the old Facility field;
    // Online is a flag, not a facility link.
    $card = ServiceSource::card([
      'title' => 'Medicaid',
      'url' => 'https://dss.mecknc.gov/medicaid',
      'facility_titles' => ['Old Facility'],
      'facility_urls' => ['https://dss.mecknc.gov/old'],
      'location_keys' => ['online', 'https://dcr.mecknc.gov/ella'],
      'location_titles' => ['Online', 'Ella B. Scarborough Community Resource Center'],
      'audience_keys' => ['Seniors', 'seniors', 'Bad key!', 'families'],
      'category_keys' => ['health-care'],
    ]);
    $this->assertSame([['title' => 'Ella B. Scarborough Community Resource Center', 'url' => 'https://dcr.mecknc.gov/ella']], $card['facilities']);
    $this->assertTrue($card['online']);
    $this->assertSame(['seniors', 'families'], $card['audience_keys']);
    $this->assertSame(['health-care'], $card['category_keys']);

    // Lists that do not line up, or none: the old Facility field.
    $card = ServiceSource::card([
      'title' => 'T',
      'url' => '/t',
      'facility_titles' => ['Old Facility'],
      'facility_urls' => ['https://dss.mecknc.gov/old'],
      'location_keys' => ['https://dcr.mecknc.gov/ella'],
      'location_titles' => [],
    ]);
    $this->assertSame('Old Facility', $card['facilities'][0]['title']);
    $this->assertFalse($card['online']);
    $this->assertSame([], $card['audience_keys']);
  }

  public function testCardCarriesEveryListingField(): void {
    $card = ServiceSource::card([
      'title' => 'WIC',
      'url' => 'https://health.mecknc.gov/wic',
      'summary' => str_repeat('Nutrition services. ', 20),
      'image_url' => 'https://mecknc.widen.net/content/wic.jpg',
      'department' => 'Public&nbsp;Health',
      'department_url' => 'https://health.mecknc.gov',
      'department_description' => '<p onclick="x()">Keeps <script>alert(1)</script><a href="/ph">people</a> healthy.</p>',
      'department_image_url' => 'not a url',
      'department_image_style_url' => 'https://health.mecknc.gov/styles/1048x360/ph.jpg',
      'facility_titles' => ['Northwest Public Health Department'],
      'facility_urls' => ['https://health.mecknc.gov/northwest'],
    ], TRUE, TRUE);
    $this->assertSame(['src' => 'https://mecknc.widen.net/content/wic.jpg', 'alt' => '', 'width' => NULL, 'height' => NULL], $card['image']);
    $this->assertGreaterThan(ServiceSource::SUMMARY_LENGTH, mb_strlen($card['summary']));
    $this->assertSame('Public Health', $card['department']['name']);
    $this->assertSame('https://health.mecknc.gov', $card['department']['url']);
    $this->assertSame('<p>Keeps alert(1)<a href="/ph">people</a> healthy.</p>', $card['department']['description']);
    $this->assertSame('https://health.mecknc.gov/styles/1048x360/ph.jpg', $card['department']['image']);
    $this->assertCount(1, $card['facilities']);

    // Images off: none, even with an indexed image. Unsafe department URL dropped.
    $card = ServiceSource::card(['title' => 'T', 'url' => '/t', 'image_url' => 'https://x/y.jpg', 'department_url' => 'javascript:alert(1)'], FALSE);
    $this->assertNull($card['image']);
    $this->assertSame('', $card['department']['url']);
  }

  public function testGroupSortsDepartmentsAndKeepsTheirData(): void {
    $card = static fn(string $t, string $d, string $url = '', string $desc = ''): array => ['title' => $t, 'department' => ['name' => $d, 'url' => $url, 'description' => $desc, 'image' => '']];
    $groups = ServiceSource::group([
      $card('Prenatal to Three', 'Initiatives'),
      $card('Orphan', ''),
      $card('Adoption', 'Child, Family and Adult Services'),
      $card('Energy Assistance', 'Department of Community Resources', 'https://dcr.mecknc.gov'),
      $card('Foster Care', 'Child, Family and Adult Services', 'https://cfas.mecknc.gov', '<p>CFAS</p>'),
    ]);
    $this->assertSame(['Child, Family and Adult Services', 'Department of Community Resources', 'Initiatives', ''], array_column($groups, 'name'));
    $this->assertSame(['Adoption', 'Foster Care'], array_column($groups[0]['cards'], 'title'));
    // The first card with a value fills the group's URL and description.
    $this->assertSame('https://cfas.mecknc.gov', $groups[0]['url']);
    $this->assertSame('<p>CFAS</p>', $groups[0]['description']);
    $this->assertSame('https://dcr.mecknc.gov', $groups[1]['url']);
    $this->assertSame([], ServiceSource::group([]));
  }


  /**
   * Where offered keys (1.6.0): Online and facility page addresses.
   */
  public function testLocationKeys(): void {
    $this->assertSame(
      ['online', 'https://afm.example.gov/facility/northwest-public-health-department', '0b6f1c2e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'],
      ServiceSource::locationKeys(['Online', 'http://AFM.example.gov/facility/Northwest-Public-Health-Department/?x=1', 'not a key', '', '0B6F1C2E-1A2B-4C3D-8E9F-0A1B2C3D4E5F'])
    );
    $this->assertSame(['online'], MeckServicesCardsBlock::normalize(['locations' => ['online', 'online']])['locations']);
    $this->assertSame([], MeckServicesCardsBlock::normalize([])['locations']);
  }

}
