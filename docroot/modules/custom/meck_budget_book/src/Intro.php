<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Component\Utility\Html;
use Drupal\Core\Security\TrustedCallbackInterface;

/**
 * The Introduction chapter (1.9.0).
 *
 * Five text sections OMB writes each year, plus the Budget Roadmap (the
 * Interactive timeline chapter, ComponentChapters key "process").
 *
 * Each text section is stored in the year's texts JSON under intro_<key>
 * (like the chapter intros, so no table or config change): title (optional
 * override), kicker, summary, facts (up to 4), body (value + format), plain
 * ("In plain words"), checked. A section with no summary and no body is not
 * shown and has no Contents link. Nothing comes from the PDF.
 */
final class Intro implements TrustedCallbackInterface {

  /**
   * Text sections: URL key => [default title, default kicker].
   */
  public const SECTIONS = [
    'transmittal-letter' => ['Transmittal Letter', 'From the County Manager'],
    'executive-summary' => ['Executive Summary', 'The budget in brief'],
    'budget-process-overview' => ['Budget Process Overview', 'How the budget was built'],
    'balanced-scorecard' => ['Balanced Scorecard Development', 'Strategy into action'],
    'program-review' => ['Program Review & Deep Dive Budget Assessment', 'Testing every dollar'],
  ];

  /**
   * Reading order, with the Roadmap after the Executive Summary.
   */
  public const ORDER = [
    'transmittal-letter',
    'executive-summary',
    'roadmap',
    'budget-process-overview',
    'balanced-scorecard',
    'program-review',
  ];

  /**
   * The roadmap's anchor on /budget (ComponentChapters 'process').
   */
  public const ROADMAP_ID = 'budget-process';

  /**
   * Limits shown on the edit form.
   */
  public const KICKER_MAX = 60;
  public const SUMMARY_MAX = 320;
  public const FACT_MAX = 40;
  public const FACTS = 4;

  /**
   * The text format for the body.
   */
  public const FORMAT = 'filtered_html';

  /**
   * The texts JSON key of a section.
   */
  public static function textKey(string $section): string {
    return 'intro_' . str_replace('-', '_', $section);
  }

  /**
   * A section as saved, with every field present.
   */
  public static function get(array $year, string $section): array {
    $v = $year['texts'][self::textKey($section)] ?? [];
    $v = is_array($v) ? $v : [];
    $body = $v['body'] ?? [];
    return [
      'title' => trim((string) ($v['title'] ?? '')),
      'kicker' => trim((string) ($v['kicker'] ?? '')),
      'summary' => trim((string) ($v['summary'] ?? '')),
      'facts' => array_values(array_filter(array_map('trim', array_map('strval', (array) ($v['facts'] ?? []))))),
      'body' => [
        'value' => (string) ($body['value'] ?? ''),
        'format' => (string) ($body['format'] ?? self::FORMAT),
      ],
      'plain' => trim((string) ($v['plain'] ?? '')),
      'checked' => !empty($v['checked']),
    ];
  }

  /**
   * The section's title: the saved one, or the default for the year.
   */
  public static function title(array $year, string $section): string {
    if ($section === 'roadmap') {
      return 'Budget Roadmap';
    }
    $saved = self::get($year, $section)['title'];
    if ($saved !== '') {
      return $saved;
    }
    $fy = (int) ($year['fy'] ?? 0);
    if ($section === 'balanced-scorecard' && $fy) {
      return 'FY' . $fy . '–FY' . ($fy + 3) . ' Balanced Scorecard Development';
    }
    return self::SECTIONS[$section][0] ?? $section;
  }

  /**
   * The section's kicker: the saved one, or the default.
   */
  public static function kicker(array $year, string $section): string {
    $saved = self::get($year, $section)['kicker'];
    return $saved !== '' ? $saved : (self::SECTIONS[$section][1] ?? '');
  }

  /**
   * Whether a text section has something to show.
   */
  public static function filled(array $year, string $section): bool {
    $s = self::get($year, $section);
    return $s['summary'] !== '' || trim(strip_tags($s['body']['value'])) !== '';
  }

  /**
   * Whether the year has a Budget Roadmap (timeline entries saved).
   */
  public static function hasRoadmap(array $year): bool {
    return ComponentChapters::available('process') && (bool) ComponentChapters::saved($year, 'process');
  }

  /**
   * The sections the year shows, in reading order (keys of ORDER).
   */
  public static function shown(array $year): array {
    return array_values(array_filter(self::ORDER, fn($s) => $s === 'roadmap' ? self::hasRoadmap($year) : self::filled($year, $s)));
  }

  /**
   * The text sections the year shows (no roadmap), in reading order.
   */
  public static function pages(array $year): array {
    return array_values(array_filter(self::shown($year), fn($s) => $s !== 'roadmap'));
  }

  /**
   * Minutes to read the summary and body (200 words a minute, at least 1).
   */
  public static function readMinutes(array $s): int {
    $words = str_word_count(strip_tags($s['summary'] . ' ' . $s['body']['value'] . ' ' . $s['plain']));
    return max(1, (int) ceil($words / 200));
  }

  /**
   * The body's H3 subheadings: [id, text], for the "On this page" chips.
   *
   * The ids match the ones postRender() gives the rendered headings.
   */
  public static function headings(string $html): array {
    $out = [];
    $seen = [];
    if (preg_match_all('#<h3\b[^>]*>(.*?)</h3>#is', $html, $m)) {
      foreach ($m[1] as $inner) {
        $text = trim(Html::decodeEntities(strip_tags($inner)));
        if ($text !== '') {
          $out[] = [self::slug($text, $seen), $text];
        }
      }
    }
    return $out;
  }

  /**
   * Adds ids to the rendered body's H3 headings (#post_render).
   */
  public static function postRender($markup, array $element) {
    $seen = [];
    $html = preg_replace_callback('#<h3\b([^>]*)>(.*?)</h3>#is', function ($m) use (&$seen) {
      $text = trim(Html::decodeEntities(strip_tags($m[2])));
      if ($text === '' || stripos($m[1], ' id=') !== FALSE) {
        return $m[0];
      }
      return '<h3' . $m[1] . ' id="' . self::slug($text, $seen) . '">' . $m[2] . '</h3>';
    }, (string) $markup);
    return $html;
  }

  /**
   * {@inheritdoc}
   */
  public static function trustedCallbacks(): array {
    return ['postRender'];
  }

  /**
   * A unique id for a heading.
   */
  private static function slug(string $text, array &$seen): string {
    $base = 'mbb-intro-' . (trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-') ?: 'part');
    $id = $base;
    $n = 1;
    while (isset($seen[$id])) {
      $id = $base . '-' . (++$n);
    }
    $seen[$id] = TRUE;
    return $id;
  }

}
