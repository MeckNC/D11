<?php

declare(strict_types=1);

namespace Drupal\Tests\interactive_timeline\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_component_base\ComponentColors;
use Drupal\interactive_timeline\TimelineSpec;
use Drupal\interactive_timeline\TimelineData;
use Drupal\interactive_timeline\TimelineRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Interactive Timeline: MeckNC Colors defaults, picker and saved-value update.
 *
 * Installs the module fresh (as after an IDE reset) and checks every
 * component color default, the palette it depends on, the read-time
 * mapping and the post update.
 *
 * @group interactive_timeline
 */
#[Group('interactive_timeline')]
class InteractiveTimelineColorsTest extends KernelTestBase {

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
    $this->container->get('module_installer')->install(['interactive_timeline']);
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
    $config = $this->container->get('plugin.manager.block')->createInstance('interactive_timeline')->getConfiguration();
    foreach (['background' => '', 'heading_highlight' => ''] as $key => $value) {
      $this->assertSame($value, $config['data'][$key], $key);
    }
  }

  /**
   * The spec fields carry the color role, and the picker shows the palette.
   */
  public function testSpecFieldsUseThePalette(): void {
    $this->installModule();
    $section = TimelineSpec::definition()['section'];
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
        $this->assertSame($new, TimelineData::normalizeValue($section[$field], $old), "$field $old");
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
      ['county_2020/faded_purple', 'faded-purple'],
      ['bogus', 'none'],
    ] as [$value, $key]) {
      $this->assertSame($key, TimelineRenderer::backgroundKey($value), (string) $value);
    }
  }

  /**
   * The post update rewrites saved own names and leaves the rest.
   */
  public function testPostUpdate(): void {
    $this->installModule();
    $rows = [
      ['heading_highlight' => 'secondary-color-gold', 'background' => 'none'],
      ['heading_highlight' => 'secondary-color-gold', 'background' => 'white'],
      ['heading_highlight' => 'secondary-color-gold', 'background' => 'faded-purple'],
    ];
    $expected = [
      ['heading_highlight' => 'secondary-color-gold', 'background' => ''],
      ['heading_highlight' => 'secondary-color-gold', 'background' => 'color-white'],
      ['heading_highlight' => 'secondary-color-gold', 'background' => 'color-faded-purple'],
    ];
    foreach ($rows as $i => $values) {
      $settings = ['label' => 'Test ' . $i, 'label_display' => '0', 'provider' => 'interactive_timeline'];
      $settings['data'] = $values + ($this->container->get('plugin.manager.block')->createInstance('interactive_timeline')->getConfiguration()['data']);
      Block::create([
        'id' => 'mci_' . $i,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'interactive_timeline',
        'settings' => $settings,
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('interactive_timeline', 'php', 'interactive_timeline.post_update');
    $sandbox = [];
    do {
      $message = interactive_timeline_post_update_palette_colors($sandbox);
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
    interactive_timeline_post_update_palette_colors($sandbox);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings['data'][$key], "block $i $key again");
      }
    }
  }

}
