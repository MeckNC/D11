<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Checks a filled-in template and turns it into stored rows.
 *
 * Every message is written for the person who filled in the workbook:
 * it names the sheet and cell and says what to do.
 */
final class Importer {

  private const NUMERIC = ['money', 'count', 'cents', 'pct', 'millions', 'fee'];

  private array $errors = [];
  private array $warnings = [];
  private array $aliases = [];
  private ?array $agencyCheck = NULL;

  /**
   * Validates and parses one workbook.
   *
   * @param string $path
   *   Uploaded file path.
   * @param string $item
   *   Data item: glance, revenue, ... or agency:<slug>.
   * @param int $fy
   *   Budget year being filled in.
   * @param string $department
   *   Department name for agency items.
   * @param string[] $aliases
   *   Other names recorded for the department (1.3.0); a Settings B4 that
   *   matches one of them exactly is accepted.
   *
   * @return array
   *   ['errors' => string[], 'warnings' => string[], 'data' => ?array,
   *   'agency_check' => NULL or ['file' => B4 name, 'score' => 0-100] when
   *   B4 is only like the department and a person must confirm it].
   */
  public function run(string $path, string $item, int $fy, string $department = '', array $aliases = []): array {
    $this->errors = $this->warnings = [];
    $this->aliases = $aliases;
    $this->agencyCheck = NULL;
    $key = Spec::workbookKey($item);
    $spec = Spec::workbook($key);
    $data = NULL;
    try {
      $x = new XlsxReader($path);
    }
    catch (\RuntimeException $e) {
      $this->errors[] = $e->getMessage() === 'not-xlsx'
        ? 'This file is not an Excel workbook (.xlsx). Save it as "Excel Workbook (*.xlsx)" and try again. Older .xls files and .csv files are not accepted.'
        : $e->getMessage();
      return $this->result(NULL);
    }
    if (!$this->checkMeta($x, $spec)) {
      return $this->result(NULL);
    }
    $settings = $this->settings($x, $fy, $key, $department);
    $tables = [];
    foreach ($spec['tables'] as $t) {
      $tables[$t['table']] = $this->readTable($x, $t);
    }
    if ($key === 'agency' && !$this->errors) {
      $tables = $this->checkAgency($tables);
    }
    if (!$this->errors) {
      $data = ['settings' => $settings, 'tables' => $tables, 'template' => $spec['id'], 'warnings' => $this->warnings];
    }
    return $this->result($data);
  }

  /**
   * Builds the result array (at most 50 messages of each kind).
   */
  private function result(?array $data): array {
    $cap = function (array $list): array {
      if (count($list) > 50) {
        $more = count($list) - 50;
        $list = array_slice($list, 0, 50);
        $list[] = "…and $more more like these.";
      }
      return $list;
    };
    return ['errors' => $cap($this->errors), 'warnings' => $cap($this->warnings), 'data' => $data, 'agency_check' => $this->errors ? NULL : $this->agencyCheck];
  }

  /**
   * Checks the hidden _meta sheet: right template, right version.
   */
  private function checkMeta(XlsxReader $x, array $spec): bool {
    $key = array_search($spec['id'], array_column(Spec::schema()['workbooks'], 'id', NULL), TRUE);
    $key = array_keys(Spec::schema()['workbooks'])[$key];
    if (!isset($x->sheets['_meta'])) {
      $this->errors[] = 'This workbook was not made from a budget book template (its hidden "_meta" sheet is missing). Download a fresh "' . Spec::NAMES[$key] . '" template from Annual budget > Manage years, paste your values into it and upload that file.';
      return FALSE;
    }
    $meta = [];
    foreach ($x->sheet('_meta')['cells'] as $row) {
      if (isset($row[1]['v'], $row[2]['v'])) {
        $meta[(string) $row[1]['v']] = (string) $row[2]['v'];
      }
    }
    $id = $meta['template_id'] ?? '';
    if ($id !== $spec['id']) {
      $other = '';
      foreach (Spec::schema()['workbooks'] as $k => $w) {
        if ($w['id'] === $id) {
          $other = Spec::NAMES[$k];
        }
      }
      $this->errors[] = $other !== ''
        ? 'This is the "' . $other . '" template, but this row needs the "' . Spec::NAMES[$key] . '" template. Check that you picked the right row, or upload the right file.'
        : 'This workbook is not a budget book template this site knows. Download the "' . Spec::NAMES[$key] . '" template and use that.';
      return FALSE;
    }
    $ver = $meta['template_version'] ?? '';
    // Template 1.1 (module 1.1.x) only added the optional agency Focus area
    // row, so 1.0 workbooks still import.
    $accepts = Spec::schema()['accepts'] ?? [Spec::schema()['version']];
    if (!in_array($ver, $accepts, TRUE)) {
      $this->errors[] = 'This file was made from template version ' . ($ver ?: 'unknown') . '. This site reads template versions ' . implode(' and ', $accepts) . '. Download the current template and copy your values into it.';
      return FALSE;
    }
    if (($meta['layout_hash'] ?? '') !== $spec['hash']) {
      // Not fatal on its own: the header checks below say exactly what moved.
      $this->warnings[] = 'The sheet layout does not match the template exactly. The checks below show what is different.';
    }
    return TRUE;
  }

