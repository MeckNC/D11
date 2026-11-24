<?php

declare(strict_types=1);

namespace Drupal\meck_component_base;

use Drupal\Component\Utility\Html;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The one "Import from Excel or CSV" group (1.4.0).
 *
 * Same order in every component, inside a closed group:
 * 1. Choose file (.xlsx, .xls, .csv), read in the browser and written into
 *    the paste box, or paste cells
 * 2. Sheet (only when the file has more than one)
 * 3. "First row is headings"
 * 4. "Preview" (shows the count and the first rows before anything changes)
 * 5. "Add to the current list" or "Replace the current list"
 * 6. "Import"
 *
 * Columns are matched by heading the same way everywhere (parse()). The
 * component keeps its own checks and limits and builds the buttons; this
 * class gives the shared wording, the file chooser, the parser and the
 * preview.
 *
 * A column definition: key => ['label' => 'Service', 'match' => '/^service/i',
 * 'required' => TRUE, 'maxlength' => 120].
 */
final class ImportBox {

  const ADD = 'add';
  const REPLACE = 'replace';

  /**
   * Group title.
   */
  public static function title(): TranslatableMarkup {
    return new TranslatableMarkup('Import from Excel or CSV');
  }

  /**
   * Standard wording, keyed by use.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Labels.
   */
  public static function labels(string $plural = 'items'): array {
    return [
      'paste' => new TranslatableMarkup('Or paste cells'),
      'paste_help' => new TranslatableMarkup('Copy the cells in Excel and paste them here (or comma-separated lines). Choosing a file fills this box. Only plain text is kept.'),
      'headings' => new TranslatableMarkup('First row is headings'),
      'headings_help' => new TranslatableMarkup('Skips the first row and matches columns by their headings. Unchecked: columns are read in order.'),
      'preview' => new TranslatableMarkup('Preview'),
      'mode' => new TranslatableMarkup('When importing'),
      'add' => new TranslatableMarkup('Add to the current list'),
      'replace' => new TranslatableMarkup('Replace the current list'),
      'import' => new TranslatableMarkup('Import'),
    ];
  }

  /**
   * The add/replace radio options.
   */
  public static function modeOptions(): array {
    $l = static::labels();
    return [self::ADD => $l['add'], self::REPLACE => $l['replace']];
  }

  /**
   * The file chooser and sheet select (JavaScript only; nothing uploaded).
   *
   * The file is read in the browser (SheetJS, bundled in this module) and
   * its rows, headings included, are written as tab-separated plain text
   * into the group's paste box (the textarea with data-meck-import-paste),
   * so Preview and Import treat a file and a paste the same way. Hidden
   * until the script runs. The inputs have no name, so nothing is
   * submitted.
   *
   * @param array $columns
   *   Column definitions (for the help text).
   * @param int $max
   *   Most rows a block holds.
   * @param string $plural
   *   What the rows are, for example "fees".
   */
  public static function fileChooser(array $columns, int $max, string $plural): array {
    $id = Html::getUniqueId('meck-import');
    $path = \Drupal::service('extension.list.module')->getPath('meck_component_base');
    $src = \Drupal::service('file_url_generator')->generateString($path . '/libraries/sheetjs/xlsx.core.min.js');
    $names = implode(', ', array_map(static fn (array $c): string => (string) new TranslatableMarkup($c['label']), $columns));
    return [
      '#type' => 'inline_template',
      '#template' => '<div class="meck-import" data-meck-import data-sheetjs-src="{{ src }}" data-max-rows="{{ max }}" hidden>
  <div class="form-item js-form-item">
    <label for="{{ id }}-file" class="form-item__label">{{ label }}</label>
    <input type="file" id="{{ id }}-file" class="form-file form-element" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv" aria-describedby="{{ id }}-help" data-meck-import-file>
    <div id="{{ id }}-help" class="form-item__description description">{{ help }}</div>
  </div>
  <div class="form-item js-form-item" data-meck-import-sheet-item hidden>
    <label for="{{ id }}-sheet" class="form-item__label">{{ sheet }}</label>
    <select id="{{ id }}-sheet" class="form-select form-element" data-meck-import-sheet></select>
  </div>
  <p class="meck-import__status" id="{{ id }}-status" role="status" aria-live="polite" data-meck-import-status></p>
</div>',
      '#context' => [
        'id' => $id,
        'src' => $src,
        'max' => $max,
        'label' => new TranslatableMarkup('Choose file (optional)'),
        'help' => $columns
          ? new TranslatableMarkup('An .xlsx, .xls or .csv file, up to 5 MB. It is read in your browser and not uploaded. Columns: @names. Up to @max @plural.', [
            '@names' => $names,
            '@max' => $max,
            '@plural' => $plural,
          ])
          : new TranslatableMarkup('An .xlsx, .xls or .csv file, up to 5 MB. It is read in your browser and not uploaded. Up to @max @plural.', [
            '@max' => $max,
            '@plural' => $plural,
          ]),
        'sheet' => new TranslatableMarkup('Sheet'),
      ],
      '#attached' => ['library' => ['meck_component_base/import_box']],
    ];
  }

