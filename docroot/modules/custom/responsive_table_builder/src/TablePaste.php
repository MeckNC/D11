<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder;

/**
 * Parses cells pasted from a spreadsheet, or a pasted HTML table.
 *
 * 1.7.1 (Mike, Dec. 7, 2026): one parser for "Or paste cells" and file
 * import (the browser reads a chosen file into the same box). A pasted
 * <table> (paste.js puts the clipboard's HTML table in the box when its cells
 * hold links, bold, italics, line breaks or lists) is read cell by cell, and
 * any cell holding HTML keeps it, filtered to a safe set of inline and list
 * tags (Xss::filter: no script, no on* attributes, no javascript: links).
 * Cells without HTML are cleaned to plain text exactly as before.
 *
 * Excel, Google Sheets and LibreOffice put tab-separated text on the
 * clipboard (a cell that contains a tab, a line break or starts with a quote
 * is wrapped in double quotes, with "" for a quote inside it). Comma-separated
 * text (CSV) is accepted when there are no tabs at all.
 *
 * Nothing but text is ever kept: tags, styles, scripts and comments are
 * removed, entities are decoded, non-breaking and zero-width spaces and
 * Windows-1252 "smart quote" mojibake are cleaned, and whitespace is trimmed
 * and collapsed. Real characters (accents, curly quotes, dashes, emoji) are
 * kept. Text that looks like a formula ("=SUM(A1:A3)") stays as text.
 */
final class TablePaste {

  /**
   * Cells shown in the preview.
   */
  public const PREVIEW_ROWS = 5;

  /**
   * Largest paste accepted, in bytes (well above 30 x 10 full cells).
   */
  public const MAX_INPUT = 200000;

  /**
   * Characters removed outright: zero-width and invisible formatting marks.
   */
  private const INVISIBLE = '/[\x{200B}\x{200C}\x{200D}\x{2060}\x{FEFF}\x{00AD}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

  /**
   * Space-like characters turned into a normal space.
   */
  private const SPACES = '/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\t\r\n\f\v]+/u';

  /**
   * Mis-decoded Windows-1252 punctuation (UTF-8 read as cp1252) and C1 codes.
   */
  private const MOJIBAKE = [
    "\u{00E2}\u{20AC}\u{2122}" => "\u{2019}",
    "\u{00E2}\u{20AC}\u{02DC}" => "\u{2018}",
    "\u{00E2}\u{20AC}\u{0153}" => "\u{201C}",
    "\u{00E2}\u{20AC}\u{009D}" => "\u{201D}",
    "\u{00E2}\u{20AC}\u{009C}" => "\u{201C}",
    "\u{00E2}\u{20AC}\u{201C}" => "\u{2013}",
    "\u{00E2}\u{20AC}\u{201D}" => "\u{2014}",
    "\u{00E2}\u{20AC}\u{00A6}" => "\u{2026}",
    "\u{00C2}\u{00A0}" => ' ',
    "\u{0091}" => "\u{2018}",
    "\u{0092}" => "\u{2019}",
    "\u{0093}" => "\u{201C}",
    "\u{0094}" => "\u{201D}",
    "\u{0096}" => "\u{2013}",
    "\u{0097}" => "\u{2014}",
    "\u{0085}" => "\u{2026}",
  ];

  /**
   * Parses pasted text into a grid of clean plain-text cells.
   *
   * @param string $raw
   *   The pasted text.
   *
   * @return array{rows: list<list<string>>, delimiter: string}
   *   Rows of cells, all rows the same width, trailing empty rows and columns
   *   removed; and 'tab' or 'comma'.
   */
  public static function parse(string $raw): array {
    $raw = static::toUtf8($raw);
    if (preg_match('#<table\b#i', $raw)) {
      $html = static::parseHtmlTable($raw);
      if ($html !== NULL) {
        return ['rows' => static::trimGrid($html), 'delimiter' => 'html'];
      }
    }
    // CRLF and old Mac CR line endings.
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    // A UTF-8 byte order mark at the start.
    $raw = preg_replace('/^\x{FEFF}/u', '', $raw) ?? $raw;
    $delimiter = str_contains($raw, "\t") ? "\t" : ',';
    $rows = [];
    foreach (static::records($raw, $delimiter) as $record) {
      $cells = str_getcsv($record, $delimiter, '"', '');
      $rows[] = array_map(static fn($cell): string => static::cell((string) $cell), $cells);
    }
    return [
      'rows' => static::trimGrid($rows),
      'delimiter' => $delimiter === "\t" ? 'tab' : 'comma',
    ];
  }

