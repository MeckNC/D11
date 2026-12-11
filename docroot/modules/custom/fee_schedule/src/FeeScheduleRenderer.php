<?php

declare(strict_types=1);

namespace Drupal\fee_schedule;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the fee schedule render array.
 */
final class FeeScheduleRenderer {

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
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $cacheability->addCacheTags(['config:system.theme']);
    // 1.5.0: fees from a CSV file (no 200 limit), shown in the file's order
    // in one table; the service area is the category filter.
    $from_file = ($section['source'] ?? 'block') === 'file';
    if ($from_file) {
      $media = FeeScheduleData::loadMedia((string) ($section['data_file'] ?? ''));
      if ($media) {
        $cacheability->addCacheableDependency($media);
      }
      $read = FeeScheduleCsv::read($media);
      if ($read['file']) {
        $cacheability->addCacheableDependency($read['file']);
      }
      $fees = [];
      foreach ($read['rows'] as $row) {
        if (($row['service'] ?? '') === '') {
          continue;
        }
        $fees[] = [
          'category' => $row['category'] ?? '',
          'service' => $row['service'],
          'fee' => FeeScheduleCsv::formatCost($row['fee'] ?? ''),
          'unit' => $row['unit'] ?? '',
          'notes' => $row['notes'] ?? '',
          'code' => $row['code'] ?? '',
          'program' => $row['program'] ?? '',
        ];
      }
    }
    else {
      $fees = array_values(array_filter($section['fees'] ?? [], static fn (array $d): bool => !FeeScheduleData::isEmptyItem('fees', $d) && trim((string) $d['service']) !== ''));
    }
    if (!$fees) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $id = Html::getUniqueId('fee-' . substr(hash('sha256', $seed), 0, 8));
    $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';

