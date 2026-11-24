<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

use Drupal\Core\Url;

/**
 * The public, read-only budget data feed (1.6.0).
 *
 * Builds the JSON payloads served under /budget/api/... so another site (for
 * example the Public Information site) can show a Department budget block
 * from this site's data. Only published years are ever included. Every
 * payload has "schema": 1; a later, incompatible layout would raise it.
 *
 * Feed addresses (fiscal year folders, so each year keeps its own data):
 * - /budget/api/years: published years, newest first, plus "newest".
 * - /budget/api/fy2027/departments: departments with FY2027 data.
 * - /budget/api/fy2027/department/{slug}: one department's FY2027 budget.
 * - /budget/api/newest/departments and /budget/api/newest/department/{slug}:
 *   the same for the newest published year (rolls to FY2028 on its own).
 */
final class Feed {

  /**
   * Payload layout version. Raise only for incompatible changes.
   */
  public const SCHEMA = 1;

  public function __construct(private readonly Store $store) {}

  /**
   * Module version for the "generator" field.
   */
  private static function generator(): string {
    $v = \Drupal::service('extension.list.module')->getExtensionInfo('meck_budget_book')['version'] ?? '';
    return trim('meck_budget_book ' . $v);
  }

  /**
   * A site-relative path as an absolute URL on this site.
   */
  private static function abs(string $path, array $query = []): string {
    return Url::fromUserInput($path, ['absolute' => TRUE, 'query' => $query])->toString(TRUE)->getGeneratedUrl();
  }

  /**
   * Shared top of every payload.
   */
  private static function head(string $kind): array {
    return ['schema' => self::SCHEMA, 'kind' => $kind, 'generator' => self::generator()];
  }

  /**
   * Published year rows, newest first.
   */
  private function published(): array {
    return $this->store->years('published');
  }

  /**
   * Resolves "newest" or "fy2027" to a published fiscal year, or NULL.
   *
   * For one department, "newest" is the newest published year that has that
   * department's data, the same year the Department budget block shows.
   */
  public function resolve(string $year, ?string $slug = NULL): ?int {
    if ($year === 'newest') {
      if ($slug !== NULL) {
        return $this->store->yearsWith('agency:' . $slug, TRUE)[0] ?? NULL;
      }
      return $this->store->newestPublished();
    }
    if (preg_match('/^fy(\d{4})$/', $year, $m)) {
      $y = $this->store->year((int) $m[1]);
      return $y && $y['status'] === 'published' ? (int) $m[1] : NULL;
    }
    return NULL;
  }

  /**
   * One year's public facts.
   */
  private static function yearInfo(array $y): array {
    $fy = (int) $y['fy'];
    return [
      'fy' => $fy,
      'folder' => 'fy' . $fy,
      'label' => 'FY' . $fy . ' ' . $y['stage'] . ' Budget',
      'stage' => (string) $y['stage'],
      'published' => $y['published'] ? date('c', (int) $y['published']) : NULL,
      'published_display' => $y['published'] ? Format::apDate((int) $y['published']) : '',
    ];
  }

  /**
   * /budget/api/years.
   */
  public function years(): array {
    $out = self::head('years') + ['newest' => $this->store->newestPublished(), 'years' => []];
    foreach ($this->published() as $y) {
      $fy = (int) $y['fy'];
      $out['years'][] = self::yearInfo($y) + [
        'departments_url' => self::abs('/budget/api/fy' . $fy . '/departments'),
        'all_departments_url' => self::abs('/budget/api/fy' . $fy . '/departments/all'),
        'book_url' => self::abs(Builder::BOOK_PATH, ['fy' => $fy]),
      ];
    }
    return $out;
  }

  /**
   * /budget/api/{year}/departments: departments with data that year.
   */
  public function departments(int $fy): ?array {
    $y = $this->store->year($fy);
    if (!$y || $y['status'] !== 'published') {
      return NULL;
    }
    $have = $this->store->items($fy);
    $list = [];
    foreach (Store::sortDepartments($y['departments']) as $d) {
      $slug = (string) $d['slug'];
      if (!isset($have['agency:' . $slug])) {
        continue;
      }
      $list[] = [
        'slug' => $slug,
        'name' => self::name($d),
        'kind' => (string) ($d['kind'] ?? 'agency'),
        'url' => self::abs('/budget/api/fy' . $fy . '/department/' . $slug),
      ];
    }
    return self::head('departments') + ['newest' => $this->store->newestPublished()] + self::yearInfo($y) + ['all_url' => self::abs('/budget/api/fy' . $fy . '/departments/all'), 'departments' => $list];
  }

