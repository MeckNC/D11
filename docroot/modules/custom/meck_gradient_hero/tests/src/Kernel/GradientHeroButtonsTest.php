<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_gradient_hero\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The Gradient Hero shows one or two buttons.
 *
 * @group meck_gradient_hero
 */
class GradientHeroButtonsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_fontawesome', 'meck_colors', 'meck_buttons', 'meck_gradient_hero'];

  /**
   * Renders the hero with the given buttons.
   */
  protected function hero(?array $button, ?array $button2): string {
    $build = [
      '#theme' => 'meck_gradient_hero',
      '#title' => 'Parks',
      '#heading_id' => 'hero-test',
      '#button' => $button,
      '#button2' => $button2,
    ];
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * No, one or two buttons, in order.
   */
  public function testButtons(): void {
    $first = ['url' => '/parks', 'label' => 'Find a park', 'external' => FALSE];
    $second = ['url' => 'https://example.com/reserve', 'label' => 'Reserve', 'external' => TRUE];

    $this->assertStringNotContainsString('meck-gradient-hero__button', $this->hero(NULL, NULL));

    $one = $this->hero($first, NULL);
    $this->assertSame(1, substr_count($one, 'meck-gradient-hero__button'));

    $two = $this->hero($first, $second);
    $this->assertSame(2, substr_count($two, 'meck-gradient-hero__button'));
    $this->assertLessThan(strpos($two, 'Reserve'), strpos($two, 'Find a park'));
    $this->assertStringContainsString('(opens external site)', $two);
    $this->assertSame(1, substr_count($two, 'meck-gradient-hero__actions'));

    // A second button alone still shows.
    $this->assertSame(1, substr_count($this->hero(NULL, $second), 'meck-gradient-hero__button'));
  }

}
