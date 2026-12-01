<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Turns stored rows into table and chart view models (no markup here).
 *
 * A table view model is ['head' => cells, 'body' => rows, 'foot' => rows]
 * where a cell is ['text', 'th' => bool, 'label' => data-label, 'num'].
 */
final class Tables {

  private const SUMMABLE = ['money', 'count', 'millions'];
  private const NUMERIC = ['money', 'count', 'cents', 'pct', 'millions', 'fee'];
  private const HIDDEN = ['Unit', 'Agency code', 'Display order'];

  /**
   * Rows with calculated columns and, for fixed tables, derived rows.
   *
   * @return array
   *   ['cols' => [[header, kind]], 'rows' => [['v' => [..], 'kind' => ?, 'derived' => bool]]].
   */
  public static function prepare(array $t, array $rows): array {
    $d = $t['display'];
    $cols = array_values(array_filter($t['cols'], fn($c) => !in_array($c[0], self::HIDDEN, TRUE)));
    foreach ($d['calc'] ?? [] as [$label, , , $kind]) {
      $cols[] = [$label, $kind];
    }
    $out = [];
    foreach ($rows as $i => $r) {
      foreach ($d['calc'] ?? [] as [$label, $op, $src]) {
        $r[$label] = self::op($op, array_map(fn($c) => $r[$c] ?? NULL, $src));
      }
      $out[] = ['v' => $r, 'kind' => $t['fixed'] ? ($t['rowkinds'][$i] ?? 'money') : NULL, 'derived' => FALSE];
    }
    if ($t['fixed'] && !empty($d['derived'])) {
      $by = [];
      foreach ($out as $r) {
        $by[(string) $r['v'][$t['cols'][0][0]]] = $r['v'];
      }
      $vcols = array_values(array_filter(array_column($cols, 0), fn($h) => !in_array($h, [$t['cols'][0][0]], TRUE)));
      foreach ($d['derived'] as [$label, $op, $keys, $kind]) {
        $row = [$t['cols'][0][0] => $label];
        foreach ($vcols as $j => $h) {
          if ($op === 'yoy') {
            $prev = $j > 0 ? ($by[$keys[0]][$vcols[$j - 1]] ?? NULL) : NULL;
            $cur = $by[$keys[0]][$h] ?? NULL;
            $row[$h] = (is_numeric($prev) && is_numeric($cur) && $prev != 0) ? $cur / $prev - 1 : NULL;
          }
          else {
            $row[$h] = self::op($op, array_map(fn($k) => $by[$k][$h] ?? NULL, $keys));
          }
        }
        $by[$label] = $row;
        $out[] = ['v' => $row, 'kind' => $kind, 'derived' => TRUE];
      }
    }
    return ['cols' => $cols, 'rows' => $out];
  }

  /**
   * sum | sub | div | mul over values; NULL when nothing to work with.
   */
  private static function op(string $op, array $vals): float|int|null {
    $nums = array_filter($vals, 'is_numeric');
    if (!$nums) {
      return NULL;
    }
    return match ($op) {
      'sum' => array_sum($nums),
      'sub' => (float) ($vals[0] ?? 0) - (float) ($vals[1] ?? 0),
      'mul' => (is_numeric($vals[0] ?? NULL) && is_numeric($vals[1] ?? NULL)) ? $vals[0] * $vals[1] : NULL,
      'div' => (is_numeric($vals[0] ?? NULL) && is_numeric($vals[1] ?? NULL) && $vals[1] != 0) ? $vals[0] / $vals[1] : NULL,
      default => NULL,
    };
  }

  /**
   * Is a row counted toward totals?
   */
  private static function counts(array $d, array $v): bool {
    foreach ($d['total_where'] ?? [] as $col => $want) {
      if ((string) ($v[$col] ?? '') !== $want) {
        return FALSE;
      }
    }
    return TRUE;
  }

