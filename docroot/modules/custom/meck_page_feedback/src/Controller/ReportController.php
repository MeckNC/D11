<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Url;
use Drupal\meck_page_feedback\FeedbackPlacement;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\meck_page_feedback\ReportFilters;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Drupal\meck_page_feedback\ApDate;

/**
 * Site-wide page feedback report and CSV export.
 */
class ReportController extends ControllerBase {

  /**
   * Days shown when no dates are picked.
   */
  public const DEFAULT_DAYS = 30;

  public function __construct(
    protected FeedbackStorage $storage,
    protected FeedbackPlacement $placement,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('meck_page_feedback.storage'),
      $container->get('meck_page_feedback.placement'),
      $container->get('date.formatter'),
    );
  }

  /**
   * The site time zone.
   */
  protected function timezone(): string {
    return (string) ($this->config('system.date')->get('timezone.default') ?: date_default_timezone_get());
  }

  /**
   * The report page.
   */
  public function report(Request $request): array {
    $settings = $this->config('meck_page_feedback.settings');
    $threshold = (int) ($settings->get('threshold') ?? 60);
    $min = (int) ($settings->get('min_responses') ?? 5);
    $filters = ReportFilters::fromRequest($request, static::DEFAULT_DAYS, $this->timezone());
    $totals = $this->storage->totals($filters);
    [$sort, $order] = static::sortFromRequest($request);
    $summary = $this->storage->summary($filters, 25, 1, $sort, $order);
    $responses = $this->storage->responses($filters, 50, 0);
    $titles = $this->titles(array_merge(array_column($summary, 'entity_id'), array_map(static fn ($r) => (int) $r->entity_id, $responses)));

    $percent = FeedbackStorage::percent($totals['yes'], $totals['responses']);
    $days = (int) round(($filters['to'] - $filters['from']) / 86400);
    $range = $request->query->has('from') || $request->query->has('to')
      ? $this->t('@from to @to', ['@from' => $this->date($filters['from']), '@to' => $this->date($filters['to'])])
      : $this->t('last @n days', ['@n' => $days]);

    $summary_rows = [];
    foreach ($summary as $row) {
      $page_key = ($row['entity_type'] === 'node' && $row['entity_id']) ? (string) $row['entity_id'] : $row['path'];
      $summary_rows[] = $this->pageCell($row['entity_type'], $row['entity_id'], $row['path'], $titles) + [
        'responses' => $row['responses'],
        'yes' => $row['yes'],
        'no' => $row['no'],
        'percent' => $row['percent'],
        'flag' => $row['responses'] >= $min && $row['percent'] < $threshold,
        'latest_comment' => $row['latest_comment'] ? $this->date($row['latest_comment']) : '',
        'latest_comment_datetime' => $row['latest_comment'] ? $this->dateFormatter->format($row['latest_comment'], 'custom', 'Y-m-d\TH:iP', $this->timezone()) : '',
        // Drill-down: this report filtered to the page (its responses).
        'detail_url' => $page_key === '' ? '' : Url::fromRoute('meck_page_feedback.report', [], [
          'query' => ['page_filter' => $page_key] + ReportFilters::query(['page' => ''] + $filters),
          'fragment' => 'mpf-resp-h',
        ])->toString(),
      ];
    }
    $page_context = NULL;
    if ($filters['page'] !== '') {
      $nid = ctype_digit($filters['page']) ? (int) $filters['page'] : 0;
      $ctx_titles = $nid ? $this->titles([$nid]) : [];
      $page_context = $this->pageCell($nid ? 'node' : '', $nid, $nid ? $this->storage->pages()[$filters['page']]['path'] ?? '' : $filters['page'], $ctx_titles) + [
        'all_url' => Url::fromRoute('meck_page_feedback.report', [], ['query' => ReportFilters::query(['page' => ''] + $filters)])->toString(),
      ];
    }
    $response_rows = [];
    foreach ($responses as $r) {
      $response_rows[] = $this->pageCell((string) $r->entity_type, (int) $r->entity_id, (string) $r->path, $titles) + $this->responseCells($r);
    }

    $total_matching = $totals['responses'];
    $build = [
      '#theme' => 'meck_page_feedback_report',
      '#intro' => $this->t('Responses from the “Was this page helpful?” widget. Pages below @t% helpful (with at least @m responses) are flagged for content review.', ['@t' => $threshold, '@m' => $min]),
      '#kpis' => [
        ['n' => number_format($totals['responses']), 'l' => $this->t('Responses (@range)', ['@range' => $range])],
        ['n' => $percent === NULL ? '—' : $percent . '%', 'l' => $this->t('Helpful overall')],
        ['n' => number_format($this->storage->flaggedCount($filters, $threshold, $min)), 'l' => $this->t('Pages flagged (<@t%)', ['@t' => $threshold])],
        ['n' => number_format($totals['comments']), 'l' => $this->t('Comments to read')],
      ],
      '#filters' => $filters,
      '#pages' => $this->pageOptions($filters['page']),
      '#action' => Url::fromRoute('meck_page_feedback.report')->toString(),
      '#reset_url' => Url::fromRoute('meck_page_feedback.report')->toString(),
      '#export_url' => Url::fromRoute('meck_page_feedback.export', [], ['query' => ReportFilters::query($filters)])->toString(),
      '#count' => $this->formatPlural($total_matching, 'Showing 1 response', 'Showing @count responses') . ($filters['q'] !== '' ? ' ' . $this->t('with “@q”', ['@q' => $filters['q']]) : ''),
      '#summary' => $summary_rows,
      '#summary_head' => $this->summaryHead($filters, $sort, $order),
      '#summary_caption' => $this->summaryCaption($sort, $order),
      '#pages_export_url' => Url::fromRoute('meck_page_feedback.export_pages', [], ['query' => ReportFilters::query($filters) + ['sort' => $sort, 'order' => $order]])->toString(),
      '#page_context' => $page_context,
      '#sort' => $sort === 'percent' && $order === 'asc' ? [] : ['sort' => $sort, 'order' => $order],
      '#summary_pager' => ['#type' => 'pager', '#element' => 1],
      '#responses' => $response_rows,
      '#responses_pager' => ['#type' => 'pager', '#element' => 0],
      '#settings_url' => $this->currentUser()->hasPermission('administer page feedback') ? Url::fromRoute('meck_page_feedback.settings')->toString() : '',
      '#attached' => ['library' => ['meck_page_feedback/admin']],
    ];
    $this->cacheability()->applyTo($build);
    return $build;
  }

  /**
   * CSV export of the filtered responses.
   */
  public function export(Request $request): StreamedResponse {
    $filters = ReportFilters::fromRequest($request, static::DEFAULT_DAYS, $this->timezone());
    return $this->csv($filters, 'page-feedback');
  }

  /**
   * CSV export of the per-page summary (helpful rate by page).
   */
  public function exportPages(Request $request): StreamedResponse {
    $filters = ReportFilters::fromRequest($request, static::DEFAULT_DAYS, $this->timezone());
    [$sort, $order] = static::sortFromRequest($request);
    $settings = $this->config('meck_page_feedback.settings');
    $threshold = (int) ($settings->get('threshold') ?? 60);
    $min = (int) ($settings->get('min_responses') ?? 5);
    $rows = $this->storage->summaryAll($filters, 20000, $sort, $order);
    $titles = $this->titles(array_column($rows, 'entity_id'));
    $tz = $this->timezone();
    $fmt = static fn (int $t): string => $t ? (new \DateTimeImmutable('@' . $t))->setTimezone(new \DateTimeZone($tz))->format('Y-m-d H:i') : '';
    $response = new StreamedResponse(static function () use ($rows, $titles, $tz, $fmt, $threshold, $min) {
      $out = fopen('php://output', 'w');
      fwrite($out, "\xEF\xBB\xBF");
      fputcsv($out, ['Page path', 'Node ID', 'Page title', 'Responses', 'Yes', 'No', 'Helpful %', 'Needs review', 'Latest response (' . $tz . ')', 'Latest comment (' . $tz . ')'], ',', '"', '');
      foreach ($rows as $r) {
        fputcsv($out, array_map([self::class, 'csvCell'], [
          $r['path'],
          $r['entity_id'] ? (string) $r['entity_id'] : '',
          (string) ($titles[$r['entity_id']] ?? ''),
          (string) $r['responses'],
          (string) $r['yes'],
          (string) $r['no'],
          (string) $r['percent'],
          $r['responses'] >= $min && $r['percent'] < $threshold ? 'Yes' : 'No',
          $fmt($r['latest']),
          $fmt($r['latest_comment']),
        ]), ',', '"', '');
      }
      fclose($out);
    });
    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="page-feedback-by-page-' . date('Y-m-d') . '.csv"');
    $response->headers->set('Cache-Control', 'no-store, private');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    return $response;
  }

  /**
   * The summary sort from the query string (?sort=&order=).
   *
   * @return array{0: string, 1: string}
   *   A FeedbackStorage::SUMMARY_SORTS key and "asc" or "desc". Default:
   *   Helpful % ascending (least helpful first).
   */
  public static function sortFromRequest(Request $request): array {
    $sort = (string) $request->query->get('sort', '');
    if (!isset(FeedbackStorage::SUMMARY_SORTS[$sort])) {
      return ['percent', 'asc'];
    }
    $order = (string) $request->query->get('order', '');
    return [$sort, in_array($order, ['asc', 'desc'], TRUE) ? $order : FeedbackStorage::SUMMARY_SORTS[$sort]];
  }

  /**
   * Summary column headings with sort links.
   *
   * @return array<int, array{label: string, url: string, sort: string, hint: string}>
   *   Headings. "sort" is the aria-sort value ('' when not sorted).
   */
  protected function summaryHead(array $filters, string $sort, string $order): array {
    $labels = [
      'page' => $this->t('Page'),
      'responses' => $this->t('Responses'),
      'yes' => $this->t('Yes'),
      'no' => $this->t('No'),
      'percent' => $this->t('Helpful %'),
      'latest_comment' => $this->t('Latest comment'),
    ];
    $head = [];
    foreach ($labels as $key => $label) {
      $active = $key === $sort;
      $next = $active ? ($order === 'asc' ? 'desc' : 'asc') : FeedbackStorage::SUMMARY_SORTS[$key];
      $head[] = [
        'key' => $key,
        'label' => (string) $label,
        // Sorting starts again on the first page of the summary.
        'url' => Url::fromRoute('meck_page_feedback.report', [], [
          'query' => ReportFilters::query($filters) + ['sort' => $key, 'order' => $next],
          'fragment' => 'mpf-pages-h',
        ])->toString(),
        'sort' => $active ? ($order === 'asc' ? 'ascending' : 'descending') : '',
        'hint' => (string) $this->sortHint($key, $next),
      ];
    }
    return $head;
  }

  /**
   * Visually hidden text for a sort link: what clicking does.
   */
  protected function sortHint(string $key, string $order): string {
    return match (TRUE) {
      $key === 'page' => (string) ($order === 'asc' ? $this->t('sort by page address, A to Z') : $this->t('sort by page address, Z to A')),
      $key === 'percent' => (string) ($order === 'asc' ? $this->t('sort least helpful first') : $this->t('sort most helpful first')),
      $key === 'latest_comment' => (string) ($order === 'desc' ? $this->t('sort newest comment first') : $this->t('sort oldest comment first')),
      default => (string) ($order === 'desc' ? $this->t('sort highest first') : $this->t('sort lowest first')),
    };
  }

  /**
   * The summary table caption, with the current sort.
   */
  protected function summaryCaption(string $sort, string $order): string {
    $asc = $order === 'asc';
    return (string) match ($sort) {
      'page' => $asc ? $this->t('Helpful rate by page, sorted by page address, A to Z') : $this->t('Helpful rate by page, sorted by page address, Z to A'),
      'responses' => $asc ? $this->t('Helpful rate by page, fewest responses first') : $this->t('Helpful rate by page, most responses first'),
      'yes' => $asc ? $this->t('Helpful rate by page, fewest Yes first') : $this->t('Helpful rate by page, most Yes first'),
      'no' => $asc ? $this->t('Helpful rate by page, fewest No first') : $this->t('Helpful rate by page, most No first'),
      'latest_comment' => $asc ? $this->t('Helpful rate by page, oldest comment first') : $this->t('Helpful rate by page, newest comment first'),
      default => $asc ? $this->t('Helpful rate by page, least helpful first') : $this->t('Helpful rate by page, most helpful first'),
    };
  }

  /**
   * Streams a CSV of responses.
   */
  protected function csv(array $filters, string $name): StreamedResponse {
    $tz = $this->timezone();
    $storage = $this->storage;
    $titles_cb = fn (array $ids) => $this->titles($ids);
    $response = new StreamedResponse(static function () use ($storage, $filters, $tz, $titles_cb) {
      $out = fopen('php://output', 'w');
      // UTF-8 byte order mark so Excel reads accents and curly quotes.
      fwrite($out, "\xEF\xBB\xBF");
      fputcsv($out, ['Date (' . $tz . ')', 'Page path', 'Node ID', 'Page title', 'Helpful', 'Reasons', 'Comment', 'Language'], ',', '"', '');
      $batch = [];
      $flush = static function (array $rows) use ($out, $tz, $titles_cb) {
        $titles = $titles_cb(array_map(static fn ($r) => (int) $r->entity_id, $rows));
        foreach ($rows as $r) {
          $date = (new \DateTimeImmutable('@' . (int) $r->created))->setTimezone(new \DateTimeZone($tz))->format('Y-m-d H:i');
          fputcsv($out, array_map([self::class, 'csvCell'], [
            $date,
            (string) $r->path,
            $r->entity_id ? (string) $r->entity_id : '',
            (string) ($titles[(int) $r->entity_id] ?? ''),
            $r->helpful ? 'Yes' : 'No',
            implode('; ', FeedbackStorage::reasonLabels((string) $r->reasons)),
            (string) $r->comment,
            (string) $r->langcode,
          ]), ',', '"', '');
        }
      };
      foreach ($storage->iterate($filters) as $row) {
        $batch[] = $row;
        if (count($batch) >= 500) {
          $flush($batch);
          $batch = [];
        }
      }
      if ($batch) {
        $flush($batch);
      }
      fclose($out);
    });
    $file = $name . '-' . date('Y-m-d') . '.csv';
    $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $file . '"');
    $response->headers->set('Cache-Control', 'no-store, private');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    return $response;
  }

  /**
   * Stops spreadsheet formulas in exported text (CSV injection).
   */
  public static function csvCell(string $value): string {
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
  }

  /**
   * Cache metadata for report pages.
   */
  protected function cacheability(): CacheableMetadata {
    return (new CacheableMetadata())
      ->addCacheTags([FeedbackStorage::LIST_TAG, 'config:meck_page_feedback.settings', 'node_list'])
      ->addCacheContexts(['url.query_args', 'user.permissions', 'timezone'])
      // The default date range moves every day.
      ->setCacheMaxAge(3600);
  }

  /**
   * Node titles by ID (only nodes the user can view).
   *
   * @return array<int, string>
   *   Titles.
   */
  protected function titles(array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) {
      return [];
    }
    $titles = [];
    foreach ($this->entityTypeManager()->getStorage('node')->loadMultiple($ids) as $id => $node) {
      if ($node->access('view')) {
        $titles[(int) $id] = (string) $node->label();
      }
    }
    return $titles;
  }

  /**
   * The Page cell: title, link and path.
   */
  protected function pageCell(string $type, int $id, string $path, array $titles): array {
    $url = '';
    $tab = '';
    if ($type === 'node' && $id && isset($titles[$id])) {
      $url = Url::fromRoute('entity.node.canonical', ['node' => $id])->toString();
      $tab = Url::fromRoute('meck_page_feedback.node', ['node' => $id])->toString();
    }
    elseif ($path !== '') {
      $url = $path;
    }
    return [
      'title' => $titles[$id] ?? ($path !== '' ? $path : $this->t('(deleted page)')),
      'url' => $url,
      'tab_url' => $tab,
      'path' => $path,
      'nid' => $id,
    ];
  }

  /**
   * Date, vote, reasons and comment cells for one response.
   */
  protected function responseCells(object $r): array {
    $labels = FeedbackStorage::reasonLabels((string) $r->reasons);
    return [
      'date' => $this->date((int) $r->created),
      'datetime' => $this->dateFormatter->format((int) $r->created, 'custom', 'Y-m-d\TH:iP'),
      'helpful' => (bool) $r->helpful,
      'reasons' => implode('; ', $labels),
      'comment' => (string) $r->comment,
    ];
  }

  /**
   * An AP Style date ("Oct. 29, 2026") in the site time zone.
   */
  protected function date(int $timestamp): string {
    return ApDate::date($timestamp, FALSE, TRUE, $this->timezone());
  }

  /**
   * Page filter options: '' => All pages, then pages with feedback.
   */
  protected function pageOptions(string $current): array {
    $pages = $this->storage->pages();
    $titles = $this->titles(array_column($pages, 'entity_id'));
    $options = [];
    foreach ($pages as $value => $page) {
      $label = $titles[$page['entity_id']] ?? $page['path'];
      $options[] = ['value' => (string) $value, 'label' => $label . ' (' . $page['path'] . ')', 'selected' => (string) $value === $current];
    }
    if ($current !== '' && !isset($pages[$current])) {
      $options[] = ['value' => $current, 'label' => $current, 'selected' => TRUE];
    }
    return $options;
  }

}
