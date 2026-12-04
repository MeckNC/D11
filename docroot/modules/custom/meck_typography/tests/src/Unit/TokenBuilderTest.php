<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Unit;

use Drupal\meck_typography\ElementCatalog;
use Drupal\meck_typography\TokenBuilder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * 3-layer typography tokens and generated CSS.
 *
 * @group meck_typography
 * @coversDefaultClass \Drupal\meck_typography\TokenBuilder
 */
#[Group('meck_typography')]
class TokenBuilderTest extends TestCase {

  /**
   * A small builder with Roboto and an H1 + paragraph.
   */
  protected function builder(): TokenBuilder {
    return new TokenBuilder(
      [
        ['id' => 'roboto', 'label' => 'Roboto', 'family' => 'Roboto', 'stack' => 'Roboto, Arial, sans-serif', 'weight' => 0],
        ['id' => 'merriweather', 'label' => 'Merriweather', 'family' => 'Merriweather Web', 'stack' => '"Merriweather Web", Georgia, serif', 'weight' => 10],
      ],
      [
        [
          'id' => 'h1',
          'label' => 'H1',
          'element' => 'h1',
          'font' => 'roboto',
          'font_weight' => 700,
          'size_desktop' => '3rem',
          'size_mobile' => '1.71rem',
          'line_height_desktop' => '1.208',
          'line_height_mobile' => '1.5',
          'color' => '#211746',
          'weight' => 0,
        ],
        [
          'id' => 'paragraph',
          'label' => 'Paragraph',
          'element' => 'paragraph',
          'font' => 'roboto',
          'font_weight' => 400,
          'size_desktop' => '1.125rem',
          'size_mobile' => '1.125rem',
          'line_height_desktop' => '1.333',
          'line_height_mobile' => '1.333',
          'color' => '#333333',
          'spacing_after' => '2em',
          'max_width' => '70ch',
          'weight' => 10,
        ],
      ],
    );
  }

  /**
   * Core font and size tokens.
   *
   * @covers ::coreTokens
   * @covers ::fontToken
   * @covers ::sizeToken
   * @covers ::quoteFamily
   */
  public function testCoreTokens(): void {
    $core = $this->builder()->coreTokens();
    $this->assertSame('Roboto', $core['--meck-font-roboto']);
    $this->assertSame('Roboto, Arial, sans-serif', $core['--meck-font-roboto-stack']);
    $this->assertSame('"Merriweather Web"', $core['--meck-font-merriweather']);
    $this->assertSame('3rem', $core['--meck-size-h1-size']);
    $this->assertSame('1.71rem', $core['--meck-size-h1-size-mobile']);
    $this->assertSame('1.208', $core['--meck-size-h1-line-height']);
    $this->assertSame('700', $core['--meck-size-h1-weight']);
    $this->assertSame('1.125rem', $core['--meck-size-paragraph-size']);
    $this->assertSame(TokenBuilder::fontToken('roboto', TRUE), '--meck-font-roboto-stack');
  }

  /**
   * Semantic tokens point at core tokens; paragraph also writes body aliases.
   *
   * @covers ::semanticMap
   * @covers ::styleSemantics
   */
  public function testSemanticMap(): void {
    $map = $this->builder()->semanticMap();
    $this->assertSame('var(--meck-size-h1-size)', $map['--meck-type-h1-size']);
    $this->assertSame('var(--meck-size-h1-line-height)', $map['--meck-type-h1-line-height']);
    $this->assertSame('var(--meck-font-roboto-stack)', $map['--meck-type-h1-family']);
    $this->assertSame('var(--meck-size-h1-weight)', $map['--meck-type-h1-weight']);
    $this->assertSame('#211746', $map['--meck-type-h1-color']);
    $this->assertSame('var(--meck-size-paragraph-size)', $map['--meck-type-paragraph-size']);
    $this->assertSame('var(--meck-type-paragraph-size)', $map['--meck-type-body-size']);
    $this->assertSame('var(--meck-type-paragraph-line-height)', $map['--meck-type-body-line-height']);
    $this->assertSame('70ch', $map['--meck-type-paragraph-max-width']);
    $this->assertSame('2em', $map['--meck-type-paragraph-spacing-after']);
  }

  /**
   * Site overrides replace semantic values (layer 3).
   *
   * @covers ::semanticMap
   */
  public function testSiteOverrides(): void {
    $map = $this->builder()->semanticMap(['--meck-type-h1-size' => '2.5rem']);
    $this->assertSame('2.5rem', $map['--meck-type-h1-size']);
    $this->assertSame('var(--meck-size-h1-line-height)', $map['--meck-type-h1-line-height']);
  }

  /**
   * Generated CSS has 3 layers, a mobile query, and no element rules.
   *
   * @covers ::css
   */
  public function testCss(): void {
    $css = $this->builder()->css();
    $this->assertStringContainsString('--meck-font-roboto: Roboto;', $css);
    $this->assertStringContainsString('--meck-size-h1-size: 3rem;', $css);
    $this->assertStringContainsString('--meck-type-h1-size: var(--meck-size-h1-size);', $css);
    $this->assertStringContainsString('--meck-type-body-size: var(--meck-type-paragraph-size);', $css);
    $this->assertStringContainsString('@media (max-width: 63.99em)', $css);
    $this->assertStringContainsString('--meck-type-h1-size: var(--meck-size-h1-size-mobile);', $css);
    $this->assertStringContainsString('Variables only', $css);
    $this->assertDoesNotMatchRegularExpression('/^h1\s*\{/m', $css);
    $this->assertStringNotContainsString('h1 {', $css);
    $this->assertStringNotContainsString('p {', $css);
    $this->assertStringNotContainsString('font-size: var(--meck-type-h1-size)', $css);

    $css2 = $this->builder()->css(['--meck-type-h1-size' => '2.5rem']);
    $this->assertStringContainsString('Per-site semantic overrides', $css2);
    $this->assertStringContainsString('--meck-type-h1-size: 2.5rem;', $css2);
  }

  /**
   * Token list covers core, semantic and site layers.
   *
   * @covers ::tokenList
   */
  public function testTokenList(): void {
    $list = $this->builder()->tokenList(['--meck-type-h1-size' => '2.5rem']);
    $layers = array_column($list, 'layer');
    $this->assertContains('core', $layers);
    $this->assertContains('semantic', $layers);
    $this->assertContains('site', $layers);
    $tokens = array_column($list, 'token');
    $this->assertContains('--meck-font-roboto', $tokens);
    $this->assertContains('--meck-type-body-size', $tokens);
  }

  /**
   * Catalog slugs and token names.
   *
   * @covers \Drupal\meck_typography\ElementCatalog::slug
   * @covers \Drupal\meck_typography\ElementCatalog::token
   * @covers \Drupal\meck_typography\ElementCatalog::bodyAlias
   */
  public function testCatalogTokens(): void {
    $this->assertSame('paragraph-semibold', ElementCatalog::slug('paragraph_semibold'));
    $this->assertSame('--meck-type-h1-size', ElementCatalog::token('h1', 'size'));
    $this->assertSame('--meck-type-body-line-height', ElementCatalog::bodyAlias('line-height'));
    $this->assertCount(34, ElementCatalog::ELEMENTS);
  }

}
