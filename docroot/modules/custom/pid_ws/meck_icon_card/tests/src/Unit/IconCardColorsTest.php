<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_icon_card\Unit;

use Drupal\meck_icon_card\IconCardColors;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Card colors: palette only, 4.5:1 on the white card, mockup defaults.
 *
 * @group meck_icon_card
 */
#[Group('meck_icon_card')]
class IconCardColorsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::unsetContainer();
  }

  /**
   * WCAG ratio math on known pairs.
   */
  public function testRatio(): void {
    $this->assertEqualsWithDelta(21.0, IconCardColors::ratio('#000000', '#ffffff'), 0.01);
    $this->assertEqualsWithDelta(5.31, IconCardColors::ratio('#00768a', '#ffffff'), 0.01);
    $this->assertEqualsWithDelta(5.05, IconCardColors::ratio('#bf472d', '#ffffff'), 0.01);
  }

  /**
   * Mockup defaults alternate teal / orange and both pass.
   */
  public function testDefaults(): void {
    $this->assertSame('county_2020/teal', IconCardColors::defaultFor(0));
    $this->assertSame('park_and_rec/light_orange_darker', IconCardColors::defaultFor(1));
    $this->assertSame('county_2020/teal', IconCardColors::defaultFor(6));
    foreach (IconCardColors::ALTERNATE as $ref) {
      $this->assertSame(IconCardColors::PALETTE_HEX[$ref], IconCardColors::hex($ref));
      $this->assertTrue(IconCardColors::passes(IconCardColors::hex($ref)), $ref);
      $this->assertNull(IconCardColors::error($ref, 1), $ref);
    }
    $this->assertSame('#00768a', IconCardColors::PALETTE_HEX['county_2020/teal']);
    $this->assertSame('#bf472d', IconCardColors::PALETTE_HEX['park_and_rec/light_orange_darker']);
  }

  /**
   * The picker offers only passing palette colors; failing ones are refused.
   */
  public function testRefsAndErrors(): void {
    $refs = IconCardColors::refs();
    $this->assertNotEmpty($refs);
    foreach ($refs as $ref) {
      $this->assertArrayHasKey($ref, IconCardColors::PALETTE_HEX);
      $this->assertGreaterThanOrEqual(4.5, IconCardColors::ratio(IconCardColors::PALETTE_HEX[$ref], '#ffffff'), $ref);
    }
    foreach (IconCardColors::PALETTE_HEX as $ref => $hex) {
      $passes = IconCardColors::ratio($hex, '#ffffff') >= 4.5;
      $this->assertSame($passes, in_array($ref, $refs, TRUE), $ref);
      $this->assertSame($passes, IconCardColors::error($ref, 3) === NULL, $ref);
    }
    // Known failures: 2027 light orange, County gold, white, light turquoise.
    foreach (['county_2027/light_orange', 'county_2020/gold', 'county_2020/white', 'park_and_rec/light_turquoise_200'] as $ref) {
      $this->assertNotContains($ref, $refs);
      $this->assertNotNull(IconCardColors::error($ref, 2));
    }
    // Not a palette ref at all (raw hex, unknown ref).
    $this->assertNotNull(IconCardColors::error('#00768a', 1));
    $this->assertNotNull(IconCardColors::error('nope/none', 1));
    $this->assertNotNull(IconCardColors::error('', 1));
  }

  /**
   * CSS: palette token with the installed hex fallback; fixed parts.
   */
  public function testCss(): void {
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', IconCardColors::css('county_2020/teal'));
    $this->assertSame('var(--meck-park-and-rec-light-orange-darker, #bf472d)', IconCardColors::css('park_and_rec/light_orange_darker'));
    $this->assertNull(IconCardColors::css('nope/none'));
    foreach (IconCardColors::FIXED as $key => $ref) {
      $this->assertArrayHasKey($ref, IconCardColors::PALETTE_HEX, $key);
    }
    // Fixed text and links pass 4.5:1 on the white card / page.
    foreach (['heading', 'link', 'text', 'focus'] as $key) {
      $this->assertGreaterThanOrEqual(4.5, IconCardColors::ratio(IconCardColors::PALETTE_HEX[IconCardColors::FIXED[$key]], '#ffffff'), $key);
    }
  }

}
