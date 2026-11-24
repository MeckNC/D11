<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_youtube_gallery\Unit;

use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
use Drupal\responsive_youtube_gallery\YouTubeData;
use PHPUnit\Framework\TestCase;

/**
 * Tests the YouTube Data API helpers that need no Drupal bootstrap.
 *
 * @group responsive_youtube_gallery
 */
final class YouTubeDataTest extends TestCase {

  /**
   * ISO 8601 durations from contentDetails.duration.
   */
  public static function durations(): array {
    return [
      ['PT4M32S', 272],
      ['PT2H14M5S', 8045],
      ['PT58S', 58],
      ['PT1H', 3600],
      ['PT1H2M5S', 3725],
      ['P1DT2H', 93600],
      ['P0D', 0],
      ['PT0S', 0],
      ['PT10M35.5S', 635],
      ['', NULL],
      ['P', NULL],
      ['PT', NULL],
      ['4:32', NULL],
      ['garbage', NULL],
    ];
  }

  /**
   * @dataProvider durations
   */
  public function testParseDuration(string $text, ?int $expected): void {
    $this->assertSame($expected, YouTubeData::parseDuration($text));
  }

  public function testClock(): void {
    $this->assertSame('4:32', YouTubeData::clock(272));
    $this->assertSame('0:58', YouTubeData::clock(58));
    $this->assertSame('2:14:05', YouTubeData::clock(8045));
    $this->assertSame('1:02:05', YouTubeData::clock(3725));
    $this->assertSame('10:00', YouTubeData::clock(600));
    $this->assertSame('0:00', YouTubeData::clock(-5));
  }

  public function testCaptionFlag(): void {
    $this->assertTrue(YouTubeData::captionFlag('true'));
    $this->assertTrue(YouTubeData::captionFlag(' TRUE '));
    $this->assertTrue(YouTubeData::captionFlag(TRUE));
    $this->assertFalse(YouTubeData::captionFlag('false'));
    $this->assertFalse(YouTubeData::captionFlag(NULL));
    $this->assertFalse(YouTubeData::captionFlag(1));
    $this->assertFalse(YouTubeData::captionFlag(''));
  }

  public function testShowCc(): void {
    // Overrides win.
    $this->assertTrue(VideoGalleryBuilder::showCc('show', FALSE, FALSE));
    $this->assertFalse(VideoGalleryBuilder::showCc('hide', TRUE, TRUE));
    // Automatic follows YouTube when it could be asked...
    $this->assertTrue(VideoGalleryBuilder::showCc('auto', TRUE, FALSE));
    $this->assertFalse(VideoGalleryBuilder::showCc('auto', FALSE, TRUE));
    // ...and the editor's checkbox when it could not (no key, API down).
    $this->assertTrue(VideoGalleryBuilder::showCc('auto', NULL, TRUE));
    $this->assertFalse(VideoGalleryBuilder::showCc('auto', NULL, FALSE));
  }

  public function testPlaylistId(): void {
    $id = 'PLx0sYbCqOb8TBPRdmBHs5Iftvv9TPboYG';
    $this->assertSame($id, YouTubeData::playlistId($id));
    $this->assertSame($id, YouTubeData::playlistId("  $id  "));
    $this->assertSame($id, YouTubeData::playlistId("https://www.youtube.com/playlist?list=$id"));
    $this->assertSame($id, YouTubeData::playlistId("https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=$id&index=2"));
    $this->assertSame($id, YouTubeData::playlistId("https://youtu.be/dQw4w9WgXcQ?list=$id"));
    $this->assertNull(YouTubeData::playlistId(''));
    $this->assertNull(YouTubeData::playlistId('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
    $this->assertNull(YouTubeData::playlistId('https://example.com/playlist?list=' . $id));
    $this->assertNull(YouTubeData::playlistId('not a playlist <script>'));
  }

  /**
   * Tests tags().
   *
   * @covers ::tags
   */
  public function testTags(): void {
    $this->assertSame([], YouTubeData::tags(NULL));
    $this->assertSame([], YouTubeData::tags('parks'));
    $raw = ['Mecklenburg County', ' parks ', 'Parks', '', '#parks', 2026, ['x']];
    $this->assertSame(['Mecklenburg County', 'parks', '2026'], YouTubeData::tags($raw));
    $this->assertSame('Board meeting', YouTubeData::tags(['<b>Board</b>   meeting'])[0]);
    $this->assertCount(30, YouTubeData::tags(array_map(static fn($n) => 'tag ' . $n, range(1, 40))));
    $this->assertSame(60, mb_strlen(YouTubeData::tags([str_repeat('a', 90)])[0]));
  }

}
