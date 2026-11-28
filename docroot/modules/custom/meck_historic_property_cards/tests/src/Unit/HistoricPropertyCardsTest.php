<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_historic_property_cards\Unit;

use Drupal\meck_historic_property_cards\HistoricPropertySource;
use Drupal\meck_historic_property_cards\Plugin\Block\MeckHistoricPropertyCardsBlock;
use Drupal\Tests\UnitTestCase;

/**
 * Hub pages, towns and areas, and settings.
 *
 * @group meck_historic_property_cards
 */
final class HistoricPropertyCardsTest extends UnitTestCase {

  private const HL = 'https://hl.mecknc.gov/Properties/Designated-Historic-Landmarks';

  /**
   * A card as ServiceSource::card() makes it.
   */
  private function card(string $title, string $url): array {
    return HistoricPropertySource::card(['title' => $title, 'url' => $url, 'summary' => "About $title."], FALSE);
  }

  /**
   * Hub pages are left out and name the properties under them.
   */
  public function testHubsAreLeftOutAndNameTheirProperties(): void {
    $cards = [
      $this->card('Cornelius', self::HL . '/cornelius'),
      $this->card('Potts Barber Shop', self::HL . '/cornelius/potts-barber-shop'),
      $this->card('Charlotte', self::HL . '/charlotte'),
      $this->card('Plaza Midwood', self::HL . '/charlotte/plaza-midwood'),
      $this->card('Garinger High School', self::HL . '/charlotte/plaza-midwood/Garinger-High-School'),
      $this->card('Bryant Park', self::HL . '/charlotte/west-inner/bryant-park'),
      $this->card('Matthews School', self::HL . '/matthews/matthews-school'),
      $this->card('Latta Place', 'https://www.example.gov/historic-properties/latta-place'),
    ];
    $out = HistoricPropertySource::withAreas($cards);
    $titles = array_column($out, 'title');
    $this->assertSame(['Potts Barber Shop', 'Garinger High School', 'Bryant Park', 'Matthews School', 'Latta Place'], $titles);
    $areas = array_combine($titles, array_map(fn($c) => $c['department']['name'], $out));
    // The hub above a property names it and links its heading.
    $this->assertSame('Cornelius', $areas['Potts Barber Shop']);
    $this->assertSame(self::HL . '/cornelius', $out[0]['department']['url']);
    $this->assertSame('Plaza Midwood', $areas['Garinger High School']);
    // No hub page above: the folder, in words, unlinked.
    $this->assertSame('West Inner', $areas['Bryant Park']);
    $this->assertSame('', $out[2]['department']['url']);
    $this->assertSame('Matthews', $areas['Matthews School']);
    // This site's own pages have no area.
    $this->assertSame('', $areas['Latta Place']);
  }

  /**
   * This site's copy of a property replaces hl.mecknc.gov's, keeping its area.
   */
  public function testLocalCopyWins(): void {
    $cards = HistoricPropertySource::withAreas([
      $this->card('Matthews', self::HL . '/matthews'),
      $this->card('Matthews School', self::HL . '/matthews/matthews-school'),
      $this->card('Outen Pottery', self::HL . '/matthews/outen-pottery'),
      $this->card('Matthews School', 'https://stage.example.gov/historic-properties/matthews-school'),
    ]);
    $out = HistoricPropertySource::preferLocal($cards);
    $this->assertSame(['Matthews School', 'Outen Pottery'], array_column($out, 'title'));
    $this->assertSame('https://stage.example.gov/historic-properties/matthews-school', $out[0]['url']);
    $this->assertSame('Matthews', $out[0]['department']['name']);
    $this->assertSame(self::HL . '/matthews/outen-pottery', $out[1]['url']);

    // Same name, both on hl.mecknc.gov: both show.
    $twins = HistoricPropertySource::withAreas([
      $this->card('Mill House', self::HL . '/davidson/mill-house'),
      $this->card('Mill House', self::HL . '/matthews/mill-house'),
    ]);
    $this->assertCount(2, HistoricPropertySource::preferLocal($twins));

    // This site's copy first (A to Z ties): it still gets the area.
    $out = HistoricPropertySource::preferLocal([$cards[2], $cards[0]]);
    $this->assertSame('https://stage.example.gov/historic-properties/matthews-school', $out[0]['url']);
    $this->assertSame('Matthews', $out[0]['department']['name']);
  }

