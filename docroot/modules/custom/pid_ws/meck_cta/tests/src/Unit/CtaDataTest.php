<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_cta\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\meck_cta\CtaData;
use Drupal\meck_cta\FontAwesome;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Block data: normalizing, limits, card checks, icon names.
 *
 * @group meck_cta
 */
#[Group('meck_cta')]
class CtaDataTest extends UnitTestCase {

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
   * Columns 1-3 only, card heading levels 2-6, empty cards dropped, max 6.
   */
  public function testNormalize(): void {
    $d = CtaData::normalize([]);
    $this->assertSame('2', $d['columns']);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame([], $d['cards']);
    $this->assertSame('3', CtaData::normalize(['columns' => 3])['columns']);
    $this->assertSame('2', CtaData::normalize(['columns' => '4'])['columns']);
    $this->assertSame('2', CtaData::normalize(['heading_level' => '1'])['heading_level']);
    $this->assertSame('4', CtaData::normalize(['heading_level' => '4'])['heading_level']);
    $this->assertSame('', CtaData::normalize([])['heading_display']);
    $this->assertSame('1', CtaData::normalize(['heading_display' => 1])['heading_display']);
    $this->assertSame('', CtaData::normalize(['heading_display' => 'hidden'])['heading_display']);
    $this->assertSame('', CtaData::normalize(['heading_display' => 'big'])['heading_display']);
    $cards = array_fill(0, 9, ['heading' => 'A', 'button_text' => 'B', 'link' => '/a']);
    $cards[] = ['heading' => '  ', 'text' => '', 'link' => ''];
    $d = CtaData::normalize(['cards' => array_merge([[]], $cards)]);
    $this->assertCount(CtaData::MAX_CARDS, $d['cards']);
    $this->assertSame('county_2020/white', $d['cards'][0]['bg_color']);
    $this->assertSame('solid', $d['cards'][0]['icon_style']);
  }

  /**
   * Whitespace collapsed; bad colors and styles reset to defaults.
   */
  public function testNormalizeCard(): void {
    $card = CtaData::normalizeCard([
      'heading' => "  We're\n hiring ",
      'text' => "a\n\n b",
      'icon' => 'fa-solid fa-briefcase',
      'icon_style' => 'bogus',
      'bg_color' => '#123456',
    ]);
    $this->assertSame("We're hiring", $card['heading']);
    $this->assertSame('a b', $card['text']);
    $this->assertSame('briefcase', $card['icon']);
    $this->assertSame('solid', $card['icon_style']);
    $this->assertSame('county_2020/white', $card['bg_color']);
  }

  /**
   * Heading, button text and a safe link are required.
   */
  public function testCardErrors(): void {
    $ok = CtaData::normalizeCard(['heading' => 'H', 'button_text' => 'Go', 'link' => 'https://www.mecknc.gov/']);
    $this->assertSame([], CtaData::cardErrors($ok, 1));
    $errors = CtaData::cardErrors(CtaData::normalizeCard(['text' => 'only text']), 3);
    $this->assertSame(['heading', 'button_text', 'link'], array_keys($errors));
    $this->assertStringContainsString('Card 3', (string) $errors['heading']);
    $base = ['heading' => 'H', 'button_text' => 'Go', 'link' => '/a'];
    $bad = CtaData::cardErrors(CtaData::normalizeCard(['link' => 'javascript:alert(1)'] + $base), 1);
    $this->assertArrayHasKey('link', $bad);
    $long = CtaData::cardErrors(CtaData::normalizeCard(['heading' => str_repeat('x', 81)] + $base), 1);
    $this->assertArrayHasKey('heading', $long);
    $icon = CtaData::cardErrors(CtaData::normalizeCard(['icon' => 'two words'] + $base), 1);
    $this->assertArrayHasKey('icon', $icon);
  }

  /**
   * Icon names: pasted class lists and <i> tags are cleaned.
   */
  public function testIconNames(): void {
    $this->assertSame('briefcase', FontAwesome::cleanName('briefcase'));
    $this->assertSame('briefcase', FontAwesome::cleanName('fa-briefcase'));
    $this->assertSame('fire-flame-simple', FontAwesome::cleanName('fa-light fa-fire-flame-simple'));
    $this->assertSame('house', FontAwesome::cleanName('<i class="fa-sharp fa-solid fa-house"></i>'));
    $this->assertSame('tree', FontAwesome::cleanName('fas fa-tree fa-fw'));
    $this->assertTrue(FontAwesome::isValidName('check-to-slot'));
    $this->assertFalse(FontAwesome::isValidName('two words'));
    $this->assertFalse(FontAwesome::isValidName('-x'));
    // 1.1.0: any style key from the webfont files is kept; junk becomes solid.
    $this->assertSame('light', FontAwesome::style('light'));
    $this->assertSame('sharp-solid', FontAwesome::style('sharp-solid'));
    $this->assertSame('solid', FontAwesome::style('no pe;'));
  }

}
