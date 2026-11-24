<?php

declare(strict_types=1);

namespace Drupal\responsive_table_builder;

/**
 * Parses cells pasted from a spreadsheet into plain text.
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
    // CRLF and old Mac CR line endings.
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    // A UTF-8 byte order mark at the start.
    $raw = preg_replace('/^\x{FEFF}/u', '', $raw) ?? $raw;
    $delimiter = str_contains($raw, "\t") ? "\t" : ',';
    $rows = [];
    foreach (static::records($raw, $delimiter) as $record) {
      $cells = str_getcsv($record, $delimiter, '"', '');
      $rows[] = array_map(static fn($cell): string => static::cleanCell((string) $cell), $cells);
    }
    return [
      'rows' => static::trimGrid($rows),
      'delimiter' => $delimiter === "\t" ? 'tab' : 'comma',
    ];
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