  /**
   * 1.11.0: an accordion table as one table per group (department, quadrant,
   * focus area, agency), for the section template.
   *
   * Each part: name, n (rows), amt and amt_label (the key figure, shown in
   * the caption button on phones), single, rows (its rows and its total
   * row; the group row itself becomes the caption). The table's grand total
   * (tfoot) is a last part, "All <nouns>", whose only row is that total.
   * Empty when the view is not an accordion.
   */
  public static function parts(array $view): array {
    if (empty($view['collapse'])) {
      return [];
    }
    $parts = [];
    $cur = NULL;
    foreach ($view['body'] as $r) {
      if (isset($r['group']) && empty($r['sub'])) {
        if ($cur !== NULL) {
          $parts[] = $cur;
        }
        $cur = [
          'name' => (string) $r['group'],
          'n' => (int) ($r['n'] ?? 0),
          'amt' => (string) ($r['amt'] ?? ''),
          'amt_label' => (string) ($r['amt_label'] ?? ''),
          'single' => !empty($r['single']),
          'rows' => [],
          'all' => FALSE,
        ];
        continue;
      }
      if ($cur !== NULL) {
        $cur['rows'][] = $r;
      }
    }
    if ($cur !== NULL) {
      $parts[] = $cur;
    }
    // A one-row group names its row ("only"): phones show it in the caption
    // and drop the row, whose figures are the same as the group total.
    foreach ($parts as &$part) {
      $part['only'] = '';
      if ($part['single']) {
        foreach ($part['rows'] as $row) {
          if (!str_contains((string) ($row['class'] ?? ''), 'mbb-row--subtotal')) {
            $part['only'] = (string) ($row['cells'][0]['text'] ?? '');
            break;
          }
        }
      }
    }
    unset($part);
    $foot = $view['foot'][0] ?? NULL;
    if ($foot) {
      $k = (int) ($view['key'] ?? count($view['head']) - 1);
      $parts[] = [
        'name' => 'All ' . ($view['noun_plural'] ?? 'groups'),
        'n' => count($parts),
        'amt' => (string) ($foot['cells'][$k]['text'] ?? ''),
        'amt_label' => (string) ($view['head'][$k]['text'] ?? ''),
        'single' => FALSE,
        'only' => '',
        'rows' => [['class' => 'mbb-row--total mbb-row--all'] + $foot],
        'all' => TRUE,
      ];
    }
    return $parts;
  }

  /**
   * 1.11.0: column widths (percent) for one-table-per-group accordions, the
   * same for every part so the columns line up and never move: the label
   * column takes a share that depends on the column count, the number
   * columns split the rest evenly.
   */
  public static function colWidths(int $ncols): array {
    if ($ncols < 2) {
      return [100.0];
    }
    $label = $ncols >= 9 ? 20.0 : ($ncols >= 7 ? 24.0 : ($ncols >= 5 ? 30.0 : 46.0));
    $each = round((100 - $label) / ($ncols - 1), 3);
    return array_merge([$label], array_fill(0, $ncols - 1, $each));
  }

  /**
   * English plural of a table noun (agency: agencies, program: programs).
   */
  public static function plural(string $noun): string {
    return preg_match('/[^aeiou]y$/', $noun) ? substr($noun, 0, -1) . 'ies' : $noun . 's';
  }

  /**
   * "Find a department or program", "Find an agency or position".
   */
  public static function findLabel(string $noun, string $rows): string {
    return 'Find ' . (preg_match('/^[aeiou]/i', $noun) ? 'an ' : 'a ') . $noun . ' or ' . $rows;
  }

