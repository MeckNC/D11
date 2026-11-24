<?php

declare(strict_types=1);

namespace Drupal\preparedness_checklist;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the preparedness checklist render array.
 */
final class PreparednessRenderer {

  use HeadingSettingsTrait;

  /**
   * Background setting => hex, for button contrast.
   */
  public const BACKGROUNDS = [
    '' => '#ffffff',
    'color-white' => '#ffffff',
    'color-faded-purple' => '#f5f5fa',
    'color-overlay-gray' => '#f5f5f6',
  ];

  /**
   * Group heading colors.
   */
  public const GROUP_COLORS = ['primary-color-purple', 'primary-color-teal', 'secondary-color-logo-blue', 'text-color-black'];

  /**
   * Splits a textarea into clean item lines.
   *
   * @return string[]
   *   Trimmed, non-empty lines without leading bullets.
   */
  public static function lines(string $text): array {
    $out = [];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
      $line = trim(preg_replace('/^\s*(?:[-*\x{2022}\x{2013}]|\d+[.)])\s+/u', '', $line) ?? '');
      if ($line !== '') {
        $out[] = $line;
      }
    }
    return $out;
  }

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $id = Html::getUniqueId('prep-' . substr(hash('sha256', $seed), 0, 8));
    $groups = [];
    $total = 0;
    foreach ($section['groups'] ?? [] as $d) {
      if (PreparednessData::isEmptyItem('groups', $d)) {
        continue;
      }
      $items = [];
      foreach (array_slice(static::lines((string) $d['items']), 0, 30) as $n => $line) {
        // The storage key follows the wording, so reordering keeps checks.
        $items[] = ['text' => $line, 'key' => substr(hash('sha256', mb_strtolower(trim($d['name']) . '|' . $line)), 0, 12), 'id' => $id . '-' . count($groups) . '-' . $n];
      }
      if (!$items) {
        continue;
      }
      $total += count($items);
      $groups[] = ['name' => $d['name'], 'items' => $items];
    }
    if (!$groups) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
    $primary = ButtonStyles::build('primary', $section['button_color'], 'prep', $bg);
    $secondary = ButtonStyles::build('secondary', $section['button_color'], 'prep', $bg);
    $heading = static::headingProps($section);
    $build = [
      '#type' => 'component',
      '#component' => 'preparedness_checklist:preparedness-checklist',
      '#props' => [
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section, ['accent' => ComponentColors::refPick($section['group_color'], TRUE)]),
        // 1.1.0: a palette ref is the "block" group color
        // (--meck-block-accent in block_style).
        'group_color' => ComponentColors::refPick($section['group_color'], TRUE) !== '' ? 'block' : (in_array($section['group_color'], static::GROUP_COLORS, TRUE) ? $section['group_color'] : 'primary-color-purple'),
        'columns' => in_array($section['columns'], ['1', '2', '3'], TRUE) ? $section['columns'] : '3',
        'groups' => $groups,
        'total' => $total,
        'storage_key' => !empty($section['remember']) ? 'meck-checklist:' . substr(hash('sha256', $seed), 0, 16) : '',
        'note' => !empty($section['remember']) ? trim((string) $section['privacy_note']) : '',
        'show_progress' => !empty($section['show_progress']),
        'print' => !empty($section['show_print']) ? ['text' => $section['print_text'] ?: (string) new TranslatableMarkup('Print checklist'), 'classes' => implode(' ', $primary['classes']), 'style' => $primary['style']] : NULL,
        'clear' => !empty($section['show_clear']) ? ['text' => $section['clear_text'] ?: (string) new TranslatableMarkup('Clear all'), 'classes' => implode(' ', $secondary['classes']), 'style' => $secondary['style']] : NULL,
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'preparedness_checklist/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

}
