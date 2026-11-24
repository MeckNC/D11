<?php

declare(strict_types=1);

namespace Drupal\Tests\step_by_step_guide\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\meck_typography\ElementCatalog;

/**
 * Guards body text size and line height against the typography tokens (1.2.3).
 *
 * Mike (Nov. 15, 2026): "They should pull from tokens, not hard coding."
 * Body text reads the meck_typography body aliases with the Figma 18px / 24px
 * fallbacks, so a Paragraph size change in MeckNC Typography reaches it.
 * 1.2.2 pointed the intro at --meck-type-paragraph-size with a 17px
 * fallback and left the line height to the theme. 1.2.3 reads both body
 * tokens, so the intro no longer depends on the theme `p` rule.
 *
 * @group step_by_step_guide
 */
final class IntroTypographyTokenTest extends UnitTestCase {

  private const SIZE = 'var(--meck-type-body-size, 1.125rem)';
  private const LINE_HEIGHT = 'var(--meck-type-body-line-height, 1.5rem)';

  /**
   * CSS file (module-relative) without comments.
   */
  private function css(string $file): string {
    $css = file_get_contents(dirname(__DIR__, 3) . '/' . $file);
    $this->assertIsString($css, $file);
    return (string) preg_replace('#/\*.*?\*/#s', '', $css);
  }

  /**
   * The CSS without @media / @container / @supports blocks (top-level rules).
   *
   * Narrow-container and print overrides are not body text defaults.
   */
  private function topLevel(string $css): string {
    $out = '';
    $len = strlen($css);
    for ($i = 0; $i < $len; $i++) {
      if ($css[$i] === '@' && preg_match('/\G@(media|container|supports)\b[^{]*\{/', $css, $mm, 0, $i)) {
        $depth = 1;
        $i += strlen($mm[0]);
        while ($i < $len && $depth > 0) {
          $depth += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
          $i++;
        }
        $i--;
        continue;
      }
      $out .= $css[$i];
    }
    return $out;
  }

  /**
   * Declarations of every rule whose selector list has $selector.
   *
   * @return list<array<string, string>>
   *   Each rule's declarations, property => value.
   */
  private function rulesFor(string $file, string $selector): array {
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $this->topLevel($this->css($file)), $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $r) {
      $selectors = array_map(static fn($s) => (string) preg_replace('/\s+/', ' ', trim($s)), explode(',', trim($r[1])));
      if (!in_array($selector, $selectors, TRUE)) {
        continue;
      }
      $decl = [];
      foreach (array_filter(array_map('trim', explode(';', $r[2]))) as $d) {
        [$k, $v] = array_map('trim', explode(':', $d, 2)) + [1 => ''];
        $decl[strtolower($k)] = strtolower((string) preg_replace('/\s+/', ' ', $v));
      }
      $out[] = $decl;
    }
    return $out;
  }

  /**
   * Body text rules: [file, selector].
   *
   * @return array<string, array{string, string}>
   *   Data sets.
   */
  public static function bodyRules(): array {
    $sets = [
      ['components/step-guide/step-guide.css', '.sbs__intro'],
    ];
    $out = [];
    foreach ($sets as $set) {
      $out[$set[1]] = $set;
    }
    return $out;
  }

  /**
   * Each body text rule reads the size and line-height tokens.
   */
  public function testBodyRulesUseTokens(): void {
    foreach (self::bodyRules() as [$file, $selector]) {
      $rules = $this->rulesFor($file, $selector);
      $this->assertNotEmpty($rules, "$selector rule exists in $file.");
      $sizes = array_values(array_filter(array_column($rules, 'font-size')));
      $heights = array_values(array_filter(array_column($rules, 'line-height')));
      $this->assertSame([self::SIZE], $sizes, "$selector font-size");
      $this->assertSame([self::LINE_HEIGHT], $heights, "$selector line-height");
    }
  }

  /**
   * No hard-coded 17px (1.0625rem) or old paragraph-size reads are left.
   */
  public function testNoHardCodedBodySize(): void {
    foreach ([
      'components/step-guide/step-guide.css',
    ] as $file) {
      $css = $this->css($file);
      $this->assertDoesNotMatchRegularExpression('/font-size\s*:\s*(1\.0625rem|17px)/i', $css, $file);
      $this->assertStringNotContainsString('--meck-type-paragraph-size', $css, $file);
    }
  }

  /**
   * The template still puts the class on the <p> itself.
   */
  public function testTemplateIntroIsParagraph(): void {
    $twig = file_get_contents(dirname(__DIR__, 3) . '/components/step-guide/step-guide.twig');
    $this->assertStringContainsString('<p class="sbs__intro">', (string) $twig);
  }

  /**
   * The token names are the ones meck_typography publishes.
   */
  public function testTokenNamesMatchMeckTypography(): void {
    if (!class_exists(ElementCatalog::class)) {
      $this->markTestSkipped('meck_typography is not in the code base.');
    }
    $this->assertSame('--meck-type-body-size', ElementCatalog::bodyAlias('size'));
    $this->assertSame('--meck-type-body-line-height', ElementCatalog::bodyAlias('line_height'));
  }

}
