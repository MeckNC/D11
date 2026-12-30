<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Unit;

use Drupal\meck_component_base\EventSubscriber\SpeedSubscriber;
use Drupal\Tests\UnitTestCase;

/**
 * The early hero photo and the fonts that do not block.
 *
 * @group meck_component_base
 */
class SpeedSubscriberTest extends UnitTestCase {

  /**
   * The hero is named after the viewport, once, with its sizes.
   */
  public function testHero(): void {
    $page = '<head><meta charset="utf-8" /><meta name="viewport" content="width=device-width" /><title>x</title></head><img src="/a.jpg?w=1&amp;h=2" srcset="/a.jpg 480w" sizes="100vw" fetchpriority="high">';
    $html = SpeedSubscriber::hero($page);
    $this->assertStringContainsString('content="width=device-width" />' . "\n" . '<link rel="preload" as="image" href="/a.jpg?w=1&amp;h=2" imagesrcset="/a.jpg 480w" imagesizes="100vw" fetchpriority="high">', $html);
    $this->assertSame($html, SpeedSubscriber::hero($html));
    $this->assertSame('<img src="/a.jpg">', SpeedSubscriber::hero('<img src="/a.jpg">'));
  }

  /**
   * Google Fonts load without blocking; other style sheets are left alone.
   */
  public function testFonts(): void {
    $html = SpeedSubscriber::fonts('<link rel="stylesheet" media="all" href="https://fonts.googleapis.com/css2?family=Roboto&amp;display=swap" /><link rel="stylesheet" media="all" href="/x.css" />');
    $this->assertStringContainsString('media="print" onload="this.onload=null;this.media=\'all\'"', $html);
    $this->assertStringContainsString('<noscript><link rel="stylesheet" media="all" href="https://fonts', $html);
    $this->assertStringContainsString('<link rel="stylesheet" media="all" href="/x.css" />', $html);
  }

}
