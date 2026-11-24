<?php

declare(strict_types=1);

namespace Drupal\Tests\language_access_notice\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_component_base\ComponentColors;
use Drupal\language_access_notice\LanguageNoticeSpec;
use Drupal\language_access_notice\LanguageNoticeData;
use Drupal\language_access_notice\LanguageNoticeRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Language Access Notice: MeckNC Colors defaults, picker and value update.
 *
 * Installs the module fresh (as after an IDE reset) and checks every
 * component color default, the palette it depends on, the read-time
 * mapping and the post update.
 *
 * @group language_access_notice
 */
#[Group('language_access_notice')]
class LanguageAccessNoticeColorsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * Installs the module the way drush en does.
   */
  protected function installModule(): void {
    $this->installConfig(['system']);
    $this->installEntitySchema('user');
    $this->container->get('theme_installer')->install(['stark']);
    $this->config('system.theme')->set('default', 'stark')->save();
    $this->container->get('module_installer')->install(['language_access_notice']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * A fresh install brings the palette and every color default.
   */
  public function testFreshInstallDefaults(): void {
    $this->installModule();
    $this->assertTrue($this->container->get('module_handler')->moduleExists('meck_colors'));
    $this->assertTrue(ComponentColors::available());
    $this->assertCount(46, MeckColor::loadMultiple());
    $this->assertCount(14, $this->container->get('meck_colors.palette')->colors('county_2020'));
    $config = $this->container->get('plugin.manager.block')->createInstance('language_access_notice')->getConfiguration();
    foreach ([
      'color' => 'primary-color-purple',
      'button1_color' => '',
      'button2_color' => '',
      'heading_highlight' => '',
    ] as $key => $value) {
      $this->assertSame($value, $config['data'][$key], $key);
    }
  }

  /**
   * The spec fields carry the color role, and the picker shows the palette.
   */
  public function testSpecFieldsUseThePalette(): void {
    $this->installModule();
    $section = LanguageNoticeSpec::definition()['section'];
    foreach (['button1_color' => 'button', 'button2_color' => 'button', 'heading_highlight' => 'highlight'] as $field => $role) {
      $this->assertSame($role, $section[$field]['color_role'] ?? NULL, $field);
      $this->assertSame('select', $section[$field]['type'], $field);
      $element = ComponentColors::specElement($section[$field], $section[$field]['default'] ?? '');
      $this->assertSame('meck_color_picker', $element['#type'] ?? NULL, $field);
      $this->assertFalse($element['#shades'], $field);
    }
    foreach ([] as $field => $refs) {
      $element = ComponentColors::specElement($section[$field], $section[$field]['default'] ?? '');
      // 1.5.0: the theme colors first, then every palette color that
      // passes the role's contrast check.
      $this->assertSame($refs, array_slice($element['#refs'], 0, count($refs)), $field);
      foreach (array_slice($element['#refs'], count($refs)) as $ref) {
        $this->assertTrue(ComponentColors::roleColorOk($section[$field]['color_role'], (string) ComponentColors::hex($ref)), "$field $ref");
      }
    }
    foreach (['color'] as $field) {
      // Picker everywhere (Nov 15, 2026): the two styles that are not
      // palette colors are an extra "Styles" group in the picker.
      $element = ComponentColors::specElement($section[$field], $section[$field]['default']);
      $this->assertSame('meck_color_picker', $element['#type'] ?? NULL, $field);
      $this->assertSame(['light-gold', 'faded-purple'], array_keys($element['#extra']), $field);
      $this->assertSame('#c1962e', $element['#extra']['light-gold']['edge'], $field);
      $element = ComponentColors::specElement($section[$field], 'light-gold');
      $this->assertSame('light-gold', $element['#default_value'], $field);
    }
    // Saved values (old and new) clean to the theme names.
    foreach ([
      'color' => [
        ['purple', 'primary-color-purple'],
        ['teal', 'primary-color-teal'],
        ['logo-blue', 'secondary-color-logo-blue'],
        ['light-gold', 'light-gold'],
        ['faded-purple', 'faded-purple'],
      ],
    ] as $field => $pairs) {
      foreach ($pairs as [$old, $new]) {
        $this->assertSame($new, LanguageNoticeData::normalizeValue($section[$field], $old), "$field $old");
      }
    }
  }

  /**
   * Old and new saved values give the same markup key.
   */
  public function testReadTimeMapping(): void {
    $this->installModule();
    foreach ([
      ['purple', 'purple'],
      ['primary-color-teal', 'teal'],
      ['logo-blue', 'logo-blue'],
      ['light-gold', 'light-gold'],
      ['faded-purple', 'faded-purple'],
      ['bogus', 'purple'],
    ] as [$value, $key]) {
      $this->assertSame($key, LanguageNoticeRenderer::accentKey($value), (string) $value);
    }
  }

  /**
   * The post update rewrites saved own names and leaves the rest.
   */
  public function testPostUpdate(): void {
    $this->installModule();
    $rows = [
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'purple',
      ],
      ['button1_color' => 'primary-color-purple', 'button2_color' => 'text-color-adjusted-cool-gray', 'color' => 'teal'],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'logo-blue',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'light-gold',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'faded-purple',
      ],
    ];
    $expected = [
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'primary-color-purple',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'primary-color-teal',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'secondary-color-logo-blue',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'light-gold',
      ],
      [
        'button1_color' => 'primary-color-purple',
        'button2_color' => 'text-color-adjusted-cool-gray',
        'color' => 'faded-purple',
      ],
    ];
    foreach ($rows as $i => $values) {
      $settings = ['label' => 'Test ' . $i, 'label_display' => '0', 'provider' => 'language_access_notice'];
      $settings['data'] = $values + ($this->container->get('plugin.manager.block')->createInstance('language_access_notice')->getConfiguration()['data']);
      Block::create([
        'id' => 'mci_' . $i,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'language_access_notice',
        'settings' => $settings,
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('language_access_notice', 'php', 'language_access_notice.post_update');
    $sandbox = [];
    do {
      $message = language_access_notice_post_update_palette_colors($sandbox);
    } while (isset($sandbox['#finished']) && $sandbox['#finished'] < 1);
    $this->assertStringContainsString('block layout block', (string) $message);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings['data'][$key], "block $i $key");
      }
    }
    // Running it again changes nothing.
    $sandbox = [];
    language_access_notice_post_update_palette_colors($sandbox);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings['data'][$key], "block $i $key again");
      }
    }
  }

}