    $groups = [];
    $has_cats = FALSE;
    $file_cats = [];
    if ($from_file) {
      // One group in the file's order; each row carries its service area.
      foreach ($fees as $d) {
        $cat = trim((string) $d['category']);
        if ($cat !== '') {
          $file_cats[mb_strtolower($cat)] ??= ['id' => $id . '-area-' . (count($file_cats) + 1), 'title' => $cat];
        }
      }
      $groups["\0file"] = ['title' => '', 'rows' => $fees];
    }
    foreach ($from_file ? [] : $fees as $d) {
      $cat = trim((string) $d['category']);
      $has_cats = $has_cats || $cat !== '';
      $key = $cat === '' ? "\0other" : mb_strtolower($cat);
      $groups[$key] ??= ['title' => $cat, 'rows' => []];
      $groups[$key]['rows'][] = $d;
    }
    if (isset($groups["\0other"])) {
      $other = $groups["\0other"];
      unset($groups["\0other"]);
      if ($has_cats) {
        $other['title'] = (string) new TranslatableMarkup('Other fees');
      }
      $groups["\0other"] = $other;
    }
    $has_unit = (bool) array_filter($fees, static fn (array $d): bool => trim((string) $d['unit']) !== '');
    $has_notes = (bool) array_filter($fees, static fn (array $d): bool => trim((string) $d['notes']) !== '');
    $out = [];
    foreach (array_values($groups) as $gi => $g) {
      $out[] = [
        'id' => $id . '-cat-' . ($gi + 1),
        'title' => $has_cats ? $g['title'] : '',
        'rows' => array_map(static fn (array $d): array => [
          'service' => trim((string) $d['service']),
          'fee' => trim((string) $d['fee']),
          'unit' => trim((string) $d['unit']),
          'notes' => trim((string) $d['notes']),
          'code' => trim((string) ($d['code'] ?? '')),
          'program' => trim((string) ($d['program'] ?? '')),
          'cat' => $file_cats[mb_strtolower(trim((string) $d['category']))]['id'] ?? '',
          'cat_title' => $file_cats[mb_strtolower(trim((string) $d['category']))]['title'] ?? '',
        ], $g['rows']),
      ];
    }
    $secondary = ButtonStyles::build('secondary', $section['button_color'], 'fee', $bg);
    // 1.4.3: the Print button is a theme-red outline button. On a background
    // where #d93838 misses 4.5:1 (the tints, faded purple, overlay gray) it
    // gets the shared dark Poppy outline (ButtonStyles::outlineColor()).
    $print = ButtonStyles::build('secondary', '', 'fee', $bg);
    $contact_url = FeeScheduleData::safeUrl((string) $section['contact_url']);
    $contact = $contact_url !== NULL && trim((string) $section['contact_text']) !== '' ? ['url' => $contact_url, 'text' => trim((string) $section['contact_text'])] : NULL;
    $doc_url = FeeScheduleData::safeUrl((string) $section['doc_url']);
    $doc = $doc_url !== NULL && trim((string) $section['doc_text']) !== '' ? ['url' => $doc_url, 'text' => trim((string) $section['doc_text'])] : NULL;
    $build = [
      '#type' => 'component',
      '#component' => 'fee_schedule:fee-schedule',
      '#props' => [
        'id' => $id,
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        'effective' => static::date((string) $section['effective']),
        'reviewed' => static::date((string) $section['reviewed']),
        'reviewed_by' => trim((string) $section['reviewed_by']),
        'groups' => $out,
        'categories' => $from_file ? array_values($file_cats) : ($has_cats ? array_map(static fn (array $g): array => ['id' => $g['id'], 'title' => $g['title']], $out) : []),
        // 1.5.0.
        'from_file' => $from_file,
        'has_code' => (bool) array_filter($fees, static fn (array $d): bool => trim((string) ($d['code'] ?? '')) !== ''),
        'has_program' => (bool) array_filter($fees, static fn (array $d): bool => trim((string) ($d['program'] ?? '')) !== ''),
        'service_heading' => trim((string) ($section['service_heading'] ?? '')),
        'fee_heading' => trim((string) ($section['fee_heading'] ?? '')),
        'effective_text' => rtrim(trim((string) ($section['effective_text'] ?? '')), '.'),
        'print_org' => trim((string) ($section['print_org'] ?? '')),
        'print_count' => !empty($section['print_count']),
        'total' => count($fees),
        'has_unit' => $has_unit,
        'has_notes' => $has_notes,
        'show_filter' => !empty($section['show_filter']),
        'show_category' => !empty($section['show_category']) && ($from_file ? count($file_cats) > 1 : $has_cats && count($out) > 1),
        'sortable' => !empty($section['sortable']) && count($fees) > 1,
        'show_print' => !empty($section['show_print']),
        'icons' => (!empty($section['sortable']) || !empty($section['show_print'])) ? Icons::all() : [],
        'filter_label' => $section['filter_label'] ?: (string) new TranslatableMarkup('Filter fees'),
        'filter_hint' => $section['filter_hint'],
        'none_text' => $section['none_text'] ?: (string) new TranslatableMarkup('No fees match. Check the spelling or choose “All categories.”'),
        'note' => $section['note'],
        'doc' => $doc,
        'contact' => $contact,
        'button_classes' => implode(' ', $secondary['classes']),
        'button_style' => $secondary['style'],
        'print_classes' => implode(' ', array_merge($print['classes'], ['fee__print'])),
        'print_style' => $print['style'],
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!empty($section['sortable']) || !empty($section['show_print'])) {
      foreach (Icons::libraries() as $library) {
        $build['#attached']['library'][] = $library;
      }
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'fee_schedule/button_fallback';
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * A date for display, or NULL.
   *
   * @return array{iso: string, text: string}|null
   *   ISO date and "July 1, 2026".
   */
  public static function date(string $value): ?array {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
      return NULL;
    }
    return ['iso' => $value, 'text' => FeeScheduleData::displayDate($value, 'F j, Y')];
  }

}
