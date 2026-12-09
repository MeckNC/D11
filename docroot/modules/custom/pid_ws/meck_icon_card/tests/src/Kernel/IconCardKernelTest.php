<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_icon_card\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_icon_card\IconCardColors;
use Drupal\meck_icon_card\IconCardData;
use Drupal\meck_icon_card\IconCardRenderer;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, render, per-card colors, links, headings, columns, form.
 *
 * @group meck_icon_card
 */
#[Group('meck_icon_card')]
class IconCardKernelTest extends KernelTestBase {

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
    \Drupal::service('module_installer')->install(['meck_icon_card']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Two cards: an outside link and a site path.
   */
  protected function cards(): array {
    return [
      [
        'icon' => 'credit-card',
        'title' => 'Pay Taxes and Fees',
        'description' => 'Pay online, by phone or by mail.',
        'link' => 'https://tax.mecknc.gov/services/pay',
        'color' => '',
      ],
      [
        'icon' => 'fa-regular fa-file-lines',
        'icon_style' => 'regular',
        'title' => 'Birth and Death Certificates',
        'description' => 'Order certified copies.',
        'link' => '/vital-records',
        'color' => '',
      ],
    ];
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderCards(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_card', ['data' => $data]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Install: dependencies, version, palette values and the how-to files.
   */
  public function testInstall(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_component_base'));
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_icon_card');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.1.0', '>='), 'Version ' . $info['version'] . ' is at least 1.1.0.');
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_component_base:meck_component_base (>=1.4.2)', $info['dependencies']);
    $palette = \Drupal::service('meck_colors.palette');
    foreach (IconCardColors::PALETTE_HEX as $ref => $hex) {
      $live = $palette->hex($ref);
      if ($live !== NULL) {
        $this->assertSame($hex, strtolower($live), $ref);
      }
    }
    foreach (array_merge(IconCardColors::ALTERNATE, array_values(IconCardColors::FIXED)) as $ref) {
      $this->assertNotNull($palette->hex($ref), $ref);
    }
    // Every color the picker offers passes on white, with the live palette.
    $refs = IconCardColors::refs();
    $this->assertContains('county_2020/teal', $refs);
    $this->assertContains('park_and_rec/light_orange_darker', $refs);
    $this->assertNotContains('county_2027/light_orange', $refs);
    foreach ($refs as $ref) {
      $this->assertGreaterThanOrEqual(4.5, IconCardColors::ratio((string) IconCardColors::hex($ref), '#ffffff'), $ref);
    }
    $this->assertTrue(\Drupal::service('plugin.manager.sdc')->find('meck_icon_card:icon-card') !== NULL);
    $path = \Drupal::service('extension.list.module')->getPath('meck_icon_card') . '/howto/meck_icon_card';
    foreach (['mp4', 'vtt', 'txt'] as $ext) {
      $this->assertFileExists($this->root . '/' . $path . '.' . $ext);
    }
  }

  /**
   * Default render: H2 heading, H3 card titles, stretched title links.
   */
  public function testRender(): void {
    $html = $this->renderCards([
      'intro' => 'The tasks residents reach for most.',
      'all_link' => 'https://www.mecknc.gov/Departments',
      'cards' => $this->cards(),
      'also_links' => [['text' => 'Recycle', 'link' => 'https://wipeoutwaste.mecknc.gov/']],
    ]);
    $this->assertMatchesRegularExpression('#<section class="meck-icon-card mic--cols-auto" id="([^"]+)" aria-labelledby="\1-h"#', $html);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-h" class="mic__heading">Popular Services</h2>#', $html);
    $this->assertStringContainsString('<p class="mic__intro">The tasks residents reach for most.</p>', $html);
    $this->assertMatchesRegularExpression('#<a class="mic__all" href="https://www.mecknc.gov/Departments" target="_blank" rel="noopener">All services and departments<span class="visually-hidden"> \(opens in a new tab\)</span><span class="mic__all-arrow" aria-hidden="true"></span></a>#', $html);
    $this->assertSame(2, substr_count($html, '<li class="mic__card"'));
    $this->assertSame(2, substr_count($html, '<h3 class="mic__title">'));
    $this->assertMatchesRegularExpression('#<h3 class="mic__title"><a class="mic__link" href="https://tax.mecknc.gov/services/pay" target="_blank" rel="noopener">Pay Taxes and Fees<span class="visually-hidden"> \(opens in a new tab\)</span></a><svg class="mic__arrow"[^>]+aria-hidden="true"#', $html);
    $this->assertStringContainsString('<a class="mic__link" href="/vital-records">Birth and Death Certificates</a>', $html);
    $this->assertStringContainsString('<p class="mic__desc">Order certified copies.</p>', $html);
    // Mockup colors alternate teal / orange.
    $this->assertStringContainsString('style="--mic-c: var(--meck-county-2020-teal, #00768a)"', $html);
    $this->assertStringContainsString('style="--mic-c: var(--meck-park-and-rec-light-orange-darker, #bf472d)"', $html);
    // The circle and arrow are decorative.
    $this->assertSame(2, substr_count($html, '<span class="mic__icon" aria-hidden="true">'));
    // 1.1.0: icons from the meck_fontawesome webfont (no theme kit needed).
    $this->assertSame(0, substr_count($html, 'class="mic__glyph"'));
    $this->assertSame(2, substr_count($html, 'class="meck-fa meck-fa--'));
    $this->assertStringContainsString('data-icon="credit-card"', $html);
    $this->assertStringNotContainsString('meckco-fa-icon', $html);
    // Also popular: labelled list of links.
    $this->assertMatchesRegularExpression('#<p class="mic__also-label" id="([^"]+-a)">Also popular:</p>\s*<ul class="mic__also-list" role="list" aria-labelledby="\1">#', $html);
    $this->assertStringContainsString('href="https://wipeoutwaste.mecknc.gov/" target="_blank" rel="noopener">Recycle', $html);
    // No hex outside the palette in the inline styles.
    preg_match_all('/#[0-9a-f]{6}\b/i', $html, $m);
    foreach (array_unique($m[0]) as $hex) {
      $this->assertContains(strtolower($hex), array_values(IconCardColors::PALETTE_HEX), $hex);
    }
  }

  /**
   * Heading options, columns, empty parts and per-card colors.
   */
  public function testOptions(): void {
    $html = $this->renderCards(['heading_level' => '4', 'columns' => '3', 'cards' => $this->cards()]);
    $this->assertStringContainsString('mic--cols-3', $html);
    $this->assertStringContainsString('<h4 id=', $html);
    $this->assertSame(2, substr_count($html, '<h5 class="mic__title">'));
    $this->assertStringNotContainsString('mic__all', $html, 'No "All services" link without a URL.');
    // 1.3.0: the "view all" link can be turned off and keeps its saved text.
    $html = $this->renderCards(['show_all' => FALSE, 'all_link' => 'https://www.mecknc.gov/Departments', 'cards' => $this->cards()]);
    $this->assertStringNotContainsString('mic__all', $html, 'No "view all" link when it is turned off.');
    $this->assertFalse(IconCardData::normalize(['show_all' => '0'])['show_all']);
    $this->assertTrue(IconCardData::normalize([])['show_all'], 'Blocks saved before 1.3.0 keep their link.');
    $this->assertSame([], IconCardData::allErrors(IconCardData::normalize(['show_all' => FALSE, 'all_text' => '', 'all_link' => 'https://example.com'])));
    $this->assertStringNotContainsString('mic__also', $html, 'No "Also popular" row without links.');
    // No heading: a plain div, no aria-labelledby, cards still H3 by default.
    $html = $this->renderCards(['heading' => '', 'cards' => $this->cards()]);
    $this->assertMatchesRegularExpression('#<div class="meck-icon-card mic--cols-auto" id="[^"]+" style=#', $html);
    $this->assertStringNotContainsString('aria-labelledby="meck-icon-card', $html);
    $this->assertStringContainsString('<h3 class="mic__title">', $html);
    // Per-card palette color; a failing or unknown saved color falls back.
    $cards = $this->cards();
    $cards[0]['color'] = 'county_2027/green';
    $cards[1]['color'] = 'county_2027/light_orange';
    $html = $this->renderCards(['cards' => $cards]);
    $this->assertStringContainsString('--mic-c: var(--meck-county-2027-green, #357320)', $html);
    $this->assertStringNotContainsString('light-orange,', $html);
    $this->assertStringContainsString('--mic-c: var(--meck-park-and-rec-light-orange-darker, #bf472d)', $html);
    // A card without a safe link or title is not shown.
    $cards = $this->cards();
    $cards[0]['link'] = 'javascript:alert(1)';
    $html = $this->renderCards(['cards' => $cards]);
    $this->assertSame(1, substr_count($html, '<li class="mic__card"'));
    $this->assertStringNotContainsString('javascript:', $html);
    // No cards at all: no list.
    $this->assertStringNotContainsString('mic__grid', $this->renderCards([]));
  }

  /**
   * Heading styles (1.4.0): a class only for a chosen style.
   */
  public function testHeadingStyles(): void {
    $html = $this->renderCards(['cards' => $this->cards()]);
    $this->assertStringNotContainsString('meckco-heading-', $html);
    $html = $this->renderCards([
      'heading_display' => '1',
      'card_display' => '5',
      'cards' => $this->cards(),
    ]);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-h" class="mic__heading meckco-heading-1">Popular Services</h2>#', $html);
    $this->assertSame(2, substr_count($html, '<h3 class="mic__title meckco-heading-5">'));
    $html = $this->renderCards(['heading_display' => 'hidden', 'cards' => $this->cards()]);
    $this->assertMatchesRegularExpression('#<h2 id="[^"]+-h" class="mic__heading visually-hidden">#', $html);
    $this->assertSame(2, substr_count($html, '<h3 class="mic__title">'));
    // Keys added after normalize() (as Department listing does) are read,
    // and cleaned: a hidden card title is not allowed.
    $data = IconCardData::normalize(['cards' => $this->cards()]);
    $data['heading_display'] = '3';
    $data['card_display'] = 'hidden';
    $build = IconCardRenderer::build($data, 'test');
    $this->assertSame('meckco-heading-3', $build['#props']['heading_class']);
    $this->assertSame('', $build['#props']['card_class']);
    $this->assertContains('meck_component_base/heading', $build['#attached']['library']);
    unset($data['heading_display'], $data['card_display']);
    $build = IconCardRenderer::build($data, 'test');
    $this->assertSame('', $build['#props']['heading_class']);
    $this->assertNotContains('meck_component_base/heading', $build['#attached']['library'] ?? []);
  }

  /**
   * The block form: groups, how-to slot, card rows and palette-only colors.
   */
  public function testForm(): void {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_icon_card', ['data' => ['cards' => $this->cards()]]);
    $form = $block->blockForm([], new FormState());
    foreach (['text', 'layout', 'cards', 'also'] as $group) {
      $this->assertArrayHasKey($group, $form);
    }
    $this->assertSame(['auto', '1', '2', '3', '4', '5', '6'], array_map('strval', array_keys($form['layout']['columns']['#options'])));
    $this->assertSame(['1', '2', '3', '4', '5', '6'], array_map('strval', array_keys($form['text']['heading_level']['#options'])));
    $this->assertSame('2', $form['text']['heading_level']['#default_value']);
    // Saved cards + empty rows (at least 8).
    $this->assertSame(8, count(array_filter(array_keys($form['cards']['cards']), 'is_int')));
    $this->assertSame('Pay Taxes and Fees', $form['cards']['cards'][0]['card']['title']['#default_value']);
    $this->assertSame(['icon' => 'file-lines', 'style' => 'regular'], $form['cards']['cards'][1]['card']['icon']['#default_value']);
    $this->assertSame('meck_fa_icon_picker', $form['cards']['cards'][1]['card']['icon']['#type']);
    $color = $form['cards']['cards'][0]['color'];
    $offered = $color['#refs'] ?? array_keys($color['#options']);
    $this->assertSame(IconCardColors::refs(), array_values($offered));
    $this->assertSame('county_2020/teal', $color['#default_value']);
    $this->assertSame('park_and_rec/light_orange_darker', $form['cards']['cards'][1]['color']['#default_value']);
  }

}