  /**
   * Reads and checks the Settings sheet.
   */
  private function settings(XlsxReader $x, int $fy, string $key, string $department): array {
    $out = [];
    if (!isset($x->sheets['Settings'])) {
      $this->errors[] = 'The "Settings" sheet is missing. Do not delete or rename sheets.';
      return $out;
    }
    foreach ($x->sheet('Settings')['cells'] as $r => $row) {
      if ($r > 1 && isset($row[1]['v'])) {
        $out[(string) $row[1]['v']] = $row[2] ?? NULL;
      }
    }
    $clean = [];
    foreach ($out as $k => $cell) {
      $v = $cell['v'] ?? NULL;
      if ($k === 'Date prepared' && is_float($v)) {
        $v = gmdate('Y-m-d', (int) round(($v - 25569) * 86400));
      }
      $clean[$k] = is_string($v) ? trim($v) : $v;
    }
    $year = (string) ($clean['Budget fiscal year'] ?? '');
    if ($year === '') {
      $this->errors[] = 'Settings sheet, cell B2: pick the budget fiscal year (FY' . $fy . ').';
    }
    elseif ($year !== 'FY' . $fy) {
      $this->errors[] = "Settings sheet, cell B2: this file is for $year, but you are filling in FY$fy. Change Budget fiscal year to FY$fy, or open the $year budget year instead.";
    }
    if ($key === 'agency') {
      $agency = (string) ($clean['Agency'] ?? '');
      if ($agency === '') {
        $this->errors[] = 'Settings sheet, cell B4: pick the agency this file is for (' . $department . ').';
      }
      elseif (in_array(self::norm($agency), array_map([self::class, 'norm'], array_merge([$department], $this->aliases)), TRUE)) {
        // Exact match on the name or a recorded former name.
      }
      elseif (($score = max(array_map(fn($n) => AgencyMatcher::score($agency, (string) $n), array_merge([$department], $this->aliases)))) >= AgencyMatcher::THRESHOLD) {
        // Only like the row's name: never accepted silently. The preview
        // asks the person to confirm it is the same agency.
        $this->agencyCheck = ['file' => $agency, 'score' => $score];
      }
      else {
        $this->errors[] = 'Settings sheet, cell B4: this file is for "' . $agency . '", but this row is "' . $department . '". Upload the file on the right row, or fix the Agency setting.';
      }
      $focus = trim((string) ($clean['Focus area'] ?? ''));
      if ($focus !== '' && Spec::focusValue($focus) === '') {
        $this->warnings[] = 'Settings sheet, Focus area: "' . $focus . '" is not one of the focus areas in the list, so the agency stays in its current group on the budget home page. Pick a value from the list.';
      }
    }
    return $clean;
  }

  /**
   * Compares names loosely ("&" = "and", case, spaces, apostrophes).
   */
  public static function norm(string $s): string {
    return Spec::slug($s);
  }

