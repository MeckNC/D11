<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_hero_search\HeroColors;
use Drupal\meck_hero_search\HeroSearchData;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Contrast rules: mockup defaults pass, failing combinations are blocked.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class HeroColorsTest extends UnitTestCase {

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
   * Data with the given colors (and a card when asked).
   */
  protected function data(array $colors, bool $card = FALSE): array {
    $data = HeroSearchData::defaults();
    if ($card) {
      $data['card_enabled'] = TRUE;
      $data['card_tag'] = 'Deadline';
      $data['card_heading'] = 'HOMES';
      $data['card_button_text'] = 'Apply now';
      $data['card_button_link'] = 'https://dcr.mecknc.gov/Housing/HOMES';
    }
    return $colors + $data;
  }

  /**
   * The mockup defaults (warm neutral, teal pills, orange button) pass.
   */
  public function testMockupDefaultsPass(): void {
    $this->assertSame([], HeroColors::errors($this->data([], TRUE)));
    $c = HeroColors::resolve(HeroSearchData::defaults());
    $this->assertSame('#efeeed', $c['bg']['hex']);
    $this->assertSame('#333333', $c['bg']['text']);
    $this->assertSame('#00768a', $c['pill']['hex']);
    $this->assertSame('#ffffff', $c['pill']['text']);
    $this->assertSame('#bf472d', $c['button']['hex']);
    $this->assertSame('#ffffff', $c['button']['text']);
    // Ratios the mockup documented (contrast.txt).
    $this->assertEqualsWithDelta(10.90, HeroColors::ratio('#333333', '#efeeed'), 0.01);
    $this->assertEqualsWithDelta(4.58, HeroColors::ratio('#00768a', '#efeeed'), 0.01);
    $this->assertEqualsWithDelta(4.36, HeroColors::ratio('#bf472d', '#efeeed'), 0.01);
    $this->assertGreaterThanOrEqual(4.5, HeroColors::ratio('#ffffff', '#00768a'));
    $this->assertGreaterThanOrEqual(4.5, HeroColors::ratio('#ffffff', '#bf472d'));
  }

  /**
   * Failing combinations are refused, each on its own field.
   */
  public function testFailingCombosBlocked(): void {
    // Orange button on a teal background: 1.17:1, under 3:1.
    $e = HeroColors::errors($this->data(['bg_color' => 'county_2020/teal']));
    $this->assertArrayHasKey('button_color', $e);
    // Teal pills on a teal background.
    $this->assertArrayHasKey('pill_color', $e);
    // County 2027 Light Orange #df663d: white 3.44:1, County black 3.67:1.
    $e2 = HeroColors::errors($this->data(['pill_color' => 'county_2027/light_orange']));
    $this->assertArrayHasKey('pill_color', $e2);
    $this->assertStringContainsString('under 4.5:1', (string) $e2['pill_color']);
    // Light turquoise carries County black text (4.51:1) but is only 2.42:1
    // against the warm neutral background.
    $e2 = HeroColors::errors($this->data(['pill_color' => 'county_2027/light_turquoise']));
    $this->assertStringContainsString('needs 3:1', (string) $e2['pill_color']);
    // Card button in white on the white card: 1:1.
    $e3 = HeroColors::errors($this->data(['card_button_color' => 'county_2020/white'], TRUE));
    $this->assertArrayHasKey('card_button_color', $e3);
    // Not a palette ref.
    $e4 = HeroColors::errors($this->data(['button_color' => 'county_2020/not_a_color']));
    $this->assertArrayHasKey('button_color', $e4);
    // A passing alternative: navy background, white text, white button.
    $ok = HeroColors::errors($this->data([
      'bg_color' => 'county_2027/county_dark_blue',
      'button_color' => 'county_2020/white',
      'pill_color' => 'county_2020/white',
    ]));
    $this->assertSame([], $ok);
    $this->assertSame('#ffffff', HeroColors::resolve(['bg_color' => 'county_2027/county_dark_blue'] + HeroSearchData::defaults())['bg']['text']);
  }

  /**
   * Picker lists only offer colors text can be read on.
   */
  public function testRefsOnlyReadable(): void {
    foreach (HeroColors::refs(FALSE) as $ref) {
      $this->assertNotNull(HeroColors::textOn((string) HeroColors::hex($ref)), $ref);
    }
    foreach (HeroColors::refs(TRUE) as $ref) {
      $this->assertNotNull(HeroColors::heroText((string) HeroColors::hex($ref)), $ref);
    }
    $this->assertContains('county_2020/teal', HeroColors::refs(FALSE));
    $this->assertContains('park_and_rec/light_orange_darker', HeroColors::refs(FALSE));
    $this->assertNotContains('county_2027/light_orange', HeroColors::refs(FALSE));
    $this->assertNotContains('county_2020/poppy_red', HeroColors::refs(FALSE));
  }

  /**
   * CSS values use the palette token with the palette hex as fallback.
   */
  public function testCss(): void {
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', HeroColors::css('county_2020/teal'));
    $this->assertSame('var(--meck-park-and-rec-light-orange-darker, #bf472d)', HeroColors::css('park_and_rec/light_orange_darker'));
    $this->assertSame('#efeeed', HeroColors::css('', TRUE));
    $this->assertNull(HeroColors::css(''));
    $this->assertNull(HeroColors::css('#123456'));
  }

  /**
   * Fixed text colors always carry their literal hex fallback.
   */
  public function testTextCss(): void {
    $this->assertSame('var(--meck-county-2020-white, #ffffff)', HeroColors::textCss('#FFFFFF'));
    $this->assertSame('var(--meck-county-2020-black, #333333)', HeroColors::textCss('#333333'));
  }

}
