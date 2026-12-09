<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_quick_links\Unit;

use Drupal\meck_quick_links\QuickLinksData;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Defaults, normalizing, tile and Browse all checks.
 *
 * @group meck_quick_links
 */
#[Group('meck_quick_links')]
class QuickLinksDataTest extends UnitTestCase {

  /**
   * Defaults: H2, Auto, teal trim, Browse all on.
   */
  public function testDefaults(): void {
    $d = QuickLinksData::defaults();
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('', $d['heading_display']);
    $this->assertSame('auto', $d['columns']);
    $this->assertSame('county_2020/teal', $d['trim_color']);
    $this->assertTrue($d['browse_enabled']);
    $this->assertSame([], $d['tiles']);
  }

  /**
   * Bad values fall back; empty rows dropped; any number of tiles kept.
   */
  public function testNormalize(): void {
    $tiles = [];
    for ($i = 1; $i <= 40; $i++) {
      $tiles[] = ['label' => " Tile $i ", 'link' => "/node/$i", 'weight' => $i, 'remove' => 0];
    }
    $tiles[] = ['label' => '', 'link' => ''];
    $d = QuickLinksData::normalize([
      'heading_level' => '9',
      'columns' => '7',
      'trim_color' => '',
      'tiles' => $tiles,
      'browse_enabled' => 0,
      'extra' => 'x',
    ]);
    $this->assertSame('2', $d['heading_level']);
    $this->assertSame('auto', $d['columns']);
    $this->assertSame('county_2020/teal', $d['trim_color']);
    $this->assertCount(40, $d['tiles']);
    $this->assertSame(['label' => 'Tile 1', 'link' => '/node/1'], $d['tiles'][0]);
    $this->assertFalse($d['browse_enabled']);
    $this->assertArrayNotHasKey('extra', $d);
    foreach (['1', '2', '3', '4', 'auto'] as $c) {
      $this->assertSame($c, QuickLinksData::normalize(['columns' => $c])['columns']);
    }
    foreach (range(1, 6) as $n) {
      $this->assertSame((string) $n, QuickLinksData::normalize(['heading_level' => $n])['heading_level']);
    }
  }

  /**
   * Tile checks: pair, safe link.
   */
  public function testTileErrors(): void {
    $this->assertSame([], QuickLinksData::tileErrors(['label' => 'Tax', 'link' => 'https://tax.mecknc.gov/'], 1));
    $this->assertSame([], QuickLinksData::tileErrors(['label' => 'Home', 'link' => '/node/1'], 1));
    $this->assertArrayHasKey('link', QuickLinksData::tileErrors(['label' => 'Tax', 'link' => ''], 1));
    $this->assertArrayHasKey('label', QuickLinksData::tileErrors(['label' => '', 'link' => '/x'], 1));
    $this->assertArrayHasKey('link', QuickLinksData::tileErrors(['label' => 'Bad', 'link' => 'javascript:alert(1)'], 3));
    $this->assertArrayHasKey('label', QuickLinksData::tileErrors(['label' => str_repeat('a', 81), 'link' => '/x'], 1));
  }

  /**
   * Browse all: required fields only when on; shown only when complete.
   */
  public function testBrowse(): void {
    $off = QuickLinksData::normalize(['browse_enabled' => FALSE, 'browse_label' => '', 'browse_link' => '']);
    $this->assertSame([], QuickLinksData::browseErrors($off));
    $this->assertFalse(QuickLinksData::browseShown($off));
    $offFilled = QuickLinksData::normalize(['browse_enabled' => FALSE, 'browse_label' => 'All', 'browse_link' => '/all']);
    $this->assertFalse(QuickLinksData::browseShown($offFilled));
    $on = QuickLinksData::normalize(['browse_enabled' => TRUE, 'browse_label' => '', 'browse_link' => '']);
    $this->assertSame(['browse_label', 'browse_link'], array_keys(QuickLinksData::browseErrors($on)));
    $bad = QuickLinksData::normalize(['browse_label' => 'All', 'browse_link' => 'javascript:x()']);
    $this->assertArrayHasKey('browse_link', QuickLinksData::browseErrors($bad));
    $ok = QuickLinksData::normalize([
      'browse_label' => 'Browse all departments',
      'browse_link' => 'https://www.mecknc.gov/Departments',
    ]);
    $this->assertSame([], QuickLinksData::browseErrors($ok));
    $this->assertTrue(QuickLinksData::browseShown($ok));
  }

  /**
   * 1.1.0: optional tile icons are kept only when valid.
   */
  public function testTileIcons(): void {
    $tiles = QuickLinksData::cleanTiles([
      ['label' => 'Tax', 'link' => '/tax', 'icon' => ['icon' => 'fa-House', 'style' => 'regular']],
      ['label' => 'Parks', 'link' => '/parks', 'icon' => ['icon' => '', 'style' => 'solid']],
      ['label' => 'Bad', 'link' => '/bad', 'icon' => '<script>', 'icon_style' => 'solid'],
      ['label' => 'Saved', 'link' => '/s', 'icon' => 'tree', 'icon_style' => ''],
    ]);
    $this->assertSame(['label' => 'Tax', 'link' => '/tax', 'icon' => 'house', 'icon_style' => 'regular'], $tiles[0]);
    $this->assertSame(['label' => 'Parks', 'link' => '/parks'], $tiles[1]);
    $this->assertSame(['label' => 'Bad', 'link' => '/bad'], $tiles[2]);
    $this->assertSame('solid', $tiles[3]['icon_style']);
  }

}
