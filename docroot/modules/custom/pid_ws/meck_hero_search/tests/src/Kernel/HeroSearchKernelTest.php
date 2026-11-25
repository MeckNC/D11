<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_hero_search\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_hero_search\HeroColors;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, render, suggestions that are never shown, palette hex.
 *
 * @group meck_hero_search
 */
#[Group('meck_hero_search')]
class HeroSearchKernelTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_hero_search']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderHero(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => $data + ['pills_site' => FALSE]]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Install: dependencies, version, and the installed palette hex values.
   */
  public function testInstall(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_component_base'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_keys'));
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_hero_search');
    $this->assertSame('1.5.1', $info['version']);
    $this->assertContains('meck_keys:meck_keys (>=1.0.0)', $info['dependencies']);
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_component_base:meck_component_base (>=1.5.7)', $info['dependencies']);
    // The fallback table equals the installed palette (every ref).
    $palette = \Drupal::service('meck_colors.palette');
    foreach (HeroColors::PALETTE_HEX as $ref => $hex) {
      $live = $palette->hex($ref);
      if ($live !== NULL) {
        $this->assertSame($hex, strtolower($live), $ref);
      }
    }
    foreach (HeroColors::DEFAULTS as $ref) {
      if ($ref !== '') {
        $this->assertNotNull($palette->hex($ref), $ref);
      }
    }
  }

  /**
   * The form is a real GET search form with a visible label; pills link to it.
   */
  public function testRender(): void {
    $html = $this->renderHero([
      'pills' => [
        ['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes'],
        ['label' => 'Recycling', 'type' => 'link', 'link' => 'https://wipeoutwaste.mecknc.gov/'],
      ],
    ]);
    $this->assertMatchesRegularExpression('#<form[^>]+role="search"[^>]+action="/search"[^>]+method="get"#', $html);
    $this->assertMatchesRegularExpression('#<label class="meck-hero-search__label" for="([^"]+)-q">Search mecknc.gov</label>#', $html);
    $this->assertMatchesRegularExpression('#<input[^>]+type="search"[^>]+name="keyword"#', $html);
    $this->assertStringContainsString('<h1 ', $html);
    $this->assertMatchesRegularExpression('#<nav class="meck-hero-search__popular" aria-labelledby="[^"]+-p">#', $html);
    $this->assertStringContainsString('<h2 id=', $html);
    $this->assertStringContainsString('href="/search?keyword=pay%20taxes"', $html);
    $this->assertStringContainsString('href="https://wipeoutwaste.mecknc.gov/"', $html);
    $this->assertStringContainsString('(opens in a new tab)', $html);
    $this->assertStringNotContainsString('style="', $html, 'Default colors print no inline style.');
    // Editable path, parameter and heading levels.
    $html = $this->renderHero([
      'search_path' => '/find',
      'search_param' => 'q',
      'heading_level' => '2',
      'pills_heading_level' => '3',
      'pills' => [['label' => 'Jobs', 'term' => 'jobs']],
    ]);
    $this->assertStringContainsString('action="/find"', $html);
    $this->assertStringContainsString('name="q"', $html);
    $this->assertStringContainsString('href="/find?q=jobs"', $html);
    $this->assertStringContainsString('<h2 id=', $html);
    $this->assertStringContainsString('<h3 id=', $html);
    // No pills: no nav at all.
    $this->assertStringNotContainsString('<nav', $this->renderHero([]));
    // A palette pick prints its token.
    $html = $this->renderHero(['bg_color' => 'county_2027/county_dark_blue', 'button_color' => 'county_2020/white']);
    $this->assertStringContainsString('--mhs-bg: var(--meck-county-2027-county-dark-blue, #213f7d)', $html);
    $this->assertStringContainsString('--mhs-text: var(--meck-county-2020-white, #ffffff)', $html);
    $this->assertStringContainsString('--mhs-btn-text: var(--meck-county-2020-black, #333333)', $html);
  }

  /**
   * A pending suggestion is never rendered; only approved pills are.
   */
  public function testSuggestionsNeverShown(): void {
    $store = \Drupal::service('meck_hero_search.suggestion_store');
    $this->assertSame(2, $store->add([
      ['term' => 'Unapproved sentinel', 'count' => 999],
      ['term' => 'trash pickup', 'count' => 5],
    ], 'import'));
    $this->assertCount(2, $store->pending());
    $html = $this->renderHero(['pills' => [['label' => 'Jobs', 'term' => 'jobs']]]);
    $this->assertStringNotContainsString('Unapproved sentinel', $html);
    $this->assertStringNotContainsString('trash pickup', $html);
    // Dismissed stays dismissed when imported again; counts refresh only.
    $store->dismiss(['unapproved sentinel']);
    $this->assertSame(0, $store->add([['term' => 'unapproved   SENTINEL', 'count' => 1500]], 'import'));
    $all = $store->all();
    $this->assertSame('dismissed', $all['unapproved sentinel']['status']);
    $this->assertSame(1500, $all['unapproved sentinel']['count']);
    $this->assertCount(1, $store->pending());
    // No source is connected in 1.0.0: refresh adds nothing.
    $sources = \Drupal::service('meck_hero_search.suggestion_sources');
    $this->assertFalse($sources->anyAvailable());
    $this->assertSame([], $sources->refresh());
    $this->assertSame(['ga4', 'searchstax'], array_keys($sources->all()));
  }

  /**
   * Feature card: optional, heading level, tag and button; off by default.
   */
  public function testCard(): void {
    $this->assertStringNotContainsString('meck-hero-search__card', $this->renderHero([]));
    $html = $this->renderHero([
      'card_enabled' => TRUE,
      'card_tag' => 'Deadline: Friday, Nov. 20',
      'card_heading' => 'HOMES: Apply by Nov. 20',
      'card_heading_level' => '3',
      'card_body' => 'Up to $650.',
      'card_button_text' => 'Apply now',
      'card_button_link' => '/node/1',
      'card_button_color' => 'county_2020/teal',
    ]);
    $this->assertStringContainsString('meck-hero-search--card', $html);
    $this->assertMatchesRegularExpression('#<h3 id="[^"]+-c" class="meck-hero-search__card-heading">HOMES: Apply by Nov. 20</h3>#', $html);
    $this->assertStringContainsString('Deadline: Friday, Nov. 20', $html);
    $this->assertStringContainsString('href="/node/1"', $html);
    $this->assertStringContainsString('--mhs-cbtn: var(--meck-county-2020-teal, #00768a)', $html);
    // Card on but no heading: not shown.
    $this->assertStringNotContainsString('meck-hero-search__card"', $this->renderHero(['card_enabled' => TRUE]));
  }

}
