<?php

declare(strict_types=1);

namespace Drupal\holiday_schedule;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Builds the holiday schedule component render array from block settings.
 */
final class HolidayScheduleRenderer {

  use HeadingSettingsTrait;

  /**
   * Status keys in key order, with their icon characters.
   */
  const ICONS = [
    'closed' => '✕',
    'open' => '✓',
    'delayed' => '→',
    'limited' => '◐',
    'changed' => '!',
  ];

  /**
   * Status words.
   */
  public static function labels(): array {
    return [
      'closed' => (string) new TranslatableMarkup('Closed'),
      'open' => (string) new TranslatableMarkup('Open'),
      'delayed' => (string) new TranslatableMarkup('Delayed one day'),
      'limited' => (string) new TranslatableMarkup('Limited hours'),
      'changed' => (string) new TranslatableMarkup('Changed'),
    ];
  }

  /**
   * Builds the render array.
   *
   * @param array $section
   *   Normalized settings.
   * @param string $seed
   *   Seed for the HTML ID.
   * @param string|null $today
   *   Today as Y-m-d (for tests); defaults to the site's current date.
   */
  public static function build(array $section, string $seed, ?string $today = NULL): array {
    $cacheability = new CacheableMetadata();
    $services = [];
    for ($s = 1; $s <= 6; $s++) {
      if ($section["service_$s"] !== '') {
        $services[$s] = $section["service_$s"];
      }
    }
    $holidays = array_values(array_filter($section['holidays'], fn($h) => !HolidayScheduleData::isEmptyItem('holidays', $h) && $h['name'] !== '' && $h['date'] !== ''));
    usort($holidays, fn($a, $b) => strcmp($a['date'], $b['date']));
    $total = count($holidays);
    if (!$services || !$holidays) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }

    $formatter = \Drupal::service('date.formatter');
    $tz = new \DateTimeZone(date_default_timezone_get());
    $now = new \DateTimeImmutable('now', $tz);
    $today = $today ?? $now->format('Y-m-d');
    if (!empty($section['hide_past'])) {
      $holidays = array_values(array_filter($holidays, fn($h) => ($h['end_date'] ?: $h['date']) >= $today));
      // Re-render after midnight so passed holidays drop off.
      $midnight = $now->modify('tomorrow');
      $cacheability->setCacheMaxAge(max(60, $midnight->getTimestamp() - $now->getTimestamp()));
    }

    $labels = static::labels();
    $used = [];
    $first_year = $holidays ? substr($holidays[0]['date'], 0, 4) : '';
    $rows = [];
    foreach ($holidays as $h) {
      $cells = [];
      foreach ($services as $s => $service) {
        $status = $h["s$s"];
        $text = $h["s{$s}_text"];
        if ($status !== '') {
          $used[$status] = TRUE;
        }
        $cells[] = [
          'service' => $service,
          'status' => $status ?: 'none',
          'icon' => static::ICONS[$status] ?? '',
          'text' => $text !== '' ? $text : ($labels[$status] ?? ''),
        ];
      }
      $rows[] = [
        'name' => $h['name'],
        'date' => static::dateText($h['date'], $h['end_date'], $first_year, $formatter, $tz),
        'datetime' => $h['date'],
        'end_datetime' => $h['end_date'],
        'note' => $h['note'],
        'cells' => $cells,
      ];
    }
    $legend = [];
    foreach (static::ICONS as $key => $icon) {
      if (isset($used[$key])) {
        $legend[] = ['status' => $key, 'icon' => $icon, 'text' => $labels[$key]];
      }
    }

    $id = Html::getUniqueId('hol-' . substr(hash('sha256', $seed), 0, 8));
    $heading = static::headingProps($section);
    $level = (int) substr($heading['level'], 1);
    $sub = $section['heading'] !== '' ? min(6, $level + 1) : $level;
    $calendar_url = HolidayScheduleData::safeUrl($section['calendar_url']);
    $build = [
      '#type' => 'component',
      '#component' => 'holiday_schedule:holiday-schedule',
      '#attached' => static::headingAttached(),
      '#props' => [
        'id' => $id,
        'heading' => $section['heading'],
        'heading_level' => 'h' . $level,
        'heading_classes' => $heading['classes'],
        'sub_level' => 'h' . $sub,
        'tag' => $section['tag'],
        'summary' => static::html($section['summary'], $cacheability),
        'callout_heading' => $section['callout_heading'],
        'callout_body' => static::html($section['callout_body'], $cacheability),
        'callout_icon' => $section['callout_icon'],
        'caption' => $section['caption'] ?: (string) new TranslatableMarkup('Holidays and service status'),
        'first_column' => $section['first_column'] ?: (string) new TranslatableMarkup('Holiday'),
        'services' => array_values($services),
        'rows' => $rows,
        'legend' => $legend,
        'empty_text' => $total && !$rows ? (string) new TranslatableMarkup('No upcoming holidays are listed yet.') : '',
        'calendar_text' => $calendar_url ? ($section['calendar_text'] ?: (string) new TranslatableMarkup('Download calendar')) : '',
        'calendar_url' => $calendar_url ?? '',
        'calendar_info' => $section['calendar_info'],
        'note' => $section['note'],
        // The template's modifier names (faded-purple, white, none) for the
        // saved theme name, so the markup is unchanged.
        'background' => static::backgroundModifier((string) $section['background']),
      ],
    ];
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Formats a holiday date or range, in AP Style, e.g. "Thursday, Nov. 26, 2026" or "Thursday, Dec. 24, to Saturday, Dec. 26, 2026".
   */
  public static function dateText(string $start, string $end, string $first_year, $formatter, \DateTimeZone $tz): string {
    $one = function (string $ymd) use ($first_year, $formatter, $tz): string {
      $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, $tz);
      if (!$d) {
        return $ymd;
      }
      // AP Style: weekday spelled out, year always shown.
      return ApDate::date($d, TRUE);
    };
    if ($end === '' || $end === $start || !ApDate::toDate($end)) {
      return $one($start);
    }
    return ApDate::dateRange($start, $end, TRUE, $tz->getName());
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
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Holiday and closure schedule" block');
  }


  /**
   * Saved background (a theme name since the Meck color picker) to the
   * template modifier: color-faded-purple => faded-purple, color-white =>
   * white, none => none. Older short names still work.
   */
  public static function backgroundModifier(string $value): string {
    $value = (string) preg_replace('/^(bg-meckco-)?color-/', '', trim($value));
    return match ($value) {
      'faded-purple', 'white' => $value,
      '', 'none' => 'none',
      default => 'faded-purple',
    };
  }

}
