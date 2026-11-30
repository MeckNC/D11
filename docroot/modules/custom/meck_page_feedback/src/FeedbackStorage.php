<?php

declare(strict_types=1);

namespace Drupal\meck_page_feedback;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\Query\PagerSelectExtender;
use Drupal\Core\Database\Query\SelectInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Reads and writes feedback rows in the meck_page_feedback table.
 *
 * Filters (all optional):
 * - from, to: Unix timestamps (inclusive).
 * - page: a node ID ("512") or a path ("/birth-certificates").
 * - vote: 'yes' or 'no'.
 * - q: keyword, searched in the comment and the reason labels.
 */
class FeedbackStorage {

  /**
   * The table.
   */
  public const TABLE = 'meck_page_feedback';

  /**
   * Cache tag for every feedback list (reports).
   */
  public const LIST_TAG = 'meck_page_feedback:list';

  public function __construct(
    protected Connection $database,
    protected TimeInterface $time,
  ) {}

  /**
   * Reasons a visitor can pick after "No": key => label.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Reasons.
   */
  public static function reasons(): array {
    return [
      'not_found' => new TranslatableMarkup('I couldn’t find what I needed'),
      'outdated' => new TranslatableMarkup('Information is wrong or out of date'),
      'hard' => new TranslatableMarkup('Hard to understand'),
      'broken' => new TranslatableMarkup('A link or form didn’t work'),
    ];
  }

  /**
   * Reason labels for a stored reasons value.
   *
   * @return string[]
   *   Labels.
   */
  public static function reasonLabels(string $value): array {
    $all = static::reasons();
    $labels = [];
    foreach (array_filter(explode(',', $value)) as $key) {
      if (isset($all[$key])) {
        $labels[] = (string) $all[$key];
      }
    }
    return $labels;
  }

  /**
   * Cache tag for one page's feedback.
   */
  public static function nodeTag(int $nid): string {
    return 'meck_page_feedback:node:' . $nid;
  }

  /**
   * Saves a response. Returns the new ID.
   *
   * @param array $row
   *   entity_type, entity_id, path, langcode, helpful, reasons, comment.
   */
  public function insert(array $row): int {
    $fields = [
      'entity_type' => substr((string) ($row['entity_type'] ?? ''), 0, 32),
      'entity_id' => max(0, (int) ($row['entity_id'] ?? 0)),
      'path' => mb_substr((string) ($row['path'] ?? ''), 0, 255),
      'langcode' => substr((string) ($row['langcode'] ?? ''), 0, 12),
      'helpful' => empty($row['helpful']) ? 0 : 1,
      'reasons' => static::cleanReasons($row['reasons'] ?? []),
      'comment' => PiiScrubber::clean((string) ($row['comment'] ?? '')),
      'created' => (int) ($row['created'] ?? $this->time->getRequestTime()),
    ];
    $id = (int) $this->database->insert(static::TABLE)->fields($fields)->execute();
    $this->invalidate($fields['entity_type'], $fields['entity_id']);
    return $id;
  }

  /**
   * Adds the follow-up to a response (once).
   *
   * A "No" response can get reasons and a comment; a "Yes" response can get
   * a comment only (reasons are ignored).
   *
   * @return bool
   *   TRUE when the row was updated.
   */
  public function addDetails(int $id, array $reasons, string $comment): bool {
    $row = $this->load($id);
    if (!$row || (string) $row->reasons !== '' || (string) $row->comment !== '') {
      return FALSE;
    }
    $reasons = (int) $row->helpful === 1 ? '' : static::cleanReasons($reasons);
    $comment = PiiScrubber::clean($comment);
    if ($reasons === '' && $comment === '') {
      return TRUE;
    }
    $this->database->update(static::TABLE)
      ->fields(['reasons' => $reasons, 'comment' => $comment])
      ->condition('id', $id)
      ->execute();
    $this->invalidate((string) $row->entity_type, (int) $row->entity_id);
    return TRUE;
  }

  /**
   * One row, or NULL.
   */
  public function load(int $id): ?object {
    $row = $this->database->select(static::TABLE, 'f')->fields('f')->condition('id', $id)->execute()->fetchObject();
    return $row ?: NULL;
  }

  /**
   * Known reason keys, comma separated.
   */
  public static function cleanReasons(mixed $reasons): string {
    $reasons = is_array($reasons) ? $reasons : explode(',', (string) $reasons);
    $keys = array_intersect(array_keys(static::reasons()), array_map('strval', $reasons));
    return implode(',', $keys);
  }

  /**
   * Invalidates the report and the page's tab.
   */
  public function invalidate(string $entity_type, int $entity_id): void {
    $tags = [static::LIST_TAG];
    if ($entity_type === 'node' && $entity_id) {
      $tags[] = static::nodeTag($entity_id);
    }
    Cache::invalidateTags($tags);
  }

