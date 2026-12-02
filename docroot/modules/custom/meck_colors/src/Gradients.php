<?php

declare(strict_types=1);

namespace Drupal\meck_colors;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\meck_colors\Entity\MeckGradient;
use Drupal\meck_colors\Entity\MeckGradientInterface;

/**
 * The meck_colors.gradients service (1.1.4): gradient tokens.
 *
 * Components read gradients from here, never from a pasted list:
 * @code
 * $gradients = \Drupal::service('meck_colors.gradients');
 * $gradients->options();                    // ['dark_blue' => 'Dark Blue', ...]
 * $gradients->css('dark_teal', 'right');    // The mirrored CSS value.
 * $gradients->cssVar('dark_teal', 'right'); // "var(--meck-gradient-dark-teal-right)"
 * $gradients->cssVar('dark_teal', 'solid'); // "var(--meck-gradient-dark-teal-solid)"
 * $gradients->solid('dark_teal');           // "#1F4751", the color under text.
 * $gradients->cssVar('dark_teal', 'mobile'); // The phone gradient (1.1.5).
 * @endcode
 *
 * The generated token stylesheet (meck_colors/tokens) also has, for each
 * gradient, --meck-gradient-{id}-left, --meck-gradient-{id}-right (mirrored)
 * and --meck-gradient-{id}-solid on :root (plus --meck-gradient-{id}, the
 * same as -left), the classes .meck-gradient--{id} (left) and
 * .meck-gradient--{id}.meck-gradient--right, and the .meck-gradient-fade
 * helper (solid-to-transparent fades in any color; see fadeCss()).
 */
class Gradients {

  /**
   * The default gradient.
   */
  public const DEFAULT = 'dark_blue';

  /**
   * Sides.
   */
  public const SIDES = ['left', 'right'];

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Gradients in order, keyed by id.
   *
   * @return \Drupal\meck_colors\Entity\MeckGradientInterface[]
   */
  public function all(bool $include_hidden = FALSE): array {
    if (!$this->entityTypeManager->hasDefinition('meck_gradient')) {
      return [];
    }
    $list = $this->entityTypeManager->getStorage('meck_gradient')->loadMultiple();
    uasort($list, [MeckGradient::class, 'sort']);
    return array_filter($list, static fn(MeckGradientInterface $g) => ($include_hidden || !$g->isHidden()) && self::isSafe($g->getCss()));
  }

  /**
   * One gradient, or NULL.
   */
  public function get(string $id): ?MeckGradientInterface {
    return $this->all(TRUE)[$id] ?? NULL;
  }

  /**
   * Select options: [id => label]. Hidden ones only if $keep is one of them.
   */
  public function options(?string $keep = NULL): array {
    $out = [];
    foreach ($this->all(TRUE) as $id => $g) {
      if (!$g->isHidden() || $id === $keep) {
        $out[$id] = (string) $g->label();
      }
    }
    return $out;
  }

  /**
   * The CSS background value for a side, or NULL for an unknown id.
   */
  public function css(string $id, string $side = 'left'): ?string {
    $g = $this->get($id);
    if (!$g) {
      return NULL;
    }
    return $side === 'right' ? self::mirror($g->getCss()) : $g->getCss();
  }

  /**
   * The solid color under the text, such as "#213F7D", or NULL.
   */
  public function solid(string $id): ?string {
    $g = $this->get($id);
    return $g ? self::solidOf($g->getCss()) : NULL;
  }

  /**
   * "var(--meck-gradient-dark-blue-left)" (or "-right", "-solid"), or NULL.
   */
  public function cssVar(string $id, string $side = 'left'): ?string {
    return $this->get($id) ? 'var(' . self::token($id, $side) . ')' : NULL;
  }

  /**
   * The CSS custom property name for an id and side.
   *
   * @param string $side
   *   "left", "right" (mirrored), "solid", "mobile" (the phone gradient,
   *   1.1.5) or "mobile-right" (mirrored); "" gives the unsuffixed name,
   *   which holds the same value as "left".
   */
  public static function token(string $id, string $side = 'left'): string {
    $side = in_array($side, ['left', 'right', 'solid', 'mobile', 'mobile-right', ''], TRUE) ? $side : 'left';
    return '--meck-gradient-' . str_replace('_', '-', $id) . ($side === '' ? '' : '-' . $side);
  }

  /**
   * Mirrors a left-side value so it reads right to left.
   *
   * Every linear-gradient angle becomes 360 - angle (83.88deg -> 276.12deg,
   * 129deg -> 231deg); "to left" and "to right" swap. Stops are kept.
   */
  public static function mirror(string $css): string {
    $css = preg_replace_callback('/(linear-gradient\(\s*)(-?\d+(?:\.\d+)?)deg/i', static function (array $m): string {
      $angle = fmod(360 - (float) $m[2], 360);
      if ($angle < 0) {
        $angle += 360;
      }
      return $m[1] . self::number($angle) . 'deg';
    }, $css);
    return preg_replace_callback('/(linear-gradient\(\s*to\s+(?:(?:top|bottom)\s+)?)(left|right)\b/i', static fn(array $m) => $m[1] . (strtolower($m[2]) === 'left' ? 'right' : 'left'), $css);
  }