  /**
   * Reads one Excel table into rows of header => value.
   */
  private function readTable(XlsxReader $x, array $t): array {
    $sheet = $t['sheet'];
    if (!isset($x->sheets[$sheet])) {
      $this->errors[] = 'The "' . $sheet . '" sheet is missing. Do not delete or rename sheets.';
      return [];
    }
    $s = $x->sheet($sheet);
    foreach ($s['merges'] as $m) {
      $this->errors[] = "Sheet \"$sheet\", cells $m are merged. Unmerge them (Home > Merge & Center > Unmerge Cells).";
    }
    $cols = $t['cols'];
    $ncol = count($cols);
    $tab = $s['tables'][$t['table']] ?? NULL;
    $first = 2;
    $last = $tab ? $tab['r2'] : max(array_keys($s['cells']) ?: [1]);
    if (!$tab) {
      $this->warnings[] = "Sheet \"$sheet\": the Excel table \"{$t['table']}\" is missing, so rows were read from row 2 down.";
    }
    // Headers in row 1 must match the template exactly.
    foreach ($cols as $i => [$h]) {
      $got = trim((string) ($s['cells'][1][$i + 1]['v'] ?? ''));
      if ($got !== $h) {
        $ref = XlsxReader::colName($i + 1) . '1';
        $this->errors[] = $got === ''
          ? "Sheet \"$sheet\", cell $ref: the header \"$h\" is missing. Do not delete or move columns."
          : "Sheet \"$sheet\", cell $ref: the header should be \"$h\" but the file has \"$got\". Do not rename, add or move columns; the site turns \"$h\" into the right year for you.";
      }
    }
    $extra = trim((string) ($s['cells'][1][$ncol + 1]['v'] ?? ''));
    if ($extra !== '') {
      $this->errors[] = "Sheet \"$sheet\", cell " . XlsxReader::colName($ncol + 1) . "1: there is an extra column \"$extra\". Remove it; extra columns are not read.";
    }
    $lists = Spec::schema()['lists'];
    $strict = array_flip(Spec::schema()['strict']);
    $rows = [];
    $fixed = $t['fixed'];
    for ($r = $first; $r <= $last; $r++) {
      $cells = $s['cells'][$r] ?? [];
      $row = [];
      $any = FALSE;
      foreach ($cols as $i => [$h, $kind]) {
        $c = $cells[$i + 1] ?? NULL;
        $ref = XlsxReader::colName($i + 1) . $r;
        if ($c && $c['f']) {
          $this->errors[] = "Sheet \"$sheet\", cell $ref has a formula. Copy the cell and use Paste Special > Values so only the number is left.";
        }
        $v = $c['v'] ?? NULL;
        if (is_string($v)) {
          $v = trim($v);
          if ($v === '') {
            $v = NULL;
          }
        }
        if ($c && $c['type'] === 'e') {
          $this->errors[] = "Sheet \"$sheet\", cell $ref shows an Excel error (" . $c['v'] . '). Fix or clear it.';
          $v = NULL;
        }
        if ($v !== NULL && in_array($kind, self::NUMERIC, TRUE)) {
          if (is_string($v)) {
            $num = str_replace([',', '$', ' ', '¢'], '', $v);
            if (is_numeric($num)) {
              $this->warnings[] = "Sheet \"$sheet\", cell $ref: \"$v\" was typed as text. It was read as a number, but please type numbers without \$ or commas.";
              $v = (float) $num;
            }
            else {
              $this->errors[] = "Sheet \"$sheet\", cell $ref: \"$v\" is not a number. Type a number only, with no words, \$ or commas.";
              $v = NULL;
            }
          }
          elseif ($c['type'] === 'b') {
            $this->errors[] = "Sheet \"$sheet\", cell $ref: TRUE/FALSE is not a number.";
            $v = NULL;
          }
        }
        if ($v !== NULL && str_starts_with($kind, 'list:')) {
          $list = substr($kind, 5);
          $v = is_float($v) && floor($v) === $v ? (string) (int) $v : (string) $v;
          if (!in_array($v, $lists[$list] ?? [], TRUE)) {
            $msg = "Sheet \"$sheet\", cell $ref: \"$v\" is not on the $list list.";
            if (isset($strict[$list])) {
              $this->errors[] = $msg . ' Pick a value from the drop-down.';
            }
            else {
              $this->warnings[] = $msg . ' It will be shown as typed.';
            }
          }
        }
        if ($v !== NULL && $kind !== 'key' && $kind !== 'unit') {
          $any = TRUE;
        }
        if ($kind === 'count' && is_float($v)) {
          $v = round($v, 2);
        }
        $row[$h] = $v;
      }
      if ($fixed) {
        $idx = $r - 2;
        if ($idx >= count($fixed)) {
          if ($any) {
            $this->errors[] = "Sheet \"$sheet\", row $r: this table has a fixed list of rows. Remove anything below row " . (count($fixed) + 1) . '.';
          }
          continue;
        }
        if ((string) $row[$cols[0][0]] !== $fixed[$idx][0]) {
          $this->errors[] = "Sheet \"$sheet\", cell A$r should say \"{$fixed[$idx][0]}\". Do not change or reorder the row labels.";
        }
        $rows[] = $row;
        continue;
      }
      if ($any) {
        $rows[] = $row;
      }
    }
    if ($tab && !empty($s['cells'][$last + 1])) {
      foreach ($s['cells'][$last + 1] as $ci => $c) {
        if ($ci <= $ncol && $c['v'] !== NULL && $c['v'] !== '') {
          $this->warnings[] = "Sheet \"$sheet\", row " . ($last + 1) . ' is below the end of the table and was not read. Insert rows inside the table instead (right-click a row > Insert).';
          break;
        }
      }
    }
    return $rows;
  }

