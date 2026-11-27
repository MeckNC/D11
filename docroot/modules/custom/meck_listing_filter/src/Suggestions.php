<?php

declare(strict_types=1);

namespace Drupal\meck_listing_filter;

/**
 * Predictive suggestions for the Keyword box, made from a saved copy.
 *
 * The browser loads the list once and matches as the visitor types, so
 * typing never queries SearchStax. Three kinds:
 * - item: a service, property or park; picking it opens its page;
 * - option: a filter option (a department, an amenity); picking it ticks
 *   that box, and the results change when Apply is pressed;
 * - word: a synonym; picking it fills the Keyword box.
 */
final class Suggestions {

  /**
   * Most suggestions in one list.
   */
  public const MAX = 3000;

  /**
   * Builds the list.
   *
   * @param array[] $items
   *   Snapshot items.
   * @param array<string, array{label: string}> $facets
   *   The source's facet groups.
   * @param array<string, string[]> $synonyms
   *   Searcher::parseSynonyms() output.
   *
   * @return array[]
   *   Each: type, label, and url (item), group/group_label/key (option).
   *   Items first (A to Z), then options, then words.
   */
  public static function build(array $items, array $facets, array $synonyms = []): array {
    $out = [];
    $seen = [];
    $titles = [];
    foreach ($items as $item) {
      $label = trim((string) ($item['title'] ?? ''));
      $url = trim((string) ($item['url'] ?? ''));
      if ($label === '' || !preg_match('#^(https?://|/)#i', $url)) {
        continue;
      }
      $id = 'i|' . mb_strtolower($label) . '|' . $url;
      if (isset($seen[$id])) {
        continue;
      }
      $seen[$id] = TRUE;
      $titles[] = ['type' => 'item', 'label' => $label, 'url' => $url];
    }
    usort($titles, static fn(array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

    $options = [];
    foreach ($items as $item) {
      foreach ((array) ($item['facets'] ?? []) as $group => $values) {
        if (!isset($facets[$group])) {
          continue;
        }
        foreach ((array) $values as $key => $label) {
          $id = 'o|' . $group . '|' . $key;
          if (isset($seen[$id]) || trim((string) $label) === '') {
            continue;
          }
          $seen[$id] = TRUE;
          $option = [
            'type' => 'option',
            'label' => trim((string) $label),
            'group' => (string) $group,
            'group_label' => (string) $facets[$group]['label'],
            'key' => (string) $key,
          ];
          $icon = (string) ($facets[$group]['option_icons'][$key] ?? '');
          if ($icon !== '') {
            $option['icon'] = $icon;
          }
          $options[] = $option;
        }
      }
    }
    usort($options, static fn(array $a, array $b): int => strnatcasecmp($a['label'], $b['label']));

    $words = [];
    foreach (array_keys($synonyms) as $word) {
      $word = (string) $word;
      if ($word !== '' && !isset($seen['w|' . $word])) {
        $seen['w|' . $word] = TRUE;
        $words[] = ['type' => 'word', 'label' => $word];
      }
    }
    sort($words);

    $out = array_merge($titles, $options, $words);
    return array_slice($out, 0, self::MAX);
  }

}