  /**
   * 1.8.6: Staff by agency, one accordion table from Staff summary by agency
   * and Staff changes by agency (both sheets stay as they are).
   *
   * Columns: the line, FT, PT, LPT. Each agency is one group (tbody): its
   * three earlier years, "What changed" with one line per position and kind
   * of change that is not zero (signed, e.g. +2), then its budget year as the
   * group's total row. Closed, the group shows the agency, its budget-year FT
   * and the net FT change; open, the history and the changes in between.
   * The agency total rows of Staff changes (no position title) are used only
   * for agencies with no position lines, as "All positions". A grand total of
   * the budget year closes the table.
   *
   * @param array $summary
   *   Staff summary rows (Agency, <year> FT/PT/LPT).
   * @param array $changes
   *   Staff changes rows (Agency, Position title, <stage> FT/PT/LPT).
   */
  public static function staff(array $summary, array $changes, int $fy, string $stage): array {
    $years = ['Three years prior', 'Two years prior', 'Prior year', 'Budget year'];
    $kinds = ['FT', 'PT', 'LPT'];
    $stages = [
      'Transfers' => 'transfer',
      'Changes after prior-year budget' => 'changed after the FY' . ($fy - 1) . ' budget',
      'Changes in budget year' => 'change in FY' . $fy,
    ];
    $head = [['text' => 'Agency and year', 'num' => FALSE, 'cls' => '']];
    foreach ($kinds as $k) {
      $head[] = ['text' => $k, 'num' => TRUE, 'cls' => ''];
    }
    $cell = fn(string $text, int $i) => ['text' => $text, 'th' => $i === 0, 'label' => $head[$i]['text'], 'num' => $i > 0, 'cls' => ''];
    $num = fn($v) => is_numeric($v) ? (float) $v : 0.0;
    $fmt = fn($v) => Format::value($v, 'count');
    $signed = fn(float $v) => $v == 0 ? '' : ($v > 0 ? '+' : '−') . Format::value(abs($v), 'count');
    $lines = [];
    $totals = [];
    foreach ($changes as $r) {
      $agency = trim((string) ($r['Agency'] ?? ''));
      if ($agency === '') {
        continue;
      }
      $title = trim((string) ($r['Position title'] ?? ''));
      foreach ($stages as $st => $what) {
        $vals = array_map(fn($k) => $num($r["$st $k"] ?? NULL), $kinds);
        if (!array_filter($vals)) {
          continue;
        }
        $line = ['title' => $title, 'what' => $what, 'vals' => $vals];
        if ($title === '') {
          $totals[$agency][] = $line;
        }
        else {
          $lines[$agency][] = $line;
        }
      }
    }
    $body = [];
    $grand = [0.0, 0.0, 0.0];
    $gi = 0;
    foreach ($summary as $r) {
      $agency = trim((string) ($r['Agency'] ?? ''));
      if ($agency === '') {
        continue;
      }
      $changeLines = $lines[$agency] ?? array_map(fn($l) => ['title' => 'All positions'] + $l, $totals[$agency] ?? []);
      $ft = $num($r['Budget year FT'] ?? NULL);
      $net = $ft - $num($r['Prior year FT'] ?? NULL);
      $amt = $fmt($ft) . ' FT' . ($net != 0 ? ' · ' . $signed($net) : '');
      $body[] = [
        'group' => $agency, 'span' => count($head), 'split' => TRUE, 'acc' => ++$gi,
        'n' => count($changeLines), 'fold' => TRUE, 'single' => FALSE,
        'amt' => $amt, 'amt_label' => Spec::headerLabel('Budget year', $fy, $stage),
      ];
      foreach (array_slice($years, 0, 3) as $y) {
        $cells = [$cell(Spec::headerLabel($y, $fy), 0)];
        foreach ($kinds as $i => $k) {
          $cells[] = $cell($fmt($r["$y $k"] ?? NULL), $i + 1);
        }
        $body[] = ['cells' => $cells, 'class' => 'mbb-acc__row'];
      }
      if ($changeLines) {
        $body[] = ['cells' => [$cell('What changed', 0), $cell('', 1), $cell('', 2), $cell('', 3)], 'class' => 'mbb-acc__row mbb-row--label'];
        foreach ($changeLines as $l) {
          $cells = [$cell($l['title'] . ' (' . $l['what'] . ')', 0)];
          foreach ($l['vals'] as $i => $v) {
            $cells[] = $cell($signed($v), $i + 1);
          }
          $body[] = ['cells' => $cells, 'class' => 'mbb-acc__row mbb-row--change'];
        }
      }
      $cells = [$cell(Spec::headerLabel('Budget year', $fy, $stage), 0)];
      foreach ($kinds as $i => $k) {
        $v = $num($r["Budget year $k"] ?? NULL);
        $grand[$i] += $v;
        $cells[] = $cell($fmt($v), $i + 1);
      }
      $body[] = ['cells' => $cells, 'class' => 'mbb-row--subtotal'];
    }
    $foot = [];
    if ($gi) {
      $cells = [$cell('Total, ' . Spec::headerLabel('Budget year', $fy, $stage), 0)];
      foreach ($grand as $i => $v) {
        $cells[] = $cell($fmt($v), $i + 1);
      }
      $foot[] = ['cells' => $cells, 'class' => 'mbb-row--total'];
    }
    return [
      'head' => $head, 'body' => $body, 'foot' => $foot, 'grouped' => TRUE, 'count' => $gi,
      'class' => 'staff', 'bands' => [], 'collapse' => $gi > 1, 'noun' => 'agency',
      'rows_noun' => 'change', 'rows_plural' => 'changes', 'noun_plural' => 'agencies',
      'find' => self::findLabel('agency', 'position'), 'key' => 1,
    ];
  }

