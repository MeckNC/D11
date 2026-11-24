<?php

declare(strict_types=1);

namespace Drupal\meck_budget_book;

/**
 * Minimal .xlsx reader (ZipArchive + SimpleXML, no extra libraries).
 *
 * Reads what the importer needs: sheet names and visibility, cell values,
 * which cells hold formulas, merged ranges and Excel table definitions.
 */
final class XlsxReader {

  /**
   * Sheets: name => ['state' => visible|hidden|veryHidden, 'path' => ...].
   */
  public array $sheets = [];

  private \ZipArchive $zip;
  private array $strings = [];
  private array $cache = [];

  /**
   * Opens a workbook.
   *
   * @throws \RuntimeException
   *   When the file is not a readable .xlsx workbook.
   */
  public function __construct(string $path) {
    if (!class_exists(\ZipArchive::class)) {
      throw new \RuntimeException('The PHP zip extension is not available on this server.');
    }
    $this->zip = new \ZipArchive();
    if ($this->zip->open($path) !== TRUE) {
      throw new \RuntimeException('not-xlsx');
    }
    $wb = $this->xml('xl/workbook.xml');
    $rels = $this->xml('xl/_rels/workbook.xml.rels');
    if (!$wb || !$rels) {
      throw new \RuntimeException('not-xlsx');
    }
    $targets = [];
    foreach ($rels->Relationship as $r) {
      $t = (string) $r['Target'];
      $t = str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t;
      $targets[(string) $r['Id']] = $t;
    }
    $ss = $this->xml('xl/sharedStrings.xml');
    if ($ss) {
      foreach ($ss->si as $si) {
        $this->strings[] = $this->text($si);
      }
    }
    foreach ($wb->sheets->sheet as $s) {
      $rid = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
      $this->sheets[(string) $s['name']] = [
        'state' => (string) ($s['state'] ?? '') ?: 'visible',
        'path' => $targets[$rid] ?? '',
      ];
    }
  }

  /**
   * Parsed XML for a part, or NULL.
   */
  private function xml(string $name): ?\SimpleXMLElement {
    $raw = $this->zip->getFromName($name);
    if ($raw === FALSE) {
      return NULL;
    }
    $prev = libxml_use_internal_errors(TRUE);
    $x = simplexml_load_string($raw, \SimpleXMLElement::class, LIBXML_NONET);
    libxml_use_internal_errors($prev);
    return $x ?: NULL;
  }

  /**
   * Plain text of a shared or inline string (rich text runs joined).
   */
  private function text(\SimpleXMLElement $si): string {
    if (isset($si->t)) {
      return (string) $si->t;
    }
    $out = '';
    foreach ($si->r as $r) {
      $out .= (string) $r->t;
    }
    return $out;
  }

  /**
   * Column letters to a 1-based number.
   */
  public static function colNum(string $letters): int {
    $n = 0;
    foreach (str_split(strtoupper($letters)) as $ch) {
      $n = $n * 26 + (ord($ch) - 64);
    }
    return $n;
  }

  /**
   * A 1-based column number to letters.
   */
  public static function colName(int $n): string {
    $s = '';
    while ($n > 0) {
      $m = ($n - 1) % 26;
      $s = chr(65 + $m) . $s;
      $n = intdiv($n - 1, 26);
    }
    return $s;
  }

  /**
   * One sheet's cells, merges and tables.
   *
   * @return array{cells: array, merges: string[], tables: array}
   *   cells[row][col] = ['v' => value, 'type' => n|s|b|d|e, 'f' => bool].
   *   tables[displayName] = ['ref' => 'A1:D7', 'r1','c1','r2','c2'].
   */
  public function sheet(string $name): array {
    if (isset($this->cache[$name])) {
      return $this->cache[$name];
    }
    $info = $this->sheets[$name] ?? NULL;
    $out = ['cells' => [], 'merges' => [], 'tables' => []];
    if (!$info || !($x = $this->xml($info['path']))) {
      return $this->cache[$name] = $out;
    }
    foreach ($x->sheetData->row ?? [] as $row) {
      foreach ($row->c as $c) {
        if (!preg_match('/^([A-Z]+)(\d+)$/', (string) $c['r'], $m)) {
          continue;
        }
        $t = (string) ($c['t'] ?? 'n');
        $has_f = isset($c->f);
        $v = isset($c->v) ? (string) $c->v : NULL;
        switch ($t) {
          case 's':
            $v = $v === NULL ? NULL : ($this->strings[(int) $v] ?? '');
            $type = 's';
            break;

          case 'inlineStr':
            $v = isset($c->is) ? $this->text($c->is) : NULL;
            $type = 's';
            break;

          case 'str':
            $type = 's';
            break;

          case 'b':
            $type = 'b';
            break;

          case 'e':
            $type = 'e';
            break;

          default:
            $type = 'n';
            $v = ($v === NULL || $v === '') ? NULL : (float) $v;
        }
        if ($v === NULL && !$has_f) {
          continue;
        }
        $out['cells'][(int) $m[2]][self::colNum($m[1])] = ['v' => $v, 'type' => $type, 'f' => $has_f];
      }
    }
    foreach ($x->mergeCells->mergeCell ?? [] as $mc) {
      $out['merges'][] = (string) $mc['ref'];
    }
    // Tables are linked from the sheet's relationships part.
    $dir = dirname($info['path']);
    $relpath = $dir . '/_rels/' . basename($info['path']) . '.rels';
    if ($rels = $this->xml($relpath)) {
      foreach ($rels->Relationship as $r) {
        if (!str_ends_with((string) $r['Type'], '/table')) {
          continue;
        }
        $target = (string) $r['Target'];
        $tpath = str_starts_with($target, '/') ? ltrim($target, '/') : self::normalize($dir . '/' . $target);
        if ($tx = $this->xml($tpath)) {
          $ref = (string) $tx['ref'];
          if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $ref, $m)) {
            $out['tables'][(string) $tx['displayName']] = [
              'ref' => $ref,
              'c1' => self::colNum($m[1]),
              'r1' => (int) $m[2],
              'c2' => self::colNum($m[3]),
              'r2' => (int) $m[4],
            ];
          }
        }
      }
    }
    return $this->cache[$name] = $out;
  }

  /**
   * Resolves ../ in a zip path.
   */
  private static function normalize(string $path): string {
    $parts = [];
    foreach (explode('/', $path) as $p) {
      if ($p === '..') {
        array_pop($parts);
      }
      elseif ($p !== '.' && $p !== '') {
        $parts[] = $p;
      }
    }
    return implode('/', $parts);
  }

}
