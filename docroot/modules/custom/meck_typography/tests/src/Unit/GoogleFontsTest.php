<?php

declare(strict_types=1);

namespace Drupal\Tests\meck_typography\Unit;

use Drupal\meck_typography\GoogleFonts;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * The Google Fonts css2 URL builder.
 *
 * @group meck_typography
 */
#[Group('meck_typography')]
class GoogleFontsTest extends UnitTestCase {

  /**
   * A font array.
   */
  protected function font(string $family, string $google = '', ?array $weights = NULL, ?array $styles = NULL, string $source = 'google'): array {
    $weights ??= [400, 700];
    $styles ??= ['normal', 'italic'];
    return [
      'source' => $source,
      'family' => $family,
      'google_family' => $google,
      'font_weights' => $weights,
      'font_styles' => $styles,
    ];
  }

  /**
   * A style array.
   */
  protected function style(string $font, int $weight = 400, string $style = 'normal', bool $hidden = FALSE): array {
    return ['font' => $font, 'font_weight' => $weight, 'font_style' => $style, 'hidden' => $hidden];
  }

  /**
   * Families sorted, pairs deduped and sorted, italics, encoding, swap.
   */
  public function testUrl(): void {
    $fonts = [
      'roboto_mono' => $this->font('Roboto Mono Web', 'Roboto Mono', [300, 400, 700]),
      'roboto' => $this->font('Roboto', 'Roboto', [400, 600, 700]),
      'lato' => $this->font('Lato', 'Lato', [300, 400, 700]),
    ];
    $styles = [
      $this->style('roboto', 700),
      $this->style('roboto', 400, 'italic'),
      $this->style('roboto', 400),
      $this->style('roboto', 400),
      $this->style('roboto', 600),
      $this->style('lato', 700),
      $this->style('lato', 400),
      $this->style('lato', 400),
      $this->style('roboto_mono', 400),
    ];
    $this->assertSame(
      'https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Roboto:ital,wght@0,400;0,600;0,700;1,400&family=Roboto+Mono:wght@400&display=swap',
      GoogleFonts::url($fonts, $styles),
    );
  }

  /**
   * Only used fonts and weights the font offers; hidden styles skipped.
   */
  public function testOnlyUsedAndOffered(): void {
    $fonts = [
      'a' => $this->font('Alpha', 'Open Sans', [400, 700], ['normal']),
      'unused' => $this->font('Unused', 'Inter'),
      'custom' => $this->font('Brand Sans', '', [400], ['normal'], 'custom'),
    ];
    $styles = [
      $this->style('a', 400),
      // Not offered: skipped, so Google never gets a pair it lacks.
      $this->style('a', 900),
      // Italic not offered: the upright face is requested.
      $this->style('a', 700, 'italic'),
      $this->style('unused', 400, 'normal', TRUE),
      $this->style('custom', 400),
      $this->style('missing', 400),
    ];
    $this->assertSame('https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&display=swap', GoogleFonts::url($fonts, $styles));
  }

  /**
   * Source "google" uses the CSS family name when no Google name is set.
   */
  public function testGoogleSourceUsesFamily(): void {
    $fonts = ['m' => $this->font('Merriweather', '', [400], ['normal', 'italic'], 'google')];
    $this->assertSame(
      'https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@1,400&display=swap',
      GoogleFonts::url($fonts, [$this->style('m', 400, 'italic')]),
    );
  }

  /**
   * Two fonts with the same Google family are merged.
   */
  public function testSameFamilyMerged(): void {
    $fonts = [
      'x' => $this->font('Roboto', 'Roboto'),
      'y' => $this->font('Roboto Web', 'Roboto'),
    ];
    $url = GoogleFonts::url($fonts, [$this->style('x', 700), $this->style('y', 400), $this->style('y', 700)]);
    $this->assertSame('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap', $url);
  }

  /**
   * Nothing to load gives NULL (no tag).
   */
  public function testNothingToLoad(): void {
    $this->assertNull(GoogleFonts::url([], []));
    $this->assertNull(GoogleFonts::url(['c' => $this->font('Brand', '', [400], ['normal'], 'custom')], [$this->style('c')]));
    $this->assertNull(GoogleFonts::url(['g' => $this->font('Lato', 'Lato')], [$this->style('g', 400, 'normal', TRUE)]));
  }