  /**
   * The table for one year.
   */
  public static function view(array $t, array $rows, int $fy, string $stage): array {
    $d = $t['display'];
    if (!empty($d['pivot'])) {
      return self::pivot($t, $rows, $fy, $stage);
    }
    $p = self::prepare($t, $rows);
    $group = $d['group'] ?? NULL;
    $subgroup = $group ? ($d['subgroup'] ?? NULL) : NULL;
    $cols = array_values(array_filter($p['cols'], fn($c) => $c[0] !== $group && $c[0] !== $subgroup));
    if (!empty($d['order'])) {
      $rank = array_flip($d['order']);
      usort($cols, fn($a, $b) => ($rank[$a[0]] ?? 99) <=> ($rank[$b[0]] ?? 99));
    }
    $wide = $d['wide'] ?? [];
    $blank = $d['blank'] ?? [];
    $label_idx = 0;
    foreach ($cols as $i => [, $kind]) {
      if (!in_array($kind, self::NUMERIC, TRUE)) {
        $label_idx = $i;
        break;
      }
    }
    $sum_kinds = self::SUMMABLE;
    if (!empty($d['sum_pct'])) {
      $sum_kinds[] = 'pct';
    }
    $head = [];
    foreach ($cols as $i => [$h, $kind]) {
      $head[] = ['text' => Spec::headerLabel($h, $fy, $stage), 'num' => in_array($kind, self::NUMERIC, TRUE) || $t['fixed'] && $kind === 'money', 'cls' => isset($wide[$h]) ? 'mbb-col--' . $wide[$h] : ''];
    }
    $share = $d['share'] ?? NULL;
    $change = $d['change'] ?? NULL;
    if ($change) {
      $head[] = ['text' => 'Change', 'num' => TRUE];
      $head[] = ['text' => '% change', 'num' => TRUE];
    }
    if ($share) {
      $head[] = ['text' => 'Share', 'num' => TRUE];
    }
    $total = [];
    foreach ($p['rows'] as $r) {
      if (!$r['derived'] && self::counts($d, $r['v'])) {
        foreach ($cols as [$h, $kind]) {
          if (in_array($kind, $sum_kinds, TRUE) && is_numeric($r['v'][$h] ?? NULL)) {
            $total[$h] = ($total[$h] ?? 0) + $r['v'][$h];
          }
        }
      }
    }
    $share_total = $share ? ($total[$share] ?? array_sum(array_map(fn($r) => $r['derived'] ? 0 : (float) ($r['v'][$share] ?? 0), $p['rows']))) : 0;
    $make = function (array $v, ?string $rowkind, string $class = '', bool $derived = FALSE) use ($cols, $label_idx, $head, $change, $share, $share_total, $t, $blank): array {
      $cells = [];
      foreach ($cols as $i => [$h, $kind]) {
        $k = $rowkind && $t['fixed'] && $kind === 'money' ? $rowkind : $kind;
        $text = Format::value($v[$h] ?? NULL, $k);
        if ($text === '' && isset($blank[$h]) && !$derived) {
          $text = $blank[$h];
        }
        if ($i === $label_idx && $rowkind === 'millions' && !$derived) {
          $text .= ' (millions)';
        }
        $cells[] = ['text' => $text, 'th' => $i === $label_idx, 'label' => $head[$i]['text'], 'num' => $head[$i]['num'], 'cls' => $head[$i]['cls']];
      }
      $n = count($cols);
      if ($change) {
        $k = $rowkind ?: 'money';
        $cells[] = ['text' => $k === 'pct' ? '' : Format::diff($v[$change[0]] ?? NULL, $v[$change[1]] ?? NULL, $k), 'label' => 'Change', 'num' => TRUE];
        $cells[] = ['text' => $k === 'pct' ? '' : Format::pctChange($v[$change[0]] ?? NULL, $v[$change[1]] ?? NULL), 'label' => '% change', 'num' => TRUE];
      }
      if ($share) {
        $sv = $v[$share] ?? NULL;
        $cells[] = ['text' => ($share_total && is_numeric($sv) && !$derived) ? number_format($sv / $share_total * 100, 1) . '%' : '', 'label' => 'Share', 'num' => TRUE];
      }
      return ['cells' => $cells, 'class' => $class];
    };
    $body = [];
    $groups = [];
    if ($group) {
      foreach ($p['rows'] as $r) {
        $groups[(string) ($r['v'][$group] ?? 'Other')][] = $r;
      }
    }
    else {
      $groups[''] = $p['rows'];
    }
    $label_col = $cols[$label_idx][0];
    // 1.8.6: collapse (accordion) needs a group, a subtotal per group and
    // no sub-groups (each group is one tbody). A group of several rows folds:
    // its group row carries acc (number), n (rows) and amt (the subtotal's
    // last column, shown in the closed button on phones); its subtotal is
    // labelled "<Noun> total" (Spec::DISPLAY collapse). A group of one row
    // folds too (single): closed it shows its total, open its one row.
    $collapse = $group && !$subgroup && !empty($d['collapse']) && count($groups) > 1;
    $noun = $collapse ? (is_string($d['collapse']) ? $d['collapse'] : 'group') : '';
    // 1.8.6: the key column (Spec collapse and fold): the compare column, else
    // the share, chart or change column, else the last. Closed groups and
    // folded rows show it.
    $kidx = array_search($d['compare'] ?? $d['share'] ?? $d['chart'][1] ?? $d['change'][1] ?? NULL, array_column($cols, 0), TRUE);
    $key = $kidx !== FALSE ? $kidx : count($head) - 1;
    $gi = 0;
    foreach ($groups as $g => $grows) {
      $fold = $collapse;
      $gidx = count($body);
      if ($group) {
        $body[] = ['group' => $g, 'span' => count($head), 'split' => (bool) $subgroup || $collapse]
          + ($collapse ? ['acc' => ++$gi, 'n' => count($grows), 'fold' => $fold, 'single' => count($grows) === 1] : []);
      }
      $sub = [];
      $sg = NULL;
      foreach ($grows as $r) {
        if ($subgroup && ($cur = (string) ($r['v'][$subgroup] ?? '')) !== $sg) {
          // A row group of its own (its own tbody, th scope=rowgroup).
          $sg = $cur;
          $body[] = ['group' => $cur, 'span' => count($head), 'sub' => TRUE];
        }
        $body[] = $make($r['v'], $r['kind'], trim(($r['derived'] ? 'mbb-row--total' : '') . ($fold ? ' mbb-acc__row' : '')), $r['derived']);
        if (self::counts($d, $r['v'])) {
          foreach ($cols as [$h, $kind]) {
            if (in_array($kind, $sum_kinds, TRUE) && is_numeric($r['v'][$h] ?? NULL)) {
              $sub[$h] = ($sub[$h] ?? 0) + $r['v'][$h];
            }
          }
        }
      }
      if ($group && count($groups) > 1 && $sub && !empty($d['total']) && (!$collapse || $fold)) {
        $sub[$label_col] = $collapse ? ucfirst($noun) . ' total' : $g . ' subtotal';
        $srow = $make($sub, NULL, 'mbb-row--subtotal', TRUE);
        $body[] = $srow;
        if ($fold) {
          $body[$gidx]['amt'] = $srow['cells'][$key]['text'] ?? '';
          $body[$gidx]['amt_label'] = $head[$key]['text'] ?? '';
        }
      }
    }
    $foot = [];
    if (!empty($d['total']) && $total) {
      $total[$label_col] = 'Total';
      $row = $make($total, NULL, 'mbb-row--total', TRUE);
      if ($share) {
        $row['cells'][count($row['cells']) - 1]['text'] = '100%';
      }
      $foot[] = $row;
    }
    $bands = !empty($d['band']) ? self::bands($head) : [];
    return ['head' => $head, 'body' => $body, 'foot' => $foot, 'grouped' => (bool) $group, 'count' => count($p['rows']), 'class' => $d['class'] ?? '', 'bands' => $bands, 'collapse' => $collapse, 'noun' => $noun,
      'rows_noun' => $collapse ? ($d['rows'] ?? 'program') : '',
      'rows_plural' => $collapse ? self::plural($d['rows'] ?? 'program') : '',
      'noun_plural' => $collapse ? self::plural($noun) : '',
      'find' => $collapse ? self::findLabel($noun, $d['rows'] ?? 'program') : '',
      'key' => $key,
    ];
  }

