<?php

declare(strict_types=1);

namespace Drupal\Tests\plain_language\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_component_base\ComponentColors;
use Drupal\plain_language\PlainLanguageSpec;
use Drupal\plain_language\PlainLanguageData;
use Drupal\plain_language\PlainLanguageRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Plain Language: MeckNC Colors defaults, picker and saved-value update.
 *
 * Installs the module fresh (as after an IDE reset) and checks every
 * component color default, the palette it depends on, the read-time
 * mapping and the post update.
 *
 * @group plain_language
 */
#[Group('plain_language')]
class PlainLanguageColorsTest extends KernelTestBase {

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
    $this->container->get('module_installer')->install(['plain_language']);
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
    $config = $this->container->get('plugin.manager.block')->createInstance('plain_language_summary')->getConfiguration();
    foreach (['background' => 'color-faded-purple', 'heading_highlight' => ''] as $key => $value) {
      $this->assertSame($value, $config['data'][$key], $key);
    }
  }

  /**
   * The spec fields carry the color role, and the picker shows the palette.
   */
  public function testSpecFieldsUseThePalette(): void {
    $this->installModule();
    $section = PlainLanguageSpec::definition()['section'];
    foreach (['background' => 'background', 'heading_highlight' => 'highlight'] as $field => $role) {
      $this->assertSame($role, $section[$field]['color_role'] ?? NULL, $field);
      $this->assertSame('select', $section[$field]['type'], $field);
      $element = ComponentColors::specElement($section[$field], $section[$field]['default'] ?? '');
      $this->assertSame('meck_color_picker', $element['#type'] ?? NULL, $field);
      $this->assertFalse($element['#shades'], $field);
    }
    foreach (['background' => ['county_2020/white', 'county_2020/faded_purple']] as $field => $refs) {
      $element = ComponentColors::specElement($section[$field], $section[$field]['default'] ?? '');
      // 1.5.0: the theme colors first, then every palette color that
      // passes the role's contrast check.
      $this->assertSame($refs, array_slice($element['#refs'], 0, count($refs)), $field);
      foreach (array_slice($element['#refs'], count($refs)) as $ref) {
        $this->assertTrue(ComponentColors::roleColorOk($section[$field]['color_role'], (string) ComponentColors::hex($ref)), "$field $ref");
      }
    }
    foreach ([] as $field) {
      // A list with styles that are not palette colors keeps the select.
      $this->assertNull(ComponentColors::specElement($section[$field], $section[$field]['default']), $field);
    }
    // Saved values (old and new) clean to the theme names.
    foreach (['background' => [['none', ''], ['white', 'color-white'], ['faded-purple', 'color-faded-purple']]] as $field => $pairs) {
      foreach ($pairs as [$old, $new]) {
        $this->assertSame($new, PlainLanguageData::normalizeValue($section[$field], $old), "$field $old");
      }
    }
  }

  /**
   * Old and new saved values give the same markup key.
   */
  public function testReadTimeMapping(): void {
    $this->installModule();
    foreach ([
      ['none', 'none'],
      ['', 'none'],
      ['white', 'white'],
      ['color-white', 'white'],
      ['faded-purple', 'faded-purple'],
      ['color-faded-purple', 'faded-purple'],
    ] as [$value, $key]) {
      $this->assertSame($key, PlainLanguageRenderer::backgroundKey($value), (string) $value);
    }
  }

  /**
   * The post update rewrites saved own names and leaves the rest.
   */
  public function testPostUpdate(): void {
    $this->installModule();
    $rows = [
      ['heading_highlight' => 'text-color-black', 'background' => 'none'],
      ['heading_highlight' => 'text-color-black', 'background' => 'white'],
      ['heading_highlight' => 'text-color-black', 'background' => 'faded-purple'],
    ];
    $expected = [
      ['heading_highlight' => 'text-color-black', 'background' => ''],
      ['heading_highlight' => 'text-color-black', 'background' => 'color-white'],
      ['heading_highlight' => 'text-color-black', 'background' => 'color-faded-purple'],
    ];
    foreach ($rows as $i => $values) {
      $settings = ['label' => 'Test ' . $i, 'label_display' => '0', 'provider' => 'plain_language'];
      $settings['data'] = $values + ($this->container->get('plugin.manager.block')->createInstance('plain_language_summary')->getConfiguration()['data']);
      Block::create([
        'id' => 'mci_' . $i,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'plain_language_summary',
        'settings' => $settings,
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('plain_language', 'php', 'plain_language.post_update');
    $sandbox = [];
    do {
      $message = plain_language_post_update_palette_colors($sandbox);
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
    plain_language_post_update_palette_colors($sandbox);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings['data'][$key], "block $i $key again");
      }
    }
  }

}
