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
   */
  public function testRules(): void {
    // www: news only from countynews, events only from calendar.
    $this->assertSame(['countynews'], SiteScope::sites('news_listing', 'www', ['all_sites' => 1]));
    $this->assertSame(['calendar'], SiteScope::sites('event_listing', 'www'));
    // Departments: their own plus the shared site.
    $this->assertSame(['health', 'countynews'], SiteScope::sites('news_listing', 'health'));
    $this->assertSame(['health', 'calendar'], SiteScope::sites('event_listing', 'health'));
    $this->assertSame(['health', 'countynews', 'calendar'], SiteScope::sites('news_event_listing', 'health'));
    // Search, facilities and services: every site, whatever the settings.
    foreach (['search', 'facilities_listing', 'services_listing'] as $view) {
      $this->assertNull(SiteScope::sites($view, 'health', ['all_sites' => 0, 'include' => ['0', 0]]));
    }
    // Other views: the settings, plus this site; Site Factory leftovers ignored.
    $this->assertSame(['pi', 'health'], SiteScope::sites('department_listing', 'health', ['include' => ['0', 0, 'pi']]));
    $this->assertNull(SiteScope::sites('department_listing', 'health', ['all_sites' => 1]));
  }

}
