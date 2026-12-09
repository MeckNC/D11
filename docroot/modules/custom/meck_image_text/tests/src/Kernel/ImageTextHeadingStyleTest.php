<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_image_text\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The Image Text heading and item title styles (1.3.0).
 *
 * @group meck_image_text
 */
final class ImageTextHeadingStyleTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'meck_component_base',
    'meck_image_text',
  ];

  /**
   * Renders the block template with the given styles.
   */
  protected function renderBlock(string $heading_display, string $item_display): string {
    $build = [
      '#theme' => 'meck_image_text',
      '#heading' => 'Towns',
      '#heading_level' => '2',
      '#heading_id' => 'mit-test',
      '#heading_display' => $heading_display,
      '#item_level' => '3',
      '#item_display' => $item_display,
      '#items' => [
        [
          'side' => 'left',
          'tag' => '',
          'image' => NULL,
          'title' => 'Cornelius',
          'accent' => '',
          'paragraphs' => [],
          'buttons' => [],
        ],
      ],
    ];
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * An empty style adds no class; 1-6 and hidden add theirs.
   */
  public function testStyles(): void {
    $html = $this->renderBlock('', '');
    $this->assertStringContainsString('<h2 class="mit__heading" id="mit-test">', $html);
    $this->assertStringContainsString('<h3 class="mit__title">', $html);
    $this->assertStringNotContainsString('meckco-heading-', $html);

    $html = $this->renderBlock('4', '5');
    $this->assertStringContainsString('<h2 class="mit__heading meckco-heading-4" id="mit-test">', $html);
    $this->assertStringContainsString('<h3 class="mit__title meckco-heading-5">', $html);

    $html = $this->renderBlock('hidden', '');
    $this->assertStringContainsString('<h2 class="mit__heading visually-hidden" id="mit-test">', $html);
    $this->assertStringContainsString('<h3 class="mit__title">', $html);
  }

}
