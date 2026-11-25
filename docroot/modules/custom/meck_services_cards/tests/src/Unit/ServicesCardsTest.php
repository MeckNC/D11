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

}
