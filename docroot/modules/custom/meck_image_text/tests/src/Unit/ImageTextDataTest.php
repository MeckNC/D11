<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_image_text\Unit;

use Drupal\meck_image_text\ImageTextData;
use Drupal\Tests\UnitTestCase;

/**
 * Image text settings.
 *
 * @group meck_image_text
 */
final class ImageTextDataTest extends UnitTestCase {

  public function testNormalize(): void {
    $d = ImageTextData::normalize([]);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('2', $d['item_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('', $d['item_display']);
    $this->assertSame('50', $d['split']);
    $this->assertSame([], $d['items']);

    $d = ImageTextData::normalize([
      'heading_level' => 'h3',
      'item_level' => '1',
      'split' => '70',
      'items' => [
        ['title' => 'Town of Cornelius', 'side' => 'right', 'accent' => 'county_2020/logo_blue', 'link' => 'https://www.cornelius.org/', 'action_text' => 'Cornelius Website'],
        ['title' => ''],
        'junk',
        ['title' => 'X', 'side' => 'up', 'accent' => '#ff0000', 'action_style' => 'solid:pink'],
      ],
    ]);
    $this->assertSame('3', $d['heading_level']);
    $this->assertSame('2', $d['item_level']);
    $this->assertSame('50', $d['split']);
    $this->assertCount(2, $d['items']);
    $this->assertSame('right', $d['items'][0]['side']);
    $this->assertSame('county_2020/logo_blue', $d['items'][0]['accent']);
    $this->assertSame('left', $d['items'][1]['side']);
    $this->assertSame('', $d['items'][1]['accent']);
    $this->assertSame(ImageTextData::BUTTON_STYLE, $d['items'][1]['action_style']);
  }

  /**
   * Heading styles are kept only when allowed.
   */
  public function testHeadingStyles(): void {
    $d = ImageTextData::normalize(['heading_display' => 'hidden', 'item_display' => '4']);
    $this->assertSame('hidden', $d['heading_display']);
    $this->assertSame('4', $d['item_display']);
    $d = ImageTextData::normalize(['heading_display' => '9', 'item_display' => 'hidden']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('', $d['item_display']);
  }

  public function testZeroOneOrTwoButtons(): void {
    $item = static fn(array $i): array => ImageTextData::cleanItem($i + ['title' => 'T']);
    $this->assertSame([], ImageTextData::buttons($item([])));
    $this->assertCount(1, ImageTextData::buttons($item(['link' => '/a', 'action_text' => 'A'])));
    $two = ImageTextData::buttons($item(['link' => '/a', 'action_text' => 'A', 'link2' => '/b', 'action_text2' => 'B', 'action_style2' => 'white:teal']));
    $this->assertCount(2, $two);
    $this->assertSame('white:teal', $two[1]['style']);
    // A link without its text is not a button.
    $this->assertCount(1, ImageTextData::buttons($item(['link' => '/a', 'action_text' => 'A', 'link2' => '/b'])));
  }

  public function testParagraphs(): void {
    $this->assertSame(['One line two.', 'Three.'], ImageTextData::paragraphs("One line\ntwo.\n\n\nThree.\n"));
    $this->assertSame([], ImageTextData::paragraphs("  \n "));
  }


  /**
   * Card style and tag: Rounded by default, the tag trimmed.
   */
  public function testCardAndTag(): void {
    $d = ImageTextData::normalize([
      'card' => 'oval',
      'items' => [['title' => 'Bills', 'tag' => '  Finance  ']],
    ]);
    $this->assertSame('rounded', $d['card']);
    $this->assertSame('Finance', $d['items'][0]['tag']);
    $this->assertSame('square', ImageTextData::normalize(['card' => 'square'])['card']);
    $this->assertSame('', ImageTextData::emptyItem()['accent']);
  }

}