  /**
   * /budget/api/{year}/departments/all: every department's full payload
   * for the year (each the same as /budget/api/{year}/department/{slug}),
   * in one response. NULL when the year is not published.
   */
  public function all(int $fy): ?array {
    $list = $this->departments($fy);
    if ($list === NULL) {
      return NULL;
    }
    $out = [];
    foreach ($list['departments'] as $d) {
      if ($p = $this->department($fy, $d['slug'])) {
        $out[] = $p;
      }
    }
    unset($list['departments']);
    $list['kind'] = 'departments_all';
    return $list + ['count' => count($out), 'departments' => $out];
  }

  /**
   * Column headings of the CSV download (1.6.0).
   */
  public const CSV_HEAD = ['Fiscal year', 'Budget', 'Department', 'Department slug', 'Table', 'Row', 'Row label', 'Column', 'Value'];

  /**
   * /budget/api/{year}/departments/all.csv: the all-departments file as
   * flat rows (one value per row), for Excel and other tools.
   *
   * Table "Summary": the three-year totals. Tables from the book (Programs,
   * Funding adjustments, ...): row number, row label (Program, Adjustment
   * or the first text column) and each column. "Agency total" and other
   * blocks: the line as the row label and each year as the column.
   *
   * @return array|null
   *   Rows (lists of scalars) without the heading row, or NULL when the year
   *   is not published.
   */
  public function csvRows(int $fy): ?array {
    $all = $this->all($fy);
    if ($all === NULL) {
      return NULL;
    }
    $rows = [];
    $budget = (string) $all['label'];
    $years = ['two_years_prior' => 'FY' . ($fy - 2), 'prior_year' => 'FY' . ($fy - 1), 'budget_year' => 'FY' . $fy];
    foreach ($all['departments'] as $p) {
      $base = [$fy, $budget, (string) $p['department']['name'], (string) $p['department']['slug']];
      foreach ((array) $p['summary'] as $yk => $vals) {
        foreach ((array) $vals as $k => $v) {
          $rows[] = array_merge($base, ['Summary', '', ucfirst(str_replace(['_', 'ft ', 'pt ', 'lpt '], [' ', 'FT ', 'PT ', 'LPT '], $k)), $years[$yk] ?? $yk, $v]);
        }
      }
      foreach ((array) $p['tables'] as $tk => $t) {
        if ($tk === 'blocks') {
          foreach ((array) $t as $block => $lines) {
            foreach ((array) $lines as $line => $cols) {
              foreach ((array) $cols as $col => $v) {
                $rows[] = array_merge($base, [(string) $block, '', (string) $line, self::yearCol((string) $col, $fy), self::scalar($v)]);
              }
            }
          }
          continue;
        }
        $title = Spec::DISPLAY[$tk]['title'] ?? preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', (string) preg_replace('/^tbl_/', '', (string) $tk));
        foreach (array_values((array) $t) as $i => $r) {
          if (!is_array($r)) {
            continue;
          }
          $label = '';
          foreach (['Program', 'Adjustment', 'Name', 'Label', 'Line item', 'Fund'] as $k) {
            if (isset($r[$k]) && is_string($r[$k])) {
              $label = $r[$k];
              break;
            }
          }
          if ($label === '') {
            foreach ($r as $v) {
              if (is_string($v) && $v !== '') {
                $label = $v;
                break;
              }
            }
          }
          foreach ($r as $col => $v) {
            $rows[] = array_merge($base, [$title, $i + 1, $label, self::yearCol((string) $col, $fy), self::scalar($v)]);
          }
        }
      }
    }
    return $rows;
  }

  /**
   * "Budget year" and the other year columns with their fiscal year.
   */
  private static function yearCol(string $col, int $fy): string {
    $map = ['Two years prior' => $fy - 2, 'Prior year' => $fy - 1, 'Budget year' => $fy];
    return isset($map[$col]) ? $col . ' (FY' . $map[$col] . ')' : $col;
  }

  /**
   * A CSV cell value: scalars as they are, anything else as JSON.
   */
  private static function scalar(mixed $v): mixed {
    return $v === NULL || is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  }

