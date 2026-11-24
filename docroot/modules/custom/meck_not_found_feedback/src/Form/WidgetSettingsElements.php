<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Form;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_not_found_feedback\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Title and button settings for the page not found block.
 */
final class WidgetSettingsElements {

  use HeadingSettingsTrait;

  /**
   * Form elements.
   *
   * @param array $values
   *   Current values.
   * @param bool $inherit
   *   TRUE in the block: add a "Use site-wide setting" empty option.
   */
  public static function elements(array $values, bool $inherit = FALSE): array {
    $site = new TranslatableMarkup('- Use site-wide setting -');
    $levels = [];
    foreach (self::$headingLevels as $n) {
      $levels[$n] = new TranslatableMarkup('H@n', ['@n' => $n]);
    }
    $display = ['' => new TranslatableMarkup('Same as the heading level')];
    foreach (self::$headingLevels as $n) {
      $display[$n] = new TranslatableMarkup('Looks like H@n', ['@n' => $n]);
    }
    $highlight = ['' => new TranslatableMarkup('None')];
    foreach (self::$headingHighlights as $key) {
      $highlight[$key] = ucfirst(str_replace(['primary-color-', 'secondary-color-', 'text-color-', '-'], ['', '', '', ' '], $key));
    }
    $colors = ButtonStyles::colorOptions();
    if ($inherit) {
      $levels = ['' => $site] + $levels;
      $display = ['' => $site] + $display;
      $highlight = ['' => $site] + $highlight;
      $colors = ['' => $site] + $colors;
    }
    $elements = [
      'heading' => [
        '#type' => 'textfield',
        '#title' => new TranslatableMarkup('Title (optional)'),
        '#default_value' => (string) ($values['heading'] ?? ''),
        '#maxlength' => 120,
        '#description' => new TranslatableMarkup('Empty: “Sorry, we can’t find that page”. Keep it short and plain.'),
        '#required' => FALSE,
      ],
      'heading_level' => [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Heading level'),
        '#options' => $levels,
        '#default_value' => (string) ($values['heading_level'] ?? ($inherit ? '' : '2')),
        '#description' => new TranslatableMarkup('The real heading level, for screen reader users. Use H1 only when the page has no other H1 (the page title is hidden). Most pages: H2. Headings inside the block are one level lower.'),
      ],
      'heading_display' => [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Display heading style'),
        '#options' => $display,
        '#default_value' => (string) ($values['heading_display'] ?? ''),
      ],
      'heading_highlight' => [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Highlight'),
        '#options' => $highlight,
        '#default_value' => (string) ($values['heading_highlight'] ?? ''),
      ],
      'heading_center' => [
        '#type' => 'checkbox',
        '#title' => new TranslatableMarkup('Text align center'),
        '#default_value' => !empty($values['heading_center']),
      ],
      'button_color' => [
        '#type' => 'select',
        '#title' => new TranslatableMarkup('Button color'),
        '#options' => $colors,
        '#default_value' => (string) ($values['button_color'] ?? ''),
        '#description' => new TranslatableMarkup('Only colors that keep the text easy to read are listed.'),
      ],
    ];
    // MeckNC Colors swatch pickers (meck_component_base 1.4.2) when
    // meck_colors is on; the same values are saved (theme names, or a
    // palette ref for a button color). The "" choice keeps its label.
    foreach (['heading_highlight' => 'highlight', 'button_color' => 'button'] as $key => $role) {
      $select = $elements[$key];
      $keep = array_flip(['#title', '#description']);
      $extra = array_intersect_key($select, $keep) + ['#empty_option' => $select['#options']['']];
      $picker = ComponentColors::element($role, $select['#default_value'], $extra, TRUE);
      if ($picker) {
        $elements[$key] = $picker;
      }
    }
    return $elements;
  }

  /**
   * Cleans submitted values.
   */
  public static function normalize(array $v, bool $inherit = FALSE): array {
    $level = (string) ($v['heading_level'] ?? '');
    $display = (string) ($v['heading_display'] ?? '');
    $highlight = (string) ($v['heading_highlight'] ?? '');
    // The picker submits palette refs ("county_2020/teal").
    if (!in_array($highlight, self::$headingHighlights, TRUE)) {
      $highlight = ComponentColors::key($highlight, 'highlight');
    }
    return [
      'heading' => trim(strip_tags((string) ($v['heading'] ?? ''))),
      'heading_level' => in_array($level, self::$headingLevels, TRUE) ? $level : ($inherit ? '' : '2'),
      'heading_display' => in_array($display, self::$headingLevels, TRUE) ? $display : '',
      // 1.1.0: a palette ref from any visible group is kept (rendered as an
      // inline --meck-block-highlight on the heading).
      'heading_highlight' => in_array($highlight, self::$headingHighlights, TRUE) || ComponentColors::refPick($highlight) !== '' ? $highlight : '',
      'heading_center' => !empty($v['heading_center']),
      'button_color' => ButtonStyles::color($v['button_color'] ?? ''),
    ];
  }

}
