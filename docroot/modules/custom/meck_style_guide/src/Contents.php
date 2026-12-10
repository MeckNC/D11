<?php

declare(strict_types=1);

namespace Drupal\meck_style_guide;

use Drupal\Component\Utility\Html;
use Drupal\Core\Render\Element;
use Drupal\layout_builder\Section;
use Drupal\node\NodeInterface;

/**
 * The Contents box: parts from the page's H2 Meck Headings, in groups.
 *
 * The box is added to the node's full view by the module, not placed as a
 * Layout Builder block, so it can't be added, moved or removed in Layout
 * Builder. It goes into the empty last column of the first multi-column
 * section after the title band (where the old embed-code box sat), or on
 * its own under the first section when there is no such column.
 */
final class Contents {

  /**
   * The page's parts: its numbered H2 Meck Headings, in page order.
   *
   * When any H2 Meck Heading starts with a number ("2. Colors"), only those
   * are parts, numbered as written, so demo headings on the page are left
   * out. When none does, every H2 Meck Heading is a part, numbered in order.
   *
   * @param \Drupal\layout_builder\Section[] $sections
   *   The node's sections.
   *
   * @return array
   *   Rows of [number, label, anchor, delta, region, uuid, generated].
   */
  public static function parts(array $sections): array {
    $headings = [];
    foreach ($sections as $delta => $section) {
      foreach (static::regionNames($section) as $region) {
        foreach ($section->getComponentsByRegion($region) as $uuid => $component) {
          $config = $component->get('configuration') ?? [];
          if (($config['id'] ?? '') !== 'meck_heading' || (string) ($config['heading_level'] ?? '2') !== '2') {
            continue;
          }
          $text = trim((string) ($config['heading'] ?? ''));
          if ($text !== '') {
            $headings[] = [$text, trim((string) ($config['anchor'] ?? '')), $delta, $region, $uuid];
          }
        }
      }
    }
    $numbered = array_filter($headings, fn($h) => static::number($h[0]) !== NULL);
    if ($numbered) {
      $headings = array_values($numbered);
    }

    $parts = [];
    $used = [];
    foreach ($headings as $i => [$text, $anchor, $delta, $region, $uuid]) {
      $label = static::label($text);
      $generated = $anchor === '';
      $anchor = $generated ? static::slug($label) : Html::cleanCssIdentifier($anchor);
      $base = $anchor;
      for ($n = 2; isset($used[$anchor]); $n++) {
        $anchor = $base . '-' . $n;
      }
      $used[$anchor] = TRUE;
      $parts[] = [
        'number' => $numbered ? static::number($text) : $i + 1,
        'label' => $label,
        'anchor' => $anchor,
        'delta' => $delta,
        'region' => $region,
        'uuid' => $uuid,
        'generated' => $generated,
      ];
    }
    return $parts;
  }

  /**
   * The part number a heading starts with ("2. Colors" is 2), or NULL.
   *
   * The number needs its period; sub-part numbers such as "2.1" and
   * headings like "2026 budget" don't count.
   */
  public static function number(string $text): ?int {
    return preg_match('/^\s*(\d+)\.(?!\d)/u', $text, $m) ? (int) $m[1] : NULL;
  }

  /**
   * The link text: the heading up to its dash or colon.
   *
   * "1. Overview – page-level components" becomes "1. Overview".
   */
  public static function label(string $text): string {
    $short = preg_split('/\s+[–—-]\s+|:\s+/u', $text, 2)[0] ?? $text;
    return trim($short) !== '' ? trim($short) : $text;
  }

  /**
   * An anchor for a heading that has none: "1. Overview" → "sg-overview".
   */
  public static function slug(string $label): string {
    $words = preg_replace('/^[\d.\s]+/u', '', $label);
    $slug = Html::cleanCssIdentifier(mb_strtolower(trim((string) $words)));
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
    return 'sg-' . ($slug !== '' ? $slug : 'part');
  }

  /**
   * Parses the Contents groups field: "Group name | first part number".
   *
   * @return array
   *   [first part number => group name], sorted by number.
   */
  public static function parseGroups(string $text): array {
    $groups = [];
    foreach (preg_split('/\R/u', $text) as $line) {
      if (!preg_match('/^\s*(.+?)\s*\|\s*(\d+)\s*$/u', $line, $m)) {
        continue;
      }
      $start = (int) $m[2];
      if ($start >= 1 && !isset($groups[$start])) {
        $groups[$start] = $m[1];
      }
    }
    ksort($groups);
    return $groups;
  }

