<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\Tests\UnitTestCase;

/**
 * Outline (Secondary) buttons keep their contrast on every block background.
 *
 * For every background the picker offers (palette refs that pass the
 * background text check, plus the theme classes faded purple and overlay
 * gray) and every button color offered, the outline button's text keeps
 * 4.5:1, its border keeps 3:1, and the filled hover / pressed state keeps
 * 4.5:1 text on its fill and 3:1 between the fill and the background.
 *
 * @group meck_component_base
 * @coversDefaultClass \Drupal\meck_component_base\ButtonStyles
 */
class OutlineButtonOnTintTest extends UnitTestCase {

  /**
   * Backgrounds a block can sit on: ref or class => hex.
   *
   * @return array<string, string>
   *   Backgrounds.
   */
  public static function backgrounds(): array {
    $out = [
      'white' => '#ffffff',
      'color-faded-purple' => '#f5f5fa',
      'color-overlay-gray' => '#f5f5f6',
    ];
    foreach (ComponentColors::PALETTE_HEX as $ref => $hex) {
      if (ComponentColors::roleColorOk('background', $hex)) {
        $out[$ref] = strtolower($hex);
      }
    }
    return $out;
  }

  /**
   * Button colors offered: '' (theme red) => hex, then the others.
   *
   * @return array<string, string>
   *   Colors.
   */
  public static function colors(): array {
    $out = ['' => ButtonStyles::THEME_COLOR];
    foreach (ButtonStyles::validColors() as $key => $c) {
      $out[$key] = strtolower($c['hex']);
    }
    foreach (ComponentColors::PALETTE_HEX as $ref => $hex) {
      if (ComponentColors::buttonColorOk(strtolower($hex))) {
        $out[$ref] = strtolower($hex);
      }
    }
    return $out;
  }

  /**
   * The 7 tints and light_turquoise_50 are among the backgrounds tested.
   */
  public function testTintsAreCovered(): void {
    $bgs = static::backgrounds();
    foreach (array_merge(ComponentColors::BACKGROUND_TINTS, ['park_and_rec/light_turquoise_50']) as $ref) {
      $this->assertArrayHasKey($ref, $bgs, $ref);
    }
  }

  /**
   * Every state passes on every background, for every color.
   */
  public function testOutlineStatesPass(): void {
    $fails = [];
    foreach (static::backgrounds() as $name => $bg) {
      foreach (static::colors() as $key => $hex) {
        $v = ButtonStyles::vars('secondary', $hex, $bg);
        $checks = [
          'text' => [ButtonStyles::ratio($v['fg'], $bg), 4.5],
          'border' => [ButtonStyles::ratio($v['border'], $bg), 3.0],
          'hover text' => [ButtonStyles::ratio($v['hover-fg'], $v['hover-bg']), 4.5],
          'hover fill' => [ButtonStyles::ratio($v['hover-bg'], $bg), 3.0],
          'hover border' => [ButtonStyles::ratio($v['hover-border'], $bg), 3.0],
        ];
        foreach ($checks as $what => [$ratio, $min]) {
          if ($ratio < $min) {
            $fails[] = sprintf('%s on %s: %s %.2f < %.1f', $key ?: 'theme red', $name, $what, $ratio, $min);
          }
        }
      }
    }
    $this->assertSame([], $fails, implode("\n", $fails));
  }

  /**
   * The theme red is untouched on white, dark Poppy on every failing tint.
   */
  public function testThemeRed(): void {
    $this->assertSame(['classes' => ['usa-button', 'usa-button--outline'], 'style' => ''], ButtonStyles::build('secondary', '', 'x', '#ffffff'));
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio(ButtonStyles::THEME_COLOR, '#ffffff'));
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio('#ffffff', ButtonStyles::THEME_COLOR));
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio('#ffffff', ButtonStyles::THEME_COLOR_ON_TINT));
    foreach (static::backgrounds() as $name => $bg) {
      $expected = ButtonStyles::ratio(ButtonStyles::THEME_COLOR, $bg) >= 4.5 ? ButtonStyles::THEME_COLOR : ButtonStyles::THEME_COLOR_ON_TINT;
      $this->assertSame($expected, ButtonStyles::outlineColor(ButtonStyles::THEME_COLOR, $bg), $name);
    }
    foreach (array_merge(ComponentColors::BACKGROUND_TINTS, ['park_and_rec/light_turquoise_50']) as $ref) {
      $b = ButtonStyles::build('secondary', '', 'fee', ComponentColors::PALETTE_HEX[$ref]);
      $this->assertContains('fee__button--custom', $b['classes'], $ref);
      $this->assertStringContainsString('--fee-btn-fg:#811818;', $b['style'], $ref);
      $this->assertStringContainsString('--fee-btn-hover-bg:#811818;--fee-btn-hover-fg:#ffffff;', $b['style'], $ref);
    }
  }

  /**
   * A color that already passes on the background is kept as is.
   */
  public function testPassingColorKept(): void {
    $this->assertSame('#211746', ButtonStyles::outlineColor('#211746', '#a9b2c9'));
    $this->assertSame('#00768a', ButtonStyles::outlineColor('#00768a', '#ffffff'));
    // A shade keeps the hue: teal on county_blue_600 stays a teal.
    $shade = ButtonStyles::outlineColor('#00768a', '#a9b2c9');
    $this->assertMatchesRegularExpression('/^#00[0-9a-f]{4}$/', $shade);
    $this->assertGreaterThanOrEqual(4.5, ButtonStyles::ratio($shade, '#a9b2c9'));
  }

}
