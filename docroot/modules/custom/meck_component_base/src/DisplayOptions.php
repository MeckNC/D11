<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

/**
 * Standard option lists for the "Display" group (plain names, no CSS).
 *
 * Plain strings: run them through TranslatableMarkup where they are shown
 * (the spec builders do).
 *
 * 1.4.2: the colors come from ComponentColors (the MeckNC Colors palette);
 * these constants stay for components that still read them and list the
 * same names and labels.
 */
final class DisplayOptions {

  /**
   * Standard "Background" options, in order; keys are the saved values.
   */
  public const BACKGROUNDS = [
    '' => 'None (use the section background)',
    'color-white' => 'White',
    'color-faded-purple' => 'Faded purple',
    'color-overlay-gray' => 'Overlay gray',
  ];

  /**
   * Standard "Button color" options: 11 colors with readable button text.
   */
  public const BUTTON_COLORS = [
    '' => 'Theme color (no override)',
    'primary-color-purple' => 'Purple',
    'primary-color-teal' => 'Teal',
    'primary-color-poppy-red-adjusted' => 'Poppy red (adjusted)',
    'secondary-color-logo-blue' => 'Logo blue',
    'secondary-color-blue' => 'Blue',
    'secondary-color-gold' => 'Gold',
    'secondary-color-green' => 'Green',
    'secondary-color-cool-gray' => 'Cool gray',
    'text-color-black' => 'Black',
    'text-color-adjusted-cool-gray' => 'Adjusted cool gray',
  ];

  /**
   * Standard help for "Button color".
   */
  public const BUTTON_COLOR_HELP = 'The Primary button is filled and the Secondary button is outlined. Only colors that keep the button text easy to read are listed.';

  /**
   * Maps an old background value (CSS class names) to the standard key.
   */
  public static function background(mixed $value): string {
    // Theme names, bg-meckco- classes and (1.4.2) palette refs such as
    // "county_2020/white".
    return ComponentColors::key($value, 'background');
  }

  /**
   * Spec field for "Background" (palette picker in 1.4.2 spec builders).
   */
  public static function backgroundField(array $def = []): array {
    return ComponentColors::specField('background', $def + ['title' => 'Background']);
  }

  /**
   * Spec field for "Button color" (palette picker in 1.4.2 spec builders).
   */
  public static function buttonColorField(array $def = []): array {
    return ComponentColors::specField('button', $def + [
      'title' => 'Button color',
      'description' => self::BUTTON_COLOR_HELP,
    ]);
  }

}
