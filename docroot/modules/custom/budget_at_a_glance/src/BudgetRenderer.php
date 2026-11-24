<?php

declare(strict_types=1);

namespace Drupal\budget_at_a_glance;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Builds the budget at a glance render array.
 */
final class BudgetRenderer {

  use HeadingSettingsTrait;

  /**
   * Bar colors, in automatic order (brand chart order: teal, purple, poppy
   * red, adjusted cool gray, warm gray, then light gray, green and light
   * green, which carry a dark hatch). The keys are the 1.0.0 pattern keys,
   * so saved blocks keep working.
   */
  public const PATTERNS = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8'];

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
   * Parses an amount typed or pasted by an editor ("$1,250.5", "800").
   *
   * @return float|null
   *   The number, or NULL when it is not a number or is negative.
   */
  public static function parseAmount(string $value): ?float {
    $value = trim(str_replace(['$', ',', ' ', "\u{00A0}"], '', $value));
    if ($value === '' || !is_numeric($value) || (float) $value < 0) {
      return NULL;
    }
    return (float) $value;
  }

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $unit = (float) ((int) ($section['units'] ?: 1) ?: 1);
    $rows = [];
    $auto = 0;
    foreach ($section['categories'] ?? [] as $i => $d) {
      if (BudgetData::isEmptyItem('categories', $d)) {
        continue;
      }
      $amount = static::parseAmount($d['amount']);
      if ($amount === NULL) {
        continue;
      }
      $pattern = in_array($d['pattern'], static::PATTERNS, TRUE) ? $d['pattern'] : static::PATTERNS[$auto % count(static::PATTERNS)];
      if ($d['pattern'] === '') {
        $auto++;
      }
      $rows[] = ['name' => $d['name'], 'dollars' => $amount * $unit, 'pattern' => $pattern, 'order' => $i];
    }
    if (!$rows) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    if ($section['sort'] !== 'manual') {
      usort($rows, static fn (array $a, array $b): int => [$b['dollars'], $a['order']] <=> [$a['dollars'], $b['order']]);
    }
    $sum = array_sum(array_column($rows, 'dollars'));
    $entered = static::parseAmount($section['total'] ?? '');
    $total = $entered !== NULL && $entered > 0 ? $entered * $unit : $sum;
    $max = max(array_column($rows, 'dollars')) ?: 1;
    $short = $section['format'] !== 'full';
    foreach ($rows as &$row) {
      $share = $total > 0 ? $row['dollars'] / $total * 100 : 0;
      $row['share'] = static::percent($share);
      $row['share_table'] = static::percent($share, 1);
      $row['width'] = round($row['dollars'] / $max * 100, 2);
      $row['amount'] = $short ? static::short($row['dollars']) : ['text' => static::full($row['dollars']), 'sr' => ''];
      $row['amount_full'] = static::full($row['dollars']);
    }
    unset($row);
    $heading = static::headingProps($section);
    $fy = trim($section['fiscal_year']);
    $chart_heading = $section['chart_heading'] ?: (string) new TranslatableMarkup('Spending by service area');
    $summary = trim($section['summary']);
    if ($summary === '') {
      $top = $rows;
      usort($top, static fn (array $a, array $b): int => $b['dollars'] <=> $a['dollars']);
      $summary = (string) new TranslatableMarkup('@name is the largest share at @share.', ['@name' => $top[0]['name'], '@share' => $top[0]['share']]);
    }
    $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
    $buttons = [];
    $full = BudgetData::safeUrl($section['full_url']);
    if ($full !== NULL) {
      $b = ButtonStyles::build('primary', $section['button_color'], 'bag', $bg);
      $buttons[] = ['text' => $section['full_text'] ?: (string) new TranslatableMarkup('Read the full budget'), 'url' => $full, 'classes' => implode(' ', $b['classes']), 'style' => $b['style'], 'download' => ''];
    }
    $csv_url = NULL;
    $csv_file = '';
    if ($section['csv'] === 'auto') {
      $csv_url = 'data:text/csv;charset=utf-8,' . rawurlencode(static::csv($rows, $section, $total, $sum));
      $csv_file = 'budget' . ($fy !== '' ? '-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($fy)) ?? '', '-') : '') . '.csv';
    }
    elseif ($section['csv'] === 'url') {
      $csv_url = BudgetData::safeUrl($section['csv_url']);
    }
    if ($csv_url !== NULL) {
      $b = ButtonStyles::build('secondary', $section['button_color'], 'bag', $bg);
      $buttons[] = ['text' => $section['csv_text'] ?: (string) new TranslatableMarkup('Download the data (CSV)'), 'url' => $csv_url, 'classes' => implode(' ', $b['classes']), 'style' => $b['style'], 'download' => $csv_file];
    }
    $fa = static::themeHasIcons();
    $build = [
      '#type' => 'component',
      '#component' => 'budget_at_a_glance:budget-at-a-glance',
      '#props' => [
        // 1.1.7: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => Html::getUniqueId('bag-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $section['heading'],
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        'total_label' => trim(($section['total_label'] ?: (string) new TranslatableMarkup('Total budget')) . ($fy !== '' ? ', ' . $fy : '')),
        'total' => static::words($total),
        'chart_heading' => $chart_heading,
        'caption' => $chart_heading . ($fy !== '' ? ', ' . $fy : ''),
        'column_label' => $section['column_label'] ?: (string) new TranslatableMarkup('Service area'),
        'summary' => $summary,
        'rows' => $rows,
        'total_full' => static::full($total),
        'total_share' => static::percent($sum / ($total ?: 1) * 100, 1),
        'other' => $total - $sum >= 0.5 ? ['amount' => static::full($total - $sum), 'share' => static::percent(($total - $sum) / $total * 100, 1)] : NULL,
        'table' => in_array($section['table'], ['open', 'visible'], TRUE) ? $section['table'] : 'closed',
        'buttons' => $buttons,
        'fa' => $fa,
      ],
      '#attached' => static::headingAttached(),
    ];
    if ($fa) {
      $build['#attached']['library'][] = 'meck/icon-fa';
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'budget_at_a_glance/button_fallback';
    }
    $cacheability->addCacheTags(['config:system.theme']);
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Whether the active theme is meck (or a sub-theme) with its icon-fa
   * library, which loads Font Awesome. Icons are only printed then.
   */
  public static function themeHasIcons(): bool {
    if (!ButtonStyles::themeHasMeckButtons()) {
      return FALSE;
    }
    try {
      return (bool) \Drupal::service('library.discovery')->getLibraryByName('meck', 'icon-fa');
    }
    catch (\Throwable) {
      return FALSE;
    }
  }

  /**
   * A percent for display: whole numbers, "<1%" for tiny shares.
   */
  public static function percent(float $share, int $decimals = 0): string {
    if ($share > 0 && round($share, $decimals) == 0) {
      return '<' . ($decimals ? '0.' . str_repeat('0', $decimals - 1) . '1' : '1') . '%';
    }
    return number_format($share, $decimals) . '%';
  }

  /**
   * A full dollar amount: "$800,000,000".
   */
  public static function full(float $dollars): string {
    return '$' . number_format($dollars, floor($dollars) == $dollars ? 0 : 2);
  }

  /**
   * A short amount and its spoken form: "$800M" / "800 million dollars".
   *
   * @return array{text: string, sr: string}
   *   Visible text and screen reader text ('' when the same).
   */
  public static function short(float $dollars): array {
    foreach ([[1e9, 'B', 'billion'], [1e6, 'M', 'million'], [1e3, 'K', 'thousand']] as [$size, $suffix, $word]) {
      if ($dollars >= $size) {
        $n = $dollars / $size;
        $num = $n >= 100 || floor($n) == $n ? number_format($n, 0) : number_format($n, 1);
        if (str_ends_with($num, '.0')) {
          $num = substr($num, 0, -2);
        }
        return ['text' => '$' . $num . $suffix, 'sr' => (string) new TranslatableMarkup('@n @word dollars', ['@n' => $num, '@word' => $word])];
      }
    }
    return ['text' => static::full($dollars), 'sr' => ''];
  }

  /**
   * The total in words: "$2.0 billion" (or full dollars when small).
   */
  public static function words(float $dollars): string {
    foreach ([[1e9, 'billion'], [1e6, 'million']] as [$size, $word]) {
      if ($dollars >= $size) {
        $n = $dollars / $size;
        return '$' . ($n >= 100 ? number_format($n, 0) : number_format($n, 1)) . ' ' . (string) new TranslatableMarkup($word);
      }
    }
    return static::full($dollars);
  }

  /**
   * The CSV download: category, amount (dollars), share.
   */
  public static function csv(array $rows, array $section, float $total, float $sum): string {
    $lines = [];
    $cell = static function (string $v): string {
      // Keep spreadsheet formulas from running (CSV injection).
      if ($v !== '' && str_contains('=+-@', $v[0])) {
        $v = "'" . $v;
      }
      return '"' . str_replace('"', '""', $v) . '"';
    };
    $lines[] = implode(',', [$cell($section['column_label'] ?: 'Category'), $cell('Amount (dollars)'), $cell('Share of total (percent)')]);
    foreach ($rows as $r) {
      $lines[] = implode(',', [$cell($r['name']), $cell(number_format($r['dollars'], 2, '.', '')), $cell(number_format($total > 0 ? $r['dollars'] / $total * 100 : 0, 2, '.', ''))]);
    }
    if ($total - $sum >= 0.5) {
      $lines[] = implode(',', [$cell('Not in a category above'), $cell(number_format($total - $sum, 2, '.', '')), $cell(number_format(($total - $sum) / $total * 100, 2, '.', ''))]);
    }
    $lines[] = implode(',', [$cell('Total'), $cell(number_format($total, 2, '.', '')), $cell('100.00')]);
    return implode("\r\n", $lines) . "\r\n";
  }

}
