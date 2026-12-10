<?php

declare(strict_types=1);

namespace Drupal\job_listings;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\PluralTranslatableMarkup;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;

/**
 * Builds the job openings component render array from block settings.
 */
final class JobListingsRenderer {

  use HeadingSettingsTrait;

  /**
   * Query parameter for the department filter.
   */
  const DEPT = 'job_dept';

  /**
   * Query parameter for the keyword filter.
   */
  const KEYWORD = 'job_q';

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
    $cacheability->addCacheContexts(['url.path', 'route', 'url.query_args:' . static::DEPT, 'url.query_args:' . static::KEYWORD]);
    $tz = new \DateTimeZone(date_default_timezone_get());
    $now = new \DateTimeImmutable('now', $tz);
    $today = $today ?? $now->format('Y-m-d');
    $formatter = \Drupal::service('date.formatter');
    // Layout Builder wraps the preview in its own form, and forms cannot be
    // nested, so the preview shows the filters without a form and unfiltered.
    $preview = str_starts_with((string) \Drupal::routeMatch()->getRouteName(), 'layout_builder.');

    $status = 'ok';
    $stale = FALSE;
    if ($section['source'] === 'manual') {
      $jobs = [];
      foreach ($section['jobs'] as $j) {
        if (JobListingsData::isEmptyItem('jobs', $j) || $j['title'] === '') {
          continue;
        }
        $job = JobListingsFeed::clean([
          'title' => $j['title'],
          'department' => $j['department'],
          'salary' => $j['salary'],
          'closes' => $j['closes'],
          'type' => $j['job_type'],
          // Saved before 1.0.4: no description key.
          'description' => $j['description'] ?? '',
        ]);
        // Editors may link to a page on this site.
        $job['url'] = JobListingsData::safeUrl($j['url']) ?? '';
        $jobs[] = $job;
      }
    }
    else {
      $feed = \Drupal::service('job_listings.feed');
      $result = $feed->jobs();
      $cacheability->addCacheTags(['config:job_listings.settings', JobListingsFeed::TAG]);
      $cacheability->setCacheMaxAge($result['status'] === 'ok' && !$result['stale'] ? $feed->ttl() : 60);
      $status = $result['status'] === 'ok' ? 'ok' : 'error';
      $stale = !empty($result['stale']);
      $jobs = $result['jobs'];
    }

    // Department page, closed jobs, order and limit.
    $only = mb_strtolower(trim($section['department_only']));
    $has_date = FALSE;
    $kept = [];
    foreach ($jobs as $i => $job) {
      if ($only !== '' && mb_strtolower($job['department']) !== $only) {
        continue;
      }
      if ($job['closes'] !== '') {
        $has_date = TRUE;
        if ($section['hide_closed'] && $job['closes'] < $today) {
          continue;
        }
      }
      $kept[] = [$i, $job];
    }
    if ($section['sort'] === 'closes') {
      usort($kept, fn($a, $b) => [$a[1]['closes'] ?: '9999-99-99', $a[0]] <=> [$b[1]['closes'] ?: '9999-99-99', $b[0]]);
    }
    elseif ($section['sort'] === 'title') {
      usort($kept, fn($a, $b) => strnatcasecmp($a[1]['title'], $b[1]['title']) ?: $a[0] <=> $b[0]);
    }
    $jobs = array_slice(array_column($kept, 1), 0, max(1, (int) ($section['limit'] ?: 100)));
    if ($has_date && $section['hide_closed']) {
      // Re-render after midnight so a closed job drops off.
      $midnight = $now->modify('tomorrow');
      $seconds = max(60, $midnight->getTimestamp() - $now->getTimestamp());
      $max = $cacheability->getCacheMaxAge();
      $cacheability->setCacheMaxAge($max < 0 ? $seconds : min($max, $seconds));
    }

    // Department options from the jobs shown.
    $departments = array_values(array_unique(array_filter(array_column($jobs, 'department'), static fn(mixed $s): bool => (string) $s !== '')));
    natcasesort($departments);
    $departments = array_values($departments);
    $show_filters = $section['show_filters'] && count($jobs) > 1;
    $show_dept = $show_filters && $only === '' && count($departments) > 1;