  /**
   * The box's items: single parts and groups of parts.
   *
   * @return array
   *   Rows of ['link' => part] or ['group' => name, 'id' => id,
   *   'links' => parts]; groups with no parts are left out.
   */
  public static function tree(array $parts, array $groups): array {
    $items = [];
    $starts = array_keys($groups);
    foreach ($parts as $part) {
      $start = NULL;
      foreach ($starts as $s) {
        if ($s <= $part['number']) {
          $start = $s;
        }
      }
      if ($start === NULL) {
        $items[] = ['link' => $part];
        continue;
      }
      $key = 'g' . $start;
      if (!isset($items[$key])) {
        $items[$key] = ['group' => $groups[$start], 'id' => 'sg-nav-' . $start, 'links' => []];
      }
      $items[$key]['links'][] = $part;
    }
    return array_values($items);
  }

  /**
   * Adds the box (and any missing heading anchors) to a full node view.
   */
  public static function attach(array &$build, NodeInterface $node): void {
    if (empty($build['_layout_builder']) || !$node->hasField('layout_builder__layout')) {
      return;
    }
    $sections = static::sections($node);
    $parts = static::parts($sections);
    if (!$parts) {
      return;
    }
    foreach ($parts as $part) {
      if ($part['generated'] && isset($build['_layout_builder'][$part['delta']][$part['region']][$part['uuid']])) {
        $build['_layout_builder'][$part['delta']][$part['region']][$part['uuid']]['#attributes']['id'] = $part['anchor'];
      }
    }
    $groups = $node->hasField(TypeSetup::GROUPS) ? static::parseGroups((string) $node->get(TypeSetup::GROUPS)->value) : [];
    $palette = \Drupal::hasService('meck_colors.palette') ? \Drupal::service('meck_colors.palette') : NULL;
    $style = [];
    foreach (['--sg-accent' => 'county_2020/teal', '--sg-bar' => 'park_and_rec/light_orange_darker'] as $prop => $ref) {
      if ($palette && ($var = $palette->cssVar($ref))) {
        $style[] = $prop . ': ' . $var;
      }
    }
    $box = [
      '#theme' => 'meck_style_guide_contents',
      '#items' => static::tree($parts, $groups),
      '#style' => implode('; ', $style),
      '#attached' => ['library' => ['meck_style_guide/contents']],
    ];

    $layout = &$build['_layout_builder'];
    foreach ($sections as $delta => $section) {
      if ($delta === 0 || !isset($layout[$delta])) {
        continue;
      }
      $regions = static::regionNames($section);
      if (count($regions) < 2) {
        continue;
      }
      $last = end($regions);
      $existing = $layout[$delta][$last] ?? [];
      if (!$section->getComponentsByRegion($last) && !Element::children($existing)) {
        $layout[$delta][$last] = ['meck_style_guide_contents' => $box];
        return;
      }
      break;
    }
    // No empty column: the box goes on its own under the first section.
    $wrapped = ['#type' => 'container', '#attributes' => ['class' => ['meck-style-guide-contents-standalone']], 'box' => $box];
    $rebuilt = [];
    foreach ($layout as $key => $value) {
      $rebuilt[$key] = $value;
      if ($key === 0) {
        $rebuilt['meck_style_guide_contents'] = $wrapped;
      }
    }
    $layout = $rebuilt;
  }

  /**
   * The node's sections: its own layout, or the type's default.
   *
   * @return \Drupal\layout_builder\Section[]
   *   The sections.
   */
  public static function sections(NodeInterface $node): array {
    $field = $node->get('layout_builder__layout');
    if (!$field->isEmpty()) {
      return $field->getSections();
    }
    $display = \Drupal::service('entity_display.repository')->getViewDisplay('node', $node->bundle(), 'default');
    return method_exists($display, 'getSections') ? $display->getSections() : [];
  }

  /**
   * A section's region names in layout order.
   */
  protected static function regionNames(Section $section): array {
    try {
      return $section->getLayout()->getPluginDefinition()->getRegionNames();
    }
    catch (\Throwable) {
      $names = [];
      foreach ($section->getComponents() as $component) {
        $names[$component->getRegion()] = TRUE;
      }
      return array_keys($names);
    }
  }

}
