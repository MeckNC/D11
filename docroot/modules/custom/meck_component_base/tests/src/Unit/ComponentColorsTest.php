<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\DisplayOptions;
use Drupal\meck_component_base\Heading;
use Drupal\Tests\UnitTestCase;

/**
 * The shared color table without meck_colors (no container).
 *
 * @group meck_component_base
 * @coversDefaultClass \Drupal\meck_component_base\ComponentColors
 */
class ComponentColorsTest extends UnitTestCase {

  /**
   * The roles list exactly the colors the pasted lists had, same order.
   */
  public function testRolesMatchTheOldLists(): void {
    $this->assertSame(array_keys(ButtonStyles::COLORS), ComponentColors::names('button'));
    $this->assertSame(array_keys(array_filter(DisplayOptions::BACKGROUNDS, 'strlen', ARRAY_FILTER_USE_KEY)), ComponentColors::names('background'));
    $this->assertSame(array_keys(Heading::HIGHLIGHTS), ComponentColors::names('highlight'));
    $this->assertSame(array_keys(array_filter(DisplayOptions::BUTTON_COLORS, 'strlen', ARRAY_FILTER_USE_KEY)), ComponentColors::names('button'));
    $this->assertCount(11, ComponentColors::names('accent'));
    $this->assertSame(['primary-color-teal', 'primary-color-purple'], ComponentColors::names('accent', [
      'primary-color-teal',
      'primary-color-purple',
      'nope',
    ]));
  }

  /**
   * Each theme name keeps the theme's hex (fallback without the palette).
   */
  public function testHexMatchesTheTheme(): void {
    foreach (ButtonStyles::COLORS as $name => $info) {
      $this->assertSame($info['hex'], ComponentColors::hex($name), $name);
    }
    $this->assertSame('#333333', ComponentColors::hex('text-color-cool-black'));
    $this->assertSame('#f5f5fa', ComponentColors::hex('faded-purple'));
    $this->assertSame('#ffffff', ComponentColors::hex('bg-meckco-color-white'));
    $this->assertNull(ComponentColors::hex('nope'));
  }

  /**
   * Every theme name has a County 2020 ref of the right shape.
   */
  public function testRefs(): void {
    foreach (ComponentColors::COLORS as $name => $info) {
      $this->assertTrue(ComponentColors::isRef($info['ref']), $name);
      $this->assertStringStartsWith('county_2020/', $info['ref']);
    }
    $this->assertSame('county_2020/purple', ComponentColors::ref('purple'));
    $this->assertSame('county_2020/faded_purple', ComponentColors::ref('color-faded-purple'));
    $this->assertNull(ComponentColors::ref('nope'));
    $this->assertTrue(ComponentColors::isRef('county_2027/teal:light-3'));
    $this->assertFalse(ComponentColors::isRef('county_2027/teal:light-7'));
    $this->assertFalse(ComponentColors::isRef('primary-color-teal'));
  }

  /**
   * The key() method: strict by default, aliases on request, refs too.
   *
   * @covers ::key
   */
  public function testKey(): void {
    $this->assertSame('primary-color-teal', ComponentColors::key('primary-color-teal', 'button'));
    // Strict: shared classes never start coloring a value they ignored.
    $this->assertSame('', ComponentColors::key('teal', 'button'));
    $this->assertSame('primary-color-teal', ComponentColors::key('teal', 'button', TRUE));
    $this->assertSame('primary-color-teal', ComponentColors::key('county_2020/teal', 'button'));
    $this->assertSame('primary-color-teal', ComponentColors::key('county_2020/teal', 'highlight'));
    // Backgrounds always read bg-meckco- classes (DisplayOptions did).
    $this->assertSame('color-faded-purple', ComponentColors::key('bg-meckco-color-faded-purple', 'background'));
    $this->assertSame('', ComponentColors::key('none', 'background', TRUE));
    $this->assertSame('color-white', ComponentColors::key('white', 'background', TRUE));
    // White swaps between the heading bar name and the background name.
    $this->assertSame('text-color-white', ComponentColors::key('color-white', 'highlight'));
    $this->assertSame('color-white', ComponentColors::key('text-color-white', 'background'));
    // Black highlight from the theme's name.
    $this->assertSame('text-color-black', ComponentColors::key('text-color-cool-black', 'highlight', TRUE));
    // Plain poppy red is not a button color (text fails 4.5:1).
    $this->assertSame('', ComponentColors::key('primary-color-poppy-red', 'button'));
    // Other palette colors: every open role (1.5.0: button, background,
    // highlight, accent), unless a component keeps its picker closed.
    $this->assertSame('county_2027/navy', ComponentColors::key('county_2027/navy', 'button'));
    $this->assertSame('park_and_rec/light_turquoise_50', ComponentColors::key('park_and_rec/light_turquoise_50', 'background'));
    // 1.5.1: periwinkle is a background again (darker muted text on the tint).
    $this->assertSame('county_2027/periwinkle', ComponentColors::key('county_2027/periwinkle', 'background'));
    $this->assertSame('county_2027/navy', ComponentColors::key('county_2027/navy', 'highlight'));
    // The role's contrast filter also applies when a value is read: a dark
    // background or a pale accent the picker never offers is dropped.
    $this->assertSame('', ComponentColors::key('county_2027/navy', 'background'));
    $this->assertSame('', ComponentColors::key('county_2027/periwinkle', 'accent'));
    $this->assertSame('park_and_rec/park_green', ComponentColors::key('park_and_rec/park_green', 'accent'));
    $this->assertSame('', ComponentColors::key('county_2027/navy', 'accent', FALSE, NULL, FALSE));
    // Without meck_colors only the installed palette colors are known.
    $this->assertSame('', ComponentColors::key('county_2027/not_a_color', 'accent'));
    // Narrowed names.
    $this->assertSame('', ComponentColors::key('secondary-color-gold', 'accent', TRUE, ['primary-color-purple']));
    $this->assertSame('', ComponentColors::key(NULL, 'button'));
    $this->assertSame('', ComponentColors::key(['x'], 'button'));
  }

