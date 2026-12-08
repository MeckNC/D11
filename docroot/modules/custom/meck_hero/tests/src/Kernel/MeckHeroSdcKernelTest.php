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

  /**
   * 1.3.0: the "beside" photo placement adds its class, only with a photo.
   */
  public function testBesidePhotoPlacement(): void {
    $build = [
      '#theme' => 'meck_hero',
      '#title' => 'Explore the parks',
      '#layout' => 'beside',
      '#image' => ['src' => '/photo.jpg', 'alt' => 'A trail', 'width' => 1200, 'height' => 900],
      '#focus' => '40% 60%',
    ];
    $renderer = $this->container->get('renderer');
    $html = (string) $renderer->renderInIsolation($build);
    $this->assertMatchesRegularExpression('/<section[^>]*class="[^"]*meck-hero--beside/', $html);
    $this->assertStringContainsString('object-position: 40% 60%', $html);

    $behind = ['#layout' => 'background'] + $build;
    $this->assertStringNotContainsString('meck-hero--beside', (string) $renderer->renderInIsolation($behind));

    $no_photo = ['#image' => NULL] + $build;
    $this->assertStringNotContainsString('meck-hero--beside', (string) $renderer->renderInIsolation($no_photo));
  }

}
