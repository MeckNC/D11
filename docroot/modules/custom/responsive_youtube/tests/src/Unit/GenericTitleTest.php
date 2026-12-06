<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_youtube\Unit;

use Drupal\responsive_youtube\ThumbnailCache;
use Drupal\Tests\UnitTestCase;

/**
 * Generic video titles are recognized (#408).
 *
 * @group responsive_youtube
 */
class GenericTitleTest extends UnitTestCase {

  public function testGenericTitles(): void {
    foreach (['YouTube video player', 'youtube', 'Video', ' YouTube Video ', 'Embedded video'] as $t) {
      $this->assertTrue(ThumbnailCache::isGenericTitle($t), $t);
    }
    foreach (['Recycle the Runway 2026', 'Mecklenburg Minute: Behavioral Health', 'Video: Thanksgiving closings'] as $t) {
      $this->assertFalse(ThumbnailCache::isGenericTitle($t), $t);
    }
  }

}
