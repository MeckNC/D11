<?php

declare(strict_types=1);

namespace Drupal\Tests\due_date_reminder\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_colors\Entity\MeckColor;
use Drupal\meck_component_base\ComponentColors;
use Drupal\due_date_reminder\DueDateSpec;
use Drupal\due_date_reminder\DueDateData;
use Drupal\due_date_reminder\DueDateRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Due Date Reminder: MeckNC Colors defaults, picker and saved-value update.
 *
 * Installs the module fresh (as after an IDE reset) and checks every
 * component color default, the palette it depends on, the read-time
 * mapping and the post update.
 *
 * @group due_date_reminder
 */
#[Group('due_date_reminder')]
class DueDateReminderColorsTest extends KernelTestBase {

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
    $this->container->get('module_installer')->install(['due_date_reminder']);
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
    $config = $this->container->get('plugin.manager.block')->createInstance('due_date_reminder')->getConfiguration();
    foreach (['color' => 'primary-color-purple', 'button_color' => '', 'background' => '', 'heading_highlight' => ''] as $key => $value) {
      $this->assertSame($value, $config['data'][$key], $key);
    }
  }

  /**
   * The spec fields carry the color role, and the picker shows the palette.
   */
  public function testSpecFieldsUseThePalette(): void {
    $this->installModule();
    $section = DueDateSpec::definition()['section'];
    foreach ([
      'color' => 'accent',
      'button_color' => 'button',
      'background' => 'background',
      'heading_highlight' => 'highlight',
    ] as $field => $role) {
      $this->assertSame($role, $section[$field]['color_role'] ?? NULL, $field);
      $this->assertSame('select', $section[$field]['type'], $field);
      $element = ComponentColors::specElement($section[$field], $section[$field]['default'] ?? '');
      $this->assertSame('meck_color_picker', $element['#type'] ?? NULL, $field);
      $this->assertFalse($element['#shades'], $field);
    }
    foreach (['color' => ['county_2020/purple', 'county_2020/logo_blue', 'county_2020/teal']] as $field => $refs) {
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
    foreach ([
      'color' => [
        ['purple', 'primary-color-purple'],
        ['logo-blue', 'secondary-color-logo-blue'],
        ['teal', 'primary-color-teal'],
      ],
    ] as $field => $pairs) {
      foreach ($pairs as [$old, $new]) {
        $this->assertSame($new, DueDateData::normalizeValue($section[$field], $old), "$field $old");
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
      ['primary-color-purple', 'purple'],
      ['logo-blue', 'logo-blue'],
      ['secondary-color-logo-blue', 'logo-blue'],
      ['county_2020/teal', 'teal'],
      ['bogus', 'purple'],
    ] as [$value, $key]) {
      $this->assertSame($key, DueDateRenderer::accentKey($value), (string) $value);
    }
  }

  /**
   * The post update rewrites saved own names and leaves the rest.
   */
  public function testPostUpdate(): void {
    $this->installModule();
    $rows = [
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'purple',
      ],
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'logo-blue',
      ],
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'teal',
      ],
    ];
    $expected = [
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'primary-color-purple',
      ],
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'secondary-color-logo-blue',
      ],
      [
        'button_color' => 'secondary-color-gold',
        'background' => 'color-overlay-gray',
        'heading_highlight' => 'text-color-black',
        'color' => 'primary-color-teal',
      ],
    ];
    foreach ($rows as $i => $values) {
      $settings = ['label' => 'Test ' . $i, 'label_display' => '0', 'provider' => 'due_date_reminder'];
      $settings['data'] = $values + ($this->container->get('plugin.manager.block')->createInstance('due_date_reminder')->getConfiguration()['data']);
      Block::create([
        'id' => 'mci_' . $i,
        'theme' => 'stark',
        'region' => 'content',
        'plugin' => 'due_date_reminder',
        'settings' => $settings,
      ])->save();
    }
    $this->container->get('module_handler')->loadInclude('due_date_reminder', 'php', 'due_date_reminder.post_update');
    $sandbox = [];
    do {
      $message = due_date_reminder_post_update_palette_colors($sandbox);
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
    due_date_reminder_post_update_palette_colors($sandbox);
    foreach ($expected as $i => $values) {
      $settings = Block::load('mci_' . $i)->get('settings');
      foreach ($values as $key => $value) {
        $this->assertSame($value, $settings['data'][$key], "block $i $key again");
      }
    }
  }

}