  /**
   * 1.5.7: one row per group, one column (or band of columns) per value of
   * a second key, for long tables such as peer county tax rates (County x
   * Fiscal year) and project counts (Department x Start fiscal year).
   *
   * Spec 'pivot' => ['row' => col, 'col' => col, 'vals' => [col, ...],
   * 'label' => card label format with %s for the column key and %v for the
   * value header, 'mark' => [col, value, letter, legend], 'total' => bool].
   * The stored rows and the import are unchanged.
   */
  public static function pivot(array $t, array $rows, int $fy, string $stage): array {
    $d = $t['display'];
    $pv = $d['pivot'];
    $p = self::prepare($t, $rows);
    $kinds = array_column($p['cols'], 1, 0);
    $rk = $pv['row'];
    $ck = $pv['col'];
    $vals = $pv['vals'];
    $mark = $pv['mark'] ?? NULL;
    $grid = [];
    $keys = [];
    foreach ($p['rows'] as $r) {
      $g = (string) ($r['v'][$rk] ?? 'Other');
      $c = (string) ($r['v'][$ck] ?? '');
      if ($c === '') {
        continue;
      }
      $grid[$g][$c] = $r['v'];
      $keys[$c] = TRUE;
    }
    $keys = array_keys($keys);
    natsort($keys);
    $keys = array_values($keys);
    $multi = count($vals) > 1;
    $fmt = $pv['label'] ?? '%s %v';
    $head = [['text' => $rk, 'num' => FALSE, 'cls' => '']];
    $bands = [];
    foreach ($keys as $c) {
      $ctext = Spec::headerLabel($c, $fy, $stage);
      if ($multi) {
        $bands[] = ['text' => $ctext, 'span' => count($vals), 'end' => count($head) + count($vals) - 1];
      }
      foreach ($vals as $j => $v) {
        $h = ['text' => $multi ? $ctext . ' ' . $v : $ctext, 'num' => TRUE, 'cls' => '',
          'label' => str_replace(['%s', '%v'], [$ctext, $v], $fmt)];
        if ($multi) {
          $h['short'] = $v;
          $h['band'] = count($bands) - 1;
          if ($j === 0) {
            $h['start'] = TRUE;
          }
        }
        $head[] = $h;
      }
    }
    $total = !empty($pv['total']) && count($vals) === 1 && in_array($kinds[$vals[0]] ?? '', self::SUMMABLE, TRUE);
    if ($total) {
      $head[] = ['text' => 'Total', 'num' => TRUE, 'cls' => '', 'label' => 'Total'];
    }
    $marked = FALSE;
    $body = [];
    $sums = [];
    foreach ($grid as $g => $byc) {
      $cells = [['text' => $g, 'th' => TRUE, 'label' => $rk, 'num' => FALSE, 'cls' => '']];
      $rowsum = NULL;
      $i = 1;
      foreach ($keys as $c) {
        foreach ($vals as $j => $v) {
          $raw = $byc[$c][$v] ?? NULL;
          $cell = ['text' => Format::value($raw, $kinds[$v] ?? 'text'), 'label' => $head[$i]['label'], 'num' => TRUE, 'cls' => ''];
          if ($j === 0 && $mark && isset($byc[$c]) && (string) ($byc[$c][$mark[0]] ?? '') === $mark[1]) {
            $cell['mark'] = $mark[2];
            $cell['mark_text'] = $mark[3];
            $marked = TRUE;
          }
          if ($total && is_numeric($raw)) {
            $rowsum = ($rowsum ?? 0) + $raw;
            $sums[$i] = ($sums[$i] ?? 0) + $raw;
          }
          $cells[] = $cell;
          $i++;
        }
      }
      if ($total) {
        $cells[] = ['text' => Format::value($rowsum, $kinds[$vals[0]]), 'label' => 'Total', 'num' => TRUE, 'cls' => ''];
        $sums[$i] = ($sums[$i] ?? 0) + ($rowsum ?? 0);
      }
      $body[] = ['cells' => $cells, 'class' => ''];
    }
    $foot = [];
    if ($total && $body) {
      $cells = [['text' => 'Total', 'th' => TRUE, 'label' => $rk, 'num' => FALSE, 'cls' => '']];
      for ($i = 1; $i < count($head); $i++) {
        $cells[] = ['text' => Format::value($sums[$i] ?? NULL, $kinds[$vals[0]]), 'label' => $head[$i]['label'], 'num' => TRUE, 'cls' => ''];
      }
      $foot[] = ['cells' => $cells, 'class' => 'mbb-row--total'];
    }
    // Card labels: the full name, not the short sub-header.
    foreach ($head as &$h) {
      unset($h['label']);
    }
    unset($h);
    return ['head' => $head, 'body' => $body, 'foot' => $foot, 'grouped' => FALSE, 'count' => count($body),
      'class' => trim(($d['class'] ?? '') . ' pivot'), 'bands' => $bands,
      'legend' => $marked ? $mark[2] . ' = ' . $mark[3] . '.' : ''];
  }