  /**
   * Agency checks: program blocks, program names, totals.
   */
  private function checkAgency(array $tables): array {
    $programs = [];
    foreach ($tables['tbl_Programs'] as $p) {
      if (($p['Program'] ?? NULL) !== NULL) {
        $programs[(string) $p['Program']] = $p;
      }
    }
    $lines = Spec::schema()['lists']['LineItems'];
    $n = count($lines);
    $all = $tables['tbl_BudgetOverview'];
    $years = ['Two years prior', 'Prior year', 'Budget year'];
    $blocks = [];
    foreach (array_chunk($all, $n) as $b => $chunk) {
      $names = array_unique(array_filter(array_map(fn($r) => $r['Program'] === NULL ? NULL : (string) $r['Program'], $chunk), fn($v) => $v !== NULL));
      $has = FALSE;
      foreach ($chunk as $r) {
        foreach ($years as $y) {
          if ($r[$y] !== NULL) {
            $has = TRUE;
          }
        }
      }
      $r1 = 2 + $b * $n;
      $r2 = $r1 + $n - 1;
      if ($b === 0) {
        $blocks['Agency total'] = $chunk;
        continue;
      }
      if (!$has && !$names) {
        continue;
      }
      if (!$names) {
        $this->errors[] = "Sheet \"Budget overview\", rows $r1-$r2 have numbers but no program name in column A. Type the program name on every row of the block.";
        continue;
      }
      if (count($names) > 1) {
        $this->errors[] = "Sheet \"Budget overview\", rows $r1-$r2: column A has more than one program name (" . implode(', ', $names) . '). Each block of 13 rows is one program.';
        continue;
      }
      $name = reset($names);
      if (!isset($programs[$name])) {
        $this->errors[] = "Sheet \"Budget overview\", rows $r1-$r2: \"$name\" is not on the Programs sheet. Add it there or fix the spelling.";
      }
      if (isset($blocks[$name])) {
        $this->errors[] = "Sheet \"Budget overview\", rows $r1-$r2: \"$name\" already has a block above. Use one block per program.";
      }
      $blocks[$name] = $chunk;
    }
    $prog_blocks = array_diff_key($blocks, ['Agency total' => 1]);
    $total_empty = TRUE;
    foreach ($blocks['Agency total'] ?? [] as $r) {
      foreach ($years as $y) {
        if ($r[$y] !== NULL) {
          $total_empty = FALSE;
        }
      }
    }
    if ($prog_blocks) {
      $sums = [];
      foreach ($prog_blocks as $chunk) {
        foreach ($chunk as $i => $r) {
          foreach ($years as $y) {
            $sums[$i][$y] = ($sums[$i][$y] ?? 0) + (float) ($r[$y] ?? 0);
          }
        }
      }
      if ($total_empty) {
        $this->warnings[] = 'The "Agency total" block (rows 2-14 of Budget overview) is empty, so it was filled in by adding up the program blocks.';
        foreach ($blocks['Agency total'] as $i => &$r) {
          foreach ($years as $y) {
            $r[$y] = $sums[$i][$y];
          }
        }
        unset($r);
      }
      else {
        $off = 0;
        foreach ($blocks['Agency total'] as $i => $r) {
          foreach ($years as $y) {
            if (abs((float) ($r[$y] ?? 0) - $sums[$i][$y]) > 1.5 && $off++ < 5) {
              $this->warnings[] = 'Budget overview: the programs add up to ' . number_format($sums[$i][$y]) . ' for "' . $lines[$i] . '" (' . $y . '), but the Agency total row says ' . number_format((float) ($r[$y] ?? 0)) . '. The Agency total is shown as typed.';
            }
          }
        }
      }
    }
    elseif ($total_empty) {
      $this->errors[] = 'Budget overview is empty. Fill in at least the "Agency total" block (rows 2-14).';
    }
    foreach ($programs as $name => $p) {
      if (!isset($blocks[$name])) {
        $this->warnings[] = "Program \"$name\" is on the Programs sheet but has no block on Budget overview. It will not be shown.";
      }
    }
    // Store blocks keyed by program, ordered by Display order.
    uksort($prog_blocks, fn($a, $b) => ((float) ($programs[$a]['Display order'] ?? 999)) <=> ((float) ($programs[$b]['Display order'] ?? 999)));
    $out = $tables;
    $out['blocks'] = ['Agency total' => self::lineMap($blocks['Agency total'] ?? [])];
    foreach ($prog_blocks as $name => $chunk) {
      $out['blocks'][$name] = self::lineMap($chunk);
    }
    unset($out['tbl_BudgetOverview']);
    return $out;
  }

  /**
   * A block as line item => [year header => value].
   */
  private static function lineMap(array $chunk): array {
    $out = [];
    foreach ($chunk as $r) {
      $out[(string) $r['Line item']] = [
        'Two years prior' => $r['Two years prior'],
        'Prior year' => $r['Prior year'],
        'Budget year' => $r['Budget year'],
      ];
    }
    return $out;
  }

}
