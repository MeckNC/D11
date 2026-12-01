<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_table_builder\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use Drupal\responsive_table_builder\TableSettings;
use PHPUnit\Framework\Attributes\Group;

/**
 * MeckNC Colors integration (1.5.3): fresh install, update hook, CSS.
 *
 * Installs the module the way drush en does after an IDE reset, then checks
 * the shipped config, the meck_colors dependency, the update hook (run
 * twice) and that every CSS palette variable falls back to today's hex.
 *
 * @group responsive_table_builder
 */
#[Group('responsive_table_builder')]
class ResponsiveTableBuilderMeckColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module and its dependencies the way drush en does.
   */
  protected function installModule(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['responsive_table_builder']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Fresh install: meck_colors comes along, every shipped config is loaded.
   */
  public function testFreshInstall(): void {
    $this->installModule();
    $handler = \Drupal::moduleHandler();
    $this->assertTrue($handler->moduleExists('responsive_table_builder'));
    $this->assertTrue($handler->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertSame('#211746', strtolower((string) ComponentColors::palette()->hex('county_2020/purple')));
    $path = \Drupal::service('extension.list.module')->getPath('responsive_table_builder');
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('responsive_table_builder');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.6.4', '>='), 'Version ' . $info['version'] . ' is at least 1.6.4.');
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_component_base:meck_component_base (>=1.5.1)', $info['dependencies']);
    foreach (glob($path . '/config/install/*.yml') ?: [] as $file) {
      $name = basename($file, '.yml');
      $config = $this->config($name);
      $this->assertFalse($config->isNew(), $name);
      if (\Drupal::service('config.manager')->getEntityTypeIdByName($name)) {
        // Config entities (roles, fields, displays) may be adjusted by the
        // module's install hook; they only have to exist.
        continue;
      }
      foreach (Yaml::decode(file_get_contents($file)) ?: [] as $key => $value) {
        if (!in_array($key, ['_core', 'uuid', 'dependencies'], TRUE)) {
          // Dependencies are recalculated on save; the rest must match.
          $this->assertEquals($value, $config->get($key), "$name:$key");
        }
      }
    }
  }

  /**
   * The update hook turns on meck_colors and can run twice.
   */
  public function testUpdateHookTwice(): void {
    $this->installModule();
    \Drupal::moduleHandler()->loadInclude('responsive_table_builder', 'install');
    $first = responsive_table_builder_update_10204();
    $second = responsive_table_builder_update_10204();
    $this->assertSame($first, $second);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
  }

  /**
   * Every palette variable in the CSS falls back to that color's hex.
   */
  public function testCssVariablesFallBackToTodaysHex(): void {
    $this->installModule();
    $palette = ComponentColors::palette();
    $path = \Drupal::service('extension.list.module')->getPath('responsive_table_builder');
    $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
      if ($file->getExtension() !== 'css') {
        continue;
      }
      preg_match_all('/var\(--meck-county-2020-([a-z-]+), (#[0-9a-fA-F]{3,6})\)/', file_get_contents($file->getPathname()), $matches, PREG_SET_ORDER);
      foreach ($matches as [, $key, $hex]) {
        $expected = strtolower((string) $palette->hex('county_2020/' . str_replace('-', '_', $key)));
        $hex = strtolower($hex);
        if (strlen($hex) === 4) {
          $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
        }
        $this->assertSame($expected, $hex, $file->getFilename() . ' ' . $key);
      }
    }
  }

  /**
   * Fresh install: every default header style is a palette pair.
   */
  public function testDefaultPairs(): void {
    $this->installModule();
    $styles = TableSettings::headerStyles();
    $this->assertCount(10, $styles);
    foreach ($styles as $key => $style) {
      $this->assertNotSame('', $style['background_ref'], $key);
      $this->assertSame($style['background'], TableSettings::refHex($style['background_ref']), $key);
      $this->assertSame($style['text'], TableSettings::refHex($style['text_ref']), $key);
      $this->assertSame(TableSettings::DEFAULT_HEADER_STYLES[$key]['background'], $style['background'], $key);
    }
    // 1.5.4: the dark-text styles use palette Black, not "ink".
    $this->assertSame('county_2020/black', $styles['color-overlay-gray']['text_ref']);
    $this->assertSame('#333333', $styles['color-overlay-gray']['text']);
    $this->assertArrayNotHasKey('ink', TableSettings::TEXT_CHOICES);
  }

  /**
   * From 1.5.2 to 1.5.4: both post updates, in either order, twice.
   *
   * Exact pairs are linked, "ink" text becomes Black, custom hex is kept.
   */
  public function testPostUpdatesFrom152(): void {
    $orders = [['palette_pairs', 'ink_to_black'], ['ink_to_black', 'palette_pairs']];
    foreach ($orders as $order) {
      $this->installModule();
      $fixture = Yaml::decode(file_get_contents(__DIR__ . '/../../fixtures/settings-1.5.2.yml'));
      $this->config(TableSettings::CONFIG)->setData($fixture)->save();
      \Drupal::state()->delete('responsive_table_builder.unmatched_hex');
      require_once \Drupal::service('extension.list.module')->getPath('responsive_table_builder') . '/responsive_table_builder.post_update.php';
      foreach ($order as $name) {
        ('responsive_table_builder_post_update_' . $name)();
      }
      $saved = $this->config(TableSettings::CONFIG)->get('header_styles');
      foreach ($order as $name) {
        ('responsive_table_builder_post_update_' . $name)();
      }
      $this->assertSame($saved, $this->config(TableSettings::CONFIG)->get('header_styles'), implode(',', $order));
      $this->assertSame('county_2020/purple', $saved['primary-color-purple']['background_ref']);
      $this->assertSame('county_2020/gold', $saved['secondary-color-gold']['background_ref']);
      $this->assertSame('county_2020/black', $saved['secondary-color-gold']['text_ref']);
      $this->assertSame('#333333', $saved['secondary-color-gold']['text']);
      // Unknown (custom) colors are kept, hex untouched, and listed.
      $this->assertArrayNotHasKey('background_ref', $saved['custom-navy']);
      $this->assertSame('#1a2b4c', $saved['custom-navy']['background']);
      $this->assertSame('#fafafa', $saved['custom-navy']['text']);
      $unmatched = \Drupal::state()->get('responsive_table_builder.unmatched_hex');
      $this->assertSame(['custom-navy', 'custom-mint'], array_keys($unmatched), implode(',', $order));
    }
  }

  /**
   * From 1.5.3 to 1.5.4: "ink" pairs relinked to Black (real fixture).
   *
   * Only the header text of the ink styles changes (#1b1b1b to #333333);
   * every other color, label and class is identical, and every pair still
   * passes 4.5:1. A custom pair where Black would fail keeps #1b1b1b.
   */
  public function testInkToBlackFrom153(): void {
    $this->installModule();
    $fixture = Yaml::decode(file_get_contents(__DIR__ . '/../../fixtures/settings-1.5.3.yml'));
    $this->config(TableSettings::CONFIG)->setData($fixture)->save();
    require_once \Drupal::service('extension.list.module')->getPath('responsive_table_builder') . '/responsive_table_builder.post_update.php';
    $first = responsive_table_builder_post_update_ink_to_black();
    $saved = $this->config(TableSettings::CONFIG)->get('header_styles');
    $second = responsive_table_builder_post_update_ink_to_black();
    $this->assertSame($saved, $this->config(TableSettings::CONFIG)->get('header_styles'));
    $this->assertStringContainsString('relinked to palette Black (#333333): none.', $second);
    $ink = [
      'color-overlay-gray',
      'secondary-color-cool-gray',
      'secondary-color-blue',
      'secondary-color-gold',
      'secondary-color-green',
    ];
    foreach ($fixture['header_styles'] as $key => $old) {
      $new = $saved[$key];
      if (in_array($key, $ink, TRUE)) {
        $this->assertSame('county_2020/black', $new['text_ref'], $key);
        $this->assertSame('#333333', $new['text'], $key);
        $this->assertStringContainsString($key . ' (#333333 on ' . $old['background'], $first);
        unset($new['text'], $new['text_ref'], $old['text'], $old['text_ref']);
      }
      elseif ($key === 'custom-ink-gray') {
        // Custom background: plain hex, no refs.
        $this->assertSame('#333333', $new['text']);
        $this->assertArrayNotHasKey('text_ref', $new);
        unset($new['text'], $old['text']);
      }
      $this->assertSame($old, $new, $key);
    }
    // Black is only 4.31:1 on coral (#1b1b1b 5.87:1), so #1b1b1b stays.
    $this->assertSame('#1b1b1b', $saved['custom-coral']['text']);
    $this->assertStringContainsString('Kept #1b1b1b (Black under 4.5:1): custom-coral', $first);
    // Every built-in pair is still offered (4.5:1 or more).
    $styles = TableSettings::headerStyles();
    foreach ($ink as $key) {
      $this->assertGreaterThanOrEqual(4.5, $styles[$key]['ratio'], $key);
    }
    $this->assertSame(4.58, $styles['secondary-color-blue']['ratio']);
    $this->assertSame(4.61, $styles['secondary-color-gold']['ratio']);
    $this->assertSame(4.9, $styles['secondary-color-cool-gray']['ratio']);
  }

  /**
   * Before the post update runs, "ink" already renders as Black.
   */
  public function testInkReadAsBlackBeforeUpdate(): void {
    $this->installModule();
    $fixture = Yaml::decode(file_get_contents(__DIR__ . '/../../fixtures/settings-1.5.3.yml'));
    $this->config(TableSettings::CONFIG)->setData($fixture)->save();
    $styles = TableSettings::headerStyles();
    $this->assertSame('#333333', $styles['secondary-color-gold']['text']);
    $this->assertSame('#333333', $styles['custom-ink-gray']['text']);
    $this->assertSame('#1b1b1b', $styles['custom-coral']['text']);
    $this->assertSame('#211746', $styles['primary-color-purple']['background']);
  }

}
