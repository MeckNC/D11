<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_component_base\Controller\RobotsTxtController;
use Drupal\meck_component_base\Sitemap;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;

/**
 * Public content types in the XML sitemap; robots.txt names it (1.6.7).
 */
#[Group('meck_component_base')]
class SitemapKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'node', 'field', 'text', 'filter', 'path_alias', 'simple_sitemap', 'meck_component_base'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('path_alias');
    $this->installSchema('simple_sitemap', ['simple_sitemap', 'simple_sitemap_entity_overrides']);
    $this->installEntitySchema('simple_sitemap');
    $this->installEntitySchema('simple_sitemap_type');
    $this->installConfig(['system', 'node', 'simple_sitemap']);
    foreach (['meck_page', 'meck_news', 'meck_park', 'page'] as $type) {
      NodeType::create(['type' => $type, 'name' => $type])->save();
    }
  }

  /**
   * Settings are set once; running again changes nothing.
   */
  public function testApply(): void {
    $first = Sitemap::apply();
    $this->assertStringContainsString('meck_page, meck_news, meck_park set', $first);
    $config = $this->config('simple_sitemap.bundle_settings.default.node.meck_news');
    $this->assertTrue((bool) $config->get('index'));
    $this->assertSame('0.5', (string) $config->get('priority'));
    $this->assertSame('weekly', $config->get('changefreq'));
    $this->assertFalse((bool) $config->get('include_images'));
    // Legacy and utility types are left out.
    $this->assertNull($this->config('simple_sitemap.bundle_settings.default.node.page')->get('index'));
    $second = Sitemap::apply();
    $this->assertStringContainsString('nothing set; already set: meck_page, meck_news, meck_park', $second);
  }

  /**
   * robots.txt keeps the rules and adds this site's sitemap.
   */
  public function testRobots(): void {
    $body = (string) (new RobotsTxtController())->content()->getContent();
    $this->assertStringContainsString("User-agent: *\nDisallow: /admin/", $body);
    $this->assertStringContainsString("\nDisallow: /search?\n", $body);
    $this->assertMatchesRegularExpression('#\nSitemap: https?://[^/\s]+/sitemap\.xml\n$#', $body);
  }

}
