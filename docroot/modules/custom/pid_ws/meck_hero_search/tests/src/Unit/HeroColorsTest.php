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
    // The classic rules unless a test asks for the photo design (1.6.0).
    $data = ['design' => 'classic'] + HeroSearchData::defaults();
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
    $c = HeroColors::resolve($this->data([]));
    $this->assertSame('#efeeed', $c['bg']['hex']);
    $this->assertSame('#333333', $c['bg']['text']);
    $this->assertSame('#00768a', $c['pill']['hex']);
    $this->assertSame('#ffffff', $c['pill']['text']);
    $this->assertSame('#df663d', $c['button']['hex']);
    $this->assertSame('#000000', $c['button']['text']);
    // Ratios the mockup documented (contrast.txt).
    $this->assertEqualsWithDelta(10.90, HeroColors::ratio('#333333', '#efeeed'), 0.01);
    $this->assertEqualsWithDelta(4.58, HeroColors::ratio('#00768a', '#efeeed'), 0.01);
    $this->assertGreaterThanOrEqual(4.5, HeroColors::ratio('#ffffff', '#00768a'));
    // 1.5.1: Light Orange button, black text (6.1:1), 3.44:1 against the
    // white search bar it sits in.
    $this->assertEqualsWithDelta(6.11, HeroColors::ratio('#000000', '#df663d'), 0.01);
    $this->assertEqualsWithDelta(3.44, HeroColors::ratio('#ffffff', '#df663d'), 0.01);
  }

  /**
   * Failing combinations are refused, each on its own field.
   */
  public function testFailingCombosBlocked(): void {
    // Teal pills on a teal background. (The button sits in the white search
    // bar, so the background does not matter for it.)
    $e = HeroColors::errors($this->data(['bg_color' => 'county_2020/teal']));
    $this->assertArrayHasKey('pill_color', $e);
    $this->assertArrayNotHasKey('button_color', $e);
    // A button too light for the white search bar: Periwinkle, 1.57:1.
    $eb = HeroColors::errors($this->data(['button_color' => 'county_2027/periwinkle']));
    $this->assertStringContainsString('search bar', (string) $eb['button_color']);
    // Poppy red #ef3e3d: white 3.87:1, #333 3.26:1, County 2027 black 5.43:1.
    $this->assertSame('#000000', HeroColors::textOn('#ef3e3d'));
    // Light Orange pills read in black but are only 2.96:1 against the warm
    // background.
    $e2 = HeroColors::errors($this->data(['pill_color' => 'county_2027/light_orange']));
    $this->assertStringContainsString('needs 3:1', (string) $e2['pill_color']);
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
    // A white button in the white search bar: 1:1, refused whatever the
    // background.
    $ew = HeroColors::errors($this->data(['bg_color' => 'county_2027/county_dark_blue', 'button_color' => 'county_2020/white']));
    $this->assertStringContainsString('search bar', (string) $ew['button_color']);
    // A passing alternative: navy background, white text and pills, the
    // default Light Orange button.
    $ok = HeroColors::errors($this->data([
      'bg_color' => 'county_2027/county_dark_blue',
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
    $this->assertContains('county_2027/light_orange', HeroColors::refs(FALSE));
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
    $this->assertSame('var(--meck-county-2027-black, #000000)', HeroColors::textCss('#000000'));
  }

  /**
   * 1.6.0 photo design: defaults pass; the tint must carry white text.
   */
  public function testPhotoDesign(): void {
    $photo = ['design' => 'photo'];
    $this->assertSame('photo', HeroSearchData::defaults()['design']);
    $this->assertSame([], HeroColors::errors($this->data($photo, TRUE)));
    // Teal capsules on the navy tint (2.9:1 edge): allowed, their white
    // text is 5.3:1 on the capsule.
    $this->assertLessThan(3.0, HeroColors::ratio('#00768a', '#001e62'));
    $this->assertArrayNotHasKey('pill_color', HeroColors::errors($this->data($photo)));
    // Navy at the least tint opacity over a white photo: white text 9:1+.
    $this->assertGreaterThan(9.0, HeroColors::ratio('#ffffff', HeroColors::overWhite('#001e62', HeroColors::TINT_TEXT_ALPHA)));
    $this->assertSame('#ffffff', HeroColors::overWhite('#000000', 0.0));
    $this->assertSame('#000000', HeroColors::overWhite('#000000', 1.0));
    // A light tint is refused; the fade and wave colors are decorative.
    $e = HeroColors::errors($this->data($photo + ['tint_start' => 'county_2027/periwinkle']));
    $this->assertStringContainsString('too light', (string) $e['tint_start']);
    $ok = HeroColors::errors($this->data($photo + ['tint_end' => 'county_2020/white', 'wave_start' => 'county_2027/amber', 'wave_base' => 'county_2020/faded_purple']));
    $this->assertSame([], $ok);
    // Not a palette color.
    $this->assertArrayHasKey('wave_base', HeroColors::errors($this->data($photo + ['wave_base' => 'nope/nope'])));
    // The tint picker lists only tints white text works on; the others all.
    foreach (HeroColors::designRefs(TRUE) as $ref) {
      $this->assertTrue(HeroColors::tintOk((string) HeroColors::hex($ref)), $ref);
    }
    $this->assertContains('county_2027/navy', HeroColors::designRefs(TRUE));
    $this->assertNotContains('county_2020/white', HeroColors::designRefs(TRUE));
    $this->assertContains('county_2020/white', HeroColors::designRefs(FALSE));
    foreach (HeroColors::PHOTO_DEFAULTS as $ref) {
      $this->assertArrayHasKey($ref, HeroColors::PALETTE_HEX);
    }
    // The classic background check does not apply to the photo design.
    $this->assertArrayNotHasKey('bg_color', HeroColors::errors($this->data($photo + ['bg_color' => 'county_2020/teal'])));
  }

  /**
   * 1.6.0 settings are cleaned: design, photo UUID, focus, colors.
   */
  public function testPhotoSettingsNormalize(): void {
    $this->assertSame('classic', HeroSearchData::normalize([])['design'], 'raw data without design is classic');
    $d = HeroSearchData::normalize([
      'design' => 'photo',
      'bg_media' => 'C0FFEE00-1234-4abc-8def-0123456789AB',
      'bg_focus' => 'sideways',
      'tint_start' => 'red',
      'wave' => 0,
    ]);
    $this->assertSame('photo', $d['design']);
    $this->assertSame('c0ffee00-1234-4abc-8def-0123456789ab', $d['bg_media']);
    $this->assertSame('center', $d['bg_focus']);
    $this->assertSame(HeroColors::PHOTO_DEFAULTS['tint_start'], $d['tint_start']);
    $this->assertFalse($d['wave']);
    $this->assertSame('', HeroSearchData::normalize(['bg_media' => '42'])['bg_media'], 'media IDs are not saved, only UUIDs');
    $this->assertSame('classic', HeroSearchData::normalize(['design' => 'neon'])['design']);
  }

}
