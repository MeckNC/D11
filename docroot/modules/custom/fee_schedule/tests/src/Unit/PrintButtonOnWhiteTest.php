<?php

declare(strict_types=1);

namespace Drupal\Tests\fee_schedule\Unit;

use Drupal\meck_component_base\ButtonStyles;
use Drupal\Tests\UnitTestCase;

/**
 * Guards the Print button label and hover colors on white (1.4.5).
 *
 * The meck theme colors every span in a white, faded purple or overlay gray
 * section #333333 (`.bg-meckco-color-white span`, specificity 0-1-1). The
 * Print label is a <span>, so before 1.4.5 it read #333333 instead of Poppy
 * red (adjusted) #d93838, and #333333 on the red hover fill (2.75:1). This
 * test reads the component CSS: the label must take the button's color with
 * a selector that beats 0-1-1, and the theme-color Print button must set
 * #d93838 text and border and white text on a #d93838 hover fill.
 *
 * @group fee_schedule
 */
final class PrintButtonOnWhiteTest extends UnitTestCase {

  /**
   * The theme rule the label has to beat: `.bg-meckco-color-white span`.
   */
  private const THEME_SPAN_RULE = [0, 1, 1];

  /**
   * CSS rules of the component: list of [selectors, declarations].
   *
   * @return list<array{0: list<string>, 1: array<string, string>}>
   *   Rules outside @media/@container blocks are enough here.
   */
  private function rules(): array {
    $css = file_get_contents(dirname(__DIR__, 3) . '/components/fee-schedule/fee-schedule.css');
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER);
    $rules = [];
    foreach ($m as $r) {
      $decl = [];
      foreach (array_filter(array_map('trim', explode(';', $r[2]))) as $d) {
        [$k, $v] = array_map('trim', explode(':', $d, 2)) + [1 => ''];
        $decl[strtolower($k)] = strtolower(preg_replace('/\s+/', ' ', $v));
      }
      $rules[] = [array_map('trim', explode(',', trim($r[1]))), $decl];
    }
    return $rules;
  }

  /**
   * Specificity [ids, classes/attributes/pseudo-classes, elements].
   */
  private static function specificity(string $selector): array {
    $s = preg_replace('/::?[a-z-]+\(\s*\)/', '', $selector);
    // :not(x) counts as its argument.
    $s = preg_replace('/:not\(([^)]*)\)/', ' $1', $s);
    $ids = preg_match_all('/#[\w-]+/', $s);
    $classes = preg_match_all('/\.[\w-]+|\[[^\]]*\]|:(?!:)[\w-]+/', $s);
    $s = preg_replace('/#[\w-]+|\.[\w-]+|\[[^\]]*\]|::?[\w-]+/', ' ', $s);
    $elements = preg_match_all('/(?<![\w-])[a-z][\w-]*/i', $s);
    return [$ids, $classes, $elements];
  }

  /**
   * Declarations of the first rule with a selector matching a pattern.
   *
   * @return array{0: string, 1: array<string, string>}|null
   *   The matching selector and the rule's declarations.
   */
  private function find(string $pattern, array $want): ?array {
    foreach ($this->rules() as [$selectors, $decl]) {
      foreach ($selectors as $sel) {
        if (preg_match($pattern, $sel) && array_intersect_assoc($want, $decl) === $want) {
          return [$sel, $decl];
        }
      }
    }
    return NULL;
  }

  /**
   * The visible label (a span) takes the button's color, above 0-1-1.
   */
  public function testLabelSpanTakesButtonColor(): void {
    $twig = file_get_contents(dirname(__DIR__, 3) . '/components/fee-schedule/fee-schedule.twig');
    $this->assertMatchesRegularExpression('/data-fee-print>\{\{ icons\.print \}\}<span>/', $twig, 'The Print label is a <span> (what the theme rule hits).');
    $hit = $this->find('/\.fee__print\s+span$/', ['color' => 'inherit']);
    $this->assertNotNull($hit, 'A ".fee__print span { color: inherit }" rule exists.');
    $this->assertGreaterThan(self::THEME_SPAN_RULE, self::specificity($hit[0]), $hit[0] . ' beats .bg-meckco-color-white span');
    $this->assertStringNotContainsString('!important', $hit[1]['color']);
  }

  /**
   * Theme-color Print button: #d93838 label/border, white on #d93838 hover.
   */
  public function testThemeColorStatesOnWhite(): void {
    $red = strtolower(ButtonStyles::THEME_COLOR);
    $default = $this->find('/\.fee__print:not\(\.fee__button--custom\)$/', [
      'color' => $red,
      'box-shadow' => "inset 0 0 0 2px $red",
    ]);
    $this->assertNotNull($default, 'Default: #d93838 text and border.');
    $hover = $this->find('/\.fee__print:not\(\.fee__button--custom\):hover$/', [
      'color' => '#fff',
      'background-color' => $red,
    ]);
    $this->assertNotNull($hover, 'Hover: white text on a #d93838 fill.');
    $active = $this->find('/\.fee__print:not\(\.fee__button--custom\):active$/', [
      'color' => '#fff',
      'background-color' => $red,
    ]);
    $this->assertNotNull($active, 'Press: white text on a #d93838 fill.');
    // Beats the theme's .usa-button--outline:hover (0-2-0).
    $this->assertGreaterThan([0, 2, 0], self::specificity($hover[0]));
    $this->assertGreaterThanOrEqual(ButtonStyles::MIN_TEXT, ButtonStyles::ratio('#ffffff', $red));
    $this->assertGreaterThanOrEqual(ButtonStyles::MIN_TEXT, ButtonStyles::ratio($red, '#ffffff'));
    $focus = $this->find('/\.fee__print:focus$/', ['outline-color' => 'var(--fee-link, #1a4480)']);
    $this->assertNotNull($focus, 'Focus ring is link blue.');
    $this->assertGreaterThanOrEqual(3.0, ButtonStyles::ratio('#1a4480', '#ffffff'));
  }

  /**
   * The tinted (custom) Print button is unchanged: #811818, white on hover.
   */
  public function testTintsUnchanged(): void {
    $b = ButtonStyles::build('secondary', '', 'fee', '#a9b2c9');
    $this->assertContains('fee__button--custom', $b['classes']);
    $this->assertStringContainsString('--fee-btn-fg:#811818;', $b['style']);
    $this->assertStringContainsString('--fee-btn-hover-fg:#ffffff;', $b['style']);
    $this->assertSame(['classes' => ['usa-button', 'usa-button--outline'], 'style' => ''], ButtonStyles::build('secondary', '', 'fee', '#ffffff'));
  }

  /**
   * The no-JavaScript heading label is not recolored by the theme either.
   */
  public function testPlainSortLabelTakesHeaderColor(): void {
    $hit = $this->find('/span\[data-fee-sort-plain\]$/', ['color' => 'inherit']);
    $this->assertNotNull($hit, 'A "span[data-fee-sort-plain] { color: inherit }" rule exists.');
    $this->assertGreaterThan(self::THEME_SPAN_RULE, self::specificity($hit[0]), $hit[0] . ' beats .bg-meckco-color-white span');
  }

}