  /**
   * The specField() method builds a select older builders still render.
   */
  public function testSpecField(): void {
    $f = ComponentColors::specField('background', ['title' => 'Background', 'default' => 'color-faded-purple'], TRUE, [
      'color-white',
      'color-faded-purple',
    ]);
    $this->assertSame('select', $f['type']);
    $this->assertSame('background', $f['color_role']);
    $this->assertSame('color-faded-purple', $f['default']);
    $this->assertSame([
      '' => 'None (use the section background)',
      'color-white' => 'White',
      'color-faded-purple' => 'Faded purple',
    ], $f['options']);
    $a = ComponentColors::specField('accent', ['title' => 'Accent'], FALSE, [
      'primary-color-purple',
      'primary-color-teal',
    ]);
    $this->assertSame('primary-color-purple', $a['default']);
    $x = ComponentColors::specField('accent', ['color_extra' => ['light-gold' => 'Light gold']], FALSE, ['primary-color-purple']);
    $this->assertSame(['primary-color-purple' => 'Purple', 'light-gold' => 'Light gold'], $x['options']);
    // Without meck_colors the builders keep the select.
    $this->assertNull(ComponentColors::specElement($f, 'color-white'));
    $this->assertNull(ComponentColors::specElement($x, 'light-gold'));
  }

  /**
   * The clean() and migrateValues() methods.
   */
  public function testCleanAndMigrate(): void {
    $bg = ComponentColors::specField('background', ['default' => '', 'color_aliases' => TRUE], TRUE, [
      'color-white',
      'color-faded-purple',
    ]);
    $this->assertSame('', ComponentColors::clean($bg, 'none'));
    $this->assertSame('color-white', ComponentColors::clean($bg, 'white'));
    $this->assertSame('color-faded-purple', ComponentColors::clean($bg, 'county_2020/faded_purple'));
    $this->assertSame('', ComponentColors::clean($bg, 'bogus'));
    $acc = ComponentColors::specField('accent', [
      'default' => 'primary-color-purple',
      'color_aliases' => TRUE,
      'color_extra' => ['light-gold' => 'Light gold'],
    ], FALSE, ['primary-color-purple', 'primary-color-teal']);
    $this->assertSame('light-gold', ComponentColors::clean($acc, 'light-gold'));
    $this->assertSame('primary-color-teal', ComponentColors::clean($acc, 'teal'));
    $this->assertSame('primary-color-purple', ComponentColors::clean($acc, 'bogus'));
    $this->assertSame('primary-color-purple', ComponentColors::clean($acc, ''));
    $out = ComponentColors::migrateValues(
      ['color' => 'logo-blue', 'background' => 'none', 'b' => 'primary-color-teal', 'style' => 'light-gold', 'n' => 5],
      [
        'color' => ['accent', NULL],
        'background' => ['background', NULL],
        'b' => ['button', NULL],
        'style' => ['accent', NULL],
        'n' => ['accent', NULL],
      ],
    );
    $this->assertSame([
      'color' => 'secondary-color-logo-blue',
      'background' => '',
      'b' => 'primary-color-teal',
      'style' => 'light-gold',
      'n' => 5,
    ], $out);
  }

  /**
   * The black highlight gets the theme's cool-black class too.
   */
  public function testBlackHighlightFix(): void {
    $props = Heading::props(['heading' => 'Hi', 'heading_highlight' => 'text-color-black']);
    $this->assertSame(['meckco-highlight', 'text-color-black', 'text-color-cool-black'], $props['class_list']);
    $teal = Heading::props(['heading' => 'Hi', 'heading_highlight' => 'primary-color-teal']);
    $this->assertSame(['meckco-highlight', 'primary-color-teal'], $teal['class_list']);
    // A palette ref with a highlight theme name saves as that name.
    $ref = Heading::props(['heading' => 'Hi', 'heading_highlight' => 'county_2020/black']);
    $this->assertSame(['meckco-highlight', 'text-color-black', 'text-color-cool-black'], $ref['class_list']);
  }

  /**
   * ButtonStyles keeps its output for every saved color.
   */
  public function testButtonStylesUnchanged(): void {
    foreach (ButtonStyles::COLORS as $name => $info) {
      $this->assertSame($name, ButtonStyles::color($name));
      $this->assertSame($info['hex'], ButtonStyles::hex($name));
      $b = ButtonStyles::build('primary', $name, 'x');
      $this->assertContains('x__button--' . $name, $b['classes']);
    }
    $this->assertSame('primary-color-poppy-red-adjusted', ButtonStyles::color('primary-color-poppy-red'));
    $this->assertSame('', ButtonStyles::color('teal'));
    $this->assertSame(ButtonStyles::THEME_COLOR, ButtonStyles::hex(''));
  }

}
