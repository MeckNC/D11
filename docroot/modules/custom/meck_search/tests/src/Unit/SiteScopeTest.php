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


  /**
   * County News and Calendar are kept to departments; other sites are not.
   */
  public function testSplitForDepartments(): void {
    $this->assertSame([['health'], ['countynews']], SiteScope::splitForDepartments(['countynews', 'health']));
    $this->assertSame([['parks'], ['calendar']], SiteScope::splitForDepartments(['calendar', 'parks']));
    // On County News itself, everything is kept to the departments.
    $this->assertSame([[], ['countynews']], SiteScope::splitForDepartments(['countynews']));
    $this->assertSame([['county', 'health'], []], SiteScope::splitForDepartments(['county', 'health']));
  }

  /**
   * A block's Departments setting wins, IDs only.
   */
  public function testExplicitDepartments(): void {
    $view = new \stdClass();
    $view->meck_departments = ['4f1e8b38-6b0e-4f6a-9a33-1b0f2c3d4e5f', 'not-an-id', '4f1e8b38-6b0e-4f6a-9a33-1b0f2c3d4e5f'];
    $this->assertSame(['4f1e8b38-6b0e-4f6a-9a33-1b0f2c3d4e5f'], SiteScope::departmentsFor($view));
    $view->meck_departments = ['not-an-id'];
    $view->storage = NULL;
    $this->assertNull(SiteScope::departmentsFor($view));
  }

  /**
   * An events block's categories reach the site filter, IDs only (1.9.1).
   */
  public function testCategoriesFor(): void {
    $view = new \stdClass();
    $this->assertNull(SiteScope::categoriesFor($view));
    $view->meck_categories = ['a7aef24b-26de-4279-98ff-d84d7c29cd1e', 'all', 'a7aef24b-26de-4279-98ff-d84d7c29cd1e', 'f54096c7-edcf-418c-8c18-66fdd0396096'];
    $this->assertSame(['a7aef24b-26de-4279-98ff-d84d7c29cd1e', 'f54096c7-edcf-418c-8c18-66fdd0396096'], SiteScope::categoriesFor($view));
    $view->meck_categories = ['all'];
    $this->assertNull(SiteScope::categoriesFor($view));
  }

}
