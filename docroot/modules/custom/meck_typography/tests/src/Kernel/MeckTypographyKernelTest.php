<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\meck_typography\Entity\MeckFont;
use Drupal\meck_typography\Entity\MeckTypeStyle;
use PHPUnit\Framework\Attributes\Group;

/**
 * Seed install, CRUD, token output, overrides and WCAG notes.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class MeckTypographyKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'meck_component_base', 'meck_typography'];

  /**
   * The typography service.
   *
   * @var \Drupal\meck_typography\Typography
   */
  protected $typography;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'meck_typography']);
    $this->typography = $this->container->get('meck_typography.typography');
  }

  /**
   * Seed config installs without config:import; Figma values are exact.
   */
  public function testSeedInstalled(): void {
    $this->assertCount(4, MeckFont::loadMultiple());
    $this->assertCount(34, MeckTypeStyle::loadMultiple());
    $this->assertSame(['roboto', 'lato', 'merriweather', 'roboto_mono'], array_keys($this->typography->fonts()));
    // 1.0.4: the seeds are loaded from Google Fonts.
    $this->assertSame('google', MeckFont::load('roboto')->getSource());

    $h1 = MeckTypeStyle::load('h1');
    $this->assertSame('roboto', $h1->getFontId());
    $this->assertSame(700, $h1->getFontWeight());
    $this->assertSame('3rem', $h1->getSizeDesktop());
    $this->assertSame('1.208', $h1->getLineHeightDesktop());
    $this->assertSame(['config' => ['meck_typography.font.roboto']], $h1->getDependencies());

    $h6 = MeckTypeStyle::load('h6');
    // 1.1.5: H6 is 1rem in the one heading scale.
    $this->assertSame('1rem', $h6->getSizeDesktop());
    $this->assertSame('1.167', $h6->getLineHeightDesktop());

    $p = MeckTypeStyle::load('paragraph');
    // 1.0.11 Round 1: paragraph 16px / 24px.
    $this->assertSame('1.125rem', $p->getSizeDesktop());
    $this->assertSame(400, $p->getFontWeight());
    $this->assertSame(600, MeckTypeStyle::load('paragraph_semibold')->getFontWeight());

    foreach (MeckTypeStyle::loadMultiple() as $style) {
      $this->assertMatchesRegularExpression('/^\d*\.?\d+rem$/', $style->getSizeDesktop(), $style->id() . ' desktop size is rem');
      $this->assertMatchesRegularExpression('/^\d*\.?\d+rem$/', $style->getSizeMobile(), $style->id() . ' mobile size is rem');
    }
  }

  /**
   * Create, read, update a font and a style.
   */
  public function testCrud(): void {
    MeckFont::create([
      'id' => 'test_serif',
      'label' => 'Test Serif',
      'family' => 'Test Serif',
      'stack' => '"Test Serif", Georgia, serif',
      'font_weights' => [400, 700],
    ])->save();
    $font = MeckFont::load('test_serif');
    $this->assertSame('"Test Serif", Georgia, serif', $font->getStack());
    $this->assertSame([400, 700], $font->getFontWeights());

    MeckTypeStyle::create([
      'id' => 'test_kicker',
      'label' => 'Kicker',
      'element' => 'custom',
      'font' => 'test_serif',
      'font_weight' => 700,
      'size_desktop' => '1.25rem',
      'size_mobile' => '1.125rem',
      'line_height_desktop' => '1.3',
      'line_height_mobile' => '1.3',
    ])->save();
    $style = MeckTypeStyle::load('test_kicker');
    $this->assertSame('custom', $style->getElement());
    $this->assertSame(['config' => ['meck_typography.font.test_serif']], $style->getDependencies());
    $style->set('size_desktop', '1.5rem')->save();
    $this->assertSame('1.5rem', MeckTypeStyle::load('test_kicker')->getSizeDesktop());
  }

  /**
   * Generated CSS file has the 3 layers and only variables.
   */
  public function testTokensCss(): void {
    $css = $this->typography->css()['css'];
    $this->assertStringContainsString('--meck-font-roboto: Roboto;', $css);
    $this->assertStringContainsString('--meck-font-merriweather: Merriweather;', $css);
    $this->assertStringContainsString('--meck-size-h1-size: 3rem;', $css);
    $this->assertStringContainsString('--meck-type-h1-size: var(--meck-size-h1-size);', $css);
    $this->assertStringContainsString('--meck-type-body-size: var(--meck-type-paragraph-size);', $css);
    $this->assertStringContainsString('@media (max-width: 63.99em)', $css);
    // Variables only: no element selectors that would change the site.
    $this->assertDoesNotMatchRegularExpression('/(^|\})\s*(h[1-6]|p|a|body|html|ul|ol|blockquote)\s*[,{]/m', $css);

    $uri = $this->typography->cssUri();
    $this->assertNotNull($uri);
    $this->assertFileExists($uri);
    $this->assertSame($css, file_get_contents($uri));
  }

  /**
   * Saving a style regenerates the tokens (cache invalidated).
   */
  public function testSaveRegenerates(): void {
    $before = $this->typography->css()['hash'];
    MeckTypeStyle::load('h2')->set('size_desktop', '2.4rem')->save();
    $after = $this->typography->css();
    $this->assertNotSame($before, $after['hash']);
    $this->assertStringContainsString('--meck-size-h2-size: 2.4rem;', $after['css']);
  }

  /**
   * Per-site overrides land in layer 3.
   */
  public function testSiteOverrides(): void {
    $this->config('meck_typography.settings')
      ->set('semantic_overrides', ['--meck-type-h1-size' => '2.5rem'])
      ->save();
    $css = $this->typography->css()['css'];
    $this->assertStringContainsString('Per-site semantic overrides', $css);
    $this->assertStringContainsString('--meck-type-h1-size: 2.5rem;', $css);
    $this->assertSame(['--meck-type-h1-size' => '2.5rem'], $this->typography->siteOverrides());
  }

  /**
   * WCAG notes are reported for the seeds that miss a minimum.
   */
  public function testSeedWarnings(): void {
    $w = implode("\n", $this->typography->seedWarnings());
    // 1.0.11: paragraph 16/24 (1.5) meets the body line height minimum.
    $this->assertStringNotContainsString('body line height is 1.33', $w);
    // 1.0.8: headings step down strictly on desktop and mobile.
    $this->assertStringNotContainsString('do not step down', $w);
    $this->assertStringNotContainsString('is larger than', $w);
    // Small stays 14px and keeps its note.
    $this->assertStringContainsString('body text is 14px', $w);
    // Form help text is County 2020 Dark Grey #5D594D since 1.0.10 (#565C65
    // in 1.0.7-1.0.9; the theme hint gray #A1A1A4 was 2.58:1); no seed style
    // has a text contrast note any more.
    $this->assertStringNotContainsString('2.58:1', $w);
    $this->assertStringNotContainsString('Text contrast is', $w);
  }

}
