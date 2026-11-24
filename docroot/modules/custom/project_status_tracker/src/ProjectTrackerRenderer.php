<?php

declare(strict_types=1);

namespace Drupal\project_status_tracker;

use Drupal\meck_component_base\AltText;
use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the tracker component render array from block settings.
 */
final class ProjectTrackerRenderer {

  use HeadingSettingsTrait;

  /**
   * Backgrounds offered (theme names, 1.2.6).
   */
  public const BACKGROUNDS_OFFERED = [
    'color-white',
    'color-faded-purple',
  ];

  /**
   * Theme name => the template's background key (unchanged markup).
   */
  public const BACKGROUND_KEYS = [
    '' => 'none',
    'color-white' => 'white',
    'color-faded-purple' => 'faded-purple',
  ];

  /**
   * The template background key for a saved value (any older shape).
   */
  public static function backgroundKey(mixed $value): string {
    if (is_string($value) && in_array($value, self::BACKGROUND_KEYS, TRUE)) {
      return $value;
    }
    $name = ComponentColors::key($value, 'background', TRUE, self::BACKGROUNDS_OFFERED);
    // 1.3.0: any other visible palette color is the "palette" key; its color
    // is --meck-block-bg on the root (rootStyle()).
    return self::BACKGROUND_KEYS[$name] ?? (ComponentColors::refPick($name) !== '' ? 'palette' : 'faded-purple');
  }

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $heading = static::headingProps($section);
    $level = (int) substr($heading['level'], 1);

    $phases = [];
    $current = '';
    $current_id = '';
    foreach ($section['phases'] as $p) {
      if (ProjectTrackerData::isEmptyItem('phases', $p) || $p['name'] === '') {
        continue;
      }
      if ($p['status'] === 'current' && $current === '') {
        $current = $p['name'];
        $current_id = $p['id'];
      }
      $phases[] = [
        'key' => $p['id'],
        'name' => $p['name'],
        'status' => $p['status'],
        'date_text' => $p['date_text'],
      ];
    }

    $updates = [];
    foreach ($section['updates'] as $u) {
      if (ProjectTrackerData::isEmptyItem('updates', $u) || $u['title'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $u['date'])) {
        continue;
      }
      $url = ProjectTrackerData::safeUrl($u['link_url']);
      $updates[] = [
        'date' => $u['date'],
        'date_display' => ProjectTrackerData::displayDate($u['date'], 'F j, Y'),
        'title' => $u['title'],
        'text' => $u['text'],
        'link_text' => $url ? $u['link_text'] : '',
        'link_url' => $url ?? '',
      ];
    }
    // Newest first; stable for equal dates.
    $order = array_keys($updates);
    usort($order, fn($a, $b) => [$updates[$b]['date'], $a] <=> [$updates[$a]['date'], $b]);
    $updates = array_map(fn($k) => $updates[$k], $order);
    if ($section['updates_limit'] !== '' && (int) $section['updates_limit'] > 0) {
      $updates = array_slice($updates, 0, (int) $section['updates_limit']);
    }

    // 1.1.0: documents come from the Media Library and can be listed under
    // a phase. Links saved before 1.1.0 (URL and "File type and size") still
    // show, as they did.
    $fa = ProjectTrackerDocument::fontAwesome();
    $show_dates = empty($section['docs_hide_dates']);
    $named = [];
    foreach ($section['phases'] as $p) {
      if ($p['name'] !== '' && !ProjectTrackerData::isEmptyItem('phases', $p)) {
        $named[$p['id']] = $p['name'];
      }
    }
    $by_phase = [];
    foreach ($section['documents'] as $d) {
      if (ProjectTrackerData::isEmptyItem('documents', $d)) {
        continue;
      }
      $doc = static::document($d, $cacheability, $show_dates);
      if ($doc === NULL) {
        continue;
      }
      $by_phase[isset($named[$d['phase']]) ? $d['phase'] : ''][] = $doc;
    }
    $doc_groups = [];
    $phase_docs = [];
    foreach ($named as $pid => $name) {
      if (!empty($by_phase[$pid])) {
        // 1.2.0: "current" marks the current phase's group (a badge).
        $doc_groups[] = ['key' => $pid, 'heading' => $name, 'items' => $by_phase[$pid], 'current' => $pid === $current_id];
        $phase_docs[$pid] = count($by_phase[$pid]);
      }
    }
    if (!empty($by_phase[''])) {
      // A subheading only when other documents are listed under a phase.
      $doc_groups[] = ['key' => 'other', 'heading' => $doc_groups ? (string) t('Other documents') : '', 'items' => $by_phase[''], 'current' => FALSE];
    }
    $documents = $doc_groups;
    foreach ($phases as &$phase) {
      $phase['docs'] = $phase_docs[$phase['key']] ?? 0;
    }
    unset($phase);

    $facts = [];
    foreach ($section['facts'] as $f) {
      if (ProjectTrackerData::isEmptyItem('facts', $f) || $f['label'] === '') {
        continue;
      }
      $links = [];
      foreach ([['link_text', 'link_url'], ['link2_text', 'link2_url']] as [$t, $u]) {
        $url = ProjectTrackerData::safeUrl($f[$u]);
        if ($url && $f[$t] !== '') {
          $links[] = ['text' => $f[$t], 'url' => $url];
        }
      }
      $lines = array_values(array_filter(array_map('trim', explode("\n", $f['value'])), static fn(string $s): bool => $s !== ''));
      if (!$lines && !$links) {
        continue;
      }
      $facts[] = ['label' => $f['label'], 'lines' => $lines, 'links' => $links];
    }

