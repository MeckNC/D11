<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_search\Unit;

use Drupal\meck_search\SiteScope;
use Drupal\Tests\UnitTestCase;

/**
 * Which sites each shared listing shows.
 *
 * @group meck_search
 * @coversDefaultClass \Drupal\meck_search\SiteScope
 */
final class SiteScopeTest extends UnitTestCase {

  /**
   * @covers ::sites
   * @covers ::includeList
   */
  public function testSettings(): void {
    // All sites: no condition.
    $this->assertNull(SiteScope::sites('health', ['all_sites' => 1, 'include' => ['pi']]));
    // Ticked sites plus this site; Site Factory leftovers dropped.
    $this->assertSame(['countynews', 'health'], SiteScope::sites('health', ['include' => ['0', 0, '1234', 'countynews']]));
    // Checkboxes value (name => name or 0).
    $this->assertSame(['calendar', 'health'], SiteScope::sites('health', ['include' => ['calendar' => 'calendar', 'pi' => 0]]));
    $this->assertSame(['health'], SiteScope::sites('health', []));
    $this->assertNull(SiteScope::sites('', []));
  }

  /**
   * @covers ::defaults
   */
  public function testDefaults(): void {
    $this->assertSame(['all_sites' => 0, 'include' => ['countynews']], SiteScope::defaults('news_listing', 'county'));
    $this->assertSame(['all_sites' => 0, 'include' => ['calendar']], SiteScope::defaults('event_listing', 'health'));
    foreach (['search', 'facilities_listing', 'services_listing'] as $view) {
      $this->assertSame(1, SiteScope::defaults($view, 'health')['all_sites']);
    }
    $this->assertSame(['county'], SiteScope::defaults('department_listing', 'health')['include']);
    $this->assertSame([], SiteScope::defaults('department_listing', 'county')['include']);
    $this->assertNull(SiteScope::defaults('news_event_listing', 'health'));
    // www's own content is "county", which has no news: countynews only.
    $this->assertSame(['countynews', 'county'], SiteScope::sites('county', SiteScope::defaults('news_listing', 'county')));
  }

}
