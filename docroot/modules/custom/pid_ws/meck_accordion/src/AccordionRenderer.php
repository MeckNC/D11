<?php

declare(strict_types=1);

namespace Drupal\meck_accordion;

use Drupal\meck_colors\Palette;
use Drupal\meck_component_base\ButtonStyles;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\FormattedText;
use Drupal\meck_fontawesome\Icon;

/**
 * Builds the front-end render array of a Meck Accordion.
 */
final class AccordionRenderer {

  /**
   * The render array (empty when there are no panels).
   */
  public static function build(array $data): array {
    $data = AccordionData::normalize($data);
    if ($data['panels'] === []) {
      return [];
    }
    $panels = [];
    foreach ($data['panels'] as $n => $panel) {
      $panels[] = [
        'title' => $panel['title'],
        'anchor' => $panel['anchor'],
        'open' => $panel['open'],
        'icon' => $panel['icon'] !== '' ? Icon::build($panel['icon'], $panel['icon_style']) : [],
        'body' => FormattedText::build($panel['body']['value'], $panel['body']['format'], 'accordion panel ' . ($n + 1)),
      ];
    }
    $colors = [];
    $foregrounds = [];
    foreach (['header', 'panel'] as $surface) {
      $value = $data[$surface . '_color'];
      if ($value !== '') {
        $colors[$surface . '-bg'] = $value;
        $foregrounds[] = '--meck-block-' . $surface . '-fg: ' . ButtonStyles::textOn(ComponentColors::hex($value));
      }
    }
    $build = [
      '#theme' => 'meck_accordion',
      '#style' => $data['style'],
      '#heading_level' => $data['heading_level'],
      '#heading_class' => $data['heading_display'] !== '' ? 'meckco-heading-' . $data['heading_display'] : '',
      '#expand_all' => $data['expand_all'],
      '#controls' => implode(' ', array_map(static fn(array $p): string => $p['anchor'] . '-panel', $data['panels'])),
      '#panels' => $panels,
      '#attached' => ['library' => ['meck_accordion/accordion']],
    ];
    if ($data['heading_display'] !== '') {
      $build['#attached']['library'][] = 'meck_component_base/heading';
    }
    if ($colors) {
      $build['#color_style'] = implode('; ', [ComponentColors::blockStyle($colors), ...$foregrounds]);
      $build['#header_color'] = isset($colors['header-bg']);
      $build['#panel_color'] = isset($colors['panel-bg']);
      $build['#attached']['library'][] = 'meck_accordion/colors';
    }
    $build['#cache']['tags'] = Palette::TAGS;
    return $build;
  }

}
