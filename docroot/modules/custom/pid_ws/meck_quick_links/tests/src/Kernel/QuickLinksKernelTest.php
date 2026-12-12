<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_quick_links\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_quick_links\QuickLinksColors;
use Drupal\meck_quick_links\QuickLinksData;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, render, columns, trim style, Browse all toggle, palette hex.
 *
 * @group meck_quick_links
 */
#[Group('meck_quick_links')]
class QuickLinksKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_quick_links']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderBlock(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_quick_links', ['data' => $data]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * The v16 "Find a Department" tiles.
   */
  protected function tiles(int $n = 12): array {
    $tiles = [];
    for ($i = 1; $i <= $n; $i++) {
      $tiles[] = ['label' => "Department $i", 'link' => $i % 2 ? "https://d$i.mecknc.gov/" : "/node/$i"];
    }
    return $tiles;
  }

  /**
   * Install: dependencies, version, palette hex values, block + component.
   */
  public function testInstall(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_component_base'));
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_quick_links');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.0.2', '>='), 'Version ' . $info['version'] . ' is at least 1.0.2.');
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $base = array_values(preg_grep('/^meck_component_base:meck_component_base \\(>=[0-9.]+\\)$/', $info['dependencies']));
    $this->assertCount(1, $base, 'Depends on meck_component_base with a minimum version.');
    $this->assertTrue(version_compare(preg_replace('/^.*>=([0-9.]+)\\)$/', '$1', $base[0]), '1.4.2', '>='), 'meck_component_base minimum is at least 1.4.2.');
    $palette = \Drupal::service('meck_colors.palette');
    foreach (QuickLinksColors::PALETTE_HEX as $ref => $hex) {
      $live = $palette->hex($ref);
      if ($live !== NULL) {
        $this->assertSame($hex, strtolower($live), $ref);
      }
    }
    $this->assertNotNull($palette->hex(QuickLinksColors::DEFAULT_TRIM));
    $this->assertTrue(\Drupal::service('plugin.manager.block')->hasDefinition('meck_quick_links'));
    $this->assertArrayHasKey('meck_quick_links:quick-links', \Drupal::service('plugin.manager.sdc')->getDefinitions());
    // Every picker color passes against the tile with the live palette too.
    foreach (QuickLinksColors::refs() as $ref) {
      $this->assertGreaterThanOrEqual(3.0, QuickLinksColors::ratio((string) QuickLinksColors::hex($ref), QuickLinksColors::TILE), $ref);
    }
  }

  /**
   * Heading level, intro, whole-tile links in order, new-tab text, button.
   */
  public function testRender(): void {
    $html = $this->renderBlock([
      'heading' => 'Find a Department',
      'heading_level' => '3',
      'intro' => 'Go straight to the County department or office you need.',
      'tiles' => $this->tiles(),
      'browse_label' => 'Browse all departments',
      'browse_link' => 'https://www.mecknc.gov/Departments',
    ]);
    $this->assertMatchesRegularExpression('#<section class="meck-quick-links meck-quick-links--cols-auto meck-quick-links--row-3" id="([^"]+)" aria-labelledby="\1-h"#', $html);
    $this->assertMatchesRegularExpression('#<h3 id="[^"]+-h" class="meck-quick-links__heading">Find a Department</h3>#', $html);
    $this->assertStringContainsString('<p class="meck-quick-links__intro">Go straight to the County department or office you need.</p>', $html);
    $this->assertSame(12, substr_count($html, 'class="meck-quick-links__tile"'));
    $this->assertSame(12, substr_count($html, 'aria-hidden="true" focusable="false"'));
    preg_match_all('#class="meck-quick-links__tile" href="([^"]+)"#', $html, $m);
    $this->assertSame('https://d1.mecknc.gov/', $m[1][0]);
    $this->assertSame('/node/2', $m[1][1]);
    $this->assertStringContainsString('href="https://d1.mecknc.gov/" target="_blank" rel="noopener"', $html);
    $this->assertStringContainsString('Department 1<span class="visually-hidden"> (opens in a new tab)</span>', $html);
    $this->assertStringContainsString('class="meck-quick-links__button meck-button meck-button--white meck-button--teal meck-button--phone-full" href="https://www.mecknc.gov/Departments"', $html);
    $this->assertStringContainsString('role="list"', $html);
    // Default trim: no inline style.
    $this->assertStringNotContainsString('style="', $html);
    $this->assertStringNotContainsString('meckco-heading-', $html);
    // 1.2.0: a heading style adds its class; hidden is screen reader only.
    $html = $this->renderBlock([
      'heading' => 'Find a Department',
      'heading_level' => '3',
      'heading_display' => '5',
      'tiles' => $this->tiles(),
    ]);
    $this->assertMatchesRegularExpression('#<h3 id="[^"]+-h" class="meck-quick-links__heading meckco-heading-5">Find a Department</h3>#', $html);
    $html = $this->renderBlock([
      'heading' => 'Find a Department',
      'heading_display' => 'hidden',
      'tiles' => $this->tiles(),
    ]);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-h" class="meck-quick-links__heading visually-hidden">#', $html);
    $this->assertSame('', QuickLinksData::normalize(['heading_display' => 'big'])['heading_display']);
  }

  /**
   * Columns class; trim style; failing or non-palette trim falls back.
   */
  public function testColumnsAndTrim(): void {
    foreach (['1', '2', '3', '4', 'auto'] as $c) {
      $html = $this->renderBlock(['tiles' => $this->tiles(6), 'columns' => $c, 'browse_enabled' => FALSE]);
      $this->assertStringContainsString('meck-quick-links--cols-' . $c . ' ', $html);
      $this->assertStringContainsString('data-columns="' . $c . '"', $html);
    }
    // 1.3.1 (#988): no lone tile on the last row: 7 tiles in 3 columns (or
    // automatic) become 4 + 3, and 4 tiles in 3 columns 2 + 2.
    foreach (['3', 'auto'] as $c) {
      $html = $this->renderBlock(['tiles' => $this->tiles(7), 'columns' => $c, 'browse_enabled' => FALSE]);
      $this->assertStringContainsString('meck-quick-links--cols-4 meck-quick-links--row-4', $html);
    }
    $html = $this->renderBlock(['tiles' => $this->tiles(4), 'columns' => '3', 'browse_enabled' => FALSE]);
    $this->assertStringContainsString('meck-quick-links--cols-2 meck-quick-links--row-2', $html);
    $html = $this->renderBlock(['tiles' => $this->tiles(2), 'trim_color' => 'park_and_rec/light_orange_darker']);
    $this->assertStringContainsString('style="--mql-trim: var(--meck-park-and-rec-light-orange-darker, #bf472d)"', $html);
    foreach (['county_2020/white', '#ff00ff', 'x/y'] as $bad) {
      $html = $this->renderBlock(['tiles' => $this->tiles(2), 'trim_color' => $bad]);
      $this->assertStringNotContainsString('style="', $html, $bad);
      $this->assertStringNotContainsString('#ff00ff', $html);
    }
  }

  /**
   * Browse all: hidden entirely when off; hidden when incomplete.
   */
  public function testBrowseToggle(): void {
    $base = ['tiles' => $this->tiles(2), 'browse_label' => 'Browse all', 'browse_link' => '/all'];
    $this->assertStringContainsString('meck-quick-links__browse', $this->renderBlock($base));
    $off = $this->renderBlock(['browse_enabled' => FALSE] + $base);
    $this->assertStringNotContainsString('meck-quick-links__browse', $off);
    $this->assertStringNotContainsString('Browse all', $off);
    $this->assertStringNotContainsString('meck-quick-links__browse', $this->renderBlock(['browse_link' => ''] + $base));
    $this->assertStringNotContainsString('meck-quick-links__browse', $this->renderBlock(['browse_link' => 'javascript:x()'] + $base));
  }

  /**
   * No heading: a plain div, no aria-labelledby; nothing at all when empty.
   */
  public function testNoHeadingAndEmpty(): void {
    $html = $this->renderBlock(['tiles' => $this->tiles(2), 'browse_enabled' => FALSE]);
    $this->assertMatchesRegularExpression('#^\s*<div class="meck-quick-links#', $html);
    $this->assertStringNotContainsString('aria-labelledby', $html);
    $this->assertSame('', trim($this->renderBlock(['browse_enabled' => FALSE])));
    // Unsafe tile links never render.
    $html = $this->renderBlock([
      'tiles' => [
        ['label' => 'Bad', 'link' => 'javascript:alert(1)'],
        ['label' => 'Good', 'link' => '/ok'],
      ],
      'browse_enabled' => FALSE,
    ]);
    $this->assertStringNotContainsString('javascript:', $html);
    $this->assertSame(1, substr_count($html, 'class="meck-quick-links__tile"'));
  }

  /**
   * The block form: how-to, tile table with spare rows, picker, toggle.
   */
  public function testForm(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_quick_links', ['data' => ['tiles' => $this->tiles(3)]]);
    $form_state = new FormState();
    $form = $block->blockForm([], $form_state);
    $this->assertCount(5, array_filter(array_keys($form['tiles']['wrap']['list']), 'is_int'));
    $this->assertSame('Add another tile', (string) $form['tiles']['wrap']['add']['#value']);
    $this->assertSame('2', $form['text']['heading_level']['#default_value']);
    $this->assertSame('auto', $form['look']['columns']['#default_value']);
    $this->assertTrue($form['browse']['browse_enabled']['#default_value']);
    $this->assertNotContains('county_2020/white', $form['look']['trim_color']['#refs'] ?? array_keys($form['look']['trim_color']['#options']));
  }

}
