<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_heading\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The Meck Heading block prints the county heading markup.
 *
 * @group meck_heading
 */
class MeckHeadingKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'meck_colors', 'meck_component_base', 'meck_heading'];

  /**
   * Renders the block with these settings.
   */
  protected function heading(array $config): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_heading', $config);
    $build = $block->build();
    return $build ? (string) \Drupal::service('renderer')->renderInIsolation($build) : '';
  }

  /**
   * Level, classes, accent, look-like, centering and anchor.
   */
  public function testMarkup(): void {
    $html = $this->heading(['heading' => 'Preservation Resources', 'heading_level' => '2']);
    $this->assertMatchesRegularExpression('~^<h2 class="[^"]*meck-heading[^"]*meckco-heading-2[^"]*">Preservation Resources</h2>~', trim($html));

    $html = $this->heading(['heading' => 'Tours', 'heading_level' => '3', 'heading_highlight' => 'county_2020/teal', 'heading_center' => TRUE, 'anchor' => 'tours']);
    $this->assertStringContainsString('<h3', $html);
    $this->assertStringContainsString('meckco-highlight', $html);
    // A theme color gets the theme's own accent class, as on the county site.
    $this->assertStringContainsString('primary-color-teal', $html);
    $this->assertStringContainsString('meckco-heading-text-align--center', $html);
    $this->assertStringContainsString('id="tours"', $html);

    // Looks like an H2, stays an H4 in the outline.
    $html = $this->heading(['heading' => 'Small', 'heading_level' => '4', 'heading_display' => '2']);
    $this->assertStringContainsString('<h4', $html);
    $this->assertStringContainsString('meckco-heading-2', $html);
    $this->assertStringNotContainsString('meckco-heading-4', $html);

    // No text, no heading.
    $this->assertSame('', $this->heading(['heading' => '']));
  }

}
