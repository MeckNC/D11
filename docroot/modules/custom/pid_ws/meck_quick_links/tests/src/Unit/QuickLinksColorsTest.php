<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_quick_links\Unit;

use Drupal\meck_quick_links\QuickLinksColors;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Trim/arrow contrast against the warm gray tile, picker list, fallbacks.
 *
 * @group meck_quick_links
 */
#[Group('meck_quick_links')]
class QuickLinksColorsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::unsetContainer();
  }

  /**
   * The default teal passes; text on the tile passes 4.5:1.
   */
  public function testDefaults(): void {
    $teal = QuickLinksColors::hex(QuickLinksColors::DEFAULT_TRIM);
    $this->assertSame('#00768a', $teal);
    $this->assertGreaterThanOrEqual(3.0, QuickLinksColors::ratio($teal, QuickLinksColors::TILE));
    $this->assertGreaterThanOrEqual(4.5, QuickLinksColors::ratio(QuickLinksColors::TEXT, QuickLinksColors::TILE));
    // Outline button: teal text and border on white.
    $this->assertGreaterThanOrEqual(4.5, QuickLinksColors::ratio($teal, QuickLinksColors::PAGE));
    $this->assertNull(QuickLinksColors::error(QuickLinksColors::DEFAULT_TRIM));
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', QuickLinksColors::css('county_2020/teal'));
  }

  /**
   * Every offered ref passes 3:1 on the tile; light colors are not offered.
   */
  public function testPickerOnlyPassing(): void {
    $refs = QuickLinksColors::refs();
    $this->assertNotEmpty($refs);
    foreach ($refs as $ref) {
      $this->assertTrue(QuickLinksColors::trimPasses((string) QuickLinksColors::hex($ref)), $ref);
    }
    foreach (array_keys(QuickLinksColors::PALETTE_HEX) as $ref) {
      $pass = QuickLinksColors::ratio(QuickLinksColors::PALETTE_HEX[$ref], QuickLinksColors::TILE) >= 3.0;
      $this->assertSame($pass, in_array($ref, $refs, TRUE), $ref);
    }
    $light = [
      'county_2020/white',
      'county_2020/gold',
      'county_2027/amber',
      'park_and_rec/light_turquoise_50',
      'county_2020/cool_grey',
    ];
    foreach ($light as $ref) {
      $this->assertNotContains($ref, $refs);
      $this->assertNotNull(QuickLinksColors::error($ref), $ref);
    }
    foreach (['county_2027/county_dark_blue', 'park_and_rec/light_orange_darker', 'county_2020/black'] as $ref) {
      $this->assertContains($ref, $refs);
    }
  }

  /**
   * Not a palette color: refused, and the page falls back to teal.
   */
  public function testInvalid(): void {
    $this->assertNotNull(QuickLinksColors::error('#ff0000'));
    $this->assertNotNull(QuickLinksColors::error('nope/missing'));
    $this->assertSame('county_2020/teal', QuickLinksColors::trim('#ff0000')['ref']);
    $this->assertSame('county_2020/teal', QuickLinksColors::trim('county_2020/white')['ref']);
    $this->assertSame('county_2027/county_dark_blue', QuickLinksColors::trim('county_2027/county_dark_blue')['ref']);
  }

}