  /**
   * 1.5.4: a two-row header ("FY2025" over "FT PT LPT") for a table whose
   * number headers share a year. Sets 'short' and 'band' on each head cell.
   *
   * @return array
   *   [['text', 'span']]; empty when fewer than two headers share a year.
   */
  public static function bands(array &$head): array {
    $bands = [];
    foreach ($head as $i => &$h) {
      // 1.5.5: any label before FT, PT or LPT ("Transfers", "Changes in budget
      // year") makes a band too, for Staff changes by agency.
      if (!$h['num'] || !preg_match('/^(FY\d{4}(?: \S+)?|.+) (FT|PT|LPT)$/', $h['text'], $m)) {
        continue;
      }
      $last = count($bands) - 1;
      if ($last >= 0 && $bands[$last]['text'] === $m[1] && $bands[$last]['end'] === $i - 1) {
        $bands[$last]['span']++;
        $bands[$last]['end'] = $i;
      }
      else {
        $bands[] = ['text' => $m[1], 'span' => 1, 'end' => $i];
        $h['start'] = TRUE;
      }
      $h['short'] = $m[2];
      $h['band'] = count($bands) - 1;
    }
    unset($h);
    if (count(array_filter($bands, fn($b) => $b['span'] > 1)) < 2) {
      foreach ($head as &$h) {
        unset($h['short'], $h['band'], $h['start']);
      }
      unset($h);
      return [];
    }
    return $bands;
  }