  /**
   * Tags kept in pasted or imported cells (1.7.1).
   */
  public const HTML_TAGS = ['a', 'strong', 'b', 'em', 'i', 'u', 'br', 'p', 'ul', 'ol', 'li', 'sub', 'sup', 'code', 'abbr', 'span'];

  /**
   * One cell: filtered HTML when it holds tags, otherwise clean plain text.
   */
  public static function cell(string $raw): string {
    if (preg_match('#</?[a-z][a-z0-9]*(\s[^<>]*)?/?>#i', $raw)) {
      $html = static::cleanHtmlCell($raw);
      if ($html !== '' && preg_match('#<(a|strong|b|em|i|u|br|ul|ol|li|sub|sup|code|abbr)\b#i', $html)) {
        return $html;
      }
    }
    return static::cleanCell($raw);
  }

  /**
   * Filters a cell's HTML to HTML_TAGS (no scripts, handlers or styles).
   */
  public static function cleanHtmlCell(string $html): string {
    $html = static::toUtf8($html);
    $html = preg_replace('#<(style|script|xml|head|title|template|noscript)\b[^>]*>.*?</\1\s*>#is', '', $html) ?? $html;
    $html = preg_replace('#<!--.*?-->|<!\[CDATA\[.*?\]\]>#s', '', $html) ?? $html;
    // Spreadsheet styling never carries meaning here.
    $html = preg_replace('#\s(style|class|id|width|height|align|valign|bgcolor|lang|dir)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html) ?? $html;
    $html = \Drupal\Component\Utility\Xss::filter($html, static::HTML_TAGS);
    $html = static::safeLinks($html);
    // Empty spans left by spreadsheet styling.
    $html = preg_replace('#<span>(.*?)</span>#s', '$1', $html) ?? $html;
    $html = strtr($html, static::MOJIBAKE);
    $html = preg_replace(static::INVISIBLE, '', $html) ?? $html;
    $html = str_replace("\u{00A0}", ' ', $html);
    // Line breaks in the source are not breaks on the page.
    $html = preg_replace('/[\r\n\t]+/', ' ', $html) ?? $html;
    $html = preg_replace('/ {2,}/', ' ', $html) ?? $html;
    return trim($html);
  }

  /**
   * Keeps links that go to web, mail or phone addresses or this site.
   *
   * A link to anything else (javascript:, data:, a stripped protocol) loses
   * its tag and keeps its text; links keep only href and title.
   */
  public static function safeLinks(string $html): string {
    if (!str_contains($html, '<a')) {
      return $html;
    }
    return preg_replace_callback('#<a\b([^>]*)>(.*?)</a>#is', static function (array $m): string {
      $attributes = $m[1];
      $href = preg_match('#\shref\s*=\s*"([^"]*)"#i', $attributes, $h) ? html_entity_decode($h[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
      if (!preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#|\?)#i', trim($href))) {
        return $m[2];
      }
      $title = preg_match('#\stitle\s*=\s*"([^"]*)"#i', $attributes, $t) ? ' title="' . $t[1] . '"' : '';
      return '<a href="' . htmlspecialchars(trim($href), ENT_QUOTES, 'UTF-8') . '"' . $title . '>' . $m[2] . '</a>';
    }, $html) ?? $html;
  }

  /**
   * Rows of cells from the first <table> in pasted HTML, or NULL.
   *
   * @return list<list<string>>|null
   *   Cells (filtered HTML or plain text), or NULL when there is no table.
   */
  public static function parseHtmlTable(string $html): ?array {
    if (!class_exists(\DOMDocument::class)) {
      return NULL;
    }
    $dom = new \DOMDocument();
    $previous = libxml_use_internal_errors(TRUE);
    $dom->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $table = $dom->getElementsByTagName('table')->item(0);
    if (!$table) {
      return NULL;
    }
    $rows = [];
    $xpath = new \DOMXPath($dom);
    // Rows of this table only (not of a table nested in a cell).
    foreach ($xpath->query('./thead/tr|./tbody/tr|./tfoot/tr|./tr', $table) as $tr) {
      $row = [];
      foreach ($xpath->query('./td|./th', $tr) as $cell) {
        $inner = '';
        foreach ($cell->childNodes as $child) {
          $inner .= $dom->saveHTML($child);
        }
        $row[] = static::cell($inner);
        $span = (int) $cell->getAttribute('colspan');
        for ($i = 1; $i < min($span, 50); $i++) {
          $row[] = '';
        }
      }
      $rows[] = $row;
    }
    return $rows ?: NULL;
  }

  /**
   * Splits text into records at line breaks that are not inside quotes.
   *
   * A quote only opens a quoted cell at the start of a cell, so a height like
   * 6' 3" in an unquoted cell is plain text.
   *
   * @return list<string>
   *   One string per record, still delimited.
   */
  public static function records(string $text, string $delimiter): array {
    $records = [];
    $current = '';
    $in_quotes = FALSE;
    $at_start = TRUE;
    $length = strlen($text);
    for ($i = 0; $i < $length; $i++) {
      $ch = $text[$i];
      if ($in_quotes) {
        $current .= $ch;
        if ($ch === '"') {
          if (($text[$i + 1] ?? '') === '"') {
            $current .= '"';
            $i++;
          }
          else {
            $in_quotes = FALSE;
          }
        }
        continue;
      }
      if ($ch === "\n") {
        $records[] = $current;
        $current = '';
        $at_start = TRUE;
        continue;
      }
      if ($ch === '"' && $at_start) {
        $in_quotes = TRUE;
      }
      $at_start = $ch === $delimiter;
      $current .= $ch;
    }
    if ($current !== '') {
      $records[] = $current;
    }
    return $records;
  }

  /**
   * Cleans one cell to plain text: no tags, styles or invisible characters.
   */
  public static function cleanCell(string $text): string {
    $text = static::toUtf8($text);
    // Content of elements that is never text, then comments and CDATA.
    $text = preg_replace('#<(style|script|xml|head|title|template|noscript)\b[^>]*>.*?</\1\s*>#is', ' ', $text) ?? $text;
    $text = preg_replace('#<!--.*?-->|<!\[CDATA\[.*?\]\]>#s', ' ', $text) ?? $text;
    // Keep a "<" that cannot start a tag ("<5", "a < b") through strip_tags.
    $lt = "\u{E000}";
    $text = preg_replace('/<(?![a-zA-Z\/!?])/', $lt, $text) ?? $text;
    // Block-level tags end a word.
    $text = preg_replace('#<(br|/p|/div|/li|/td|/th|/tr|/h[1-6])\b[^>]*>#i', ' ', $text) ?? $text;
    $text = strip_tags($text);
    $text = str_replace($lt, '<', $text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = strtr($text, static::MOJIBAKE);
    $text = preg_replace(static::INVISIBLE, '', $text) ?? $text;
    $text = preg_replace(static::SPACES, ' ', $text) ?? $text;
    // Other control characters.
    $text = preg_replace('/[\x{0000}-\x{001F}\x{007F}-\x{009F}]/u', '', $text) ?? $text;
    $text = preg_replace('/ {2,}/', ' ', $text) ?? $text;
    return trim($text);
  }

  /**
   * Removes trailing empty rows and columns and pads rows to the same width.
   *
   * @param list<list<string>> $rows
   *   Parsed rows.
   *
   * @return list<list<string>>
   *   A rectangular grid.
   */
  public static function trimGrid(array $rows): array {
    while ($rows && implode('', end($rows)) === '') {
      array_pop($rows);
    }
    $width = 0;
    foreach ($rows as $row) {
      for ($c = count($row) - 1; $c >= $width; $c--) {
        if ($row[$c] !== '') {
          $width = $c + 1;
          break;
        }
      }
    }
    if ($width === 0) {
      return [];
    }
    $grid = [];
    foreach ($rows as $row) {
      $grid[] = array_pad(array_slice($row, 0, $width), $width, '');
    }
    return $grid;
  }

  /**
   * Converts text that is not valid UTF-8 (for example cp1252 CSV) to UTF-8.
   */
  public static function toUtf8(string $text): string {
    if ($text === '' || mb_check_encoding($text, 'UTF-8')) {
      return $text;
    }
    $converted = @mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    return is_string($converted) ? $converted : (mb_scrub($text, 'UTF-8'));
  }

}
