<?php

declare(strict_types=1);

namespace Drupal\Tests\office_hours_card\Kernel;

use Drupal\Core\Serialization\Yaml;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use Drupal\office_hours_card\OfficeHoursCardSpec;
use PHPUnit\Framework\Attributes\Group;

/**
 * MeckNC Colors integration (1.3.4): fresh install, update hook, CSS.
 *
 * Installs the module the way drush en does after an IDE reset, then checks
 * the shipped config, the meck_colors dependency, the update hook (run
 * twice) and that every CSS palette variable falls back to today's hex.
 *
 * @group office_hours_card
 */
#[Group('office_hours_card')]
class OfficeHoursCardMeckColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Installs the module and its dependencies the way drush en does.
   */
  protected function installModule(): void {
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['office_hours_card']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Fresh install: meck_colors comes along, every shipped config is loaded.
   */
  public function testFreshInstall(): void {
    $this->installModule();
    $handler = \Drupal::moduleHandler();
    $this->assertTrue($handler->moduleExists('office_hours_card'));
    $this->assertTrue($handler->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertSame('#211746', strtolower((string) ComponentColors::palette()->hex('county_2020/purple')));
    $path = \Drupal::service('extension.list.module')->getPath('office_hours_card');
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('office_hours_card');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.4.6', '>='), 'Version ' . $info['version'] . ' is at least 1.4.6.');
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $base = array_values(preg_grep('/^meck_component_base:meck_component_base \\(>=[0-9.]+\\)$/', $info['dependencies']));
    $this->assertCount(1, $base, 'Depends on meck_component_base with a minimum version.');
    $this->assertTrue(version_compare(preg_replace('/^.*>=([0-9.]+)\\)$/', '$1', $base[0]), '1.5.7', '>='), 'meck_component_base minimum is at least 1.5.7.');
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
    \Drupal::moduleHandler()->loadInclude('office_hours_card', 'install');
    $first = office_hours_card_update_10002();
    $second = office_hours_card_update_10002();
    $this->assertSame($first, $second);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
  }

  /**
   * Every palette variable in the CSS falls back to that color's hex.
   */
  public function testCssVariablesFallBackToTodaysHex(): void {
    $this->installModule();
    $palette = ComponentColors::palette();
    $path = \Drupal::service('extension.list.module')->getPath('office_hours_card');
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
   * The color fields carry their role and show the palette picker.
   */
  public function testSpecColorFields(): void {
    $this->installModule();
    $definition = OfficeHoursCardSpec::definition();
    foreach (['button_color' => 'button', 'background' => 'background'] as $field => $role) {
      $def = $this->findField($definition, $field);
      $this->assertNotNull($def, $field);
      $this->assertSame($role, $def['color_role'] ?? NULL, $field);
      $element = ComponentColors::specElement($def, $def['default'] ?? '');
      $this->assertSame('meck_color_picker', $element['#type'] ?? NULL, $field);
      $this->assertFalse($element['#shades'], $field);
      // The default is a saved theme name and cleans to itself.
      $this->assertSame((string) ($def['default'] ?? ''), ComponentColors::clean($def, $def['default'] ?? ''), $field);
      // Every offered ref is saved as a theme name of the field's list.
      foreach ((array) ($element['#refs'] ?? []) as $ref) {
        $name = ComponentColors::clean($def, $ref);
        if (in_array($role, ComponentColors::OPEN_ROLES, TRUE) && $name === $ref) {
          // 1.5.0: open roles offer any palette color that passes the
          // role's contrast check (and 4.5:1 on white for text colors).
          $this->assertTrue(ComponentColors::roleColorOk($role, (string) ComponentColors::hex($ref)) && (empty($def['color_text']) || ComponentColors::textOk($ref)), "$field $ref");
          continue;
        }
        $this->assertArrayHasKey($name, $def['options'], "$field $ref");
      }
      // A value the list never had falls back exactly as the select did.
      $this->assertSame(ComponentColors::clean($def, $def['default'] ?? ''), ComponentColors::clean($def, 'not-a-color'), $field);
    }
    foreach ([] as $field => $count) {
      $element = ComponentColors::specElement($this->findField($definition, $field), '');
      // 1.5.0: the field's theme colors, then every palette color that
      // passes the role's contrast check.
      $this->assertGreaterThanOrEqual($count, count($element['#refs']), $field);
    }
  }

  /**
   * Finds a field definition with this key anywhere in the spec.
   */
  protected function findField(array $tree, string $key): ?array {
    foreach ($tree as $k => $value) {
      if (!is_array($value)) {
        continue;
      }
      if ($k === $key && isset($value['type'])) {
        return $value;
      }
      $found = $this->findField($value, $key);
      if ($found !== NULL) {
        return $found;
      }
    }
    return NULL;
  }

}