  /**
   * Key columns used to match rows across years.
   */
  private static function keyCols(array $cols): array {
    return array_values(array_map(fn($c) => $c[0], array_filter($cols, fn($c) => !in_array($c[1], self::NUMERIC, TRUE) && $c[1] !== 'unit' && $c[0] !== 'Description' && $c[0] !== 'Comments' && $c[0] !== 'Footnote')));
  }

  /**
   * Two years side by side, or NULL when the table can't be compared.
   *
   * @param array $sets
   *   [fy => ['rows' => rows, 'stage' => stage]], any order.
   */
  public static function compare(array $t, array $sets): ?array {
    $d = $t['display'];
    if (($d['compare'] ?? NULL) === FALSE) {
      return NULL;
    }
    $p0 = self::prepare($t, []);
    $names = array_column($p0['cols'], 0);
    $col = $d['compare'] ?? (in_array('Budget year', $names, TRUE) ? 'Budget year' : NULL);
    if ($col === NULL) {
      foreach ($p0['cols'] as [$h, $kind]) {
        if (in_array($kind, self::NUMERIC, TRUE)) {
          $col = $h;
          break;
        }
      }
    }
    if ($col === NULL) {
      return NULL;
    }
    $kind_of = array_column($p0['cols'], 1, 0);
    $keys = self::keyCols($p0['cols']);
    ksort($sets);
    $fys = array_keys($sets);
    $map = [];
    $order = [];
    foreach ($sets as $fy => $s) {
      $p = self::prepare($t, $s['rows']);
      foreach ($p['rows'] as $r) {
        $k = implode(' — ', array_filter(array_map(fn($c) => (string) ($r['v'][$c] ?? ''), $keys), 'strlen'));
        if (!isset($map[$k])) {
          $order[] = $k;
          $map[$k] = ['kind' => $r['kind'] ?? ($kind_of[$col] ?? 'money'), 'derived' => $r['derived'], 'v' => []];
        }
        $map[$k]['v'][$fy] = $r['v'][$col] ?? NULL;
      }
    }
    $measure = Spec::headerYear($col, 0) !== NULL ? trim(substr($col, strlen(array_key_first(array_filter(Spec::OFFSETS, fn($o, $k) => str_starts_with($col, $k), ARRAY_FILTER_USE_BOTH))))) : $col;
    $head = [['text' => implode(' — ', $keys)]];
    foreach ($fys as $fy) {
      $label = 'FY' . $fy . ' ' . ($measure !== '' ? $measure : $sets[$fy]['stage']);
      $head[] = ['text' => $label, 'num' => TRUE];
    }
    $head[] = ['text' => 'Change', 'num' => TRUE];
    $head[] = ['text' => '% change', 'num' => TRUE];
    $body = [];
    $tot = [];
    $summable = in_array($kind_of[$col] ?? '', self::SUMMABLE, TRUE) && !$t['fixed'] && !empty($d['total']);
    foreach ($order as $k) {
      $m = $map[$k];
      $kind = $m['kind'];
      $kind = $t['fixed'] && ($kind_of[$col] ?? '') === 'money' ? $kind : ($kind_of[$col] ?? $kind);
      if ($m['derived'] && $t['fixed']) {
        $kind = $map[$k]['kind'];
      }
      $cells = [['text' => $k, 'th' => TRUE, 'label' => $head[0]['text']]];
      foreach ($fys as $i => $fy) {
        $cells[] = ['text' => Format::value($m['v'][$fy] ?? NULL, $kind), 'label' => $head[$i + 1]['text'], 'num' => TRUE];
        if ($summable && is_numeric($m['v'][$fy] ?? NULL)) {
          $tot[$fy] = ($tot[$fy] ?? 0) + $m['v'][$fy];
        }
      }
      $a = $m['v'][$fys[0]] ?? NULL;
      $b = $m['v'][$fys[1]] ?? NULL;
      $cells[] = ['text' => $kind === 'pct' ? '' : Format::diff($a, $b, $kind), 'label' => 'Change', 'num' => TRUE];
      $cells[] = ['text' => $kind === 'pct' ? '' : Format::pctChange($a, $b), 'label' => '% change', 'num' => TRUE];
      $body[] = ['cells' => $cells, 'class' => $m['derived'] ? 'mbb-row--total' : ''];
    }
    $foot = [];
    if ($summable && $tot) {
      $kind = $kind_of[$col];
      $cells = [['text' => 'Total', 'th' => TRUE, 'label' => $head[0]['text']]];
      foreach ($fys as $i => $fy) {
        $cells[] = ['text' => Format::value($tot[$fy] ?? NULL, $kind), 'label' => $head[$i + 1]['text'], 'num' => TRUE];
      }
      $cells[] = ['text' => Format::diff($tot[$fys[0]] ?? NULL, $tot[$fys[1]] ?? NULL, $kind), 'label' => 'Change', 'num' => TRUE];
      $cells[] = ['text' => Format::pctChange($tot[$fys[0]] ?? NULL, $tot[$fys[1]] ?? NULL), 'label' => '% change', 'num' => TRUE];
      $foot[] = ['cells' => $cells, 'class' => 'mbb-row--total'];
    }
    return ['head' => $head, 'body' => $body, 'foot' => $foot, 'grouped' => FALSE, 'count' => count($body)];
  }

