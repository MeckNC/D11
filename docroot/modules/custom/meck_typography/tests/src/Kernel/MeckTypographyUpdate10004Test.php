<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Update 10004: Form help text #A1A1A4 -> #565C65, only when not customised.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyUpdate10004Test extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    \Drupal::moduleHandler()->loadInclude('meck_typography', 'install');
  }

  /**
   * Sets the form_help color as a 1.0.6 site (or a customised one) has it.
   */
  protected function setFormHelpColor(string $color): void {
    $this->config('meck_typography.style.form_help')->set('color', $color)->save();
  }

  /**
   * All meck_typography configs, without form_help's color.
   *
   * @return array<string, array>
   *   Raw config data keyed by config name, for "nothing else changed".
   */
  protected function snapshot(): array {
    $out = [];
    $factory = \Drupal::configFactory();
    foreach ($factory->listAll('meck_typography.') as $name) {
      $data = $factory->get($name)->getRawData();
      if ($name === 'meck_typography.style.form_help') {
        unset($data['color']);
      }
      $out[$name] = $data;
    }
    return $out;
  }

  /**
   * The new install seed is a passing palette gray (#5D594D since 1.0.10).
   */
  public function testNewInstallSeed(): void {
    $this->assertSame('#5D594D', $this->config('meck_typography.style.form_help')->get('color'));
  }

  /**
   * A 1.0.6 site with the old seed gets #565C65; nothing else changes.
   */
  public function testOldSeedIsUpdated(): void {
    $this->setFormHelpColor('#A1A1A4');
    $before = $this->snapshot();
    $message = (string) meck_typography_update_10004();
    $this->assertStringContainsString('#565C65', $message);
    $this->assertSame('#565C65', $this->config('meck_typography.style.form_help')->get('color'));
    $this->assertSame($before, $this->snapshot());
    // The tokens now carry the new color and no contrast note is left.
    $typography = $this->container->get('meck_typography.typography');
    $typography->invalidate();
    $this->assertStringContainsString('#565C65', $typography->css()['css']);
    $this->assertStringNotContainsString('Text contrast is', implode("\n", $typography->seedWarnings()));
    // Running it again changes nothing.
    $this->assertStringContainsString('left as it is', (string) meck_typography_update_10004());
    $this->assertSame('#565C65', $this->config('meck_typography.style.form_help')->get('color'));
  }

  /**
   * The old seed in lower case is the same color, so it is updated too.
   */
  public function testOldSeedLowerCaseIsUpdated(): void {
    $this->setFormHelpColor('#a1a1a4');
    meck_typography_update_10004();
    $this->assertSame('#565C65', $this->config('meck_typography.style.form_help')->get('color'));
  }

  /**
   * A customised color is kept (no-op), and so is everything else.
   */
  public function testCustomisedColorIsKept(): void {
    foreach (['#123456', '#A1A1A5', ''] as $custom) {
      $this->setFormHelpColor($custom);
      $before = $this->snapshot();
      $message = (string) meck_typography_update_10004();
      $this->assertStringContainsString('left as it is', $message);
      $this->assertSame($custom, $this->config('meck_typography.style.form_help')->get('color'));
      $this->assertSame($before, $this->snapshot());
    }
  }

  /**
   * A site that deleted the style is left alone.
   */
  public function testDeletedStyleIsLeftAlone(): void {
    $this->config('meck_typography.style.form_help')->delete();
    $message = (string) meck_typography_update_10004();
    $this->assertStringContainsString('does not exist', $message);
    $this->assertTrue($this->config('meck_typography.style.form_help')->isNew());
  }

}
