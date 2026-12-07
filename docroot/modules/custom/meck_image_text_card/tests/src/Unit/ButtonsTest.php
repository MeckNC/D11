<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_image_text_card\Unit;

use Drupal\meck_image_text_card\ImageTextCardData;
use Drupal\Tests\UnitTestCase;

/**
 * A card's zero, one or two buttons.
 *
 * @group meck_image_text_card
 */
final class ButtonsTest extends UnitTestCase {

  /**
   * Counts zero, one or two buttons.
   */
  public function testButtonCount(): void {
    $card = static fn(array $c): array => ImageTextCardData::cleanCard($c + ['title' => 'T']);
    $this->assertSame(0, ImageTextCardData::buttonCount($card([])));
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link' => '/a'])));
    $both = ['link' => '/a', 'link2' => '/b', 'action_text2' => 'More'];
    $this->assertSame(2, ImageTextCardData::buttonCount($card($both)));
    // Button 2 needs its text.
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link' => '/a', 'link2' => '/b'])));
    // Button 2 alone.
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link2' => '/b', 'action_text2' => 'Go'])));
  }

  /**
   * Button 2 always uses a Meck Button style.
   */
  public function testSecondButtonStyleIsMeckButton(): void {
    $this->assertSame('solid:orange', ImageTextCardData::buttonStyle('solid:orange'));
    $this->assertSame('white:teal', ImageTextCardData::buttonStyle('white:teal'));
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, ImageTextCardData::buttonStyle('link'));
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, ImageTextCardData::buttonStyle('solid:pink'));
    $card = ImageTextCardData::cleanCard(['title' => 'T']);
    $this->assertSame('', $card['link2']);
    $this->assertSame('', $card['action_text2']);
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, $card['action_style2']);
  }

  /**
   * A card with only button 2 is not empty.
   */
  public function testCardWithOnlyButton2IsNotEmpty(): void {
    $card = ImageTextCardData::cleanCard(['link2' => '/b']);
    $this->assertFalse(ImageTextCardData::isEmpty($card));
  }


  /**
   * Long titles are kept whole, not cut at 100 characters (Dec. 7, 2026).
   */
  public function testLongTitleKept(): void {
    $title = 'Stewart Creek Phase 2 Historic Stewart Creek Stream Enhancement Stream Restoration, Water Quality Improvements and Erosion Control Project';
    $this->assertSame($title, ImageTextCardData::cleanCard(['title' => $title])['title']);
    $this->assertSame(255, mb_strlen(ImageTextCardData::cleanCard(['title' => str_repeat('a', 300)])['title']));
  }

}
