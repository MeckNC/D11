<?php

declare(strict_types=1);

namespace Drupal\Tests\property_map\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Load more never brings in a "Previous page" button (1.1.6).
 *
 * Mike, Nov. 14, 2026: "On the map list when you load more locations a
 * 'previous page' button appears. This is not necessary, please remove."
 * The list's first page has none; Load more (JavaScript) drops the fetched
 * page's Previous page link and moves focus to the first new location.
 * Without JavaScript the list is still a plain pager, so a page reached by
 * Next page keeps its Previous page link (the only way back there).
 *
 * @group property_map
 */
#[Group('property_map')]
class PropertyMapLoadMoreTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['property_map']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Version 1.1.6.
   */
  public function testVersion(): void {
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('property_map');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.2.0', '>='), 'Version ' . $info['version'] . ' is at least 1.2.0.');
  }

  /**
   * First page: Load more (Next page link), no Previous page, no jump link.
   */
  public function testFirstPage(): void {
    $html = $this->renderList([]);
    $this->assertStringContainsString('class="property-map__next"', $html);
    $this->assertStringNotContainsString('property-map__previous', $html);
    $this->assertStringNotContainsString('Previous page', $html);
    $this->assertStringNotContainsString('property-map__new-results', $html);
    $this->assertStringContainsString('role="status"', $html);
  }

  /**
   * No JavaScript: page 2 is a plain page with Previous and Next page.
   */
  public function testNoJavascriptPagerStaysUsable(): void {
    $html = $this->renderList([$this->id() . '-page' => '1']);
    $this->assertStringContainsString('class="property-map__previous"', $html);
    $this->assertStringContainsString('class="property-map__next"', $html);
    $last = $this->renderList([$this->id() . '-page' => '2']);
    $this->assertStringContainsString('class="property-map__previous"', $last);
    $this->assertStringNotContainsString('class="property-map__next"', $last);
    $this->assertStringContainsString('class="property-map__complete"', $last);
  }

  /**
   * The Load more script drops Previous page and focuses the first new card.
   */
  public function testLoadMoreScript(): void {
    $path = \Drupal::service('extension.list.module')->getPath('property_map');
    $js = file_get_contents($path . '/js/property-map.js');
    $this->assertStringContainsString("if (append) pager.querySelectorAll('.property-map__previous').forEach(n=>n.remove());", $js);
    $this->assertStringContainsString('added[0].tabIndex = -1; added[0].focus({preventScroll:true}); focusTarget = added[0];', $js);
    $this->assertStringContainsString("'@count more locations loaded. @summary'", $js);
    $this->assertStringNotContainsString('property-map__new-results', $js);
    // The busy Load more link is marked aria-disabled while it loads.
    $this->assertStringContainsString("next.setAttribute('aria-disabled','true')", $js);
  }

  /**
   * The instance id DirectoryRenderer builds for the identity used here.
   */
  private function id(): string {
    return 'pm-' . substr(hash('sha256', 'kt-load-more'), 0, 20);
  }

  /**
   * Renders a 24-location list (10 per batch) with the given query.
   */
  private function renderList(array $query): string {
    $request = Request::create('/map', 'GET', $query);
    $request->setSession(new Session(new MockArraySessionStorage()));
    \Drupal::requestStack()->push($request);
    $locations = [];
    for ($i = 1; $i <= 24; $i++) {
      $locations[] = [
        'id' => sprintf('loc-%02d', $i),
        'name' => sprintf('Library %02d', $i),
        'address' => $i . ' Main St',
        'category' => substr(hash('sha256', 'Library'), 0, 16),
        'weight' => $i,
      ];
    }
    $build = DirectoryRenderer::build(DirectoryData::normalize([
      'heading' => 'Libraries',
      'batch_size' => 10,
      'categories' => 'Library',
      'locations' => $locations,
    ]), 'kt-load-more');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    \Drupal::requestStack()->pop();
    return $html;
  }

}
