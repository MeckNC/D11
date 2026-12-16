<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_gradient_hero\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_gradient_hero\Plugin\Block\GradientHeroBlock;

/**
 * The Gradient Hero heading style (1.8.0).
 *
 * @group meck_gradient_hero
 */
class GradientHeroHeadingStyleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'meck_fontawesome',
    'meck_colors',
    'meck_buttons',
    'meck_gradient_hero',
  ];

  /**
   * Renders the hero heading with the given level and style.
   */
  protected function hero(string $level, ?string $display): string {
    $build = [
      '#theme' => 'meck_gradient_hero',
      '#title' => 'Parks',
      '#heading_id' => 'hero-test',
      '#heading_level' => $level,
    ];
    if ($display !== NULL) {
      $build['#heading_display'] = $display;
    }
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * An empty style adds no class; 1-6 and hidden add theirs.
   */
  public function testHeadingStyle(): void {
    $this->assertStringContainsString('<h2 class="meck-gradient-hero__title" id="hero-test">', $this->hero('2', NULL));
    $this->assertStringContainsString('<h2 class="meck-gradient-hero__title" id="hero-test">', $this->hero('2', ''));
    $this->assertStringContainsString('<h3 class="meck-gradient-hero__title meckco-heading-1" id="hero-test">', $this->hero('3', '1'));
    $this->assertStringContainsString('<h2 class="meck-gradient-hero__title visually-hidden" id="hero-test">', $this->hero('2', 'hidden'));
    $this->assertStringContainsString('<h1 class="meck-gradient-hero__title" id="hero-test">', $this->hero('1', ''));
  }

  /**
   * Saved values are cleaned.
   */
  public function testValues(): void {
    $this->assertSame('1', GradientHeroBlock::headingLevel('h1'));
    $this->assertSame('2', GradientHeroBlock::headingLevel('7'));
    $this->assertSame('', GradientHeroBlock::headingDisplay('bogus'));
    $this->assertSame('hidden', GradientHeroBlock::headingDisplay('hidden'));
    $this->assertSame('4', GradientHeroBlock::headingDisplay('4'));
  }

  /**
   * The component has no empty choice (Drupal Canvas rejects those).
   */
  public function testNoEmptyChoice(): void {
    $definition = \Drupal::service('plugin.manager.sdc')->getDefinition('meck_gradient_hero:meck_gradient_hero');
    foreach ($definition['props']['properties'] as $name => $prop) {
      $this->assertNotContains('', $prop['enum'] ?? [], "$name has no empty choice.");
    }
  }

}
