<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_text\Unit;

use Drupal\meck_text\SafeEmbed;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Safe embed: allowed iframes only, no script anywhere.
 *
 * @group meck_text
 */
#[Group('meck_text')]
class SafeEmbedTest extends TestCase {

  const HOSTS = ['www.youtube-nocookie.com', '*.arcgis.com'];

  public function testAllowedIframeIsKeptAndHardened(): void {
    $out = SafeEmbed::clean('<p>Video</p><iframe src="https://www.youtube-nocookie.com/embed/abc" width="560" height="315" allow="autoplay; camera; fullscreen" allowfullscreen onload="x()" style="border:0" name="n"></iframe>', self::HOSTS);
    $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/abc"', $out);
    $this->assertStringContainsString('title="Embedded content from www.youtube-nocookie.com"', $out);
    $this->assertStringContainsString('allow="autoplay; fullscreen"', $out);
    $this->assertStringContainsString('loading="lazy"', $out);
    $this->assertStringContainsString('referrerpolicy="strict-origin-when-cross-origin"', $out);
    $this->assertStringContainsString('sandbox="' . SafeEmbed::SANDBOX . '"', $out);
    $this->assertStringNotContainsString('onload', $out);
    $this->assertStringNotContainsString('name=', $out);
    $this->assertStringNotContainsString('camera', $out);
  }

  public function testWildcardAndTitle(): void {
    $out = SafeEmbed::clean('<iframe src="https://maps.arcgis.com/apps/x" title="Parks map"></iframe>', self::HOSTS);
    $this->assertStringContainsString('title="Parks map"', $out);
    // "*.arcgis.com" does not match the bare domain or look-alikes.
    foreach (['https://arcgis.com/x', 'https://evilarcgis.com/x', 'https://maps.arcgis.com.evil.net/x', 'http://maps.arcgis.com/x', 'javascript:alert(1)', 'https://user@maps.arcgis.com/x', '/relative'] as $src) {
      $this->assertStringNotContainsString('<iframe', SafeEmbed::clean('<iframe src="' . $src . '"></iframe>', self::HOSTS), $src);
    }
  }

  public function testScriptIsRemovedEverywhere(): void {
    $out = SafeEmbed::clean('<p onclick="a()">Hi <a href=" jav&#x61;script:alert(1)">x</a><a href="https://www.mecknc.gov">ok</a></p><script>alert(1)</script><object data="x"></object><img src="data:text/html,x" onerror="b()">', self::HOSTS);
    foreach (['<script', 'onclick', 'onerror', 'alert', '<object', 'data:text'] as $bad) {
      $this->assertStringNotContainsString($bad, $out);
    }
    $this->assertStringContainsString('href="https://www.mecknc.gov"', $out);
  }

  public function testDefaultsWhenNoHosts(): void {
    $this->assertStringContainsString('<iframe', SafeEmbed::clean('<iframe src="https://player.vimeo.com/video/1"></iframe>', []));
    $this->assertSame('', SafeEmbed::clean('', []));
  }

}