    // Current filters from the URL (ignored in the preview).
    $request = \Drupal::request();
    $dept = $preview ? '' : trim((string) $request->query->get(static::DEPT, ''));
    if (!in_array($dept, $departments, TRUE)) {
      $dept = '';
    }
    $keyword = $preview ? '' : mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $request->query->get(static::KEYWORD, '')) ?? ''), 0, 100);
    if (!$show_filters) {
      $dept = '';
      $keyword = '';
    }
    $words = $keyword === '' ? [] : explode(' ', mb_strtolower($keyword));

    $heading = static::headingProps($section);
    $id = Html::getUniqueId('job-' . substr(hash('sha256', $seed), 0, 8));
    $items = [];
    $matches = 0;
    foreach ($jobs as $n => $job) {
      $job += ['description' => ''];
      $text = mb_strtolower(implode(' ', [$job['title'], $job['department'], $job['salary'], $job['type'], $job['description']]));
      $match = ($dept === '' || $job['department'] === $dept);
      foreach ($words as $word) {
        $match = $match && str_contains($text, $word);
      }
      $matches += $match ? 1 : 0;
      $closes_text = '';
      if ($job['closes'] !== '') {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $job['closes'], $tz);
        $closes_text = $d ? ApDate::date($d) : $job['closes'];
      }
      $items[] = [
        'hid' => $id . '-j' . ($n + 1),
        'title' => $job['title'],
        'url' => $job['url'],
        'department' => $job['department'],
        'salary' => $job['salary'],
        'type' => $job['type'],
        'description' => $job['description'],
        'closes' => $job['closes'],
        'closes_text' => $closes_text,
        'closed' => $job['closes'] !== '' && $job['closes'] < $today,
        'text' => $text,
        'hidden' => !$match,
      ];
    }

    $build = [
      '#type' => 'component',
      '#component' => 'job_listings:job-listings',
      '#props' => [
        'id' => $id,
        'preview' => $preview,
        'status' => $status,
        'stale' => $stale,
        'heading' => $section['heading'],
        'heading_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'tag' => $section['tag'],
        'summary' => static::html($section['summary'], $cacheability),
        'show_filters' => $show_filters,
        'show_dept' => $show_dept,
        'action' => Url::fromRoute('<current>')->toString() . '#' . $id . '-count',
        'dept_param' => static::DEPT,
        'keyword_param' => static::KEYWORD,
        'dept' => $dept,
        'keyword' => $keyword,
        'departments' => $departments,
        'filter_heading' => $section['filter_heading'],
        'dept_label' => $section['dept_label'],
        'all_label' => $section['all_label'],
        'keyword_label' => $section['keyword_label'],
        'keyword_hint' => $section['keyword_hint'],
        'button' => $section['button'],
        'count_text' => (string) new PluralTranslatableMarkup($matches, '1 job found', '@count jobs found'),
        'jobs' => $items,
        'view_text' => $section['view_text'] ?: (string) new TranslatableMarkup('View job'),
        'no_match' => $section['no_match'],
        'empty_text' => $section['empty_text'],
        'error' => $section['error'],
        'all_text' => $section['all_text'],
        'all_url' => JobListingsData::safeUrl($section['all_url']) ?? '',
        'note' => $section['note'],
        'background' => $section['background'],
        'background_class' => static::backgroundClass($section['background']),
        'accent' => static::accentToken($section['accent']),
        // Theme-independent roles (1.1.0): non-default palette picks only.
        'block_style' => static::rootStyle($section, ['accent' => $section['accent']]),
      ],
    ];
    $build['#attached'] = static::headingAttached();
    if (!static::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'job_listings/button_fallback';
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Whether the active theme is (or is based on) the meck theme.
   *
   * The buttons were the meck theme's USWDS classes (usa-button
   * usa-button--secondary and usa-button--outline); since 1.1.5 they are
   * Meck Buttons (meck_buttons, on every page). Other themes get the
   * small button_fallback library with the same look.
   */
  public static function themeHasMeckButtons(): bool {
    if (!\Drupal::hasContainer()) {
      return FALSE;
    }
    $theme = \Drupal::theme()->getActiveTheme();
    $names = array_merge([$theme->getName()], array_keys($theme->getBaseThemeExtensions()));
    return in_array('meck', $names, TRUE);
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
    return FormattedText::render((string) $text['value'], $text['format'] ?? NULL, $cacheability, 'text in the "Job openings" block');
  }

}
