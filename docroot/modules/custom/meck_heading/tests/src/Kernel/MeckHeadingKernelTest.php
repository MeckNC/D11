<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_heading\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The Meck Heading block prints the county heading design.
 *
 * @group meck_heading
 */
class MeckHeadingKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'meck_colors', 'meck_component_base', 'meck_heading'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['meck_colors']);
  }

  /**
   * Renders the block with these settings.
   */
  protected function heading(array $config): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_heading', $config);
    $build = $block->build();
    return $build ? (string) \Drupal::service('renderer')->renderInIsolation($build) : '';
  }

  /**
   * Level, look, accent bar from the palette, centering and anchor.
   */
  public function testMarkup(): void {
    // Defaults: H2 with the county's orange bar, as a palette token.
    $html = $this->heading(['heading' => 'Preservation Resources']);
    $this->assertStringContainsString('<h2', $html);
    $this->assertStringContainsString('meck-heading meck-heading--h2 meck-heading--bar', $html);
    $this->assertStringContainsString('--meck-heading-bar: var(--meck-', $html);
    $this->assertStringContainsString('>Preservation Resources</h2>', $html);

    // Another picker color, centered, with an anchor.
    $html = $this->heading(['heading' => 'Tours', 'heading_level' => '3', 'accent' => 'county_2027/teal', 'heading_center' => TRUE, 'anchor' => 'tours']);
    $this->assertStringContainsString('<h3', $html);
    $this->assertStringContainsString('meck-heading--center', $html);
    $this->assertStringContainsString('--meck-heading-bar: var(--meck-county-2027-teal)', $html);
    $this->assertStringContainsString('id="tours"', $html);

    // No accent bar; looks like an H2, stays an H4.
    $html = $this->heading(['heading' => 'Small', 'heading_level' => '4', 'heading_display' => '2', 'accent' => '']);
    $this->assertStringContainsString('<h4', $html);
    $this->assertStringContainsString('meck-heading--h2', $html);
    $this->assertStringNotContainsString('meck-heading--bar', $html);
    $this->assertStringNotContainsString('style=', $html);

    // A heading color, with and without the bar.
    $html = $this->heading(['heading' => 'Blue', 'text_color' => 'county_2027/teal', 'accent' => '']);
    $this->assertStringContainsString('style="--meck-heading-color: var(--meck-county-2027-teal)"', $html);
    $html = $this->heading(['heading' => 'Both', 'text_color' => 'county_2027/teal']);
    $this->assertStringContainsString('--meck-heading-bar: var(--meck-', $html);
    $this->assertStringContainsString('--meck-heading-color: var(--meck-county-2027-teal)', $html);
    $this->assertStringNotContainsString('--meck-heading-color', $this->heading(['heading' => 'X', 'text_color' => 'red; color:x']));

    // A value that is not a palette ref is never printed.
    $html = $this->heading(['heading' => 'X', 'accent' => 'red; background:url(x)']);
    $this->assertStringNotContainsString('url(x)', $html);

    // No text, no heading.
    $this->assertSame('', $this->heading(['heading' => '']));
  }

}