  /**
   * A select on the table with the filters applied.
   */
  public function query(array $filters): SelectInterface {
    $q = $this->database->select(static::TABLE, 'f');
    if (!empty($filters['from'])) {
      $q->condition('f.created', (int) $filters['from'], '>=');
    }
    if (!empty($filters['to'])) {
      $q->condition('f.created', (int) $filters['to'], '<=');
    }
    $page = trim((string) ($filters['page'] ?? ''));
    if ($page !== '') {
      if (ctype_digit($page)) {
        $q->condition('f.entity_type', 'node')->condition('f.entity_id', (int) $page);
      }
      else {
        $q->condition('f.path', $page);
      }
    }
    $vote = (string) ($filters['vote'] ?? '');
    if ($vote === 'yes' || $vote === 'no') {
      $q->condition('f.helpful', $vote === 'yes' ? 1 : 0);
    }
    $keyword = trim((string) ($filters['q'] ?? ''));
    if ($keyword !== '') {
      $or = $q->orConditionGroup()
        ->condition('f.comment', '%' . $this->database->escapeLike($keyword) . '%', 'LIKE');
      foreach (static::reasons() as $key => $label) {
        if (mb_stripos((string) $label, $keyword) !== FALSE) {
          $or->condition('f.reasons', '%' . $this->database->escapeLike($key) . '%', 'LIKE');
        }
      }
      $q->condition($or);
    }
    return $q;
  }

  /**
   * Totals for the filters: responses, yes, no, comments.
   *
   * @return array{responses: int, yes: int, no: int, comments: int}
   *   Totals.
   */
  public function totals(array $filters): array {
    $q = $this->query($filters);
    $q->addExpression('COUNT(*)', 'responses');
    $q->addExpression('SUM(f.helpful)', 'yes');
    $q->addExpression("SUM(CASE WHEN f.comment IS NOT NULL AND f.comment <> '' THEN 1 ELSE 0 END)", 'comments');
    $r = $q->execute()->fetchAssoc() ?: [];
    $responses = (int) ($r['responses'] ?? 0);
    $yes = (int) ($r['yes'] ?? 0);
    return [
      'responses' => $responses,
      'yes' => $yes,
      'no' => $responses - $yes,
      'comments' => (int) ($r['comments'] ?? 0),
    ];
  }

  /**
   * Helpful % (rounded), or NULL with no responses.
   */
  public static function percent(int $yes, int $responses): ?int {
    return $responses > 0 ? (int) round($yes * 100 / $responses) : NULL;
  }

  /**
   * Per-page summary, lowest helpful % first, paged.
   *
   * @return array<int, array{entity_type: string, entity_id: int, path: string, responses: int, yes: int, no: int, percent: int}>
   *   Rows.
   */
  public function summary(array $filters, int $limit = 25, int $element = 1, string $sort = 'percent', string $order = 'asc'): array {
    $q = $this->summaryQuery($filters, $sort, $order);
    /** @var \Drupal\Core\Database\Query\PagerSelectExtender $pager */
    $pager = $q->extend(PagerSelectExtender::class);
    $pager->limit($limit)->element($element);
    $pager->setCountQuery($this->summaryCountQuery($filters));
    return $this->summaryRows($pager);
  }

  /**
   * Every page in the summary (no pager), for the digest and drush.
   */
  public function summaryAll(array $filters, int $max = 500, string $sort = 'percent', string $order = 'asc'): array {
    $q = $this->summaryQuery($filters, $sort, $order);
    $q->range(0, $max);
    return $this->summaryRows($q);
  }

  /**
   * Count of pages flagged for review.
   */
  public function flaggedCount(array $filters, int $threshold, int $min): int {
    $n = 0;
    foreach ($this->summaryAll($filters, 5000) as $row) {
      if ($row['responses'] >= $min && $row['percent'] < $threshold) {
        $n++;
      }
    }
    return $n;
  }

  /**
   * Summary sort keys => default direction (the first click on a column).
   */
  public const SUMMARY_SORTS = [
    'page' => 'asc',
    'responses' => 'desc',
    'yes' => 'desc',
    'no' => 'desc',
    'percent' => 'asc',
    'latest_comment' => 'desc',
  ];

