<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_buttons\Unit;

use Drupal\meck_buttons\ButtonStyles;
use Drupal\meck_buttons\Config\ShieldDevExclusion;
use Drupal\meck_colors\ColorMath;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

// phpcs:disable Drupal.Arrays.Array.LongLineDeclaration

/**
 * Pure checks of the button styles, the feed format, the CSS and Shield.
 *
 * @group meck_buttons
 */
#[Group('meck_buttons')]
class ButtonStylesTest extends UnitTestCase {

  /**
   * Lock Q9-Q13: the palette hex of every default pick.
   */
  public const LOCKED_HEX = [
    'blue' => ['#2058CA', '#1D4FB6', '#172C58'],
    'green' => ['#5B682B', '#485322', '#485322'],
    'teal' => ['#337687', '#143036', '#143036'],
    'purple' => ['#3B1D6C', '#180C2B', '#29144C'],
    'orange' => ['#B25231', '#592918', '#592918'],
    'gold' => ['#493C1A', '#80682D', '#493C1A'],
    // 1.1.0: County 2020 tones.
    'red' => ['#D93838', '#602138', '#D93838'],
    'navy' => ['#001E62', '#283E79', '#001E62'],
    'grey' => ['#5D594D', '#333333', '#5D594D'],
  ];

  /**
   * The module folder.
   */
  protected function dir(): string {
    return dirname(__DIR__, 3);
  }

  /**
   * Tones and picks are in Figma order and every default ref is well formed.
   */
  public function testDefaultsShape(): void {
    $this->assertSame(['blue', 'green', 'teal', 'purple', 'orange', 'gold', 'red', 'navy', 'grey'], array_keys(ButtonStyles::TONES));
    $this->assertSame('Green', ButtonStyles::TONES['green']);
    $this->assertSame(ButtonStyles::DEFAULTS, ButtonStyles::cleanTones(ButtonStyles::DEFAULTS));
    $this->assertSame('county_2027/navy', ButtonStyles::NAVY);
    $this->assertSame('county_2027/white', ButtonStyles::WHITE);
  }

  /**
   * Every locked pair passes (label 4.5:1, outline 3:1, ring 3:1).
   */
  public function testLockedColorsPass(): void {
    foreach (self::LOCKED_HEX as $tone => [$bg, $hover, $label]) {
      $this->assertGreaterThanOrEqual(4.5, ColorMath::contrast('#FFFFFF', $bg), $tone);
      $this->assertGreaterThanOrEqual(4.5, ColorMath::contrast('#FFFFFF', $hover), $tone);
      $this->assertGreaterThanOrEqual(4.5, ColorMath::contrast($label, '#FFFFFF'), $tone);
    }
    // Figma's own Gold hover fails (lock Q10).
    $this->assertLessThan(4.5, ColorMath::contrast('#FFFFFF', '#A4863B'));
    // The two-tone ring: White and Navy are far apart.
    $this->assertGreaterThan(15, ColorMath::contrast('#FFFFFF', '#001E62'));
  }

  /**
   * Shape checks reject anything incomplete or odd.
   */
  public function testCleanTones(): void {
    $bad = ButtonStyles::DEFAULTS;
    unset($bad['gold']);
    $this->assertNull(ButtonStyles::cleanTones($bad));
    // 1.1.0: a feed from a www without the County 2020 tones still works;
    // those tones use their defaults. Unknown tones are refused.
    $old = ButtonStyles::DEFAULTS;
    unset($old['red'], $old['navy'], $old['grey']);
    $old['blue']['bg'] = 'county_2027/bright_blue:dark-1';
    $filled = ButtonStyles::cleanTones($old);
    $this->assertSame(array_keys(ButtonStyles::TONES), array_keys($filled));
    $this->assertSame(ButtonStyles::DEFAULTS['red'], $filled['red']);
    $this->assertSame('county_2027/bright_blue:dark-1', $filled['blue']['bg']);
    $this->assertSame(ButtonStyles::DEFAULTS['navy'], ButtonStyles::withDefaults($old)['navy']);
    $bad = ButtonStyles::DEFAULTS;
    $bad['pink'] = ButtonStyles::DEFAULTS['red'];
    $this->assertNull(ButtonStyles::cleanTones($bad));
    $bad = ButtonStyles::DEFAULTS;
    $bad['teal']['extra'] = 'county_2027/teal';
    $this->assertNull(ButtonStyles::cleanTones($bad));
    foreach (['#337687', 'County_2027/teal', 'county_2027/teal:dark-7', 'county_2027/teal:mid-1', '', 'county_2027', 'a/b/c'] as $ref) {
      $bad = ButtonStyles::DEFAULTS;
      $bad['teal']['bg'] = $ref;
      $this->assertNull(ButtonStyles::cleanTones($bad), $ref);
    }
    $this->assertNull(ButtonStyles::cleanTones('county_2027/teal'));
    // Order is normalized to Figma's.
    $this->assertSame(array_keys(ButtonStyles::TONES), array_keys(ButtonStyles::cleanTones(array_reverse(ButtonStyles::DEFAULTS, TRUE))));
  }

