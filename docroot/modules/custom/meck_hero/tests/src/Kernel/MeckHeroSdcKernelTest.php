<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * The meck_hero theme hook renders through the meck_hero SDC.
 *
 * @group meck_hero
 */
final class MeckHeroSdcKernelTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'file', 'image', 'media', 'field', 'meck_component_base', 'meck_hero'];

  public function testRendersThroughTheComponent(): void {
    $this->assertTrue($this->container->get('plugin.manager.sdc')->hasDefinition('meck_hero:meck_hero'));
    $build = [
      '#theme' => 'meck_hero',
      '#title' => 'Explore the parks',
      '#paragraphs' => ['Trails, pools and nature centers.'],
      '#buttons' => [['text' => 'Find a park', 'url' => '/park-search', 'style' => 'secondary']],
      '#attributes' => ['class' => ['extra-class'], 'id' => 'hero-1'],
    ];
    $html = (string) $this->container->get('renderer')->renderInIsolation($build);
    $this->assertStringContainsString('Explore the parks', $html);
    $this->assertStringContainsString('Find a park', $html);
    // The block's own attributes still reach the section.
    $this->assertMatchesRegularExpression('/<section[^>]*id="hero-1"/', $html);
    $this->assertMatchesRegularExpression('/<section[^>]*class="[^"]*extra-class[^"]*meck-hero--no-image|<section[^>]*class="[^"]*meck-hero[^"]*extra-class/', $html);
  }

}
