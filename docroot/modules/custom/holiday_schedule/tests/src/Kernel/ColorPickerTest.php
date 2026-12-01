<?php

declare(strict_types=1);

namespace Drupal\Tests\holiday_schedule\Kernel;

use Drupal\block\Entity\Block;
use Drupal\holiday_schedule\HolidayScheduleData;
use Drupal\holiday_schedule\HolidayScheduleRenderer;
use Drupal\holiday_schedule\HolidayScheduleSpec;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Color settings on the Meck color picker (1.1.0).
 *
 * @group holiday_schedule
 */
#[Group('holiday_schedule')]
class ColorPickerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'filter'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'filter']);
    \Drupal::service('module_installer')->install(['holiday_schedule']);
    $this->container = \Drupal::getContainer();
    \Drupal::service('theme_installer')->install(['stark']);
  }

  /**
   * The spec: picker fields offering only the colors offered before.
   */
  public function testSpec(): void {
    $section = HolidayScheduleSpec::definition()['section'];
    $this->assertSame('background', $section['background']['color_role']);
    $this->assertFalse($section['background']['color_open']);
    $this->assertSame(['color-faded-purple', 'color-white'], $section['background']['color_names']);
    $this->assertSame('color-faded-purple', $section['background']['default']);
    $this->assertSame('highlight', $section['heading_highlight']['color_role']);
  }

  /**
   * Older short names read as theme names; the markup is unchanged.
   */
  public function testOldValuesRenderAsBefore(): void {
    foreach (['faded-purple' => 'faded-purple', 'white' => 'white', 'none' => 'none', 'color-white' => 'white', '' => 'none'] as $saved => $modifier) {
      $section = HolidayScheduleData::normalize(['background' => $saved]);
      $this->assertSame($modifier, HolidayScheduleRenderer::backgroundModifier((string) $section['background']), "Saved \"$saved\"");
    }
    $this->assertSame('color-faded-purple', HolidayScheduleData::normalize(['background' => 'faded-purple'])['background']);
    $this->assertSame('', HolidayScheduleData::normalize(['background' => 'none'])['background']);
  }

  /**
   * The update rewrites saved short names in placed blocks.
   */
  public function testPostUpdate(): void {
    $block = Block::create([
      'id' => 'hol_test',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'holiday_schedule',
      'settings' => ['id' => 'holiday_schedule', 'label' => 'Holidays', 'provider' => 'holiday_schedule', 'data' => ['background' => 'white', 'heading_highlight' => 'primary-color-teal']],
    ]);
    $block->save();
    $none = Block::create([
      'id' => 'hol_none',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'holiday_schedule',
      'settings' => ['id' => 'holiday_schedule', 'label' => 'Holidays', 'provider' => 'holiday_schedule', 'data' => ['background' => 'none']],
    ]);
    $none->save();
    require_once dirname(__DIR__, 3) . '/holiday_schedule.post_update.php';
    $sandbox = [];
    do {
      holiday_schedule_post_update_meck_color_picker($sandbox);
    } while (isset($sandbox['#finished']) && $sandbox['#finished'] < 1);
    $data = Block::load('hol_test')->getPlugin()->getConfiguration()['data'];
    $this->assertSame('color-white', $data['background']);
    $this->assertSame('primary-color-teal', $data['heading_highlight']);
    $this->assertSame('', Block::load('hol_none')->getPlugin()->getConfiguration()['data']['background']);
  }

}