  /**
   * The CSV text: UTF-8 with a byte order mark (so Excel reads accents and
   * the en dash right), CRLF line ends, every text cell quoted as needed.
   * Cells that start with =, +, - or @ and are not numbers get a leading
   * apostrophe, so Excel does not run them as formulas.
   */
  public static function csv(array $rows): string {
    $h = fopen('php://temp', 'r+');
    fwrite($h, "\xEF\xBB\xBF");
    foreach (array_merge([self::CSV_HEAD], $rows) as $r) {
      $r = array_map(function ($v) {
        if (is_bool($v)) {
          return $v ? 'TRUE' : 'FALSE';
        }
        if (is_float($v)) {
          // No scientific notation, no float noise.
          return rtrim(rtrim(number_format($v, 6, '.', ''), '0'), '.');
        }
        $v = (string) $v;
        return $v !== '' && strpbrk($v[0], '=+-@') !== FALSE && !is_numeric($v) ? "'" . $v : $v;
      }, $r);
      fputcsv($h, $r, ',', '"', '', "\r\n");
    }
    rewind($h);
    $out = stream_get_contents($h);
    fclose($h);
    return $out;
  }

  /**
   * File name of a download, for example mecklenburg-budget-fy2027.json.
   */
  public static function fileName(int $fy, string $ext): string {
    return 'mecklenburg-budget-fy' . $fy . '.' . $ext;
  }

  /**
   * The name a department is shown under.
   */
  private static function name(array $d): string {
    return ($d['kind'] ?? '') === 'nondept' ? 'Non-departmental' : (string) $d['name'];
  }

  /**
   * /budget/api/{year}/department/{slug}: everything the Department budget
   * block needs for that year, or NULL when it is not published.
   */
  public function department(int $fy, string $slug): ?array {
    $y = $this->store->year($fy);
    $item = 'agency:' . $slug;
    $set = $y && $y['status'] === 'published' ? $this->store->get($fy, $item) : NULL;
    if (!$set) {
      return NULL;
    }
    $dept = $this->store->department($slug, $fy) ?? $this->store->department($slug);
    if (!$dept) {
      return NULL;
    }
    $tables = (array) ($set['data']['tables'] ?? []);
    $years = [];
    foreach ($this->store->yearsWith($item, TRUE) as $k) {
      $yy = $this->store->year($k);
      if ($yy) {
        $years[] = ['fy' => $k, 'stage' => (string) $yy['stage'], 'label' => 'FY' . $k . ' ' . $yy['stage']];
      }
    }
    return self::head('department') + [
      'newest' => $years[0]['fy'] ?? $fy,
    ] + self::yearInfo($y) + [
      'department' => ['slug' => $slug, 'name' => self::name($dept), 'kind' => (string) ($dept['kind'] ?? 'agency')],
      'updated' => $set['imported'] ? date('c', (int) $set['imported']) : NULL,
      'updated_display' => $set['imported'] ? Format::apDate((int) $set['imported']) : '',
      'example' => (bool) $set['example'],
      'summary' => self::summary($tables),
      'years' => $years,
      'urls' => [
        'book' => self::abs(Builder::BOOK_PATH, ['fy' => $fy]),
        'agency' => self::abs('/budget/agency/' . $slug, ['fy' => $fy]),
        'feed' => self::abs('/budget/api/fy' . $fy . '/department/' . $slug),
      ],
      // The department record and tables, exactly as stored, so the
      // Department budget block on another site renders the same markup.
      'record' => array_intersect_key($dept, array_flip(['slug', 'name', 'kind', 'focus', 'focus_override'])),
      'tables' => $tables,
    ];
  }

  /**
   * At a glance figures: total expense, net county dollars, positions.
   */
  public static function summary(array $tables): array {
    $total = $tables['blocks']['Agency total'] ?? [];
    $lines = Spec::schema()['lists']['LineItems'];
    $exp = array_slice($lines, 0, 6);
    $rev = array_slice($lines, 6, 4);
    $sum = function (array $which, string $y) use ($total): ?float {
      $v = NULL;
      foreach ($which as $l) {
        if (is_numeric($total[$l][$y] ?? NULL)) {
          $v = ($v ?? 0) + $total[$l][$y];
        }
      }
      return $v;
    };
    $out = [];
    foreach (['Two years prior' => 'two_years_prior', 'Prior year' => 'prior_year', 'Budget year' => 'budget_year'] as $col => $key) {
      $e = $sum($exp, $col);
      $r = $sum($rev, $col);
      $out[$key] = [
        'total_expense' => $e,
        'total_revenue' => $r,
        'net_county_dollars' => ($e === NULL && $r === NULL) ? NULL : (float) $e - (float) $r,
        'ft_positions' => $total['FT positions'][$col] ?? NULL,
        'pt_positions' => $total['PT positions'][$col] ?? NULL,
        'lpt_positions' => $total['LPT positions'][$col] ?? NULL,
      ];
    }
    return $out;
  }

}
