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
 * Layouts, the printable list, phone and directions (1.4.0).
 *
 * @group property_map
 */
#[Group('property_map')]
class PropertyMapLayoutPrintTest extends KernelTestBase {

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
   * A block saved before 1.4.0 keeps its layout and gets no new buttons.
   */
  public function testSavedBlocksAreUnchanged(): void {
    $html = $this->renderList([]);
    $this->assertStringContainsString('data-layout="columns"', $html);
    $this->assertSame(10, substr_count($html, 'class="property-map__card '));
    $this->assertStringNotContainsString('property-map__print-button', $html);
    $this->assertStringNotContainsString('property-map__directions', $html);
    $this->assertStringNotContainsString('property-map__scroll"', $html);
    $this->assertOrder($html, ['property-map__filters', 'property-map__list"', 'property-map__map-column']);
    $this->assertSame('columns', DirectoryData::normalize(['layout' => 'other'])['layout']);
  }

  /**
   * Below the map: reading order is filters, map, listings.
   */
  public function testBelowLayout(): void {
    $html = $this->renderList(['layout' => 'below']);
    $this->assertStringContainsString('property-map--below', $html);
    $this->assertOrder($html, ['property-map__filters', 'property-map__map-column', 'property-map__summary', 'property-map__list"']);
  }

  /**
   * Scrolling list: a named region that can take focus, with every location.
   */
  public function testScrollLayout(): void {
    $html = $this->renderList(['layout' => 'scroll']);
    $this->assertMatchesRegularExpression('/<div class="property-map__scroll" role="region" tabindex="0" aria-labelledby="(\S+)-heading \1-scroll-title">/', $html);
    $this->assertSame(24, substr_count($html, 'class="property-map__card '));
    $this->assertOrder($html, ['property-map__filters', 'property-map__scroll"', 'property-map__list"', 'property-map__map-column']);
  }

  /**
   * The printable list has every match, not only the loaded page.
   */
  public function testPrintList(): void {
    $html = $this->renderList(['show_print' => TRUE]);
    $this->assertSame(10, substr_count($html, 'class="property-map__card '));
    $this->assertSame(24, substr_count($html, 'property-map-print__name'));
    $this->assertStringContainsString('Print or save as PDF (all 24 locations)', $html);
    $this->assertSame(4, substr_count($html, '<th scope="col">'));

    $html = $this->renderList(['show_print' => TRUE], ['q' => 'Library 07']);
    $this->assertSame(1, substr_count($html, 'property-map-print__name'));
    $this->assertStringContainsString('Print or save as PDF (1 location)', $html);
    $this->assertStringContainsString('Search: Library 07', $html);

    $html = $this->renderList(['show_print' => TRUE], ['q' => 'no such place']);
    $this->assertStringNotContainsString('property-map__print-button', $html);
  }

  /**
   * The printed list can have its own title.
   */
  public function testPrintTitle(): void {
    $html = $this->renderList(['show_print' => TRUE]);
    $this->assertStringContainsString('<div class="property-map-print__title" role="heading" aria-level="1">Libraries</div>', $html);
    $html = $this->renderList(['show_print' => TRUE, 'print_title' => ' All County Libraries ']);
    $this->assertStringContainsString('<div class="property-map-print__title" role="heading" aria-level="1">All County Libraries</div>', $html);
    // 1.4.1: the waiting list must not add a second <h1> to the page's HTML.
    $this->assertStringNotContainsString('<h1', $html);
  }

  /**
   * The map heading is visible at the chosen level and names the map region.
   */
  public function testMapHeading(): void {
    $this->assertStringContainsString('-map-title" class="visually-hidden">', $this->renderList([]));
    $html = $this->renderList(['map_heading' => 'Library map', 'map_heading_level' => '4']);
    $this->assertMatchesRegularExpression('/<h4 id="(\S+)-map-title" class="property-map__map-heading[^"]*">Library map<\/h4>/', $html);
    $this->assertSame(1, substr_count($html, '-map-title" class='));
    $this->assertSame('3', DirectoryData::normalize(['map_heading_level' => '9'])['map_heading_level']);
  }

  /**
   * Text typed by editors and visitors is escaped in the printable list.
   */
  public function testPrintListEscapes(): void {
    $html = $this->renderList(['show_print' => TRUE, 'heading' => '<script>alert(1)</script>'], ['q' => 'Library']);
    $this->assertStringNotContainsString('<script>alert(1)', $html);
  }

  /**
   * Phone links and directions buttons say which location they are for.
   */
  public function testPhoneAndDirections(): void {
    $html = $this->renderList(['show_directions' => TRUE]);
    $this->assertStringContainsString('href="tel:7045550101"', $html);
    $this->assertStringContainsString('Call Library 01:', $html);
    $this->assertStringContainsString('https://www.google.com/maps/dir/?api=1&amp;destination=1%20Main%20St', $html);
    $this->assertStringContainsString(' to Library 01</span>', $html);
    // A value that is not a phone number is shown, not linked.
    $this->assertStringContainsString('<p class="property-map__phone">Call 311</p>', $html);
  }

  /**
   * Asserts that the needles appear in this order.
   */
  private function assertOrder(string $html, array $needles): void {
    $last = -1;
    foreach ($needles as $needle) {
      $at = strpos($html, $needle);
      $this->assertNotFalse($at, $needle);
      $this->assertGreaterThan($last, $at, $needle);
      $last = $at;
    }
  }

  /**
   * Renders a 24-location list with extra settings and filters.
   */
  private function renderList(array $data, array $filters = []): string {
    $prefix = 'pm-' . substr(hash('sha256', 'kt-layout'), 0, 20) . '-';
    $query = [];
    foreach ($filters as $key => $value) {
      $query[$prefix . $key] = $value;
    }
    $request = Request::create('/map', 'GET', $query);
    $request->setSession(new Session(new MockArraySessionStorage()));
    \Drupal::requestStack()->push($request);
    $locations = [];
    for ($i = 1; $i <= 24; $i++) {
      $locations[] = [
        'id' => sprintf('loc-%02d', $i),
        'name' => sprintf('Library %02d', $i),
        'address' => $i . ' Main St',
        'phone' => $i === 2 ? 'Call 311' : sprintf('704-555-01%02d', $i),
        'category' => substr(hash('sha256', 'Library'), 0, 16),
      ];
    }
    $build = DirectoryRenderer::build(DirectoryData::normalize($data + [
      'heading' => 'Libraries',
      'batch_size' => 10,
      'categories' => 'Library',
      'locations' => $locations,
    ]), 'kt-layout');
    $html = (string) \Drupal::service('renderer')->renderInIsolation($build);
    \Drupal::requestStack()->pop();
    return $html;
  }

}
