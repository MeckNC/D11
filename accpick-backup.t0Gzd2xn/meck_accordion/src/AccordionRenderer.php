<?php

declare(strict_types=1);

namespace Drupal\meck_accordion;

use Drupal\meck_component_base\FormattedText;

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
        'body' => FormattedText::build($panel['body']['value'], $panel['body']['format'], 'accordion panel ' . ($n + 1)),
      ];
    }
    return [
      '#theme' => 'meck_accordion',
      '#style' => $data['style'],
      '#heading_level' => $data['heading_level'],
      '#expand_all' => $data['expand_all'],
      '#controls' => implode(' ', array_map(static fn(array $p): string => $p['anchor'] . '-panel', $data['panels'])),
      '#panels' => $panels,
      '#attached' => ['library' => ['meck_accordion/accordion']],
    ];
  }

}