  /**
   * The grouped summary select.
   *
   * @param array $filters
   *   Report filters.
   * @param string $sort
   *   A SUMMARY_SORTS key. "percent" ascending (least helpful first) is the
   *   default.
   * @param string $order
   *   "asc" or "desc".
   */
  protected function summaryQuery(array $filters, string $sort = 'percent', string $order = 'asc'): SelectInterface {
    $sort = isset(static::SUMMARY_SORTS[$sort]) ? $sort : 'percent';
    $dir = strtolower($order) === 'desc' ? 'DESC' : 'ASC';
    $q = $this->query($filters);
    $q->addField('f', 'entity_type');
    $q->addField('f', 'entity_id');
    $q->addExpression("CASE WHEN f.entity_id = 0 THEN f.path ELSE '' END", 'page_path');
    $q->addExpression('MAX(f.path)', 'path');
    $q->addExpression('COUNT(*)', 'responses');
    $q->addExpression('SUM(f.helpful)', 'yes');
    $q->addExpression('COUNT(*) - SUM(f.helpful)', 'no_count');
    $q->addExpression('SUM(f.helpful) * 1.0 / COUNT(*)', 'ratio');
    $q->addExpression('MAX(f.created)', 'latest');
    // Newest response with a comment in the date range (NULL when none).
    $q->addExpression("MAX(CASE WHEN f.comment IS NOT NULL AND f.comment <> '' THEN f.created ELSE NULL END)", 'latest_comment');
    $q->addExpression("CASE WHEN MAX(CASE WHEN f.comment IS NOT NULL AND f.comment <> '' THEN f.created ELSE NULL END) IS NULL THEN 1 ELSE 0 END", 'no_comment');
    $q->groupBy('f.entity_type')->groupBy('f.entity_id')->groupBy('page_path');
    switch ($sort) {
      case 'page':
        $q->orderBy('path', $dir);
        break;

      case 'responses':
        $q->orderBy('responses', $dir)->orderBy('ratio', 'ASC');
        break;

      case 'yes':
        $q->orderBy('yes', $dir)->orderBy('responses', 'DESC');
        break;

      case 'no':
        $q->orderBy('no_count', $dir)->orderBy('responses', 'DESC');
        break;

      case 'latest_comment':
        // Pages without comments always go last.
        $q->orderBy('no_comment', 'ASC')->orderBy('latest_comment', $dir);
        break;

      default:
        $q->orderBy('ratio', $dir)->orderBy('responses', 'DESC');
    }
    // A stable order for ties, so pages never jump between pager pages.
    $q->orderBy('path', 'ASC');
    return $q;
  }

  /**
   * Counts the grouped pages.
   */
  protected function summaryCountQuery(array $filters): SelectInterface {
    $inner = $this->query($filters);
    $inner->addField('f', 'entity_type');
    $inner->addField('f', 'entity_id');
    $inner->addExpression("CASE WHEN f.entity_id = 0 THEN f.path ELSE '' END", 'page_path');
    $inner->groupBy('f.entity_type')->groupBy('f.entity_id')->groupBy('page_path');
    $outer = $this->database->select($inner, 'g');
    $outer->addExpression('COUNT(*)');
    return $outer;
  }

  /**
   * Fetches summary rows.
   */
  protected function summaryRows(SelectInterface $q): array {
    $rows = [];
    foreach ($q->execute() as $r) {
      $responses = (int) $r->responses;
      $yes = (int) $r->yes;
      $rows[] = [
        'entity_type' => (string) $r->entity_type,
        'entity_id' => (int) $r->entity_id,
        'path' => (string) $r->path,
        'responses' => $responses,
        'yes' => $yes,
        'no' => $responses - $yes,
        'percent' => (int) static::percent($yes, $responses),
        'latest' => (int) ($r->latest ?? 0),
        'latest_comment' => isset($r->latest_comment) && $r->latest_comment !== NULL ? (int) $r->latest_comment : 0,
      ];
    }
    return $rows;
  }

  /**
   * Responses, newest first, paged.
   *
   * @return object[]
   *   Rows.
   */
  public function responses(array $filters, int $limit = 50, int $element = 0): array {
    $q = $this->query($filters)->fields('f');
    $q->orderBy('f.created', 'DESC')->orderBy('f.id', 'DESC');
    /** @var \Drupal\Core\Database\Query\PagerSelectExtender $pager */
    $pager = $q->extend(PagerSelectExtender::class);
    $pager->limit($limit)->element($element);
    return $pager->execute()->fetchAll();
  }

  /**
   * Every matching response, newest first, for CSV export.
   *
   * @return \Traversable<object>
   *   Rows.
   */
  public function iterate(array $filters, int $max = 100000): \Traversable {
    $q = $this->query($filters)->fields('f');
    $q->orderBy('f.created', 'DESC')->orderBy('f.id', 'DESC')->range(0, $max);
    return $q->execute();
  }

