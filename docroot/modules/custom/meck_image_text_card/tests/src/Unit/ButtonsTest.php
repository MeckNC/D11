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

  public function testButtonCount(): void {
    $card = static fn(array $c): array => ImageTextCardData::cleanCard($c + ['title' => 'T']);
    $this->assertSame(0, ImageTextCardData::buttonCount($card([])));
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link' => '/a'])));
    $this->assertSame(2, ImageTextCardData::buttonCount($card(['link' => '/a', 'link2' => '/b', 'action_text2' => 'More'])));
    // Button 2 needs its text.
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link' => '/a', 'link2' => '/b'])));
    // Button 2 alone.
    $this->assertSame(1, ImageTextCardData::buttonCount($card(['link2' => '/b', 'action_text2' => 'Go'])));
  }

  public function testButton2StyleIsAlwaysAMeckButton(): void {
    $this->assertSame('solid:orange', ImageTextCardData::buttonStyle('solid:orange'));
    $this->assertSame('white:teal', ImageTextCardData::buttonStyle('white:teal'));
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, ImageTextCardData::buttonStyle('link'));
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, ImageTextCardData::buttonStyle('solid:pink'));
    $card = ImageTextCardData::cleanCard(['title' => 'T']);
    $this->assertSame('', $card['link2']);
    $this->assertSame('', $card['action_text2']);
    $this->assertSame(ImageTextCardData::BUTTON2_STYLE, $card['action_style2']);
  }

  public function testCardWithOnlyButton2IsNotEmpty(): void {
    $card = ImageTextCardData::cleanCard(['link2' => '/b']);
    $this->assertFalse(ImageTextCardData::isEmpty($card));
  }

}
