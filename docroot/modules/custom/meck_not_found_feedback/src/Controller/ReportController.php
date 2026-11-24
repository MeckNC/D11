<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback\Controller;

use Drupal\Component\Utility\Html;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Pager\PagerManagerInterface;
use Drupal\Core\Path\PathValidatorInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\Url;
use Drupal\meck_not_found_feedback\Form\RedirectStartForm;
use Drupal\meck_not_found_feedback\Form\UrlActionsForm;
use Drupal\meck_not_found_feedback\HitStorage;
use Drupal\meck_not_found_feedback\PiiScrubber;
use Drupal\meck_not_found_feedback\ReportFilters;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Drupal\meck_not_found_feedback\ApDate;

/**
 * Broken links report, per-address detail and CSV exports.
 */
class ReportController extends ControllerBase {

  /**
   * Addresses per report page.
   */
  public const PER_PAGE = 50;

  /**
   * Comments shown on the detail page before "Show all".
   */
  public const COMMENTS_SHOWN = 20;

  /**
   * Resolved referring pages: path => [title, url, edit_url].
   */
  protected array $pageCache = [];

  public function __construct(
    protected HitStorage $storage,
    protected DateFormatterInterface $dateFormatter,
    protected PagerManagerInterface $pagerManager,
    protected PathValidatorInterface $pathValidator,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('meck_not_found_feedback.storage'),
      $container->get('date.formatter'),
      $container->get('pager.manager'),
      $container->get('path.validator'),
    );
  }

  /**
   * The site time zone.
   */
  protected function timezone(): string {
    return (string) ($this->config('system.date')->get('timezone.default') ?: date_default_timezone_get());
  }

  /**
   * Whether the "Create redirect" actions are offered.
   */
  public function redirectAvailable(): bool {
    return $this->moduleHandler()->moduleExists('redirect')
      && $this->currentUser()->hasPermission('administer redirects');
  }

  /**
   * The redirect module's add form, with the broken address filled in.
   */
  public static function redirectUrl(string $path, string $query, string $to = '', string $destination = ''): Url {
    $params = ['source' => ltrim($path, '/')];
    if ($query !== '') {
      parse_str($query, $source_query);
      $params['source_query'] = $source_query;
    }
    if ($to !== '') {
      $params['redirect'] = $to;
    }
    if ($destination !== '') {
      $params['destination'] = $destination;
    }
    return Url::fromRoute('redirect.add', [], ['query' => $params]);
  }

  /**
   * The report page.
   */
  public function report(Request $request): array {
    $filters = ReportFilters::fromRequest($request, $this->timezone());
    $groups = $this->storage->groups($filters);
    $total = count($groups);
    $pager = $this->pagerManager->createPager($total, self::PER_PAGE);
    $page = array_slice($groups, $pager->getCurrentPage() * self::PER_PAGE, self::PER_PAGE, TRUE);
    $refs = $page ? $this->storage->referrers(array_keys($page), $filters['from'], $filters['to'], 3) : [];
    $redirect = $this->redirectAvailable();
    $here = Url::fromRoute('meck_not_found_feedback.report', [], ['query' => ReportFilters::query($filters)])->toString();

    $rows = [];
    foreach ($page as $hash => $g) {
      $display = $g['path'] . ($g['query'] !== '' ? '?' . $g['query'] : '');
      $rows[] = [
        'display' => $display,
        'detail_url' => Url::fromRoute('meck_not_found_feedback.detail', ['hash' => $hash])->toString(),
        'hits' => number_format($g['hits']),
        'refs' => array_map(fn ($r) => $this->refCell($r, $request), $refs[$hash] ?? []),
        'comments' => $g['comments'],
        'last' => $this->date($g['last']),
        'last_iso' => $this->dateFormatter->format($g['last'], 'custom', 'Y-m-d\TH:iP', $this->timezone()),
        'status' => $g['status'],
        'redirect_url' => $redirect ? self::redirectUrl($g['path'], $g['query'], '', $here)->toString() : '',
      ];
    }

    $hits = array_sum(array_column($groups, 'hits'));
    $range = $filters['dated']
      ? $this->t('@from to @to', ['@from' => $this->date($filters['from']), '@to' => $this->date($filters['to'])])
      : $this->t('last @n days', ['@n' => ReportFilters::DEFAULT_DAYS]);
    $statuses = [
      'open' => $this->t('Open'),
      'fixed' => $this->t('Marked fixed'),
      'ignored' => $this->t('Ignored'),
      'all' => $this->t('All'),
    ];
    $shown = count($rows);
    $build = [
      '#theme' => 'meck_not_found_feedback_report',
      '#intro' => $this->t('Every “page not found” hit on this site, grouped by the broken address, most hits first. No IP addresses or user information are stored.'),
      '#kpis' => [
        ['n' => number_format($hits), 'l' => $this->t('404 hits (@range)', ['@range' => $range])],
        ['n' => number_format($total), 'l' => $this->t('Broken URLs')],
        ['n' => number_format(count(array_filter($groups, static fn ($g) => $g['internal'] > 0))), 'l' => $this->t('Linked from our own pages')],
        ['n' => number_format(array_sum(array_column($groups, 'comments'))), 'l' => $this->t('Visitor comments')],
      ],
      '#filters' => $filters,
      '#statuses' => $statuses,
      '#action' => Url::fromRoute('meck_not_found_feedback.report')->toString(),
      '#reset_url' => Url::fromRoute('meck_not_found_feedback.report')->toString(),
      '#export_url' => Url::fromRoute('meck_not_found_feedback.export', [], ['query' => ReportFilters::query($filters)])->toString(),
      '#count' => $total > $shown
        ? $this->t('Showing @shown of @total broken URLs', ['@shown' => $shown, '@total' => $total])
        : $this->formatPlural($total, 'Showing 1 broken URL', 'Showing @count broken URLs'),
      '#caption' => $this->t('Broken URLs sorted by hits, @range', ['@range' => $range]),
      '#rows' => $rows,
      '#pager' => ['#type' => 'pager'],
      '#redirect' => $redirect,
      '#redirect_note' => !$this->moduleHandler()->moduleExists('redirect')
        ? $this->t('Turn on the Redirect module to create redirects from this report.')
        : (!$redirect ? $this->t('You need the “Administer redirects” permission to create redirects.') : ''),
      '#settings_url' => $this->currentUser()->hasPermission('administer 404 feedback') ? Url::fromRoute('meck_not_found_feedback.settings')->toString() : '',
      '#attached' => ['library' => ['meck_not_found_feedback/admin']],
      // New hits do not invalidate caches (that would happen on every 404).
      '#cache' => ['max-age' => 0],
    ];
    return $build;
  }

  /**
   * Title of the detail page.
   */
  public function detailTitle(): string {
    return (string) $this->t('Broken link detail');
  }

  /**
   * One broken address: referrers, comments and actions.
   */
  public function detail(string $hash, Request $request): array {
    $totals = $this->storage->urlTotals($hash);
    $state = $this->storage->urlState($hash);
    $back = Url::fromRoute('meck_not_found_feedback.report')->toString();
    $build = [
      '#attached' => ['library' => ['meck_not_found_feedback/admin']],
      '#cache' => ['max-age' => 0],
    ];
    if (!$totals && !$state) {
      $build['#theme'] = 'meck_not_found_feedback_detail';
      $build['#back_url'] = $back;
      $build['#empty'] = $this->t('There are no saved hits for this address. They may have been deleted after the retention period.');
      return $build;
    }
    $path = $totals['path'] ?? (string) $state->path;
    $query = $totals['query'] ?? (string) $state->query;
    $display = $path . ($query !== '' ? '?' . $query : '');
    $status = HitStorage::status((int) ($state->ignored ?? 0), (int) ($state->fixed ?? 0), (int) ($totals['last'] ?? 0));
    $refs = $this->storage->referrers([$hash], NULL, NULL, 0)[$hash] ?? [];
    $internal_hits = $totals['internal'] ?? 0;
    $all_hits = $totals['hits'] ?? 0;

    $show_all = $request->query->get('comments') === 'all';
    $comment_rows = $this->storage->comments($hash, $show_all ? 0 : self::COMMENTS_SHOWN);
    $comments = [];
    foreach ($comment_rows as $c) {
      $ref = $this->refCell(['referrer' => (string) $c->referrer, 'host' => (string) $c->ref_host, 'type' => (int) $c->ref_type, 'hits' => 0], $request);
      $comments[] = [
        'text' => self::markScrubbed((string) $c->comment),
        'date' => ApDate::dateTime((int) $c->commented, FALSE, $this->timezone()),
        'iso' => $this->dateFormatter->format((int) $c->commented, 'custom', 'Y-m-d\TH:iP', $this->timezone()),
        'from' => $ref['type'] === 'none' ? $this->t('no referrer') : $ref['label'],
      ];
    }
    $redirect_form = NULL;
    if ($this->redirectAvailable()) {
      $redirect_form = $this->formBuilder()->getForm(RedirectStartForm::class, $path, $query);
    }
    $range = $totals ? $this->t('First seen @first · last seen @last', ['@first' => $this->date($totals['first']), '@last' => $this->date($totals['last'])]) : '';
    $build += [
      '#theme' => 'meck_not_found_feedback_detail',
      '#back_url' => $back,
      '#display' => $display,
      '#status' => $status,
      '#kpis' => [
        ['n' => number_format($all_hits), 'l' => $this->t('Hits (last @n days)', ['@n' => (int) $this->config('meck_not_found_feedback.settings')->get('retention_days') ?: 180])],
        ['n' => number_format($internal_hits), 'l' => $this->t('From our own pages')],
        ['n' => number_format($totals['comments'] ?? 0), 'l' => $this->t('Comments')],
        ['n' => $totals ? $this->date($totals['first']) : '—', 'l' => $range],
      ],
      '#refs' => array_map(fn ($r) => $this->refCell($r, $request, TRUE), $refs),
      '#tip' => $all_hits && $internal_hits
        ? $this->t('Tip: fix the link on our own pages first. They send @p% of this traffic.', ['@p' => (int) round(100 * $internal_hits / $all_hits)])
        : '',
      '#comments' => $comments,
      '#comment_count' => $totals['comments'] ?? 0,
      '#all_comments_url' => !$show_all && ($totals['comments'] ?? 0) > count($comments)
        ? Url::fromRoute('meck_not_found_feedback.detail', ['hash' => $hash], ['query' => ['comments' => 'all']])->toString()
        : '',
      '#export_url' => Url::fromRoute('meck_not_found_feedback.detail_export', ['hash' => $hash])->toString(),
      '#actions' => $this->formBuilder()->getForm(UrlActionsForm::class, $hash, $path, $query, $status),
      '#redirect_form' => $redirect_form,
      '#redirect_note' => !$this->moduleHandler()->moduleExists('redirect')
        ? $this->t('Turn on the Redirect module to create a redirect for this address.')
        : (!$redirect_form ? $this->t('You need the “Administer redirects” permission to create redirects.') : ''),
    ];
    return $build;
  }

  /**
   * CSV export of the filtered report (one row per hit).
   */
  public function export(Request $request): StreamedResponse {
    $filters = ReportFilters::fromRequest($request, $this->timezone());
    $hashes = array_keys($this->storage->groups($filters));
    return $this->csv($hashes, $filters['from'], $filters['to'], 'broken-links');
  }

  /**
   * CSV export of one address (all saved hits).
   */
  public function detailExport(string $hash): StreamedResponse {
    return $this->csv([$hash], NULL, NULL, 'broken-link-' . substr($hash, 0, 8));
  }

  /**
   * Streams a CSV of hits.
   */
  protected function csv(array $hashes, ?int $from, ?int $to, string $name): StreamedResponse {
    $tz = $this->timezone();
    $storage = $this->storage;
    $response = new StreamedResponse(static function () use ($storage, $hashes, $from, $to, $tz) {
      $out = fopen('php://output', 'w');
      // UTF-8 byte order mark so Excel reads accents and curly quotes.
      fwrite($out, "\xEF\xBB\xBF");
      fputcsv($out, ['Date (' . $tz . ')', 'Broken URL', 'Referrer', 'Referrer type', 'Comment'], ',', '"', '');
      $zone = new \DateTimeZone($tz);
      $types = [HitStorage::REF_NONE => 'None', HitStorage::REF_INTERNAL => 'Internal', HitStorage::REF_EXTERNAL => 'External'];
      foreach ($storage->iterate($hashes, $from, $to) as $r) {
        fputcsv($out, array_map([self::class, 'csvCell'], [
          (new \DateTimeImmutable('@' . (int) $r->created))->setTimezone($zone)->format('Y-m-d H:i'),
          (string) $r->path . ((string) $r->query !== '' ? '?' . $r->query : ''),
          (string) $r->referrer,
          $types[(int) $r->ref_type] ?? 'None',
          (string) $r->comment,
        ]), ',', '"', '');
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
   * Comment text with the "[personal info removed]" markers highlighted.
   */
  public static function markScrubbed(string $text): Markup {
    $safe = Html::escape($text);
    $marker = Html::escape(PiiScrubber::REPLACEMENT);
    return Markup::create(str_replace($marker, '<span class="mnf-scrub">' . $marker . '</span>', $safe));
  }

  /**
   * One referrer for display.
   *
   * @return array{type: string, label: string, url: string, path: string, title: string, edit_url: string, hits: string}
   *   type is internal, external or none.
   */
  protected function refCell(array $r, Request $request, bool $titles = FALSE): array {
    $cell = ['type' => 'none', 'label' => (string) $this->t('(none – typed or bookmark)'), 'url' => '', 'path' => '', 'title' => '', 'edit_url' => '', 'hits' => number_format((int) $r['hits'])];
    if ((int) $r['type'] === HitStorage::REF_EXTERNAL) {
      $cell['type'] = 'external';
      $cell['label'] = (string) preg_replace('/^www\./', '', (string) $r['host']);
      return $cell;
    }
    if ((int) $r['type'] !== HitStorage::REF_INTERNAL) {
      return $cell;
    }
    $cell['type'] = 'internal';
    $ref = (string) $r['referrer'];
    $host = (string) parse_url($ref, PHP_URL_HOST);
    $path = (string) (parse_url($ref, PHP_URL_PATH) ?: '/');
    if (strcasecmp($host, $request->getHost()) !== 0) {
      // Another site on the internal domain list.
      $cell['label'] = preg_replace('/^www\./', '', $host) . $path;
      $cell['url'] = preg_match('#^https?://#i', $ref) ? $ref : '';
      return $cell;
    }
    $base = rtrim($request->getBasePath(), '/');
    if ($base !== '' && str_starts_with($path, $base . '/')) {
      $path = substr($path, strlen($base));
    }
    $page = $this->page($path);
    $cell['label'] = $path;
    $cell['path'] = $path;
    $cell['url'] = $page['url'];
    $cell['title'] = $titles ? $page['title'] : '';
    $cell['edit_url'] = $page['edit_url'];
    return $cell;
  }

  /**
   * A referring page on this site: link, node title and edit link.
   */
  protected function page(string $path): array {
    if (isset($this->pageCache[$path])) {
      return $this->pageCache[$path];
    }
    $page = ['url' => '', 'title' => '', 'edit_url' => ''];
    try {
      $page['url'] = Url::fromUserInput($path)->toString();
      $url = $this->pathValidator->getUrlIfValidWithoutAccessCheck($path);
      if ($url && $url->isRouted() && $url->getRouteName() === 'entity.node.canonical') {
        $node = $this->entityTypeManager()->getStorage('node')->load((int) ($url->getRouteParameters()['node'] ?? 0));
        if ($node && $node->access('view')) {
          $page['title'] = (string) $node->label();
          if ($node->access('update')) {
            $page['edit_url'] = $node->toUrl('edit-form')->toString();
          }
        }
      }
    }
    catch (\Throwable) {
      // Not a valid path any more: plain text.
    }
    return $this->pageCache[$path] = $page;
  }

  /**
   * An AP Style date ("Oct. 29, 2026") in the site time zone.
   */
  protected function date(int $timestamp): string {
    return ApDate::date($timestamp, FALSE, TRUE, $this->timezone());
  }

}
