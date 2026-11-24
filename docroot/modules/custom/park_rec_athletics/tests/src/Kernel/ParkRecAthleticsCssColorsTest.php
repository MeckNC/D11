<?php

declare(strict_types=1);

namespace Drupal\Tests\park_rec_athletics\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * Checks the athletics CSS against its County 2020 and Park and Rec palettes.
 *
 * @group park_rec_athletics
 */
#[Group('park_rec_athletics')]
class ParkRecAthleticsCssColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * The CSS files of the module and its submodules, comments blanked.
   *
   * @return array<string, string>
   *   CSS without comments, keyed by path relative to the module.
   */
  protected function cssFiles(): array {
    $path = \Drupal::service('extension.list.module')->getPath('park_rec_athletics');
    $out = [];
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() === 'css') {
        $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents($file->getPathname()));
        $out[substr($file->getPathname(), strlen($path) + 1)] = $css;
      }
    }
    ksort($out);
    return $out;
  }

  /**
   * Installs the palette (tournament_bracket brings meck_colors).
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    $this->installEntitySchema('user');
    $this->container->get('module_installer')->install(['tournament_bracket']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The public league stylesheet uses only the Park and Rec picker hexes.
   */
  public function testLeagueScheduleUsesParkAndRecHexes(): void {
    $colors = ComponentColors::palette()->colors('park_and_rec');
    $this->assertNotEmpty($colors);
    $allowed = [];
    foreach ($colors as $color) {
      $allowed[] = strtolower($color->getHex());
    }

    $css = $this->cssFiles()['modules/league_schedule/css/league.css'];
    // Decode the hex inside the select's embedded SVG too.
    preg_match_all('/#([0-9a-f]{8}|[0-9a-f]{6}|[0-9a-f]{4}|[0-9a-f]{3})(?![0-9a-z_-])/i', rawurldecode($css), $matches);
    $this->assertNotEmpty($matches[1]);
    foreach ($matches[1] as $hex) {
      $hex = strtolower($hex);
      if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
      }
      $this->assertContains('#' . $hex, $allowed);
    }
  }

  /**
   * Every fallback is today's palette hex.
   */
  public function testFallbacksAreTodaysHex(): void {
    $palette = ComponentColors::palette();
    $count = 0;
    foreach ($this->cssFiles() as $name => $css) {
      preg_match_all('/var\(--meck-county-2020-([a-z-]+), (#[0-9a-fA-F]{3,6})\)/', $css, $matches, PREG_SET_ORDER);
      foreach ($matches as [, $key, $hex]) {
        $expected = strtolower((string) $palette->hex('county_2020/' . str_replace('-', '_', $key)));
        $hex = strtolower($hex);
        if (strlen($hex) === 4) {
          $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
        }
        $this->assertSame($expected, $hex, "$name $key");
        $count++;
      }
    }
    // County 2020 fallbacks outside the public league stylesheet.
    $this->assertGreaterThanOrEqual(44, $count);
  }

  /**
   * No raw County 2020 hex (other than white) is left.
   */
  public function testNoRawPaletteHexLeft(): void {
    $palette = ComponentColors::palette();
    $raw = [];
    foreach (ComponentColors::COLORS as $color) {
      $hex = strtolower((string) $palette->hex($color['ref']));
      $this->assertSame(strtolower($color['hex']), $hex, $color['ref']);
      if ($hex !== '#ffffff') {
        $raw[$hex] = $color['ref'];
      }
    }
    $this->assertCount(13, $raw);
    $left = [];
    foreach ($this->cssFiles() as $name => $css) {
      if ($name === 'modules/league_schedule/css/league.css') {
        continue;
      }
      // Drop every var(--meck-*, #hex) first (County 2020 tokens and, since
      // 1.3.0, the block role variables with their literal fallbacks).
      $css = preg_replace('/var\(--meck-[a-z0-9-]+, #[0-9a-fA-F]{3,6}\)/', '', $css);
      preg_match_all('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?![0-9a-zA-Z_-])/', $css, $matches);
      foreach ($matches[1] as $hex) {
        $full = strtolower(strlen($hex) === 3 ? $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2] : $hex);
        if (isset($raw['#' . $full])) {
          $left[] = "$name #$hex";
        }
      }
    }
    $this->assertSame([], $left);
  }

}
