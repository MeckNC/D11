<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_text\Unit;

use Drupal\meck_text\DatumText;
use Drupal\meck_text\TextData;
use Drupal\meck_text\WidthUpdater;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Settings, readable colors and reading Datum text blocks.
 *
 * @group meck_text
 */
#[Group('meck_text')]
class TextDataTest extends TestCase {

  public function testNormalize(): void {
    $this->assertSame(TextData::defaults(), TextData::normalize([]));
    $d = TextData::normalize(['text' => ['value' => '<p>Hi</p>', 'format' => 'full_html'], 'bg_color' => 'county_2020/purple', 'text_color' => 'javascript:x', 'width' => '50%']);
    $this->assertSame([
      'text' => ['value' => '<p>Hi</p>', 'format' => 'full_html'],
      'bg_color' => 'county_2020/purple',
      'text_color' => '',
      'use_palette_colors' => FALSE,
      'width' => '100',
      'align' => 'left',
    ], $d);
    // 1.2.0: width and placement; unknown values fall back.
    $wa = static fn(array $in): array => [TextData::normalize($in)['width'], TextData::normalize($in)['align']];
    $this->assertSame(['67', 'center'], $wa(['width' => '67', 'align' => 'center']));
    // 1.3.0: unknown or missing widths fall back to 100%.
    $this->assertSame(['100', 'left'], $wa(['width' => '33', 'align' => 'justify']));
    $this->assertSame(['100', 'left'], $wa([]));
    $this->assertSame('100', TextData::defaults()['width']);
    $this->assertSame(['100', 'left'], $wa(['width' => '100']));
    $this->assertSame(['50', 'right'], $wa(['width' => '50', 'align' => 'right']));
    $this->assertSame(['reading', 'center'], $wa(['width' => 'reading', 'align' => 'center']));
    $this->assertArrayHasKey('reading', TextData::WIDTHS);
    $this->assertSame('county_2027/teal:dark-2', TextData::ref('county_2027/teal:dark-2'));
    $this->assertNull(TextData::normalize(['text' => ['value' => 'x', 'format' => 'Bad Format']])['text']['format']);
  }

  /**
   * 1.3.0: saved blocks go to 100%, on news they keep the width they show.
   */
  public function testSavedWidths(): void {
    $new = static fn(?string $width, bool $news): ?string => WidthUpdater::newWidth(['data' => $width === NULL ? [] : ['width' => $width]], $news);
    foreach ([NULL, 'reading', '75', '67', '50', '33'] as $width) {
      $this->assertSame('100', $new($width, FALSE));
    }
    $this->assertNull($new('100', FALSE));
    foreach (['reading', '100', '75', '67', '50'] as $width) {
      $this->assertNull($new($width, TRUE));
    }
    $this->assertSame('reading', $new(NULL, TRUE));
    $this->assertTrue(TextData::isNews('news'));
    $this->assertTrue(TextData::isNews('meck_news'));
    $this->assertFalse(TextData::isNews('page'));
    $this->assertFalse(TextData::isNews(NULL));
  }

  public function testReadableText(): void {
    $this->assertSame(TextData::WHITE, TextData::autoText('#4b306a'));
    $this->assertSame(TextData::BLACK, TextData::autoText('#f2d16b'));
    $this->assertNull(TextData::autoText('#888888'));
    $this->assertNull(TextData::textFor(NULL, NULL));
    $this->assertSame('#4b306a', TextData::textFor(NULL, '#4b306a'));
    $this->assertFalse(TextData::textFor(NULL, '#f2d16b'));
    $this->assertFalse(TextData::textFor('#4b306a', '#333333'));
    $this->assertSame(TextData::WHITE, TextData::textFor('#4b306a', NULL));
  }

  public function testDatumExtract(): void {
    $text = ['text' => ['value' => '<p>Hello</p>', 'format' => 'full_html']];
    $this->assertSame(['value' => '<p>Hello</p>', 'format' => 'full_html'], DatumText::extract(['values' => json_encode($text)]));
    $this->assertSame(['value' => '<p>Hello</p>', 'format' => 'full_html'], DatumText::extract(['values' => $text]));
    $this->assertSame(['value' => '<p>Hello</p>', 'format' => 'full_html'], DatumText::extract(['values' => ['__json__' => $text]]));
    $this->assertSame(['value' => 'Plain', 'format' => NULL], DatumText::extract(['values' => ['text' => 'Plain']]));
    $this->assertNull(DatumText::extract(['values' => '{broken']));
    $this->assertNull(DatumText::extract([]));
    $this->assertSame('Watch MeckTV now', DatumText::snippet("<p> Watch <b>MeckTV</b>\n now</p>"));
    $this->assertSame(10, mb_strlen(DatumText::snippet(str_repeat('word ', 20), 10)));
  }

}