  /**
   * Pages with feedback, for the Page filter: value => [path, nid].
   *
   * @return array<string, array{path: string, entity_id: int}>
   *   Pages keyed by filter value (node ID or path).
   */
  public function pages(int $max = 1000): array {
    $q = $this->database->select(static::TABLE, 'f');
    $q->addField('f', 'entity_type');
    $q->addField('f', 'entity_id');
    $q->addExpression("CASE WHEN f.entity_id = 0 THEN f.path ELSE '' END", 'page_path');
    $q->addExpression('MAX(f.path)', 'path');
    $q->addExpression('COUNT(*)', 'n');
    $q->groupBy('f.entity_type')->groupBy('f.entity_id')->groupBy('page_path');
    $q->orderBy('n', 'DESC')->range(0, $max);
    $pages = [];
    foreach ($q->execute() as $r) {
      $key = ($r->entity_type === 'node' && $r->entity_id) ? (string) $r->entity_id : (string) $r->path;
      $pages[$key] = ['path' => (string) $r->path, 'entity_id' => (int) $r->entity_id];
    }
    return $pages;
  }

  /**
   * Responses per week (Monday to Sunday) for the filters.
   *
   * @return array<int, array{start: int, end: int, responses: int, yes: int, percent: ?int}>
   *   Weeks, oldest first, from the week holding $from to the week holding
   *   $to (both required in $filters).
   */
  public function weekly(array $filters, string $timezone): array {
    $tz = new \DateTimeZone($timezone);
    $from = (new \DateTimeImmutable('@' . (int) $filters['from']))->setTimezone($tz)->setTime(0, 0);
    $to = (new \DateTimeImmutable('@' . (int) $filters['to']))->setTimezone($tz);
    $start = $from->modify('monday this week');
    $weeks = [];
    for ($w = $start, $i = 0; $w <= $to && $i < 60; $w = $w->modify('+1 week'), $i++) {
      $end = $w->modify('+1 week')->modify('-1 second');
      $weeks[] = ['start' => $w->getTimestamp(), 'end' => $end->getTimestamp(), 'responses' => 0, 'yes' => 0, 'percent' => NULL];
    }
    $q = $this->query($filters);
    $q->addField('f', 'created');
    $q->addField('f', 'helpful');
    foreach ($q->execute() as $r) {
      foreach ($weeks as &$week) {
        if ($r->created >= $week['start'] && $r->created <= $week['end']) {
          $week['responses']++;
          $week['yes'] += (int) $r->helpful;
          break;
        }
      }
      unset($week);
    }
    foreach ($weeks as &$week) {
      $week['percent'] = static::percent($week['yes'], $week['responses']);
    }
    unset($week);
    return $weeks;
  }

  /**
   * Count of responses for a node (any date).
   */
  public function nodeCount(int $nid): int {
    return (int) $this->database->select(static::TABLE, 'f')
      ->condition('entity_type', 'node')
      ->condition('entity_id', $nid)
      ->countQuery()->execute()->fetchField();
  }

  /**
   * Responses and Yes answers for several nodes at once (any date).
   *
   * Used by the "Page feedback" column on the Content page: one query for
   * every row on the page of results.
   *
   * @param int[] $nids
   *   Node IDs.
   *
   * @return array<int, array{responses: int, yes: int}>
   *   Keyed by node ID; nodes without responses are left out.
   */
  public function nodeStats(array $nids): array {
    $nids = array_values(array_unique(array_filter(array_map('intval', $nids))));
    if (!$nids) {
      return [];
    }
    $out = [];
    foreach (array_chunk($nids, 500) as $chunk) {
      $q = $this->database->select(static::TABLE, 'f')
        ->fields('f', ['entity_id'])
        ->condition('entity_type', 'node')
        ->condition('entity_id', $chunk, 'IN')
        ->groupBy('f.entity_id');
      $q->addExpression('COUNT(*)', 'responses');
      $q->addExpression('SUM(f.helpful)', 'yes');
      foreach ($q->execute() as $r) {
        $out[(int) $r->entity_id] = ['responses' => (int) $r->responses, 'yes' => (int) $r->yes];
      }
    }
    return $out;
  }

  /**
   * First and last response times for a node.
   *
   * @return array{first: int, last: int}
   *   Timestamps (0 when there are none).
   */
  public function nodeRange(int $nid): array {
    $q = $this->database->select(static::TABLE, 'f')
      ->condition('entity_type', 'node')
      ->condition('entity_id', $nid);
    $q->addExpression('MIN(created)', 'first');
    $q->addExpression('MAX(created)', 'last');
    $r = $q->execute()->fetchAssoc() ?: [];
    return ['first' => (int) ($r['first'] ?? 0), 'last' => (int) ($r['last'] ?? 0)];
  }

  /**
   * Deletes responses older than a number of days. Returns the count.
   */
  public function purge(int $days): int {
    if ($days < 1) {
      return 0;
    }
    $cutoff = $this->time->getRequestTime() - $days * 86400;
    $deleted = (int) $this->database->delete(static::TABLE)->condition('created', $cutoff, '<')->execute();
    if ($deleted) {
      // Cheaper than one tag per node: the report and every tab badge.
      Cache::invalidateTags([static::LIST_TAG, 'meck_page_feedback:node']);
    }
    return $deleted;
  }

}