  /**
   * The feed format.
   */
  public function testValidateFeed(): void {
    $good = ['format' => ButtonStyles::FORMAT, 'source' => 'www.mecknc.gov', 'updated' => 5, 'tones' => ButtonStyles::DEFAULTS];
    $this->assertSame(['tones' => ButtonStyles::DEFAULTS, 'updated' => 5], ButtonStyles::validateFeed($good));
    $this->assertSame(0, ButtonStyles::validateFeed(['updated' => -1] + $good)['updated']);
    $this->assertNull(ButtonStyles::validateFeed(['format' => 'meck_tabs.allowed/1'] + $good));
    $this->assertNull(ButtonStyles::validateFeed(['tones' => []] + $good));
    $this->assertNull(ButtonStyles::validateFeed('nope'));
    $this->assertNull(ButtonStyles::validateFeed(NULL));
  }

  /**
   * Ratios are never rounded up to a pass.
   */
  public function testRatio(): void {
    $this->assertSame('4.49:1', ButtonStyles::ratio(4.4999));
    $this->assertSame('3.47:1', ButtonStyles::ratio(3.4789));
    $this->assertSame('4.50:1', ButtonStyles::ratio(4.5));
  }

  /**
   * The CSS: palette colors only, locked sizes and focus ring.
   *
   * Never .usa-button or the --meck-color-button-* tokens.
   */
  public function testCss(): void {
    $css = file_get_contents($this->dir() . '/css/meck-buttons.css') . file_get_contents($this->dir() . '/css/meck-buttons-admin.css');
    $twig = file_get_contents($this->dir() . '/templates/meck-button.html.twig') . file_get_contents($this->dir() . '/templates/meck-buttons-matrix.html.twig');
    preg_match_all('/#[0-9A-Fa-f]{3,8}\b/', preg_replace('/\/\*.*?\*\//s', '', $css), $m);
    // White, Navy (focus), County 2020 Overlay Gray (panel), County 2027
    // Black (panel heading): all palette colors, as fallbacks of their
    // Meck Colors tokens.
    $found = array_values(array_unique(array_map('strtoupper', $m[0])));
    sort($found);
    $this->assertSame(['#000000', '#001E62', '#F5F5F6', '#FFFFFF'], $found);
    foreach (['var(--meck-county-2027-white, #FFFFFF)', 'var(--meck-county-2027-navy, #001E62)', 'var(--meck-county-2020-overlay-gray, #F5F5F6)', 'var(--meck-county-2027-black, #000000)'] as $token) {
      $this->assertStringContainsString($token, $css);
    }
    // Code only (the file comments name what is never used).
    $code = preg_replace(['/\/\*.*?\*\//s', '/\{#.*?#\}/s'], '', $css . $twig);
    $this->assertStringNotContainsString('usa-button', $code);
    $this->assertStringNotContainsString('--meck-color-button', $code);
    foreach (['white-dark-1', 'black-light-3', 'black-light-4'] as $shade) {
      $this->assertStringContainsString("var(--meck-county-2027-$shade)", $css);
    }
    foreach (['--meck-button-width: 183px;', '--meck-button-height: 50px;', '--meck-button-padding-x: 16px;', '--meck-button-padding-y: 10px;', '--meck-button-radius: 10px;', 'min-width: var(--meck-button-width);', 'max-width: 100%;', 'font-size: 1.25rem;', 'font-weight: 600;', 'line-height: 1;'] as $rule) {
      $this->assertStringContainsString($rule, $css);
    }
    $this->assertMatchesRegularExpression('/\.meck-button\.meck-button:focus-visible \{\s*outline: 2px solid var\(--meck-county-2027-navy, #001E62\);\s*outline-offset: 2px;\s*box-shadow: 0 0 0 2px var\(--meck-county-2027-white, #FFFFFF\);/', $css);
  }

  /**
   * Shield on Acquia Dev: the feed path is added, nothing else changes.
   */
  public function testShield(): void {
    $this->assertTrue((new ShieldDevExclusion($this->createMock('Drupal\Core\Config\StorageInterface'), 'dev'))->isDev());
    $this->assertTrue((new ShieldDevExclusion($this->createMock('Drupal\Core\Config\StorageInterface'), '01dev'))->isDev());
    $this->assertFalse((new ShieldDevExclusion($this->createMock('Drupal\Core\Config\StorageInterface'), 'prod'))->isDev());
    $this->assertFalse((new ShieldDevExclusion($this->createMock('Drupal\Core\Config\StorageInterface'), ''))->isDev());
    $paths = ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => "/user/login\n/feed.xml"]);
    $lines = explode("\n", (string) $paths);
    $this->assertSame(['/user/login', '/feed.xml'], array_slice($lines, 0, 2));
    $this->assertContains('/meck-buttons/styles.json', $lines);
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 1, 'paths' => '/admin']));
    $this->assertNull(ShieldDevExclusion::mergePaths(['method' => 0, 'paths' => $paths]));
  }

}