  /**
   * The first solid color stop (the lightest color under the text).
   *
   * Every layer of the Figma gradients starts with a solid color; the first
   * layer's is the lighter one, so text contrast is checked against it.
   */
  public static function solidOf(string $css): ?string {
    return preg_match('/#[0-9a-f]{6}\b/i', $css, $m) ? strtoupper($m[0]) : NULL;
  }

  /**
   * Whether a value is a plain list of linear gradients (safe to print).
   */
  public static function isSafe(string $css): bool {
    return $css !== ''
      && strlen($css) <= 1000
      && preg_match('/^linear-gradient\(/i', $css) === 1
      && preg_match('/^[a-z0-9#%.,()\s-]+$/i', $css) === 1
      && substr_count($css, '(') === substr_count($css, ')');
  }

  /**
   * The CSS block appended to the token stylesheet.
   *
   * @param array $rows
   *   Each: id, label, css (left side), css_mobile (optional, phone).
   */
  public static function buildCss(array $rows): string {
    $rows = array_values(array_filter($rows, static fn(array $r) => preg_match('/^[a-z0-9_]+$/', (string) $r['id']) && self::isSafe((string) $r['css'])));
    if (!$rows) {
      return '';
    }
    $lines = [':root {', '  /* Gradients (meck_colors 1.1.5): -left side, mirrored -right side, -solid color under text, -mobile (phone, over the photo) and mirrored -mobile-right; the unsuffixed name is -left. */'];
    foreach ($rows as $r) {
      $lines[] = '  ' . self::token($r['id'], 'left') . ': ' . $r['css'] . ';';
      $lines[] = '  ' . self::token($r['id'], 'right') . ': ' . self::mirror($r['css']) . ';';
      if ($solid = self::solidOf($r['css'])) {
        $lines[] = '  ' . self::token($r['id'], 'solid') . ': ' . $solid . ';';
      }
      $lines[] = '  ' . self::token($r['id'], '') . ': var(' . self::token($r['id'], 'left') . ');';
      $mobile = (string) ($r['css_mobile'] ?? '');
      if ($mobile !== '' && self::isSafe($mobile)) {
        $lines[] = '  ' . self::token($r['id'], 'mobile') . ': ' . $mobile . ';';
        $lines[] = '  ' . self::token($r['id'], 'mobile-right') . ': ' . self::mirror($mobile) . ';';
      }
    }
    $lines[] = '}';
    foreach ($rows as $r) {
      $class = '.meck-gradient--' . str_replace('_', '-', $r['id']);
      $lines[] = $class . ' { background-image: var(' . self::token($r['id'], 'left') . '); }';
      $lines[] = $class . '.meck-gradient--right { background-image: var(' . self::token($r['id'], 'right') . '); }';
    }
    return implode("\n", $lines) . "\n" . self::fadeCss();
  }

  /**
   * The .meck-gradient-fade helper: solid-to-transparent fades.
   *
   * Components that fade a gradient's solid color into a photo use these
   * instead of writing their own gradient CSS. Put the class on the element
   * (its ::before and ::after get the properties too) and set, on it, a
   * pseudo-element or an ancestor:
   * - --meck-gradient-fade-color: a token, such as
   *   var(--meck-gradient-dark-blue-solid) (default: Dark Blue's solid).
   * - --meck-gradient-fade-strength: how much of the color at the solid end
   *   (default 100%; 55% is a light shade).
   * - --meck-gradient-fade-from / --meck-gradient-fade-to: where the solid
   *   part ends and where the fade reaches transparent (default 0% / 100%).
   * Then use var(--meck-gradient-fade-left) (solid at the left),
   * var(--meck-gradient-fade-right) or var(--meck-gradient-fade-up) (solid
   * at the bottom) as a background.
   */
  public static function fadeCss(): string {
    $stop = 'color-mix(in srgb, var(--meck-gradient-fade-color, var(' . self::token(self::DEFAULT, 'solid') . ')) var(--meck-gradient-fade-strength, 100%), transparent) var(--meck-gradient-fade-from, 0%), transparent var(--meck-gradient-fade-to, 100%)';
    return implode("\n", [
      '/* Fades (meck_colors 1.1.4): a token color to transparent. */',
      '.meck-gradient-fade,',
      '.meck-gradient-fade::before,',
      '.meck-gradient-fade::after {',
      '  --meck-gradient-fade-left: linear-gradient(90deg, ' . $stop . ');',
      '  --meck-gradient-fade-right: linear-gradient(270deg, ' . $stop . ');',
      '  --meck-gradient-fade-up: linear-gradient(0deg, ' . $stop . ');',
      '}',
    ]) . "\n";
  }

  /**
   * The rows buildCss() expects, from config.
   */
  public function rows(): array {
    $rows = [];
    foreach ($this->all(TRUE) as $id => $g) {
      $rows[] = ['id' => $id, 'label' => (string) $g->label(), 'css' => $g->getCss(), 'css_mobile' => $g->getCssMobile()];
    }
    return $rows;
  }

  /**
   * "276.12" for 276.12, "231" for 231.0.
   */
  protected static function number(float $value): string {
    $s = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');
    return $s === '' || $s === '-0' ? '0' : $s;
  }

}