    $image = $section['image'] !== '' ? ProjectTrackerMedia::image($section['image'], $cacheability, 'large') : NULL;
    if ($image !== NULL) {
      // 1.2.3: the shared "Alternative text" choice.
      $image['alt'] = AltText::resolve((string) ($section['image_alt'] ?? 'media'), (string) ($section['image_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) $section['image'])), (string) $image['alt']);
    }
    $image_url = ProjectTrackerData::safeUrl($section['image_link_url']);
    $summary = static::html($section['summary'], $cacheability);

    if (!$phases && !$updates && !$documents && !$facts && !$image && $summary === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }

    $build = [
      '#type' => 'component',
      '#component' => 'project_status_tracker:tracker',
      '#attached' => static::headingAttached(),
      '#props' => [
        // 1.2.9: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => Html::getUniqueId('pst-' . substr(hash('sha256', $seed), 0, 8)),
        'heading' => $section['heading'],
        'heading_level' => 'h' . $level,
        'heading_classes' => $heading['classes'],
        'panel_level' => 'h' . min(6, $level + 1),
        'item_level' => 'h' . min(6, $level + 2),
        'tag' => $section['tag'],
        'summary' => $summary,
        'badge' => $section['show_badge'] ? $current : '',
        'phases_heading' => $section['phases_heading'] ?: (string) t('Project phases'),
        'updates_heading' => $section['updates_heading'] ?: (string) t('Latest updates'),
        'docs_heading' => $section['docs_heading'] ?: (string) t('Related documents'),
        'facts_heading' => $section['facts_heading'] ?: (string) t('Key facts'),
        'phases' => $phases,
        'updates' => $updates,
        'documents' => $documents,
        'docs_collapsed' => $section['docs_initial'] === 'closed',
        'fa' => $fa,
        'facts' => $facts,
        'image' => $image,
        'image_caption' => $image ? $section['image_caption'] : '',
        'image_link_text' => $image_url ? $section['image_link_text'] : '',
        'image_link_url' => $image_url ?? '',
        'last_updated' => $section['last_updated'],
        'last_updated_display' => $section['last_updated'] !== '' ? ProjectTrackerData::displayDate($section['last_updated']) : '',
        'note' => $section['note'],
        'background' => static::backgroundKey($section['background']),
      ],
    ];
    if ($documents) {
      // 1.2.0: the document lists fold (no-JS: every list stays open).
      $build['#attached']['library'][] = 'project_status_tracker/collapse';
    }
    if ($documents && $fa) {
      $build['#attached']['library'][] = 'project_status_tracker/fontawesome';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * One document for the list, or NULL when it cannot be shown.
   *
   * @return array|null
   *   Keys: title, url, type, size, icon, family, date, date_display.
   */
  public static function document(array $d, CacheableMetadata $cacheability, bool $show_dates): ?array {
    if ($d['document'] !== '') {
      $info = ProjectTrackerDocument::document($d['document'], $cacheability);
      if ($info === NULL) {
        return NULL;
      }
      $date = $show_dates ? $info['date'] : '';
      return [
        'title' => $d['text'] !== '' ? $d['text'] : ProjectTrackerDocument::cleanName($info['label']),
        'url' => $info['url'],
        'type' => $info['type'],
        'size' => $info['size'],
        'icon' => $info['icon'],
        'family' => $info['family'],
        'date' => $date,
        'date_display' => $date !== '' ? ProjectTrackerData::displayDate($date) : '',
      ];
    }
    // A link saved before 1.1.0.
    $url = ProjectTrackerData::safeUrl($d['url']);
    if ($url === NULL || $d['text'] === '') {
      return NULL;
    }
    $type = ProjectTrackerDocument::type((string) parse_url($url, PHP_URL_PATH));
    // The typed "File type and size" text, for example "PDF, 2.4 MB", is
    // shown as typed, split into type and size when it can be.
    $info = trim($d['file_info']);
    $size = '';
    if ($info !== '') {
      if (preg_match('/^([A-Za-z0-9]{1,5})\s*[,·(]\s*([^()]+?)\)?$/u', $info, $m)) {
        [$info, $size] = [strtoupper($m[1]), trim($m[2])];
      }
    }
    return [
      'title' => $d['text'],
      'url' => $url,
      'type' => $info !== '' ? $info : $type['type'],
      'size' => $size,
      'icon' => $type['icon'],
      'family' => $type['family'],
      'date' => '',
      'date_display' => '',
    ];
  }

  /**
   * Renders formatted text to markup, keeping its cache metadata.
   */
  public static function html(array $text, CacheableMetadata $cacheability): string {
    if (trim(strip_tags($text['value'] ?? '', '<img>')) === '') {
      return '';
    }
    // Filtered with the format saved with the text; a missing or disabled
    // format falls back to plain text instead of rendering nothing.
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Project status tracker" block');
  }

}
