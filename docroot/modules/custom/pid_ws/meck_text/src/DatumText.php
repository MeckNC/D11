<?php

declare(strict_types=1);

namespace Drupal\meck_text;

use Drupal\layout_builder\SectionStorageInterface;

/**
 * Reads Datum text blocks (datum_block:text) for the preview-first import.
 *
 * Read only: nothing here changes a layout. The Datum block's settings keep
 * the text in values.text.value and values.text.format, where values is an
 * array or a JSON string.
 */
final class DatumText {

  /**
   * The Datum text block plugin id.
   */
  public const PLUGIN = 'datum_block:text';

  /**
   * The text and format of one Datum text block, or NULL.
   *
   * @return array{value: string, format: ?string}|null
   *   NULL when the settings hold no text.
   */
  public static function extract(array $configuration): ?array {
    $values = $configuration['values'] ?? NULL;
    if (is_string($values)) {
      $values = json_decode($values, TRUE);
    }
    if (is_array($values) && isset($values['__json__']) && is_array($values['__json__'])) {
      $values = $values['__json__'];
    }
    if (!is_array($values)) {
      return NULL;
    }
    $text = $values['text'] ?? NULL;
    if (is_string($text)) {
      $text = ['value' => $text, 'format' => NULL];
    }
    if (!is_array($text) || !is_string($text['value'] ?? NULL)) {
      return NULL;
    }
    $format = $text['format'] ?? NULL;
    return [
      'value' => $text['value'],
      'format' => is_string($format) && preg_match('/^[a-z0-9_]{1,255}$/', $format) ? $format : NULL,
    ];
  }

  /**
   * Plain-text snippet for a list label.
   */
  public static function snippet(string $html, int $length = 70): string {
    $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    return mb_strlen($plain) > $length ? rtrim(mb_substr($plain, 0, $length - 1)) . '…' : $plain;
  }

  /**
   * The Datum text blocks in a layout that have text, in page order.
   *
   * @return array<string, array{value: string, format: ?string, section: int, region: string, snippet: string}>
   *   Keyed by component uuid.
   */
  public static function candidates(SectionStorageInterface $storage): array {
    $out = [];
    foreach ($storage->getSections() as $delta => $section) {
      $components = $section->getComponents();
      uasort($components, static fn($a, $b) => [$a->getRegion(), $a->getWeight()] <=> [$b->getRegion(), $b->getWeight()]);
      foreach ($components as $uuid => $component) {
        if ($component->getPluginId() !== self::PLUGIN) {
          continue;
        }
        $text = self::extract($component->get('configuration') ?? []);
        if ($text === NULL || self::snippet($text['value']) === '') {
          continue;
        }
        $out[$uuid] = $text + [
          'section' => $delta + 1,
          'region' => $component->getRegion(),
          'snippet' => self::snippet($text['value']),
        ];
      }
    }
    return $out;
  }

}
