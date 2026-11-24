<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ComponentColors;
use Drupal\Tests\UnitTestCase;

/**
 * Theme-independent colors (1.5.0) without meck_colors (no container).
 *
 * @group meck_component_base
 * @coversDefaultClass \Drupal\meck_component_base\ComponentColors
 */
class ThemeIndependentColorsTest extends UnitTestCase {

  /**
   * Tokens follow the meck_colors names, shades included.
   *
   * @covers ::token
   */
  public function testToken(): void {
    $this->assertSame('--meck-county-2027-teal', ComponentColors::token('county_2027/teal'));
    $this->assertSame('--meck-county-2027-teal-dark-2', ComponentColors::token('county_2027/teal:dark-2'));
    $this->assertSame('--meck-park-and-rec-park-green', ComponentColors::token('park_and_rec/park_green'));
    $this->assertNull(ComponentColors::token('primary-color-teal'));
  }

  /**
   * Theme names keep their County 2020 token and theme hex (rule 4, 6).
   *
   * @covers ::cssValue
   */
  public function testCssValue(): void {
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', ComponentColors::cssValue('primary-color-teal'));
    $this->assertSame('var(--meck-county-2020-faded-purple, #f5f5fa)', ComponentColors::cssValue('color-faded-purple'));
    // Every theme name: the fallback is exactly the theme hex.
    foreach (ComponentColors::COLORS as $name => $info) {
      $this->assertStringEndsWith(', ' . strtolower($info['hex']) . ')', (string) ComponentColors::cssValue($name), $name);
    }
    // Refs: the token with the installed hex as the literal fallback.
    $this->assertSame('var(--meck-county-2027-burgundy, #602138)', ComponentColors::cssValue('county_2027/burgundy'));
    $this->assertSame('var(--meck-park-and-rec-park-green, #1b3a10)', ComponentColors::cssValue('park_and_rec/park_green'));
    $this->assertNull(ComponentColors::cssValue(''));
    $this->assertNull(ComponentColors::cssValue('nonsense'));
    $this->assertNull(ComponentColors::cssValue('county_2027/not_a_color'));
  }

  /**
   * Only non-default picks print (rule 3).
   *
   * @covers ::blockStyle
   * @covers ::mutedText
   */
  public function testBlockStyle(): void {
    $this->assertSame('', ComponentColors::blockStyle([]));
    $this->assertSame('', ComponentColors::blockStyle(['accent' => '', 'bg' => '']));
    $this->assertSame(
      '--meck-block-accent: var(--meck-county-2027-burgundy, #602138); --meck-block-highlight: var(--meck-park-and-rec-park-green, #1b3a10)',
      ComponentColors::blockStyle([
        'accent' => 'county_2027/burgundy',
        'bg' => '',
        'highlight' => 'park_and_rec/park_green',
      ])
    );
    // Unsafe role names and unknown values are dropped.
    $this->assertSame('', ComponentColors::blockStyle(['acc;ent' => 'county_2027/burgundy', 'bg' => 'x']));
    // 1.5.1: a tinted background also sets the darker muted text.
    $this->assertSame(
      '--meck-block-bg: var(--meck-county-2027-periwinkle, #c0cfe9); --meck-block-muted: #3d4551',
      ComponentColors::blockStyle(['bg' => 'county_2027/periwinkle'])
    );
    // 1.5.5: every picked background sets the muted text it was checked
    // with; palette Dark Grey #5d594d where it keeps 4.5:1.
    $this->assertSame(
      '--meck-block-bg: var(--meck-park-and-rec-light-turquoise-50, #b8dce1); --meck-block-muted: #5d594d',
      ComponentColors::blockStyle(['bg' => 'park_and_rec/light_turquoise_50'])
    );
    $this->assertSame(
      '--meck-block-bg: var(--meck-county-2027-white, #ffffff); --meck-block-muted: #5d594d',
      ComponentColors::blockStyle(['bg' => 'county_2027/white'])
    );
  }