  /**
   * Unsafe family names never reach the URL.
   */
  public function testUnsafeNamesRefused(): void {
    $unsafe = [
      'Roboto&family=Evil',
      'Lato"><script>',
      'Lato;x',
      'Open  Sans',
      'Lato/../',
      "Lato\nX",
      'Lato+Bold',
      'Lato%26',
    ];
    foreach ($unsafe as $bad) {
      $this->assertFalse(GoogleFonts::isValidFamily($bad), $bad);
      $this->assertNull(GoogleFonts::url(['b' => $this->font('X', $bad)], [$this->style('b')]), $bad);
    }
    // Raw values with stray outer spaces or a newline are refused as names,
    // and the trimmed name is what reaches the URL.
    foreach ([' Lato', "Lato\n"] as $padded) {
      $this->assertFalse(GoogleFonts::isValidFamily($padded));
      $this->assertSame(
        'https://fonts.googleapis.com/css2?family=Lato:wght@400&display=swap',
        GoogleFonts::url(['b' => $this->font('X', $padded)], [$this->style('b')]),
      );
    }
    foreach (['Roboto', 'Roboto Mono', 'M PLUS 1p', 'Baloo 2'] as $good) {
      $this->assertTrue(GoogleFonts::isValidFamily($good), $good);
    }
  }

  /**
   * Only source "google" loads; a Google family name alone does not (1.0.4).
   */
  public function testSourceDecides(): void {
    $fonts = [
      'theme' => $this->font('Lato', 'Lato', [400], ['normal'], 'theme'),
      'figma' => $this->font('Roboto', 'Roboto', [400], ['normal'], 'figma'),
      'google' => $this->font('Merriweather Web', 'Merriweather', [400], ['normal'], 'google'),
    ];
    $styles = [
      $this->style('theme'),
      $this->style('figma'),
      $this->style('google'),
    ];
    $this->assertFalse(GoogleFonts::isGoogle($fonts['theme']));
    $this->assertTrue(GoogleFonts::isGoogle($fonts['google']));
    $this->assertSame('https://fonts.googleapis.com/css2?family=Merriweather:wght@400&display=swap', GoogleFonts::url($fonts, $styles));
  }

  /**
   * Families the theme already loads are left out (any case).
   */
  public function testThemeFamiliesSkipped(): void {
    $fonts = [
      'lato' => $this->font('Lato', 'Lato'),
      'roboto' => $this->font('Roboto', 'Roboto'),
    ];
    $styles = [$this->style('lato'), $this->style('roboto')];
    $skip = ['lato', 'Merriweather Web'];
    $this->assertSame('https://fonts.googleapis.com/css2?family=Roboto:wght@400&display=swap', GoogleFonts::url($fonts, $styles, $skip));
    $this->assertNull(GoogleFonts::url(['lato' => $fonts['lato']], [$this->style('lato')], ['Lato']));
  }

  /**
   * Reads @font-face families and Google Fonts link families.
   */
  public function testThemeFontDetection(): void {
    $css = '/* @font-face{font-family:Commented} */ @font-face{font-family:Lato;font-weight:400;src:url(a.woff2)}'
      . '@font-face { font-weight: 700; font-family: "Merriweather Web"; } @font-face{font-family:\'Lato\';font-weight:700}'
      . '.x{font-family:NotAFace}';
    $this->assertSame(['Lato', 'Merriweather Web'], GoogleFonts::fontFaceFamilies($css));
    $this->assertSame(['Roboto Mono', 'Lato'], GoogleFonts::urlFamilies('https://fonts.googleapis.com/css2?family=Roboto+Mono:wght@400&amp;family=Lato:ital,wght@0,400&display=swap'));
    $this->assertSame(['Open Sans', 'Lato'], GoogleFonts::urlFamilies('//fonts.googleapis.com/css?family=Open+Sans:400,700|Lato'));
    $this->assertSame([], GoogleFonts::urlFamilies('https://example.com/css?family=Lato'));
  }

}
