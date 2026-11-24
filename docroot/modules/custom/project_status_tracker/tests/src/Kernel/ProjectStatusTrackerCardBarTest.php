<?php

declare(strict_types=1);

namespace Drupal\Tests\project_status_tracker\Kernel;

use Drupal\project_status_tracker\CardBar;
use Drupal\project_status_tracker\ProjectTrackerData;
use Drupal\project_status_tracker\ProjectTrackerSpec;
use Drupal\Component\Utility\Html;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\ComponentColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * Card top bar color picker (1.2.9, MeckNC Colors Addendum 17).
 *
 * The picker opens on today's bar color, which prints nothing new, so blocks
 * saved before 1.2.9 (no key) build exactly the same render array, ids
 * included. Another color only adds the bar variable with a same-hex
 * fallback; colors under 3:1 against the card or page background are
 * refused, the default never is.
 *
 * @group project_status_tracker
 */
#[Group('project_status_tracker')]
class ProjectStatusTrackerCardBarTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['project_status_tracker']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * The field is an accent picker that opens on today's bar color.
   */
  public function testFieldOpensOnTodaysColor(): void {
    $field = ProjectTrackerSpec::definition()['section'][CardBar::KEY];
    $this->assertSame(CardBar::DEFAULT, $field['default']);
    $this->assertSame(CardBar::DEFAULT, CardBar::value(''));
    $this->assertSame(CardBar::DEFAULT, CardBar::value(NULL));
    $this->assertSame(CardBar::DEFAULT, CardBar::value('not-a-color'));
    $this->assertArrayHasKey(CardBar::DEFAULT, ComponentColors::options('accent'));
    $this->assertNotNull(ComponentColors::hex(CardBar::DEFAULT));
  }

  /**
   * The default prints nothing; another color prints a same-hex fallback.
   */
  public function testStyle(): void {
    $this->assertSame('', CardBar::style(''));
    $this->assertSame('', CardBar::style(CardBar::DEFAULT));
    $other = CardBar::DEFAULT === 'secondary-color-logo-blue' ? 'primary-color-purple' : 'secondary-color-logo-blue';
    $style = CardBar::style($other);
    $this->assertMatchesRegularExpression('/^' . preg_quote(CardBar::CSS_VAR, '/') . ': var\(--meck-[a-z0-9-]+, #[0-9a-f]{6}\)$/', $style);
    $this->assertStringContainsString(strtolower((string) ComponentColors::hex($other)), $style);
    $this->assertSame($style, CardBar::style(ComponentColors::ref($other)), 'A palette ref saves the same color.');
  }

  /**
   * Under 3:1 is refused (naming the background); the default never is.
   */
  public function testContrast(): void {
    $this->assertNull(CardBar::error('', ''));
    $this->assertNull(CardBar::error(CardBar::DEFAULT, ''));
    $this->assertNull(CardBar::error(CardBar::DEFAULT, 'color-faded-purple'));
    $this->assertNull(CardBar::error('secondary-color-logo-blue', ''));
    foreach (['secondary-color-green', 'secondary-color-gold', 'secondary-color-blue', 'secondary-color-cool-gray'] as $low) {
      $error = CardBar::error($low, '');
      $this->assertNotNull($error, $low);
      $this->assertStringContainsString('#ffffff', (string) $error);
      $this->assertStringContainsString('3:1', (string) $error);
    }
    // The saved block (its own sample-data messages aside) gets one new
    // message for a low bar color, none for the default or a dark color.
    $data = $this->saved()['data'];
    $before = array_keys(ProjectTrackerData::validate(ProjectTrackerData::normalize($data)));
    $this->assertNotContains('section.' . CardBar::KEY, $before);
    $errors = array_keys(ProjectTrackerData::validate(ProjectTrackerData::normalize([CardBar::KEY => 'secondary-color-green'] + $data)));
    $this->assertSame(['section.' . CardBar::KEY], array_values(array_diff($errors, $before)));
    foreach ([CardBar::DEFAULT, 'secondary-color-logo-blue'] as $ok) {
      $this->assertSame($before, array_keys(ProjectTrackerData::validate(ProjectTrackerData::normalize([CardBar::KEY => $ok] + $data))), $ok);
    }
  }

  /**
   * A block saved before 1.2.9 builds the same render array as the default.
   */
  public function testSavedBlocksRenderTheSame(): void {
    $manager = \Drupal::service('plugin.manager.block');
    $config = $this->saved();
    $this->assertArrayNotHasKey(CardBar::KEY, $config['data']);
    Html::resetSeenIds();
    $old = $manager->createInstance('project_status_tracker', $config)->build();
    $config['data'][CardBar::KEY] = CardBar::DEFAULT;
    Html::resetSeenIds();
    $same = $manager->createInstance('project_status_tracker', $config)->build();
    $this->assertSame(serialize($old), serialize($same));
    $this->assertSame([''], $this->barStyles($old));
    $config['data'][CardBar::KEY] = 'secondary-color-logo-blue';
    Html::resetSeenIds();
    $other = $manager->createInstance('project_status_tracker', $config)->build();
    $this->assertSame([CardBar::style('secondary-color-logo-blue')], $this->barStyles($other));
    // Only the bar variable differs: same ids, same everything else.
    $this->assertSame(serialize($this->stripBar($old)), serialize($this->stripBar($other)));
  }

  /**
   * A block saved before 1.2.9 (tests/fixtures/saved-before-card-bar.php).
   */
  private function saved(): array {
    return require \Drupal::service('extension.list.module')->getPath('project_status_tracker') . '/tests/fixtures/saved-before-card-bar.php';
  }

  /**
   * Every bar_style prop in a render array.
   */
  private function barStyles(array $build): array {
    $out = [];
    array_walk_recursive($build, static function ($value, $key) use (&$out): void {
      if ($key === 'bar_style') {
        $out[] = $value;
      }
    });
    return $out;
  }

  /**
   * A render array without its bar_style props.
   */
  private function stripBar(array $build): array {
    foreach ($build as $key => $value) {
      if ($key === 'bar_style') {
        unset($build[$key]);
      }
      elseif (is_array($value)) {
        $build[$key] = $this->stripBar($value);
      }
    }
    return $build;
  }

}
