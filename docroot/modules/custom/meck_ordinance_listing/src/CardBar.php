<?php

declare(strict_types=1);

namespace Drupal\meck_ordinance_listing;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;

/**
 * The card top bar color (1.0.9, MeckNC Colors Addendum 17).
 *
 * One MeckNC Colors picker for the top bar of each ordinance card, nothing else
 * on the card. The picker opens on the color the bar has always had
 * (primary-color-teal). That color is not saved (the setting is left out), so
 * saved blocks keep the same settings, ids and HTML. Any other color prints
 * "--meck-ol-bar: var(--meck-county-2020-*, #hex)" on the component root; the
 * CSS reads it with the old color as the fallback.
 */
final class CardBar {

  /**
   * The bar color before the picker (theme name).
   */
  public const DEFAULT = 'primary-color-teal';

  /**
   * The CSS custom property the bar reads first.
   */
  public const CSS_VAR = '--meck-ol-bar';

  /**
   * The block setting key (only saved for a non-default color).
   */
  public const KEY = 'card_bar';

  /**
   * Non-text contrast the bar needs (WCAG 2.2 1.4.11).
   */
  public const MIN_RATIO = 3.0;

  /**
   * The backgrounds the bar touches: the white card and the page.
   */
  public const BACKGROUNDS = ['card background' => '#ffffff', 'page background' => '#ffffff'];

  /**
   * The saved value as a theme name (DEFAULT when missing or unknown).
   */
  public static function value(mixed $value): string {
    $name = ComponentColors::key($value, 'accent', TRUE);
    return $name === '' ? self::DEFAULT : $name;
  }

  /**
   * The value to save: NULL (leave the key out) for the default color.
   */
  public static function toSave(mixed $value): ?string {
    $name = self::value($value);
    return $name === self::DEFAULT ? NULL : $name;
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
   * The form element: the palette picker, or a select without meck_colors.
   */
  public static function element(mixed $value): array {
    $element = [
      '#title' => new TranslatableMarkup('Card top bar color'),
      '#description' => new TranslatableMarkup('The color of the top bar of each ordinance card. It starts on the color it has always had. Needs at least 3:1 against the white card and the page.'),
    ];
    $picker = ComponentColors::element('accent', self::value($value), $element, FALSE);
    if ($picker !== NULL) {
      return $picker;
    }
    return $element + [
      '#type' => 'select',
      '#options' => ComponentColors::options('accent'),
      '#default_value' => self::value($value),
    ];
  }

  /**
   * The lowest ratio against the backgrounds: [ratio, label, hex].
   *
   * @return array{0: float, 1: string, 2: string}
   *   Ratio, background label and background hex.
   */
  public static function lowest(mixed $value): array {
    $hex = (string) (ComponentColors::hex(self::value($value)) ?? '');
    $low = [INF, '', ''];
    foreach (self::BACKGROUNDS as $label => $bg) {
      $ratio = $hex === '' ? 0.0 : ButtonStyles::ratio($hex, $bg);
      if ($ratio < $low[0]) {
        $low = [$ratio, $label, $bg];
      }
    }
    return $low;
  }

  /**
   * An error when a chosen (non-default) bar color is under 3:1.
   */
  public static function error(mixed $value): ?TranslatableMarkup {
    if (self::value($value) === self::DEFAULT) {
      return NULL;
    }
    [$ratio, $label, $bg] = self::lowest($value);
    if ($ratio >= self::MIN_RATIO) {
      return NULL;
    }
    return new TranslatableMarkup('Card top bar color: @color is only @ratio:1 against the @where (@hex); pick a color with at least 3:1.', [
      '@color' => ComponentColors::label(self::value($value)),
      '@ratio' => number_format(floor($ratio * 100) / 100, 2),
      '@where' => $label,
      '@hex' => $bg,
    ]);
  }

}
