<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_tabs\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_tabs\TabsColors;
use Drupal\meck_tabs\TabsData;
use Drupal\meck_tabs\TabsRenderer;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Contrast rules: mockup defaults pass, failing picks are blocked.
 *
 * @group meck_tabs
 */
#[Group('meck_tabs')]
class TabsColorsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::unsetContainer();
    $container = new ContainerBuilder();
    $container->set('string_translation', $this->getStringTranslationStub());
    \Drupal::setContainer($container);
  }

  /**
   * Defaults (1.2.0: teal heading, teal accent) pass every rule.
   */
  public function testDefaultsPass(): void {
    $this->assertSame([], TabsColors::errors(TabsData::defaults()));
    $c = TabsColors::resolve(TabsData::defaults());
    $this->assertSame('#00768a', $c['selected']['hex']);
    $this->assertSame('#00768a', $c['accent']['hex']);
    // Teal reaches 4.5:1 on white, so the heading uses it.
    $this->assertSame('#00768a', $c['head']['hex']);
    // Teal accent: View all text 5.30:1, underline >= 3:1 (no pill rule).
    $r = TabsColors::accentRatios('#00768a');
    $this->assertSame(['link', 'underline'], array_keys($r));
    $this->assertSame('5.30', number_format(floor($r['link'] * 100) / 100, 2));
    $this->assertGreaterThanOrEqual(3.0, $r['underline']);
    // Thresholds: MeckNC Colors' own (fallbacks without meck_colors).
    $this->assertSame(4.5, TabsColors::textAa());
    $this->assertSame(3.0, TabsColors::nonTextAa());
    // Fixed 1.2.0 tab text colors (navy selected, dark grey others) on white.
    $this->assertGreaterThanOrEqual(4.5, TabsColors::ratio('#001e62', '#ffffff'));
    $this->assertGreaterThanOrEqual(4.5, TabsColors::ratio('#5d594d', '#ffffff'));
    $this->assertSame(TabsColors::BLACK, TabsColors::hex('county_2020/black'));
  }

  /**
   * Accent: the old orange default passes, 3:1-only colors no longer do.
   */
  public function testAccentRules(): void {
    // Park & Rec Light Orange Darker 5.05:1: passes (kept when chosen).
    $this->assertNull(TabsColors::problem('accent_color', '#bf472d'));
    // County 2020 Poppy Red 3.86:1 passed the 1.1.0 3:1 rule, not 1.2.0.
    $this->assertStringContainsString('4.5:1', (string) TabsColors::problem('accent_color', '#ef3e3d'));
    // A saved failing accent renders as the default teal.
    $c = TabsColors::resolve(['accent_color' => 'county_2020/poppy_red'] + TabsData::defaults());
    $this->assertSame('county_2020/teal', $c['accent']['ref']);
    foreach (TabsColors::refs('accent_color') as $ref) {
      $r = TabsColors::accentRatios(TabsColors::hex($ref));
      $this->assertGreaterThanOrEqual(4.5, $r['link'], $ref);
      $this->assertGreaterThanOrEqual(3.0, $r['underline'], $ref);
    }
  }

  /**
   * Light colors are blocked with a plain message; unknown refs too.
   */
  public function testFailingBlocked(): void {
    $light = NULL;
    foreach (TabsColors::PALETTE_HEX as $ref => $hex) {
      if (TabsColors::ratio($hex, '#ffffff') < 3.0) {
        $light = $ref;
        break;
      }
    }
    $this->assertNotNull($light);
    $errors = TabsColors::errors(['selected_color' => $light, 'underline_color' => $light, 'accent_color' => $light]);
    // 1.2.0: the underline color is kept but not shown or checked.
    $this->assertSame(['selected_color', 'accent_color'], array_keys($errors));
    $this->assertStringContainsString(':1', (string) $errors['accent_color']);
    $errors = TabsColors::errors(['selected_color' => 'x/y'] + TabsData::defaults());
    $this->assertArrayHasKey('selected_color', $errors);
  }

  /**
   * Pickers only offer passing palette colors; every offered one passes.
   */
  public function testRefsAllPass(): void {
    foreach (['selected_color', 'underline_color', 'accent_color'] as $field) {
      $refs = TabsColors::refs($field);
      $this->assertNotEmpty($refs);
      $this->assertContains(TabsData::defaults()[$field], $refs);
      foreach ($refs as $ref) {
        $this->assertNull(TabsColors::problem($field, TabsColors::hex($ref)), "$field $ref");
        $this->assertArrayHasKey($ref, TabsColors::PALETTE_HEX);
      }
    }
  }

  /**
   * A selected color under 4.5:1 on white: heading falls back to black.
   */
  public function testHeadingFallback(): void {
    foreach (TabsColors::refs('selected_color') as $ref) {
      $hex = TabsColors::hex($ref);
      $c = TabsColors::resolve(['selected_color' => $ref] + TabsData::defaults());
      $expected = TabsColors::ratio($hex, '#ffffff') >= 4.5 ? $hex : TabsColors::BLACK;
      $this->assertSame($expected, $c['head']['hex'], $ref);
      $this->assertGreaterThanOrEqual(4.5, TabsColors::ratio($c['head']['hex'], '#ffffff'));
    }
  }

  /**
   * Inline style only for changed colors, always var(--meck-*, #hex).
   */
  public function testStyle(): void {
    $this->assertSame('', TabsRenderer::style(TabsData::defaults()));
    $style = TabsRenderer::style([
      'selected_color' => 'county_2027/county_dark_blue',
      'accent_color' => 'county_2027/navy',
    ] + TabsData::defaults());
    if (TabsColors::hex('county_2027/county_dark_blue') !== NULL) {
      $this->assertStringContainsString('--mt-head: var(--meck-county-2027-county-dark-blue, #213f7d)', $style);
      $this->assertStringContainsString('--mt-accent: var(--meck-county-2027-navy, #001e62)', $style);
      $this->assertStringNotContainsString('--mt-sel', $style);
    }
    $this->assertDoesNotMatchRegularExpression('/#(?!213f7d|001e62|ffffff|333333)[0-9a-f]{6}/', $style);
  }

}