  /**
   * Splits pasted text into cells: tab-separated (from Excel) or CSV.
   *
   * @return list<array{line: int, cells: string[]}>
   *   Non-empty rows with their line numbers.
   */
  public static function cells(string $text): array {
    $text = str_replace(["\r\n", "\r", "\u{00A0}", "\u{202F}", "\u{200B}", "\u{FEFF}"], ["\n", "\n", ' ', ' ', '', ''], $text);
    $out = [];
    if (trim($text) === '') {
      return $out;
    }
    $tabs = str_contains($text, "\t");
    foreach (explode("\n", $text) as $n => $line) {
      if (trim($line) === '') {
        continue;
      }
      $cells = $tabs ? explode("\t", $line) : str_getcsv($line, ',', '"', '');
      $cells = array_map(static function ($c): string {
        $c = trim((string) $c);
        // Excel quotes a cell that has quotes in it.
        if (strlen($c) > 1 && $c[0] === '"' && substr($c, -1) === '"') {
          $c = str_replace('""', '"', substr($c, 1, -1));
        }
        $c = strip_tags($c);
        $c = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $c);
        return trim((string) preg_replace('/\s+/u', ' ', $c));
      }, $cells);
      if (implode('', $cells) === '') {
        continue;
      }
      $out[] = ['line' => $n + 1, 'cells' => $cells];
    }
    return $out;
  }

  /**
   * Parses pasted or loaded rows into column values.
   *
   * With $headings, the first row is skipped and columns are matched by
   * their headings (each column's "match" pattern). When the headings do not
   * name every required column, columns are read in order and a note says
   * so.
   *
   * @return array{rows: list<array{line: int, values: array<string, string>}>, matched: bool, header: bool, notes: string[], extra: int}
   *   Rows, whether columns were matched by heading, whether a header row
   *   was skipped, notes for the editor, and how many columns were left out.
   */
  public static function parse(string $text, bool $headings, array $columns): array {
    $rows = static::cells($text);
    $keys = array_keys($columns);
    $map = NULL;
    $notes = [];
    $header = FALSE;
    if ($headings && $rows) {
      $first_row = array_shift($rows);
      $first = $first_row['cells'];
      $header = TRUE;
      $map = [];
      foreach ($first as $i => $text_cell) {
        foreach ($columns as $key => $def) {
          if (!isset($map[$key]) && !empty($def['match']) && preg_match($def['match'], $text_cell)) {
            $map[$key] = $i;
            break;
          }
        }
      }
      if (!$map) {
        // No heading matched any column: the first row is data after all.
        array_unshift($rows, $first_row);
        $header = FALSE;
        $map = NULL;
        $notes[] = (string) new TranslatableMarkup('The first row does not look like headings, so it is imported as a row and columns are read in order.');
      }
      else {
        foreach ($columns as $key => $def) {
          if (!empty($def['required']) && !isset($map[$key])) {
            $map = NULL;
            break;
          }
        }
      }
      if ($header) {
        $notes[] = $map !== NULL
          ? (string) new TranslatableMarkup('Columns were matched by their headings.')
          : (string) new TranslatableMarkup('The first row was skipped. Its headings did not name every required column, so columns were read in order: @names.', ['@names' => implode(', ', array_map(static fn (array $c): string => (string) new TranslatableMarkup($c['label']), $columns))]);
      }
    }
    $extra = 0;
    $out = [];
    foreach ($rows as $row) {
      $values = [];
      foreach ($keys as $i => $key) {
        $cell = $map !== NULL ? (isset($map[$key]) ? ($row['cells'][$map[$key]] ?? '') : '') : ($row['cells'][$i] ?? '');
        $values[$key] = mb_substr($cell, 0, (int) ($columns[$key]['maxlength'] ?? 255));
      }
      if ($map === NULL) {
        $extra = max($extra, count($row['cells']) - count($keys));
      }
      $out[] = ['line' => $row['line'], 'values' => $values];
    }
    if ($extra > 0) {
      $notes[] = (string) new TranslatableMarkup('@count extra columns after the last one were left out.', ['@count' => $extra]);
    }
    return ['rows' => $out, 'matched' => $map !== NULL, 'header' => $header, 'notes' => $notes, 'extra' => $extra];
  }

  /**
   * The preview shown under "Preview": the count, then the first rows.
   *
   * @param array $columns
   *   Column definitions.
   * @param list<array<string, string>> $rows
   *   The rows that will be imported (values by column key).
   * @param int $current
   *   Items in the block now.
   * @param string $mode
   *   ImportBox::ADD or ImportBox::REPLACE.
   * @param string[] $problems
   *   Lines that will be skipped, with the reason.
   * @param string[] $notes
   *   Notes from parse().
   * @param string $plural
   *   What the rows are, for example "fees".
   * @param int $max
   *   The most items a block holds.
   * @param string[] $warnings
   *   Lines that are imported but must be fixed before the block saves.
   *
   * @return array
   *   A render array. Problems, notes and warnings are plain text that is
   *   already escaped (cast from TranslatableMarkup), so they are printed as
   *   markup.
   */
  public static function preview(array $columns, array $rows, int $current, string $mode, array $problems, array $notes, string $plural, int $max, array $warnings = []): array {
    $count = count($rows);
    $total = $mode === self::REPLACE ? $count : $current + $count;
    $summary = $mode === self::REPLACE
      ? new TranslatableMarkup('Preview: @count @plural will replace the @current in the block now. Nothing has changed yet.', [
        '@count' => $count,
        '@plural' => $plural,
        '@current' => $current,
      ])
      : new TranslatableMarkup('Preview: @count @plural will be added to the @current in the block now (@total in all). Nothing has changed yet.', [
        '@count' => $count,
        '@plural' => $plural,
        '@current' => $current,
        '@total' => $total,
      ]);
    $build = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['meck-import__preview'],
        'data-mk-focus' => 'import-preview',
        'tabindex' => '-1',
      ],
      'summary' => [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $summary,
        '#attributes' => ['class' => ['meck-import__summary']],
      ],
    ];
    if ($total > $max) {
      $build['over'] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => new TranslatableMarkup('A block holds up to @max @plural, so only the first @keep are kept.', [
          '@max' => $max,
          '@plural' => $plural,
          '@keep' => max(0, $max - ($mode === self::REPLACE ? 0 : $current)),
        ]),
        '#attributes' => ['class' => ['meck-import__problem']],
      ];
    }
    if ($problems) {
      $build['problems'] = [
        '#theme' => 'item_list',
        '#title' => new TranslatableMarkup('Skipped (@count)', ['@count' => count($problems)]),
        '#items' => array_map(static fn (string $p): array => ['#markup' => $p], array_slice($problems, 0, 10)),
        '#attributes' => ['class' => ['meck-import__problems']],
      ];
    }
    if ($warnings) {
      $build['warnings'] = [
        '#theme' => 'item_list',
        '#title' => new TranslatableMarkup('Imported, but fix before saving (@count)', ['@count' => count($warnings)]),
        '#items' => array_map(static fn (string $p): array => ['#markup' => $p], array_slice($warnings, 0, 10)),
        '#attributes' => ['class' => ['meck-import__warnings']],
      ];
    }
    foreach ($notes as $i => $note) {
      $build['note_' . $i] = [
        '#type' => 'html_tag',
        '#tag' => 'p',
        '#value' => $note,
        '#attributes' => ['class' => ['description']],
      ];
    }
    if ($rows) {
      $header = array_map(static fn (array $c) => new TranslatableMarkup($c['label']), $columns);
      $table_rows = [];
      foreach (array_slice($rows, 0, 5) as $r) {
        $table_rows[] = array_map(static fn (string $k): string => (string) ($r[$k] ?? ''), array_keys($columns));
      }
      $build['table'] = [
        '#type' => 'table',
        '#caption' => count($rows) > 5
          ? new TranslatableMarkup('First 5 of @count rows', ['@count' => count($rows)])
          : new TranslatableMarkup('Rows to import'),
        '#header' => array_values($header),
        '#rows' => $table_rows,
        '#attributes' => ['class' => ['meck-import__table']],
      ];
    }
    return $build;
  }

}
