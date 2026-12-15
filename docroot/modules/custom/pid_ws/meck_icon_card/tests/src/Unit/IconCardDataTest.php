<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_icon_card\Unit;

use Drupal\meck_icon_card\FontAwesome;
use Drupal\meck_icon_card\IconCardData;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Block data: defaults, cleaning, order, limits and per-field checks.
 *
 * @group meck_icon_card
 */
#[Group('meck_icon_card')]
class IconCardDataTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    \Drupal::unsetContainer();
  }

  /**
   * A valid card.
   */
  protected function card(array $over = []): array {
    return $over + [
      'icon' => 'phone',
      'icon_style' => 'solid',
      'title' => 'CharMeck 311',
      'description' => 'Call 311.',
      'link' => 'https://www.mecknc.gov/CharMeck311',
      'color' => 'county_2020/teal',
    ];
  }

  /**
   * Defaults and normalizing odd input.
   */
  public function testNormalize(): void {
    $d = IconCardData::normalize([]);
    $this->assertSame('Popular Services', $d['heading']);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('auto', $d['columns']);
    $this->assertSame('Also popular:', $d['also_label']);
    $this->assertSame('3', IconCardData::cardLevel($d));
    $d = IconCardData::normalize([
      'heading' => "  Two \n lines ",
      'heading_level' => 'h4',
      'columns' => '7',
      'cards' => 'x',
      'also_links' => NULL,
    ]);
    $this->assertSame('Two lines', $d['heading']);
    $this->assertSame('4', $d['heading_level']);
    $this->assertSame('5', IconCardData::cardLevel($d));
    $this->assertSame('auto', $d['columns']);
    $this->assertSame([], $d['cards']);
    $this->assertSame('2', IconCardData::normalize(['heading_level' => '9'])['heading_level']);
    $this->assertSame('6', IconCardData::cardLevel(IconCardData::normalize(['heading_level' => '6'])));
    // 1.5.0: a chosen card title level wins over the automatic one.
    $this->assertSame('5', IconCardData::cardLevel(IconCardData::normalize(['card_level' => '5'])));
    $this->assertSame('auto', IconCardData::normalize(['card_level' => '9'])['card_level']);
    // 1.4.0: heading styles; card titles cannot be hidden.
    $this->assertSame('', IconCardData::normalize([])['heading_display']);
    $this->assertSame('', IconCardData::normalize([])['card_display']);
    $styled = IconCardData::normalize(['heading_display' => 'hidden', 'card_display' => 'hidden']);
    $this->assertSame('hidden', $styled['heading_display']);
    $this->assertSame('', $styled['card_display']);
    $this->assertSame('4', IconCardData::normalize(['card_display' => 4])['card_display']);
    $this->assertSame('', IconCardData::normalize(['heading_display' => 'h9'])['heading_display']);
    $this->assertSame('meckco-heading-2', IconCardData::displayClass('2'));
    $this->assertSame('visually-hidden', IconCardData::displayClass('hidden'));
    $this->assertSame('', IconCardData::displayClass(''));
    foreach (['1', '2', '3', '4', '5', '6'] as $n) {
      $this->assertSame($n, IconCardData::normalize(['columns' => $n])['columns']);
    }
  }

  /**
   * Cards: empty rows dropped, weights order, default colors, limit 12.
   */
  public function testCards(): void {
    $rows = [
      $this->card(['title' => 'B', 'weight' => 2, 'color' => '']),
      ['icon' => '', 'title' => '', 'description' => '', 'link' => '', 'weight' => 0],
      $this->card([
        'title' => 'A',
        'weight' => 1,
        'color' => '',
        'icon' => 'fa-solid fa-credit-card',
        'icon_style' => 'bogus',
      ]),
    ];
    $cards = IconCardData::cleanCards($rows);
    $this->assertCount(2, $cards);
    $this->assertSame('A', $cards[0]['title']);
    $this->assertSame('credit-card', $cards[0]['icon']);
    $this->assertSame('solid', $cards[0]['icon_style']);
    $this->assertSame('county_2020/teal', $cards[0]['color']);
    $this->assertSame('park_and_rec/light_orange_darker', $cards[1]['color']);
    $many = array_fill(0, 20, $this->card());
    $this->assertCount(IconCardData::MAX_CARDS, IconCardData::cleanCards($many));
    $also = array_fill(0, 12, ['text' => 'Recycle', 'link' => 'https://wipeoutwaste.mecknc.gov/']);
    $this->assertCount(IconCardData::MAX_ALSO, IconCardData::cleanAlso($also));
  }

  /**
   * Font Awesome names.
   */
  public function testFontAwesome(): void {
    $this->assertSame('phone', FontAwesome::cleanName('fa-phone'));
    $this->assertSame('phone', FontAwesome::cleanName('fas fa-phone'));
    $this->assertSame('file-lines', FontAwesome::cleanName(' fa-regular fa-file-lines '));
    $this->assertSame('house', FontAwesome::cleanName('House'));
    $this->assertTrue(FontAwesome::isValidName('location-dot'));
    $this->assertFalse(FontAwesome::isValidName('<script>'));
    $this->assertFalse(FontAwesome::isValidName('two words'));
    // 1.1.0: any style key from the webfont files is kept; junk becomes solid.
    $this->assertSame('light', FontAwesome::style('light'));
    $this->assertSame('solid', FontAwesome::style('x y'));
  }

  /**
   * Field checks that block saving.
   */
  public function testErrors(): void {
    $this->assertSame([], IconCardData::cardErrors($this->card(), 1));
    $this->assertSame([], IconCardData::cardErrors($this->card(['link' => '/services']), 1));
    $e = IconCardData::cardErrors($this->card(['title' => '', 'icon' => '', 'link' => '']), 2);
    $this->assertEqualsCanonicalizing(['title', 'icon', 'link'], array_keys($e));
    $e = IconCardData::cardErrors($this->card([
      'icon' => 'bad name!',
      'link' => 'javascript:alert(1)',
      'color' => 'county_2027/light_orange',
    ]), 3);
    $this->assertEqualsCanonicalizing(['icon', 'link', 'color'], array_keys($e));
    $this->assertArrayHasKey('color', IconCardData::cardErrors($this->card(['color' => '#00768a']), 1));
    $this->assertSame([], IconCardData::alsoErrors(['text' => 'Recycle', 'link' => 'https://wipeoutwaste.mecknc.gov/'], 1));
    $this->assertArrayHasKey('text', IconCardData::alsoErrors(['text' => '', 'link' => 'https://x.example/'], 1));
    $this->assertArrayHasKey('link', IconCardData::alsoErrors(['text' => 'Recycle', 'link' => ''], 1));
    $this->assertArrayHasKey('link', IconCardData::alsoErrors(['text' => 'Recycle', 'link' => 'javascript:x'], 1));
    $this->assertSame([], IconCardData::allErrors(IconCardData::normalize([])));
    $this->assertArrayHasKey('all_text', IconCardData::allErrors(IconCardData::normalize([
      'all_text' => '',
      'all_link' => '/departments',
    ])));
    $this->assertArrayHasKey('all_link', IconCardData::allErrors(IconCardData::normalize(['all_link' => 'javascript:x'])));
  }

}
