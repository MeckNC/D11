<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_not_found_feedback\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_not_found_feedback\Form\WidgetSettingsElements;
use PHPUnit\Framework\Attributes\Group;

/**
 * MeckNC Colors integration (1.0.7): fresh install, update hook, CSS.
 *
 * Installs the module the way drush en does after an IDE reset, then checks
 * the shipped config, the meck_colors dependency, the update hook (run
 * twice) and that every CSS palette variable falls back to today's hex.
 *
 * @group meck_not_found_feedback
 */
#[Group('meck_not_found_feedback')]
class MeckNotFoundFeedbackMeckColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module and its dependencies the way drush en does.
   */
  protected function installModule(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_not_found_feedback']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Fresh install: meck_colors comes along, every shipped config is loaded.
   */
  public function testFreshInstall(): void {
    $this->installModule();
    $handler = \Drupal::moduleHandler();
    $this->assertTrue($handler->moduleExists('meck_not_found_feedback'));
    $this->assertTrue($handler->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertSame('#211746', strtolower((string) ComponentColors::palette()->hex('county_2020/purple')));
    $path = \Drupal::service('extension.list.module')->getPath('meck_not_found_feedback');
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_not_found_feedback');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.1.4', '>='), 'Version ' . $info['version'] . ' is at least 1.1.4.');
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
    \Drupal::moduleHandler()->loadInclude('meck_not_found_feedback', 'install');
    $first = meck_not_found_feedback_update_10002();
    $second = meck_not_found_feedback_update_10002();
    $this->assertSame($first, $second);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
  }

  /**
   * Every palette variable in the CSS falls back to that color's hex.
   */
  public function testCssVariablesFallBackToTodaysHex(): void {
    $this->installModule();
    $palette = ComponentColors::palette();
    $path = \Drupal::service('extension.list.module')->getPath('meck_not_found_feedback');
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
   * Widget settings show pickers; refs are saved as theme names.
   */
  public function testWidgetPickers(): void {
    $this->installModule();
    $elements = WidgetSettingsElements::elements([
      'heading_highlight' => 'primary-color-teal',
      'button_color' => 'secondary-color-gold',
    ]);
    $this->assertSame('meck_color_picker', $elements['heading_highlight']['#type']);
    $this->assertSame('county_2020/teal', $elements['heading_highlight']['#default_value']);
    $this->assertSame('meck_color_picker', $elements['button_color']['#type']);
    $clean = WidgetSettingsElements::normalize([
      'heading_highlight' => 'county_2020/teal',
      'button_color' => 'secondary-color-gold',
    ]);
    $this->assertSame('primary-color-teal', $clean['heading_highlight']);
    $this->assertSame('secondary-color-gold', $clean['button_color']);
    // Saved theme names are read unchanged.
    $this->assertSame('text-color-black', WidgetSettingsElements::normalize(['heading_highlight' => 'text-color-black'])['heading_highlight']);
  }

}
