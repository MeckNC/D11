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
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.7.1', '>='), 'Version ' . $info['version'] . ' is at least 1.7.1.');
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
    $html = $this->renderHero(['design' => 'classic', 'bg_color' => 'county_2027/county_dark_blue', 'button_color' => 'county_2020/white']);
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

  /**
   * Heading styles (1.13.0): a class only for a chosen style, on both blocks.
   */
  public function testHeadingStyles(): void {
    $data = [
      'pills' => [['label' => 'Jobs', 'term' => 'jobs']],
      'card_enabled' => TRUE,
      'card_heading' => 'HOMES',
    ];
    $html = $this->renderHero($data);
    $this->assertStringNotContainsString('meckco-heading-', $html);
    $this->assertMatchesRegularExpression('#<h1 id="[^"]+-h" class="meck-hero-search__heading">#', $html);
    $html = $this->renderHero($data + [
      'heading_level' => '2',
      'heading_display' => '1',
      'pills_heading_display' => 'hidden',
      'card_heading_display' => '4',
    ]);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-h" class="meck-hero-search__heading meckco-heading-1">#', $html);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-p" class="meck-hero-search__popular-heading visually-hidden">Popular searches</h2>#', $html);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-c" class="meck-hero-search__card-heading meckco-heading-4">HOMES</h2>#', $html);
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_search', ['data' => ['heading_display' => '3']]);
    $this->assertContains('meck_component_base/heading', $block->build()['#attached']['library']);
    // The department home hero (same settings) prints it too.
    $dept = \Drupal::service('plugin.manager.block')->createInstance('meck_hero_dept', [
      'data' => ['heading_display' => '3', 'pills_site' => FALSE],
    ]);
    $build = $dept->build();
    $this->assertMatchesRegularExpression('#class="meck-hero-search__heading meckco-heading-3"#', (string) \Drupal::service('renderer')->renderInIsolation($build));
  }

  /**
   * 1.6.0 photo design: backdrop, tint, wave and accent; classic has none.
   */
  public function testPhotoDesign(): void {
    $pills = [['label' => 'Pay taxes', 'type' => 'term', 'term' => 'pay taxes']];
    $html = $this->renderHero(['pills' => $pills]);
    $this->assertStringContainsString('meck-hero-search--photo', $html, 'new blocks use the photo design');
    $this->assertStringContainsString('<div class="meck-hero-search__backdrop" aria-hidden="true">', $html);
    $this->assertStringContainsString('meck-hero-search__tint', $html);
    $this->assertMatchesRegularExpression('#<svg class="meck-hero-search__wave"[^>]*>.*fill="url\(\#meck-hero-search-[0-9a-f]{8}-wv\)"#s', $html);
    $this->assertStringNotContainsString('meck-hero-search__accent', $html, '1.6.1: the bar is the heading\'s ::after');
    $this->assertStringNotContainsString('<img', $html, 'no photo picked: tint only');
    $this->assertStringNotContainsString('style="', $html, 'default photo colors print no inline style');
    // The search, label and pills are the same markup as the classic design.
    $this->assertMatchesRegularExpression('#<label class="meck-hero-search__label" for="[^"]+-q">Search mecknc.gov</label>#', $html);
    $this->assertStringContainsString('href="/search?keyword=pay%20taxes"', $html);
    // Picked tint and wave colors print their palette tokens.
    $html = $this->renderHero([
      'tint_start' => 'county_2027/midnight_navy',
      'tint_end' => 'county_2027/purple',
      'wave_start' => 'county_2020/teal',
      'wave_end' => 'county_2020/blue',
      'wave_base' => 'county_2020/overlay_gray',
      'accent_color' => 'county_2020/white',
      'bg_color' => 'county_2020/teal',
    ]);
    $this->assertStringContainsString('--mhs-accent: var(--meck-county-2020-white, #ffffff)', $html);
    $this->assertStringContainsString('--mhs-tint-a: var(--meck-county-2027-midnight-navy, #0f1b33)', $html);
    $this->assertStringContainsString('--mhs-tint-b: var(--meck-county-2027-purple, #3b1d6c)', $html);
    $this->assertStringContainsString('--mhs-wave-a: var(--meck-county-2020-teal, #00768a)', $html);
    $this->assertStringContainsString('--mhs-wave-b: var(--meck-county-2020-blue, #5aa3d2)', $html);
    $this->assertStringContainsString('--mhs-wave-base: var(--meck-county-2020-overlay-gray, #f5f5f6)', $html);
    $this->assertStringNotContainsString('--mhs-bg', $html, 'the classic background is not used');
    // Wave off.
    $html = $this->renderHero(['wave' => FALSE]);
    $this->assertStringNotContainsString('meck-hero-search__wave', $html);
    $this->assertStringNotContainsString('meck-hero-search--wave', $html);
    // A photo that no longer exists: left out, the tint stays.
    $html = $this->renderHero(['bg_media' => '00000000-0000-4000-8000-000000000000']);
    $this->assertStringNotContainsString('<img', $html);
    $this->assertStringContainsString('meck-hero-search__tint', $html);
    // Classic: none of it.
    $html = $this->renderHero(['design' => 'classic', 'pills' => $pills]);
    $this->assertStringContainsString('meck-hero-search--classic', $html);
    $this->assertStringNotContainsString('backdrop', $html);
    $this->assertStringNotContainsString('--mhs-accent', $html);
    // Feature card in the photo design: star on the tag.
    $html = $this->renderHero(['card_enabled' => TRUE, 'card_heading' => 'HOMES: Apply by Nov. 20']);
    $this->assertMatchesRegularExpression('#<p class="meck-hero-search__tag"><svg class="meck-hero-search__star"[^>]*aria-hidden="true"#', $html);
    $this->assertStringContainsString('Featured story</p>', $html);
  }

  /**
   * Update 10005: blocks saved before 1.6.0 keep the classic design.
   */
  public function testUpdateKeepsExistingClassic(): void {
    \Drupal::service('module_installer')->install(['block']);
    \Drupal::service('theme_installer')->install(['stark']);
    // A placed block as 1.5 saved it (no design key), written raw.
    \Drupal::configFactory()->getEditable('block.block.hero_old')->setData([
      'langcode' => 'en',
      'status' => TRUE,
      'dependencies' => ['module' => ['meck_hero_search']],
      'id' => 'hero_old',
      'theme' => 'stark',
      'region' => 'content',
      'weight' => 0,
      'provider' => NULL,
      'plugin' => 'meck_hero_search',
      'settings' => [
        'id' => 'meck_hero_search',
        'label' => 'Hero',
        'label_display' => '0',
        'provider' => 'meck_hero_search',
        'data' => ['heading' => 'Old hero', 'bg_color' => ''],
      ],
      'visibility' => [],
    ])->save();
    \Drupal::moduleHandler()->loadInclude('meck_hero_search', 'install');
    $message = meck_hero_search_update_10005();
    $this->assertStringContainsString('1 existing block', $message);
    \Drupal::service('config.factory')->reset();
    $data = \Drupal::config('block.block.hero_old')->get('settings.data');
    $this->assertSame('classic', $data['design']);
    $this->assertSame('Old hero', $data['heading']);
    // Running it again changes nothing.
    $this->assertStringContainsString('0 existing block', meck_hero_search_update_10005());
  }

}
