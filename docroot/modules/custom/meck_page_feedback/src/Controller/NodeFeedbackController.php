<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback\Controller;

use Drupal\Core\Url;
use Drupal\meck_page_feedback\FeedbackStorage;
use Drupal\meck_page_feedback\ReportFilters;
use Drupal\node\NodeInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Drupal\meck_page_feedback\ApDate;

/**
 * The "Page feedback" tab on a node (/node/{node}/feedback).
 */
class NodeFeedbackController extends ReportController {

  /**
   * Days for the tab's default range and its badge.
   */
  public const TAB_DAYS = 90;

  /**
   * Title: the page's title, as on the other node tabs.
   */
  public function title(NodeInterface $node): string {
    return (string) $node->label();
  }

  /**
   * The tab page.
   */
  public function page(NodeInterface $node, Request $request): array|Response {
    $nid = (int) $node->id();
    if ($request->query->get('_format') === 'csv' || $request->query->has('export')) {
      $filters = ReportFilters::fromRequest($request, static::TAB_DAYS, $this->timezone());
      $filters['page'] = (string) $nid;
      return $this->csv($filters, 'page-feedback-node-' . $nid);
    }

    $tz = $this->timezone();
    $filters = ReportFilters::fromRequest($request, static::TAB_DAYS, $tz);
    $filters['page'] = (string) $nid;
    $all_time = $this->storage->nodeCount($nid);
    $source = $this->placement->widgetSource($node);
    $path = $this->placement->nodePath($node);
    $report_url = Url::fromRoute('meck_page_feedback.report', [], ['query' => ['page_filter' => (string) $nid]])->toString();
    $settings_admin = $this->currentUser()->hasPermission('administer page feedback');

    $build = [
      '#theme' => 'meck_page_feedback_node',
      '#path' => $path,
      '#nid' => $nid,
      '#node_title' => (string) $node->label(),
      '#node_url' => $node->toUrl()->toString(),
      '#report_url' => $report_url,
      '#source' => $source,
      '#attached' => ['library' => ['meck_page_feedback/admin']],
    ];
    $cache = $this->cacheability()
      ->addCacheTags([FeedbackStorage::nodeTag($nid), 'meck_page_feedback:node', 'config:block_list'])
      ->addCacheableDependency($node);

    if ($all_time === 0) {
      $build['#mode'] = $source === '' ? 'absent' : 'empty';
      $since = (int) (\Drupal::state()->get('meck_page_feedback.enabled_since') ?: 0);
      $added = max($since, (int) $node->getCreatedTime());
      $build['#added'] = $source === 'auto' && $added ? ApDate::date($added, FALSE, TRUE, $tz) : '';
      $build['#added_iso'] = $added ? $this->dateFormatter->format($added, 'custom', 'Y-m-d', $tz) : '';
      $now = \Drupal::time()->getRequestTime();
      $build['#checked'] = ApDate::dateTime($now, FALSE, $tz) . ' ' . $this->tzLabel($tz, $now);
      $build['#checked_iso'] = $this->dateFormatter->format($now, 'custom', 'Y-m-d\TH:iP', $tz);
      $build['#layout_url'] = $node->hasLinkTemplate('layout-builder') && $node->toUrl('layout-builder')->access()
        ? $node->toUrl('layout-builder')->toString() : '';
      $build['#settings_url'] = $settings_admin ? Url::fromRoute('meck_page_feedback.settings')->toString() : '';
      $cache->setCacheMaxAge(300)->applyTo($build);
      return $build;
    }

    $totals = $this->storage->totals($filters);
    $percent = FeedbackStorage::percent($totals['yes'], $totals['responses']);
    $threshold = (int) ($this->config('meck_page_feedback.settings')->get('threshold') ?? 60);
    $custom_range = $request->query->has('from') || $request->query->has('to');
    $range = $custom_range
      ? $this->t('@from to @to', ['@from' => $this->date($filters['from']), '@to' => $this->date($filters['to'])])
      : $this->t('last @n days', ['@n' => static::TAB_DAYS]);

    $weeks = [];
    $week_filters = ['vote' => '', 'q' => ''] + $filters;
    foreach ($this->storage->weekly($week_filters, $tz) as $w) {
      $weeks[] = [
        'label' => $this->weekLabel($w['start'], min($w['end'], $filters['to']), $tz),
        'responses' => $w['responses'],
        'percent' => $w['percent'],
        'low' => $w['percent'] !== NULL && $w['percent'] < $threshold,
      ];
    }
    // Show the latest 13 weeks at most.
    $weeks = array_slice($weeks, -13);

    $comments = [];
    foreach ($this->storage->responses($filters, 20, 0) as $r) {
      $comments[] = $this->responseCells($r);
    }

    $build += [
      '#mode' => 'data',
      '#kpis' => [
        ['n' => $percent === NULL ? '—' : $percent . '%', 'l' => $this->t('Helpful (@range)', ['@range' => $range])],
        ['n' => number_format($totals['yes']), 'l' => $this->t('Yes responses')],
        ['n' => number_format($totals['no']), 'l' => $this->t('No responses')],
        ['n' => number_format($totals['comments']), 'l' => $this->t('Comments')],
      ],
      '#weeks' => $weeks,
      '#filters' => $filters,
      '#action' => Url::fromRoute('meck_page_feedback.node', ['node' => $nid])->toString(),
      '#export_url' => Url::fromRoute('meck_page_feedback.node', ['node' => $nid], ['query' => ['export' => '1'] + ReportFilters::query($filters)])->toString(),
      '#count' => $this->t('Showing @shown of @total responses for this page', ['@shown' => count($comments), '@total' => $totals['responses']]) . ($filters['q'] !== '' ? ' ' . $this->t('with “@q”', ['@q' => $filters['q']]) : ''),
      '#comments' => $comments,
      '#pager' => ['#type' => 'pager', '#element' => 0],
    ];
    $build['#report_url'] = Url::fromRoute('meck_page_feedback.report', [], ['query' => ['page_filter' => (string) $nid] + ReportFilters::query($filters)])->toString();
    $cache->applyTo($build);
    return $build;
  }

  /**
   * "Sept. 1–7" or "Sept. 29–Oct. 5" (AP month abbreviations).
   */
  protected function weekLabel(int $start, int $end, string $tz): string {
    $zone = new \DateTimeZone($tz);
    $s = (new \DateTimeImmutable('@' . $start))->setTimezone($zone);
    $e = (new \DateTimeImmutable('@' . $end))->setTimezone($zone);
    // Short chart labels: AP month abbreviations, no year.
    if ($s->format('Y-m-d') === $e->format('Y-m-d')) {
      return ApDate::date($s, FALSE, FALSE);
    }
    return $s->format('M') === $e->format('M')
      ? ApDate::date($s, FALSE, FALSE) . '–' . $e->format('j')
      : ApDate::date($s, FALSE, FALSE) . '–' . ApDate::date($e, FALSE, FALSE);
  }

  /**
   * A short time zone label ("ET" for America/New_York).
   */
  protected function tzLabel(string $tz, int $time): string {
    return $tz === 'America/New_York' ? 'ET' : (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone($tz))->format('T');
  }

}
