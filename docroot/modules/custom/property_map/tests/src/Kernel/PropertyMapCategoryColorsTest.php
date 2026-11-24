<?php

declare(strict_types=1);

namespace Drupal\Tests\property_map\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\property_map\CategoryColors;
use Drupal\property_map\DirectoryData;
use Drupal\property_map\DirectoryRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Category colors from the MeckNC Colors palette (1.1.4, Addendum 18).
 *
 * Palette picks only, warnings (never errors) for shared colors and low
 * contrast against white, and a post-update that saves the colors maps
 * already show (same-hex palette entry, else a read-only legacy color).
 * 1.1.5 (Addendum 19): the six legacy colors are drawn and saved as their
 * nearest palette colors (CIEDE2000, 3:1 marker, 4.5:1 white number,
 * distinct).
 *
 * @group property_map
 */
#[Group('property_map')]
class PropertyMapCategoryColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Eight categories: the legacy colors repeat after six.
   */
  private const EIGHT = "Senior center\nLibrary\nAquatic center\nCourthouse\nFire station\nHealth clinic\nNature preserve\nRecycling center";

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['block', 'property_map']);
    \Drupal::service('theme_installer')->install(['stark']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * None of the six legacy colors has a same-hex palette entry.
   */
  public function testLegacyColorsHaveNoPaletteMatch(): void {
    $this->assertNotEmpty(CategoryColors::refs());
    foreach (CategoryColors::LEGACY as $hex) {
      $this->assertNull(CategoryColors::match($hex), $hex);
    }
    $this->assertSame('county_2020/teal', CategoryColors::match('#00768A'));
    $this->assertSame('--meck-county-2027-green', CategoryColors::token('county_2027/green'));
    foreach (CategoryColors::SUGGEST as $ref) {
      $this->assertNotNull(CategoryColors::paletteHex($ref), $ref);
    }
  }

  /**
   * Each legacy color moves to its nearest passing, distinct palette color.
   */
  public function testRemapIsNearestPassingAndDistinct(): void {
    $this->assertSame(CategoryColors::LEGACY, array_keys(CategoryColors::REMAP));
    $passing = [];
    foreach (CategoryColors::refs() as $ref) {
      $hex = (string) CategoryColors::paletteHex($ref);
      if (ButtonStyles::ratio($hex, CategoryColors::MEASURED) >= CategoryColors::TEXT_RATIO) {
        $passing[$hex] ??= $ref;
      }
    }
    $taken = [];
    foreach (CategoryColors::REMAP as $old => $ref) {
      $hex = CategoryColors::paletteHex($ref);
      $this->assertNotNull($hex, $ref);
      $this->assertSame($ref, CategoryColors::remap(strtoupper($old)));
      $this->assertGreaterThanOrEqual(CategoryColors::MIN_RATIO, ButtonStyles::ratio($hex, '#ffffff'), $ref);
      $this->assertGreaterThanOrEqual(CategoryColors::TEXT_RATIO, ButtonStyles::ratio($hex, '#ffffff'), $ref);
      $this->assertArrayNotHasKey($hex, $taken, 'The six stay distinct.');
      $taken[$hex] = TRUE;
      // Nearest by CIEDE2000 among the passing colors.
      $best = NULL;
      foreach (array_keys($passing) as $candidate) {
        $d = self::deltaE2000($old, $candidate);
        if ($best === NULL || $d < $best[0]) {
          $best = [$d, $candidate];
        }
      }
      $this->assertSame($best[1], $hex, $old);
    }
    $this->assertSame(round(2.74, 2), round(self::deltaE2000('#123a70', '#213f7d'), 2));
    $this->assertNull(CategoryColors::remap('#abcdef'));
  }

  /**
   * A map saved before 1.1.4 draws the palette colors (1.1.5).
   */
  public function testOldMapsDrawPaletteColors(): void {
    $categories = DirectoryData::categories(self::EIGHT);
    $i = 0;
    foreach (CategoryColors::all(['categories' => self::EIGHT], $categories) as $c) {
      $ref = CategoryColors::REMAP[CategoryColors::LEGACY[$i % 6]];
      $this->assertSame('p', $c['color']);
      $this->assertSame('var(' . CategoryColors::token($ref) . ', ' . CategoryColors::paletteHex($ref) . ')', $c['css']);
      $this->assertSame($ref, $c['value']);
      $this->assertFalse($c['legacy']);
      $i++;
    }
    // A saved legacy value draws the same palette color.
    $key = array_key_first($categories);
    $legacy = CategoryColors::resolve([CategoryColors::KEY => [$key => 'legacy:#6b327e']], $key, 0);
    $this->assertSame('county_2027/purple', $legacy['value']);
    // After saving (palette refs): the very same.
    $data = ['categories' => self::EIGHT, CategoryColors::KEY => CategoryColors::clean([], NULL, $categories)];
    $this->assertSame(
      array_map(fn($c) => [$c['color'], $c['css'], $c['hex']], CategoryColors::all(['categories' => self::EIGHT], $categories)),
      array_map(fn($c) => [$c['color'], $c['css'], $c['hex']], CategoryColors::all($data, $categories)),
    );
    // The renderer's category styles match too.
    $build = DirectoryRenderer::build(['categories' => self::EIGHT, 'locations' => []] + $this->defaults(), 'test');
    $build2 = DirectoryRenderer::build([
      'categories' => self::EIGHT,
      'locations' => [],
      CategoryColors::KEY => $data[CategoryColors::KEY],
    ] + $this->defaults(), 'test');
    $this->assertSame(serialize($build), serialize($build2));
  }

  /**
   * Palette picks only; free hex is ignored; legacy values are kept.
   */
  public function testCleanIsPaletteOnly(): void {
    $categories = DirectoryData::categories("Library\nPark\nPool");
    $keys = array_keys($categories);
    $old = CategoryColors::clean([], NULL, $categories);
    $this->assertSame(['county_2027/county_dark_blue', 'county_2027/green', 'county_2020/teal'], array_values($old));
    $legacy = array_combine($keys, ['legacy:#123a70', 'legacy:#236d32', 'legacy:#007572']);
    $this->assertSame($old, CategoryColors::clean([], $legacy, $categories), 'Saved legacy colors are saved as their palette colors.');
    $saved = CategoryColors::clean([
      $keys[0] => 'county_2020/teal',
      $keys[1] => '#ff00ff',
      $keys[2] => 'legacy:#abcdef',
    ], $old, $categories);
    $this->assertSame('county_2020/teal', $saved[$keys[0]]);
    $this->assertSame('county_2027/green', $saved[$keys[1]], 'Free hex is not a palette color: the saved color stays.');
    $this->assertSame('county_2020/teal', $saved[$keys[2]], 'A legacy value cannot be picked.');
    // A new category on a 1.1.4 map gets a palette color, never legacy.
    $more = DirectoryData::categories("Library\nPark\nPool\nZoo");
    $next = CategoryColors::clean([], $saved, $more);
    $zoo = array_key_last($more);
    $this->assertNotNull(CategoryColors::paletteHex($next[$zoo]));
    $this->assertNotContains($next[$zoo], ['county_2020/teal', 'county_2027/green'], 'The suggestion skips colors in use.');
    $resolved = CategoryColors::resolve([CategoryColors::KEY => $next], $keys[0], 0);
    $this->assertSame('p', $resolved['color']);
    $this->assertSame('var(--meck-county-2020-teal, #00768a)', $resolved['css']);
  }

  /**
   * Shared colors and low contrast are warnings naming the background.
   */
  public function testWarnings(): void {
    $categories = DirectoryData::categories(self::EIGHT);
    $data = ['categories' => self::EIGHT];
    $warnings = array_map('strval', CategoryColors::warnings($data, $categories));
    $this->assertCount(2, $warnings, 'Eight categories: two legacy colors repeat.');
    foreach ($warnings as $warning) {
      $this->assertStringContainsString('share the same color', $warning);
    }
    $keys = array_keys($categories);
    $data[CategoryColors::KEY] = [$keys[0] => 'county_2027/green'] + array_fill_keys(array_slice($keys, 1), '');
    $hex = CategoryColors::paletteHex('county_2027/green');
    $text = implode(' ', array_map('strval', CategoryColors::warnings($data, $categories)));
    $ratio = ButtonStyles::ratio($hex, '#ffffff');
    if ($ratio < CategoryColors::MIN_RATIO) {
      $this->assertStringContainsString('against white (#ffffff)', $text);
    }
    // A clearly low color always warns, and names white as the background.
    $low = NULL;
    foreach (CategoryColors::refs() as $ref) {
      $h = CategoryColors::paletteHex($ref);
      if ($h !== NULL && ButtonStyles::ratio($h, '#ffffff') < 3) {
        $low = $ref;
        break;
      }
    }
    $this->assertNotNull($low, 'The palette has a color under 3:1 on white.');
    $data[CategoryColors::KEY][$keys[0]] = $low;
    $text = implode(' ', array_map('strval', CategoryColors::warnings($data, $categories)));
    $this->assertStringContainsString('against white (#ffffff)', $text);
    $this->assertStringContainsString('3:1', $text);
  }

  /**
   * The post-update saves the shown colors, lists legacy ones, runs twice.
   */
  public function testPostUpdateTwice(): void {
    $defaults = $this->container->get('plugin.manager.block')->createInstance('property_map')->getConfiguration();
    $settings = $defaults;
    $settings['label'] = 'Parks map';
    $settings['data']['heading'] = 'Parks and libraries';
    $settings['data']['categories'] = self::EIGHT;
    Block::create([
      'id' => 'pm_old',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'property_map',
      'settings' => $settings,
    ])->save();
    $newer = $defaults;
    $newer['data']['categories'] = 'Library';
    $newer['data'][CategoryColors::KEY] = [array_key_first(DirectoryData::categories('Library')) => 'county_2020/teal'];
    Block::create([
      'id' => 'pm_new',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'property_map',
      'settings' => $newer,
    ])->save();

    \Drupal::moduleHandler()->loadInclude('property_map', 'php', 'property_map.post_update');
    $sandbox = [];
    $message = property_map_post_update_category_colors($sandbox);
    $this->assertStringContainsString('0 mapped to a same-hex palette color', $message);
    $this->assertStringContainsString('8 kept as legacy colors', $message);
    $this->assertStringContainsString('Parks and libraries: "Aquatic center" #123a70', $message);
    $this->assertStringContainsString('"Senior center" #236d32', $message);

    $saved = Block::load('pm_old')->get('settings')['data'][CategoryColors::KEY];
    $this->assertSame([
      'legacy:#123a70',
      'legacy:#236d32',
      'legacy:#007572',
      'legacy:#a54600',
      'legacy:#6b327e',
      'legacy:#a32e3a',
      'legacy:#123a70',
      'legacy:#236d32',
    ], array_values($saved));
    $this->assertSame($newer['data'][CategoryColors::KEY], Block::load('pm_new')->get('settings')['data'][CategoryColors::KEY]);

    $sandbox = [];
    $again = property_map_post_update_category_colors($sandbox);
    $this->assertStringContainsString('0 kept as legacy colors', $again);
    $this->assertSame($saved, Block::load('pm_old')->get('settings')['data'][CategoryColors::KEY]);

    // 1.1.5: legacy colors move to the palette; colors picked stay.
    $sandbox = [];
    $message = property_map_post_update_category_colors_palette($sandbox);
    $this->assertStringContainsString('8 legacy color(s) moved to the palette', $message);
    $this->assertStringContainsString('Parks and libraries: "Aquatic center" #123a70 -> county_2027/county_dark_blue', $message);
    $this->assertStringContainsString('0 left as legacy', $message);
    $moved = Block::load('pm_old')->get('settings')['data'][CategoryColors::KEY];
    $this->assertSame(array_keys($saved), array_keys($moved));
    $this->assertSame(array_map(fn($v) => CategoryColors::REMAP[substr($v, 7)], $saved), $moved);
    $this->assertSame($newer['data'][CategoryColors::KEY], Block::load('pm_new')->get('settings')['data'][CategoryColors::KEY]);
    $sandbox = [];
    $again = property_map_post_update_category_colors_palette($sandbox);
    $this->assertStringContainsString('0 legacy color(s) moved', $again);
    $this->assertSame($moved, Block::load('pm_old')->get('settings')['data'][CategoryColors::KEY]);
  }

  /**
   * The 1.1.5 update alone on a map saved before 1.1.4: no legacy left.
   */
  public function testPaletteUpdateOnOldMap(): void {
    $settings = $this->container->get('plugin.manager.block')->createInstance('property_map')->getConfiguration();
    $settings['data']['categories'] = "Library\nPark";
    Block::create([
      'id' => 'pm_older',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'property_map',
      'settings' => $settings,
    ])->save();
    \Drupal::moduleHandler()->loadInclude('property_map', 'php', 'property_map.post_update');
    $sandbox = [];
    $message = property_map_post_update_category_colors_palette($sandbox);
    $this->assertStringContainsString('2 legacy color(s) moved to the palette', $message);
    $this->assertSame(['county_2027/county_dark_blue', 'county_2027/green'], array_values(Block::load('pm_older')->get('settings')['data'][CategoryColors::KEY]));
    // The 1.1.4 update afterwards leaves it alone.
    $sandbox = [];
    property_map_post_update_category_colors($sandbox);
    $this->assertSame(['county_2027/county_dark_blue', 'county_2027/green'], array_values(Block::load('pm_older')->get('settings')['data'][CategoryColors::KEY]));
  }

  /**
   * CIEDE2000 color difference of two sRGB hex colors (D65).
   */
  private static function deltaE2000(string $hex1, string $hex2): float {
    [$l1, $a1, $b1] = self::lab($hex1);
    [$l2, $a2, $b2] = self::lab($hex2);
    $c1 = hypot($a1, $b1);
    $c2 = hypot($a2, $b2);
    $cb = ($c1 + $c2) / 2;
    $g = 0.5 * (1 - sqrt($cb ** 7 / ($cb ** 7 + 25 ** 7)));
    $a1p = (1 + $g) * $a1;
    $a2p = (1 + $g) * $a2;
    $c1p = hypot($a1p, $b1);
    $c2p = hypot($a2p, $b2);
    $h1p = fmod(rad2deg(atan2($b1, $a1p)) + 360, 360);
    $h2p = fmod(rad2deg(atan2($b2, $a2p)) + 360, 360);
    $dh = 0.0;
    if ($c1p * $c2p != 0) {
      $dh = $h2p - $h1p;
      $dh += $dh > 180 ? -360 : ($dh < -180 ? 360 : 0);
    }
    $dhh = 2 * sqrt($c1p * $c2p) * sin(deg2rad($dh / 2));
    $lb = ($l1 + $l2) / 2;
    $cbp = ($c1p + $c2p) / 2;
    if ($c1p * $c2p == 0) {
      $hb = $h1p + $h2p;
    }
    elseif (abs($h1p - $h2p) <= 180) {
      $hb = ($h1p + $h2p) / 2;
    }
    else {
      $hb = ($h1p + $h2p + ($h1p + $h2p < 360 ? 360 : -360)) / 2;
    }
    $t = 1 - 0.17 * cos(deg2rad($hb - 30)) + 0.24 * cos(deg2rad(2 * $hb)) + 0.32 * cos(deg2rad(3 * $hb + 6)) - 0.20 * cos(deg2rad(4 * $hb - 63));
    $dth = 30 * exp(-((($hb - 275) / 25) ** 2));
    $rc = 2 * sqrt($cbp ** 7 / ($cbp ** 7 + 25 ** 7));
    $sl = 1 + 0.015 * ($lb - 50) ** 2 / sqrt(20 + ($lb - 50) ** 2);
    $sc = 1 + 0.045 * $cbp;
    $sh = 1 + 0.015 * $cbp * $t;
    $rt = -sin(deg2rad(2 * $dth)) * $rc;
    $dl = ($l2 - $l1) / $sl;
    $dc = ($c2p - $c1p) / $sc;
    $dhs = $dhh / $sh;
    return sqrt($dl ** 2 + $dc ** 2 + $dhs ** 2 + $rt * $dc * $dhs);
  }

  /**
   * CIE Lab (D65) of an sRGB hex color.
   */
  private static function lab(string $hex): array {
    $lin = static function (int $c): float {
      $c /= 255;
      return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    [$r, $g, $b] = array_map($lin, sscanf(ltrim($hex, '#'), '%2x%2x%2x'));
    $f = static fn(float $t): float => $t > 216 / 24389 ? $t ** (1 / 3) : (24389 / 27 * $t + 16) / 116;
    $x = $f((0.4124564 * $r + 0.3575761 * $g + 0.1804375 * $b) / 0.95047);
    $y = $f(0.2126729 * $r + 0.7151522 * $g + 0.0721750 * $b);
    $z = $f((0.0193339 * $r + 0.1191920 * $g + 0.9503041 * $b) / 1.08883);
    return [116 * $y - 16, 500 * ($x - $y), 200 * ($y - $z)];
  }

  /**
   * Block data defaults.
   */
  private function defaults(): array {
    return (array) ($this->container->get('plugin.manager.block')->createInstance('property_map')->getConfiguration()['data'] ?? []);
  }

}
