<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_cta\Kernel;

use Drupal\block\Entity\Block;
use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_cta\CtaColors;
use Drupal\meck_cta\CtaData;
use PHPUnit\Framework\Attributes\Group;

/**
 * Install, render (one link per card), schema, palette hex.
 *
 * @group meck_cta
 */
#[Group('meck_cta')]
class CtaKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'block'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    \Drupal::service('module_installer')->install(['meck_cta']);
    $this->container = \Drupal::getContainer();
  }

  /**
   * Two cards like the homepage mockup.
   */
  protected function mockup(): array {
    return [
      'columns' => '2',
      'heading_level' => '3',
      'cards' => [
        [
          'icon' => 'fire-flame-simple', 'heading' => 'Need Help With Heating Costs?',
          'text' => 'LIEAP makes a one-time payment to your utility company.',
          'button_text' => 'Learn about LIEAP', 'link' => '/lieap',
          'bg_color' => 'county_2020/teal', 'trim_color' => 'county_2027/county_dark_blue', 'button_color' => 'park_and_rec/light_orange_darker',
        ],
        [
          'icon' => 'briefcase', 'heading' => 'We’re Hiring!', 'text' => '',
          'button_text' => 'Visit Human Resources', 'link' => 'https://jobs.example.org/hr',
        ],
      ],
    ];
  }

  /**
   * Renders a block with the given data.
   */
  protected function renderCta(array $data): string {
    $block = \Drupal::service('plugin.manager.block')->createInstance('meck_cta', ['data' => CtaData::normalize($data)]);
    $build = $block->build();
    return (string) \Drupal::service('renderer')->renderInIsolation($build);
  }

  /**
   * Install: dependencies, version, and the installed palette hex values.
   */
  public function testInstall(): void {
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_colors'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('meck_component_base'));
    $info = \Drupal::service('extension.list.module')->getExtensionInfo('meck_cta');
    // At least the version that added this (exact pins broke on every bump).
    $this->assertTrue(version_compare($info['version'], '1.1.1', '>='), 'Version ' . $info['version'] . ' is at least 1.1.1.');
    $this->assertContains('meck_colors:meck_colors (>=1.0.2)', $info['dependencies']);
    $this->assertContains('meck_component_base:meck_component_base (>=1.4.2)', $info['dependencies']);
    $palette = \Drupal::service('meck_colors.palette');
    foreach (CtaColors::PALETTE_HEX as $ref => $hex) {
      $live = $palette->hex($ref);
      if ($live !== NULL) {
        $this->assertSame($hex, strtolower($live), $ref);
      }
    }
    foreach (CtaColors::DEFAULTS as $ref) {
      $this->assertNotNull(CtaColors::hex($ref), $ref);
    }
    $this->assertTrue(\Drupal::service('plugin.manager.block')->hasDefinition('meck_cta'));
    $this->assertArrayHasKey('meck_cta:cta', \Drupal::service('plugin.manager.sdc')->getDefinitions());
  }

  /**
   * Each card is exactly one link holding the heading and the button text.
   */
  public function testRender(): void {
    $html = $this->renderCta($this->mockup());
    $dom = new \DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
    $x = new \DOMXPath($dom);
    $root = $x->query('//*[@data-meck-cta]')->item(0);
    $this->assertNotNull($root);
    $this->assertStringContainsString('meck-cta--cols-2', $root->getAttribute('class'));
    $cards = $x->query('//*[@data-meck-cta-card]');
    $this->assertSame(2, $cards->length);
    foreach ($cards as $i => $card) {
      $links = $x->query('.//a', $card);
      $this->assertSame(1, $links->length, "card $i has one link");
      $this->assertSame('h3', $links->item(0)->parentNode->nodeName);
      $button = $x->query('.//*[contains(@class,"meck-cta__button")]', $card)->item(0);
      $this->assertSame('true', $button->getAttribute('aria-hidden'));
      $this->assertSame('span', $button->nodeName);
      $this->assertStringContainsString(trim($button->textContent), $links->item(0)->textContent);
    }
    $first = $x->query('.//a', $cards->item(0))->item(0);
    $this->assertSame('/lieap', $first->getAttribute('href'));
    $this->assertSame('Need Help With Heating Costs?, Learn about LIEAP', trim(preg_replace('/\s+/', ' ', $first->textContent)));
    $second = $x->query('.//a', $cards->item(1))->item(0);
    $this->assertSame('_blank', $second->getAttribute('target'));
    $this->assertStringContainsString('(opens in a new tab)', $second->textContent);
    // Palette variables only, with the automatic text and edge colors.
    $style = $cards->item(0)->getAttribute('style');
    $this->assertStringContainsString('--mcta-bg: var(--meck-county-2020-teal, #00768a)', $style);
    $this->assertStringContainsString('--mcta-text: var(--meck-county-2020-white, #ffffff)', $style);
    $this->assertStringContainsString('--mcta-btn-edge: var(--meck-county-2020-white, #ffffff)', $style);
    preg_match_all('/#[0-9a-f]{6}/i', $html, $m);
    foreach (array_unique($m[0]) as $hex) {
      $this->assertContains(strtolower($hex), array_values(CtaColors::PALETTE_HEX), "$hex is a palette color");
    }
    // 1.1.0: icons from the meck_fontawesome webfont (no theme kit needed).
    $this->assertSame(2, substr_count($html, '<span class="meck-cta__badge" aria-hidden="true"><span class="meck-fa meck-fa--solid" aria-hidden="true"'));
    $this->assertStringContainsString('data-icon="briefcase"', $html);
    $this->assertStringNotContainsString('meckco-fa-icon', $html);
  }

  /**
   * Columns and heading levels follow the settings; empty data renders nothing.
   */
  public function testColumnsAndEmpty(): void {
    $data = $this->mockup();
    foreach (['1', '3'] as $cols) {
      $data['columns'] = $cols;
      $this->assertStringContainsString('meck-cta--cols-' . $cols, $this->renderCta($data));
    }
    $data['heading_level'] = '5';
    $this->assertStringContainsString('<h5 class="meck-cta__heading">', $this->renderCta($data));
    $this->assertStringNotContainsString('meckco-heading-', $this->renderCta($data));
    $data['heading_display'] = '3';
    $this->assertStringContainsString('<h5 class="meck-cta__heading meckco-heading-3">', $this->renderCta($data));
    $data['heading_display'] = '';
    $this->assertSame('', trim($this->renderCta(['cards' => []])));
    // A card without a safe link is never printed.
    $data['cards'][1]['link'] = 'javascript:alert(1)';
    $this->assertSame(1, substr_count($this->renderCta($data), 'data-meck-cta-card'));
  }

  /**
   * A placed block with every setting passes strict config schema.
   */
  public function testSchema(): void {
    $data = CtaData::normalize(['heading_display' => '4'] + $this->mockup());
    $block = Block::create([
      'id' => 'cta_schema_test',
      'theme' => 'stark',
      'region' => 'content',
      'plugin' => 'meck_cta',
      'settings' => [
        'id' => 'meck_cta',
        'label' => 'CTA',
        'label_display' => '0',
        'provider' => 'meck_cta',
        'data' => $data,
      ],
    ]);
    \Drupal::service('theme_installer')->install(['stark']);
    $block->save();
    $saved = Block::load('cta_schema_test')->getPlugin()->getConfiguration()['data'];
    $this->assertSame($data, $saved);
  }

}
