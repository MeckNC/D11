<?php

declare(strict_types=1);

namespace Drupal\Tests\data_stat_cards\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\data_stat_cards\StatCardStyles;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * MeckNC Colors integration (1.3.3): fresh install, update hook, CSS.
 *
 * Installs the module the way drush en does after an IDE reset, then checks
 * the shipped config, the meck_colors dependency, the update hook (run
 * twice) and that every CSS palette variable falls back to today's hex.
 *
 * @group data_stat_cards
 */
#[Group('data_stat_cards')]
class DataStatCardsMeckColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module and its dependencies the way drush en does.
   */
  protected function installModule(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['data_stat_cards']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Fresh install: meck_colors comes along, every shipped config is loaded.
   */
  public function testFreshInstall(): void {
    $this->installModule();
    $handler = \Drupal::moduleHandler();
    $this->assertTrue($handler->moduleExists('data_stat_cards'));
    $this->assertTrue($handler->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertSame('#211746', strtolower((string) ComponentColors::palette()->hex('county_2020/purple')));
    $path = \Drupal::service('extension.list.module')->getPath('data_stat_cards');
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('data_stat_cards');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.4.3', '>='), 'Version ' . $info['version'] . ' is at least 1.4.3.');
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
    \Drupal::moduleHandler()->loadInclude('data_stat_cards', 'install');
    $first = data_stat_cards_update_10104();
    $second = data_stat_cards_update_10104();
    $this->assertSame($first, $second);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
  }

  /**
   * Every palette variable in the CSS falls back to that color's hex.
   */
  public function testCssVariablesFallBackToTodaysHex(): void {
    $this->installModule();
    $palette = ComponentColors::palette();
    $path = \Drupal::service('extension.list.module')->getPath('data_stat_cards');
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
   * Picker refs map to the stat card keys; legacy and unknown keys as before.
   */
  public function testPaletteKeys(): void {
    $this->installModule();
    $this->assertSame('primary-color-teal', StatCardStyles::accentKey('county_2020/teal'));
    $this->assertSame(StatCardStyles::accentKey('primary-color-teal'), StatCardStyles::accentKey('county_2020/teal'));
    $this->assertSame(StatCardStyles::DEFAULT_ACCENT, StatCardStyles::accentKey('bogus'));
    $this->assertSame('color-faded-purple', StatCardStyles::backgroundKey('county_2020/faded_purple'));
    $select = [
      '#type' => 'select',
      '#title' => 'Accent',
      '#options' => StatCardStyles::accentOptions(),
      '#default_value' => 'primary-color-teal',
    ];
    $picker = StatCardStyles::picker($select, 'accent');
    $this->assertSame('meck_color_picker', $picker['#type']);
    $this->assertFalse($picker['#shades']);
  }

}