  /**
   * Contrast filters for the open roles (rule 5).
   *
   * @covers ::roleColorOk
   * @covers ::textOk
   * @covers ::mutedText
   * @covers ::backgroundTexts
   */
  public function testContrast(): void {
    $this->assertTrue(ComponentColors::roleColorOk('accent', '#211746'));
    $this->assertFalse(ComponentColors::roleColorOk('accent', '#f5f5fa'));
    $this->assertTrue(ComponentColors::roleColorOk('highlight', '#1b3a10'));
    $this->assertFalse(ComponentColors::roleColorOk('highlight', '#b5cf55'));
    // Backgrounds keep body text, links and muted text at 4.5:1. The 7
    // mid-tone tints pass with the darker muted #3d4551 (1.5.1).
    $this->assertTrue(ComponentColors::roleColorOk('background', '#b8dce1'));
    $this->assertTrue(ComponentColors::roleColorOk('background', '#c0cfe9'));
    $this->assertFalse(ComponentColors::roleColorOk('background', '#211746'));
    $this->assertFalse(ComponentColors::roleColorOk('nope', '#211746'));
    $this->assertSame('#5d594d', ComponentColors::MUTED_TEXT);
    $this->assertSame(ComponentColors::MUTED_TEXT, ComponentColors::PALETTE_HEX['county_2020/dark_grey']);
    $this->assertSame('#5d594d', ComponentColors::mutedText('#b8dce1'));
    $this->assertSame('#5d594d', ComponentColors::mutedText('#ffffff'));
    $this->assertSame('#3d4551', ComponentColors::mutedText('#c0cfe9'));
    foreach (ComponentColors::BACKGROUND_TINTS as $ref) {
      $hex = ComponentColors::hex($ref);
      $this->assertNotNull($hex, $ref);
      $this->assertTrue(ComponentColors::roleColorOk('background', $hex), $ref);
      $this->assertSame(ComponentColors::MUTED_TEXT_ON_TINT, ComponentColors::mutedText($hex), $ref);
    }
    // Text on white (white text on the color): 4.5:1.
    $this->assertTrue(ComponentColors::textOk('county_2020/purple'));
    $this->assertTrue(ComponentColors::textOk('primary-color-purple'));
    $this->assertFalse(ComponentColors::textOk('county_2027/periwinkle'));
    $this->assertFalse(ComponentColors::textOk('nonsense'));
  }

  /**
   * Only refs become inline picks; theme names keep their classes.
   *
   * @covers ::refPick
   */
  public function testRefPick(): void {
    $this->assertSame('', ComponentColors::refPick('primary-color-teal'));
    $this->assertSame('', ComponentColors::refPick(''));
    $this->assertSame('', ComponentColors::refPick(NULL));
    $this->assertSame('county_2027/burgundy', ComponentColors::refPick('county_2027/burgundy'));
    $this->assertSame('county_2027/burgundy', ComponentColors::refPick('county_2027/burgundy', TRUE));
    $this->assertSame('county_2027/periwinkle', ComponentColors::refPick('county_2027/periwinkle'));
    $this->assertSame('', ComponentColors::refPick('county_2027/periwinkle', TRUE));
    // For a role: a ref of one of the role's theme names keeps the class.
    $two = ['primary-color-purple', 'primary-color-teal'];
    $this->assertSame('', ComponentColors::refPickFor('county_2020/teal', 'accent', $two));
    $this->assertSame('county_2020/gold', ComponentColors::refPickFor('county_2020/gold', 'accent', $two));
    $this->assertSame('county_2027/burgundy', ComponentColors::refPickFor('county_2027/burgundy', 'accent', NULL, TRUE));
  }

  /**
   * Without meck_colors the pickers offer the theme names only.
   *
   * @covers ::refs
   * @covers ::textRefs
   */
  public function testRefsWithoutPalette(): void {
    $refs = ComponentColors::refs('accent');
    $this->assertNotEmpty($refs);
    foreach ($refs as $ref) {
      $this->assertStringStartsWith('county_2020/', $ref);
    }
    foreach (ComponentColors::textRefs('accent') as $ref) {
      $this->assertTrue(ComponentColors::textOk($ref) || in_array($ref, $refs, TRUE), $ref);
    }
  }

  /**
   * Hex reads refs from the installed palette when meck_colors is off.
   *
   * @covers ::hex
   */
  public function testHex(): void {
    $this->assertSame('#00768a', ComponentColors::hex('primary-color-teal'));
    $this->assertSame('#602138', ComponentColors::hex('county_2027/burgundy'));
    $this->assertNull(ComponentColors::hex('nonsense'));
  }

}
