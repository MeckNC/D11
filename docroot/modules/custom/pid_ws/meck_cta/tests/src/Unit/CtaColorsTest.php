<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_cta\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_cta\CtaColors;
use Drupal\meck_cta\CtaData;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Contrast rules: text set automatically, failing fills refused.
 *
 * @group meck_cta
 */
#[Group('meck_cta')]
class CtaColorsTest extends UnitTestCase {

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
   * A complete card with the given colors.
   */
  protected function card(array $colors = []): array {
    return CtaData::normalizeCard($colors + [
      'heading' => 'We are hiring',
      'button_text' => 'Visit Human Resources',
      'link' => '/jobs',
    ]);
  }

  /**
   * Defaults (mockup "We're Hiring" card) pass with the expected colors.
   */
  public function testDefaults(): void {
    $card = $this->card();
    $this->assertSame([], CtaColors::errors($card, 1));
    $c = CtaColors::resolve($card);
    $this->assertSame('#ffffff', $c['bg']['hex']);
    $this->assertSame(CtaColors::BLACK, $c['bg']['text']);
    $this->assertSame(CtaColors::WHITE, $c['button']['text']);
    // Orange on white is over 3:1: no extra button edge.
    $this->assertNull($c['button_edge']);
    // Trim (orange) is 3:1 on white: the badge uses it, glyph white.
    $this->assertSame('var(--meck-park-and-rec-light-orange-darker, #bf472d)', $c['badge']);
    $this->assertSame('var(--meck-county-2020-white, #ffffff)', $c['badge_glyph']);
    // A white card gets the Cool Grey outline.
    $this->assertSame('var(--meck-county-2020-cool-grey, #a1a1a4)', $c['edge']);
  }

  /**
   * The mockup LIEAP card: teal, navy trim, orange button with a white edge.
   */
  public function testMockupTealCard(): void {
    $card = $this->card([
      'bg_color' => 'county_2020/teal',
      'trim_color' => 'county_2027/county_dark_blue',
      'button_color' => 'park_and_rec/light_orange_darker',
    ]);
    $this->assertSame([], CtaColors::errors($card, 1));
    $c = CtaColors::resolve($card);
    $this->assertSame(CtaColors::WHITE, $c['bg']['text']);
    $this->assertGreaterThanOrEqual(4.5, CtaColors::ratio(CtaColors::WHITE, '#00768a'));
    // Orange vs teal is under 3:1, so the button gets a white (text) edge.
    $this->assertLessThan(3.0, CtaColors::ratio('#bf472d', '#00768a'));
    $this->assertSame('var(--meck-county-2020-white, #ffffff)', $c['button_edge']);
    // Navy trim is under 3:1 on teal: the badge falls back to the text color.
    $this->assertSame('var(--meck-county-2020-white, #ffffff)', $c['badge']);
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', $c['badge_glyph']);
    $this->assertNull($c['edge']);
  }

  /**
   * Text is whichever of County white / black has the higher contrast.
   */
  public function testTextOn(): void {
    $this->assertSame(CtaColors::BLACK, CtaColors::textOn('#b5cf55'));
    $this->assertSame(CtaColors::WHITE, CtaColors::textOn('#0f1b33'));
    $this->assertSame(CtaColors::BLACK, CtaColors::textOn('#ecab3b'));
    // Poppy red and 2027 light orange carry neither at 4.5:1.
    $this->assertNull(CtaColors::textOn('#ef3e3d'));
    $this->assertNull(CtaColors::textOn('#df663d'));
  }

  /**
   * Every offered fill carries 4.5:1 text; failing fills are not offered.
   */
  public function testPickerRefs(): void {
    foreach (['bg_color', 'button_color'] as $field) {
      $refs = CtaColors::refs($field);
      $this->assertNotContains('county_2020/poppy_red', $refs);
      $this->assertNotContains('county_2027/light_orange', $refs);
      $this->assertContains('county_2020/teal', $refs);
      foreach ($refs as $ref) {
        $hex = CtaColors::hex($ref);
        $text = CtaColors::textOn($hex);
        $this->assertNotNull($text, $ref);
        $this->assertGreaterThanOrEqual(4.5, CtaColors::ratio($text, $hex), $ref);
      }
    }
    // The trim is decorative: every palette color.
    $this->assertContains('county_2020/poppy_red', CtaColors::refs('trim_color'));
    $this->assertCount(count(CtaColors::PALETTE_HEX), CtaColors::refs('trim_color'));
  }

  /**
   * Failing and non-palette picks are refused on save.
   */
  public function testErrors(): void {
    $card = $this->card(['bg_color' => 'county_2020/poppy_red']);
    $errors = CtaColors::errors($card, 2);
    $this->assertArrayHasKey('bg_color', $errors);
    $this->assertStringContainsString('Card 2 background', (string) $errors['bg_color']);
    $card = $this->card(['button_color' => 'county_2027/light_orange']);
    $this->assertArrayHasKey('button_color', CtaColors::errors($card, 1));
    $card = $this->card();
    $card['trim_color'] = 'made_up/hex';
    $this->assertArrayHasKey('trim_color', CtaColors::errors($card, 1));
    $card['bg_color'] = '#ff00ff';
    $this->assertArrayHasKey('bg_color', CtaColors::errors($card, 1));
  }

  /**
   * Every pickable combination ends up passing (exhaustive).
   */
  public function testEveryCombinationPasses(): void {
    $fills = CtaColors::refs('bg_color');
    foreach ($fills as $bg) {
      foreach ($fills as $btn) {
        $c = CtaColors::resolve($this->card(['bg_color' => $bg, 'button_color' => $btn]));
        $bg_hex = $c['bg']['hex'];
        $this->assertGreaterThanOrEqual(4.5, CtaColors::ratio($c['bg']['text'], $bg_hex), "$bg text");
        $this->assertGreaterThanOrEqual(4.5, CtaColors::ratio($c['button']['text'], $c['button']['hex']), "$btn text");
        // Button boundary: the fill or the edge (card text color) is 3:1.
        $boundary = $c['button_edge'] === NULL ? $c['button']['hex'] : $c['bg']['text'];
        $this->assertGreaterThanOrEqual(3.0, CtaColors::ratio($boundary, $bg_hex), "$btn on $bg");
      }
    }
  }

  /**
   * CSS values: palette token with the installed hex as the fallback.
   */
  public function testCss(): void {
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', CtaColors::css('county_2020/teal'));
    $this->assertNull(CtaColors::css('nope'));
    $this->assertSame('var(--meck-county-2020-black, #333333)', CtaColors::textCss('#333333'));
  }

  /**
   * A swatch that stopped resolving falls back to its default when rendering.
   */
  public function testWithFallbacks(): void {
    $card = $this->card();
    $card['bg_color'] = 'gone/color';
    $card['button_color'] = 'county_2020/poppy_red';
    $out = CtaColors::withFallbacks($card);
    $this->assertSame(CtaColors::DEFAULTS['bg_color'], $out['bg_color']);
    $this->assertSame(CtaColors::DEFAULTS['button_color'], $out['button_color']);
    $this->assertSame($card['trim_color'], $out['trim_color']);
  }

}
