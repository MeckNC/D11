<?php

declare(strict_types=1);

namespace Drupal\document_list;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;

/**
 * The card top bar color (1.4.4, MeckNC Colors Addendum 17).
 *
 * One MeckNC Colors picker for the top bar of Grid cards and the side bar of
 * Compact cards, nothing else on the card. The picker opens on the color the
 * bar has always had (primary-color-teal), and that color prints nothing new,
 * so saved blocks render the same HTML. Any other color prints "--docl-bar:
 * var(--meck-county-2020-*, #hex)" on the component root; the CSS reads it with
 * the old color as the fallback.
 */
final class CardBar {

  /**
   * The bar color before 1.4.x pickers (theme name).
   */
  public const DEFAULT = 'primary-color-teal';

  /**
   * The CSS custom property the bar reads first.
   */
  public const CSS_VAR = '--docl-bar';

  /**
   * The setting key.
   */
  public const KEY = 'bar_color';

  /**
   * Non-text contrast the bar needs (WCAG 2.2 1.4.11).
   */
  public const MIN_RATIO = 3.0;

  /**
   * The spec field (accent colors, no empty choice, opens on DEFAULT).
   *
   * @param string $group
   *   The editor form group of the other display settings.
   */
  public static function field(string $group = 'display'): array {
    return ComponentColors::specField('accent', [
      'title' => 'Card accent bar color',
      'default' => self::DEFAULT,
      'color_aliases' => TRUE,
      'description' => 'The color of the top bar of Grid cards and the side bar of Compact cards. It starts on the color it has always had. Needs at least 3:1 against the card and the background around it.',
      'group' => $group,
    ], FALSE);
  }

  /**
   * The saved value as a theme name (DEFAULT when missing or unknown).
   */
  public static function value(mixed $value): string {
    $name = ComponentColors::key($value, 'accent', TRUE);
    return $name === '' ? self::DEFAULT : $name;
  }

  /**
   * The inline style for the component root ('' for the default color).
   */
  public static function style(mixed $value): string {
    $name = self::value($value);
    if ($name === self::DEFAULT) {
      return '';
    }
    if (!isset(ComponentColors::COLORS[$name])) {
      // A palette ref from any visible group (meck_component_base 1.5.0).
      $css = ComponentColors::isRef($name) ? ComponentColors::cssValue($name) : NULL;
      return $css === NULL ? '' : self::CSS_VAR . ': ' . $css;
    }
    $color = ComponentColors::COLORS[$name];
    return self::CSS_VAR . ': var(--meck-' . str_replace(['/', '_'], '-', $color['ref']) . ', ' . $color['hex'] . ')';
  }

  /**
   * The backgrounds the bar touches: label => hex.
   *
   * @return array<string, string>
   *   The card (or box) background and the background around it.
   */
  public static function backgrounds(mixed $background): array {
    $section = ComponentColors::key($background, 'background', TRUE);
    $out = ['card background' => '#ffffff'];
    if ($section !== '' && ($hex = ComponentColors::hex($section)) !== NULL) {
      $out['section background'] = $hex;
    }
    return $out;
  }

  /**
   * The lowest ratio of a bar color against the backgrounds it touches.
   *
   * @return array{0: float, 1: string, 2: string}
   *   Ratio, background label and background hex.
   */
  public static function lowest(mixed $value, mixed $background): array {
    $hex = (string) (ComponentColors::hex(self::value($value)) ?? '');
    $low = [INF, '', ''];
    foreach (self::backgrounds($background) as $label => $bg) {
      $ratio = $hex === '' ? 0.0 : ButtonStyles::ratio($hex, $bg);
      if ($ratio < $low[0]) {
        $low = [$ratio, $label, $bg];
      }
    }
    return $low;
  }

  /**
   * An error when a chosen (non-default) bar color is under 3:1.
   *
   * The default is never refused, so a saved block can always be saved
   * again unchanged.
   */
  public static function error(mixed $value, mixed $background): ?TranslatableMarkup {
    if (self::value($value) === self::DEFAULT) {
      return NULL;
    }
    [$ratio, $label, $bg] = self::lowest($value, $background);
    if ($ratio >= self::MIN_RATIO) {
      return NULL;
    }
    return new TranslatableMarkup('Card accent bar color: @color is only @ratio:1 against the @where (@hex); pick a color with at least 3:1.', [
      '@color' => ComponentColors::label(self::value($value)),
      '@ratio' => number_format(floor($ratio * 100) / 100, 2),
      '@where' => $label,
      '@hex' => $bg,
    ]);
  }

}
