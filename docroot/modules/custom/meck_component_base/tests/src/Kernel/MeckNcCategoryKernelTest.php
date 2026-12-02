<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_component_base\Kernel;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\KernelTests\KernelTestBase;

/**
 * Meck block categories show as one "MeckNC Components" category.
 *
 * @group meck_component_base
 */
class MeckNcCategoryKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base'];

  /**
   * The three old Meck categories become MeckNC Components; others stay.
   */
  public function testCategories(): void {
    $definitions = [
      'a' => ['category' => new TranslatableMarkup('Mecklenburg Components')],
      'b' => ['category' => new TranslatableMarkup('Meck Components')],
      'c' => ['category' => new TranslatableMarkup('Meck')],
      'd' => ['category' => 'meck components'],
      'e' => ['category' => new TranslatableMarkup('Meck sections')],
      'f' => ['category' => new TranslatableMarkup('AQ Widgets')],
      'g' => [],
    ];
    meck_component_base_block_alter($definitions);
    foreach (['a', 'b', 'c', 'd'] as $id) {
      $this->assertSame('MeckNC Components', (string) $definitions[$id]['category'], $id);
    }
    $this->assertSame('Meck sections', (string) $definitions['e']['category']);
    $this->assertSame('AQ Widgets', (string) $definitions['f']['category']);
    $this->assertArrayNotHasKey('category', $definitions['g']);
  }

  /**
   * Real block definitions carry the new category.
   */
  public function testBlockManager(): void {
    $categories = array_map(fn($d) => (string) ($d['category'] ?? ''), \Drupal::service('plugin.manager.block')->getDefinitions());
    $this->assertNotContains('Mecklenburg Components', $categories);
    $this->assertNotContains('Meck Components', $categories);
  }

  /**
   * Old listings, core and contrib views stay out of Layout Builder's chooser.
   */
  public function testModerationDashboardHidden(): void {
    $definitions = [
      'views_block:moderation_dashboard-block_1' => [],
      'views_block:moderation_dashboard_recent_changes-block_1' => [],
      'views_block:content_moderation_dashboard_in_review-block_1' => [],
      'views_block:news_listing-block_1' => [],
      'views_block:who_s_online-who_s_online_block' => [],
      'views_block:editoria11y_results-block_1' => [],
      'views_block:my_new_view-block_1' => [],
      'meck_news_listing' => [],
    ];
    meck_component_base_plugin_filter_block__layout_builder_alter($definitions, []);
    $this->assertSame(['views_block:my_new_view-block_1', 'meck_news_listing'], array_keys($definitions));
  }

  /**
   * AQ Widgets blocks are hidden off the Air Quality site, by category and
   * provider.
   */
  public function testAqHidden(): void {
    $make = fn() => [
      'meck_air_quality' => ['provider' => 'meck_air_quality', 'category' => new TranslatableMarkup('AQ Widgets')],
      'meck_aq_current' => ['provider' => 'meck_aq_data_widgets'],
      'other_aq' => ['provider' => 'x', 'category' => 'AQ Widgets'],
      'keep' => ['provider' => 'system', 'category' => 'MeckNC Components'],
    ];
    foreach (['parks-mecklenburgmeostage.prod.acquia-sites.com' => ['keep'], 'airquality.mecknc.gov' => ['meck_air_quality', 'meck_aq_current', 'other_aq', 'keep']] as $host => $expected) {
      \Drupal::requestStack()->push(\Symfony\Component\HttpFoundation\Request::create("https://$host/"));
      $definitions = $make();
      meck_component_base_hide_aq_blocks($definitions);
      \Drupal::requestStack()->pop();
      $this->assertSame($expected, array_keys($definitions), $host);
    }
  }

}