  /**
   * Bar chart items, biggest first; past 8 bars the rest is "All other".
   */
  public static function chart(array $t, array $rows, int $fy): ?array {
    $c = $t['display']['chart'] ?? NULL;
    if (!$c) {
      return NULL;
    }
    [$lc, $vc] = $c;
    $items = [];
    foreach ($rows as $r) {
      $v = $r[$vc] ?? NULL;
      if (is_numeric($v) && $r[$lc] !== NULL) {
        $items[] = ['label' => (string) $r[$lc], 'value' => (float) $v];
      }
    }
    return $items ? self::bars($items, 'money', TRUE) : NULL;
  }

  /**
   * Shared bar builder (also used by agency charts).
   */
  public static function bars(array $items, string $kind, bool $sort, bool $share = TRUE): array {
    if ($sort) {
      usort($items, fn($a, $b) => $b['value'] <=> $a['value']);
    }
    if (count($items) > 8) {
      $rest = array_slice($items, 7);
      $items = array_slice($items, 0, 7);
      $items[] = ['label' => 'All other (' . count($rest) . ' items)', 'value' => array_sum(array_column($rest, 'value')), 'other' => TRUE];
    }
    $total = array_sum(array_map(fn($i) => max(0, $i['value']), $items));
    $max = max(array_map(fn($i) => max(0, $i['value']), $items)) ?: 1;
    foreach ($items as $i => &$it) {
      $it['width'] = round(max(0, $it['value']) / $max * 100, 2);
      $it['text'] = Format::short($it['value'], $kind) . ($share && $total ? ' (' . number_format(max(0, $it['value']) / $total * 100, 1) . '%)' : '');
      $it['color'] = 'p' . ($i + 1);
    }
    return $items;
  }

}
