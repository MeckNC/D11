<?php

declare(strict_types=1);

namespace Drupal\Tests\responsive_youtube_gallery\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use Drupal\responsive_youtube_gallery\VideoGalleryBuilder;
use PHPUnit\Framework\Attributes\Group;

/**
 * MeckNC Colors integration (1.5.8): fresh install, update hook, CSS.
 *
 * Installs the module the way drush en does after an IDE reset, then checks
 * the shipped config, the meck_colors dependency, the update hook (run
 * twice) and that every CSS palette variable falls back to today's hex.
 *
 * @group responsive_youtube_gallery
 */
#[Group('responsive_youtube_gallery')]
class ResponsiveYoutubeGalleryMeckColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module and its dependencies the way drush en does.
   */
  protected function installModule(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['responsive_youtube_gallery']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Fresh install: meck_colors comes along, every shipped config is loaded.
   */
  public function testFreshInstall(): void {
    $this->installModule();
    $handler = \Drupal::moduleHandler();
    $this->assertTrue($handler->moduleExists('responsive_youtube_gallery'));
    $this->assertTrue($handler->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertSame('#211746', strtolower((string) ComponentColors::palette()->hex('county_2020/purple')));
    $path = \Drupal::service('extension.list.module')->getPath('responsive_youtube_gallery');
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('responsive_youtube_gallery');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.7.1', '>='), 'Version ' . $info['version'] . ' is at least 1.7.1.');
    $this->assertContains('meck_keys:meck_keys (>=1.1.0)', $info['dependencies']);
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
    \Drupal::moduleHandler()->loadInclude('responsive_youtube_gallery', 'install');
    $first = responsive_youtube_gallery_update_10105();
    $second = responsive_youtube_gallery_update_10105();
    $this->assertSame($first, $second);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
  }

  /**
   * Every palette variable in the CSS falls back to that color's hex.
   */
  public function testCssVariablesFallBackToTodaysHex(): void {
    $this->installModule();
    $palette = ComponentColors::palette();
    $path = \Drupal::service('extension.list.module')->getPath('responsive_youtube_gallery');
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
   * The theme picker submits refs; they are saved as the theme keys.
   */
  public function testThemeRefsSaveAsKeys(): void {
    $this->installModule();
    $defaults = VideoGalleryBuilder::defaultSettings();
    $cases = [
      'county_2020/teal' => 'primary-color-teal',
      'county_2020/purple' => 'primary-color-purple',
      'primary-color-teal' => 'primary-color-teal',
      'teal' => 'primary-color-teal',
    ];
    foreach ($cases as $in => $out) {
      $clean = VideoGalleryBuilder::cleanSettings(['theme' => $in] + $defaults);
      $this->assertSame($out, $clean['theme'], $in);
    }
  }

}