  /**
   * Towns and districts: hubs with their property counts, grouped by town.
   */
  public function testAreas(): void {
    $areas = HistoricPropertySource::areas([
      $this->card('Charlotte', self::HL . '/charlotte'),
      $this->card('Plaza Midwood', self::HL . '/charlotte/plaza-midwood'),
      $this->card('Garinger High School', self::HL . '/charlotte/plaza-midwood/garinger-high-school'),
      $this->card('Midwood Theater', self::HL . '/charlotte/plaza-midwood/midwood-theater'),
      $this->card('Matthews', self::HL . '/matthews'),
      $this->card('Matthews School', self::HL . '/matthews/matthews-school'),
    ]);
    $this->assertSame(['Matthews', 'Plaza Midwood'], array_column($areas, 'title'));
    $this->assertSame([1, 2], array_column($areas, 'count'));
    $this->assertSame('', $areas[0]['department']['name']);
    $this->assertSame('Charlotte', $areas[1]['department']['name']);
  }

  /**
   * Property types: this site's field, else categories less areas and hubs.
   */
  public function testTypes(): void {
    $card = ['categories' => ['Designated Historic Landmarks', 'Cornelius', 'House', 'house', 'Charlotte']];
    $this->assertSame(['House'], HistoricPropertySource::types($card, ['cornelius']));
    $card['types_local'] = ['Commercial building'];
    $this->assertSame(['Commercial building'], HistoricPropertySource::types($card, ['cornelius']));
  }

  /**
   * Parent addresses and address parts in words.
   */
  public function testParentUrlAndWords(): void {
    $this->assertSame(self::HL . '/cornelius', HistoricPropertySource::parentUrl(self::HL . '/cornelius/potts-barber-shop'));
    $this->assertSame('', HistoricPropertySource::parentUrl('https://hl.mecknc.gov/potts'));
    $this->assertSame('Plaza Midwood', HistoricPropertySource::words('plaza-midwood'));
    $this->assertSame('https://hl.mecknc.gov/sites/hlc/files/acquiadam/2025-03/Addison%20Apartments.png', HistoricPropertySource::absoluteImage('/sites/hlc/files/acquiadam/2025-03/Addison%20Apartments.png', 'https://hl.mecknc.gov/'));
    $this->assertSame('https://hl.mecknc.gov/a%20b.png', HistoricPropertySource::absoluteImage('/a b.png', 'http://hl.mecknc.gov/x'));
    $this->assertSame('', HistoricPropertySource::absoluteImage('//evil.example/x.png', 'https://hl.mecknc.gov/'));
    $this->assertSame('', HistoricPropertySource::absoluteImage('javascript:alert(1)', 'https://hl.mecknc.gov/'));
  }

  /**
   * Service-only settings are always off or empty.
   */
  public function testServiceOnlySettingsAreOff(): void {
    $c = MeckHistoricPropertyCardsBlock::normalize([
      'show_facilities' => TRUE,
      'show_department_image' => TRUE,
      'service_types' => ['0b7c6f6e-1f2a-4c1e-9a0e-2f9d1c3b4a5d'],
      'departments' => ['Matthews'],
      'layout' => 'cards',
    ]);
    $this->assertFalse($c['show_facilities']);
    $this->assertFalse($c['show_department_image']);
    $this->assertSame([], $c['service_types']);
    $this->assertSame(['Matthews'], $c['departments']);
    $this->assertSame('cards', $c['layout']);
    $this->assertSame('properties', $c['show']);
    $this->assertSame('areas', MeckHistoricPropertyCardsBlock::normalize(['show' => 'areas'])['show']);
    $this->assertSame('properties', MeckHistoricPropertyCardsBlock::normalize(['show' => 'bogus'])['show']);
  }

}
