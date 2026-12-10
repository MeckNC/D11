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
   * One tone for every card: button 1 solid, button 2 its outline (1.7.0).
   */
  public function testButtonsMatch(): void {
    $this->assertSame('solid:orange', ImageTextCardData::buttonStyle('orange', 1));
    $this->assertSame('white:orange', ImageTextCardData::buttonStyle('orange', 2));
    $this->assertNull(ImageTextCardData::buttonStyle('link', 1));
    $this->assertNull(ImageTextCardData::buttonStyle('link', 2));
    $this->assertSame('teal', ImageTextCardData::buttons('teal'));
    $this->assertSame('link', ImageTextCardData::buttons('pink'));
    $this->assertSame('link', ImageTextCardData::buttons('solid:teal'));
    // Cards keep no style of their own.
    $this->assertArrayNotHasKey('action_style', ImageTextCardData::cleanCard(['title' => 'T', 'action_style' => 'solid:teal']));
  }

  /**
   * Blocks saved before 1.7.0: the first card with a link decides.
   */
  public function testLegacyButtons(): void {
    $n = static fn(array $cards): string => ImageTextCardData::normalize(['cards' => $cards])['buttons'];
    $this->assertSame('link', $n([['title' => 'A']]));
    $this->assertSame('teal', $n([['title' => 'A'], ['title' => 'B', 'link' => '/b', 'action_style' => 'white:teal'], ['title' => 'C', 'link' => '/c', 'action_style' => 'solid:gold']]));
    $this->assertSame('link', $n([['title' => 'A', 'link' => '/a', 'action_style' => 'link'], ['title' => 'B', 'link' => '/b', 'action_style' => 'solid:teal']]));
    // Button 2 alone was always a Meck Button.
    $this->assertSame('green', $n([['title' => 'A', 'link2' => '/a', 'action_text2' => 'Go', 'action_style2' => 'white:green']]));
    // A saved block-level choice wins.
    $this->assertSame('navy', ImageTextCardData::normalize(['buttons' => 'navy', 'cards' => [['title' => 'A', 'link' => '/a', 'action_style' => 'link']]])['buttons']);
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
