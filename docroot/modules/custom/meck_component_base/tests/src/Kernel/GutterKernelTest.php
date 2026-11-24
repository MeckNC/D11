<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\Gutter;
use PHPUnit\Framework\Attributes\Group;

/**
 * The block wrapper gutter (1.5.4) on rendered blocks.
 *
 * @group meck_component_base
 */
#[Group('meck_component_base')]
class GutterKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block', 'meck_component_base', 'meck_component_base_gutter_test'];

  /**
   * Renders a block plugin through the block template.
   *
   * @return array
   *   [markup, #attached libraries].
   */
  protected function renderBlock(string $plugin_id): array {
    $plugin = $this->container->get('plugin.manager.block')->createInstance($plugin_id, []);
    $content = $plugin->build();
    $build = [
      '#theme' => 'block',
      '#attributes' => [],
      '#configuration' => $plugin->getConfiguration(),
      '#plugin_id' => $plugin->getPluginId(),
      '#base_plugin_id' => $plugin->getBaseId(),
      '#derivative_plugin_id' => $plugin->getDerivativeId(),
      'content' => $content,
    ];
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    return [$html, $build['#attached']['library'] ?? []];
  }

  /**
   * A component block gets the class and the library.
   */
  public function testComponentBlockGetsGutter(): void {
    [$html, $libraries] = $this->renderBlock('meck_gutter_test');
    $this->assertMatchesRegularExpression('/<div[^>]*class="[^"]*\bmeck-gutter\b[^"]*"[^>]*>\s*<section class="gtest">/', $html);
    $this->assertContains(Gutter::LIBRARY, $libraries);
  }

  /**
   * A block that sets #meck_full_bleed, and a core block, do not.
   */
  public function testFullBleedAndCoreBlocksDoNot(): void {
    foreach (['meck_gutter_test_full_bleed', 'system_powered_by_block'] as $plugin_id) {
      [$html, $libraries] = $this->renderBlock($plugin_id);
      $this->assertStringNotContainsString('meck-gutter', $html, $plugin_id);
      $this->assertNotContains(Gutter::LIBRARY, $libraries, $plugin_id);
    }
  }

  /**
   * The library is defined and points at the gutter stylesheet.
   */
  public function testLibraryDefinition(): void {
    $library = $this->container->get('library.discovery')->getLibraryByName('meck_component_base', 'gutter');
    $this->assertIsArray($library);
    $this->assertStringEndsWith('css/gutter.css', $library['css'][0]['data']);
  }

}
