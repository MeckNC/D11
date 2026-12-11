<?php

declare(strict_types=1);

namespace Drupal\fee_schedule;

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\file\FileInterface;
use Drupal\media\MediaInterface;
use Drupal\media\MediaTypeInterface;
use Drupal\meck_component_base\ImportBox;

/**
 * Fees from a CSV file (1.5.0): read, check, format and write.
 *
 * A block whose "Fee data" is "A CSV file" reads its rows from a local
 * Document media item's file instead of its own settings, so it has no
 * 200-fee limit. Editors replace the file, or change it on the Edit rows
 * page, which saves the result as a new file on a new media revision.
 *
 * Columns are matched by their headings, in any order: Code, Description
 * (or Service), Cost (or Fee), Program, Service area (or Category), Unit
 * and Notes. Description and Cost are required.
 */
final class FeeScheduleCsv {

  /**
   * Most rows read from one file.
   */
  public const MAX_ROWS = 5000;

  /**
   * Largest file read, in bytes.
   */
  public const MAX_BYTES = 2097152;

  /**
   * The CSV columns, in the order a saved file writes them.
   *
   * @return array<string, array{label: string, match: string, maxlength: int, required?: bool}>
   *   Columns keyed by row key.
   */
  public static function columns(): array {
    // Category comes first, so a "Service area" heading is the category,
    // not the service.
    return [
      'category' => ['label' => 'Service area', 'match' => '/service.?area|categor|^area$|^type$|^group$|^section$|^division$/i', 'maxlength' => 100],
      'code' => ['label' => 'Code', 'match' => '/^code$|^cpt|^hcpcs|^cdt|^number$|^no\.?$/i', 'maxlength' => 40],
      'service' => ['label' => 'Description', 'match' => '/^desc|service|treatment|^item|^name$/i', 'maxlength' => 400, 'required' => TRUE],
      'fee' => ['label' => 'Cost', 'match' => '/^cost|fee|amount|price|charge|rate/i', 'maxlength' => 60, 'required' => TRUE],
      'program' => ['label' => 'Program', 'match' => '/program|department|clinic/i', 'maxlength' => 200],
      'unit' => ['label' => 'Unit', 'match' => '/^unit|^per$|^basis$/i', 'maxlength' => 80],
      'notes' => ['label' => 'Notes', 'match' => '/note|comment|remark|detail/i', 'maxlength' => 300],
    ];
  }

  /**
   * The order columns are written in: Code, Description, Cost, Program,
   * Service area, Unit, Notes.
   */
  public const WRITE_ORDER = ['code', 'service', 'fee', 'program', 'category', 'unit', 'notes'];

  /**
   * Parses CSV text.
   *
   * @return array{rows: list<array<string, string>>, lines: list<int>, notes: string[], matched: bool, over: int}
   *   Rows keyed by column key, each row's line number in the file, notes,
   *   whether the headings named the required columns, and how many rows
   *   were left out over MAX_ROWS.
   */
  public static function parse(string $text): array {
    // A UTF-8 byte order mark (Excel's "CSV UTF-8") is not part of the
    // first heading.
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
    if (!mb_check_encoding($text, 'UTF-8')) {
      // Excel's plain "CSV" is Windows-1252.
      $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }
    $parsed = ImportBox::parse($text, TRUE, static::columns());
    $rows = [];
    $lines = [];
    $over = 0;
    foreach ($parsed['rows'] as $row) {
      $values = array_map(static fn ($v): string => trim((string) $v), $row['values']);
      if (implode('', $values) === '') {
        continue;
      }
      if (count($rows) >= static::MAX_ROWS) {
        $over++;
        continue;
      }
      $rows[] = $values;
      $lines[] = (int) $row['line'];
    }
    return ['rows' => $rows, 'lines' => $lines, 'notes' => $parsed['notes'], 'matched' => (bool) $parsed['matched'], 'over' => $over];
  }

  /**
   * Writes rows as CSV text (UTF-8 with a byte order mark, for Excel).
   *
   * @param list<array<string, string>> $rows
   *   Rows keyed by column key.
   */
  public static function write(array $rows): string {
    $columns = static::columns();
    $out = fopen('php://temp', 'r+');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map(static fn (string $k): string => $columns[$k]['label'], static::WRITE_ORDER), ',', '"', '');
    foreach ($rows as $row) {
      fputcsv($out, array_map(static fn (string $k): string => static::cleanCell((string) ($row[$k] ?? ''), $columns[$k]['maxlength']), static::WRITE_ORDER), ',', '"', '');
    }
    rewind($out);
    $csv = (string) stream_get_contents($out);
    fclose($out);
    return $csv;
  }

  /**
   * One cell as plain text: no control characters or line breaks.
   */
  public static function cleanCell(string $value, int $max = 400): string {
    $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
    $value = trim(preg_replace('/\s{2,}/u', ' ', $value) ?? '');
    // A cell starting with = + - @ would run as a formula in Excel; a
    // leading apostrophe keeps it text. A cost range such as "-5" is not
    // expected, and negative amounts are not fees.
    if ($value !== '' && preg_match('/^[=+@\t]/', $value)) {
      $value = "'" . $value;
    }
    return mb_substr($value, 0, $max);
  }

  /**
   * Cost as shown: "163.57" is "$163.57", "1.50-3.00" is "$1.50–$3.00".
   *
   * Text that is not an amount or a range ("as cost", "1400.00+") keeps its
   * words, with any amounts in it formatted.
   */
  public static function formatCost(string $cost): string {
    $cost = trim($cost);
    if ($cost === '') {
      return '';
    }
    $money = static fn (string $n): string => '$' . number_format((float) str_replace(',', '', $n), 2);
    if (preg_match('/^\$?\s*([\d,]+(?:\.\d+)?)\s*$/', $cost, $m)) {
      return $money($m[1]);
    }
    if (preg_match('/^\$?\s*([\d,]+(?:\.\d+)?)\s*[-–]\s*\$?\s*([\d,]+(?:\.\d+)?)$/u', $cost, $m)) {
      return $money($m[1]) . '–' . $money($m[2]);
    }
    if (preg_match('/^\$?\s*([\d,]+(?:\.\d+)?)\s*\+$/', $cost, $m)) {
      return $money($m[1]) . '+';
    }
    return $cost;
  }

  /**
   * Whether a cost reads as an amount, a range, "N+" or "at cost" style text.
   */
  public static function costLooksRight(string $cost): bool {
    $cost = trim($cost);
    return (bool) preg_match('/^\$?\s*[\d,]+(\.\d+)?\s*(([-–]\s*\$?\s*[\d,]+(\.\d+)?)|\+)?$/u', $cost)
      || (bool) preg_match('/^(as|at) cost$|^free$|^no (fee|charge)$|^varies$/i', $cost);
  }

  /**
   * The file check: problems an editor should look at (1.5.0).
   *
   * Never blocks a save. Finds rows with no description or no cost, costs
   * that are not amounts, rows that repeat another row exactly (same code
   * and description), rows that differ only in capitals or spacing, and
   * rows with the same code and description but a different cost.
   *
   * @param list<array<string, string>> $rows
   *   Rows keyed by column key.
   * @param list<int> $lines
   *   Each row's line in the file (for messages), or empty to number rows.
   *
   * @return list<string>
   *   Plain-text messages.
   */
  public static function check(array $rows, array $lines = []): array {
    $issues = [];
    $line = static fn (int $i): int => $lines[$i] ?? $i + 2;
    $exact = [];
    $loose = [];
    foreach ($rows as $i => $r) {
      $desc = (string) ($r['service'] ?? '');
      $cost = (string) ($r['fee'] ?? '');
      $name = $desc !== '' ? $desc : (string) ($r['code'] ?? '');
      if ($desc === '') {
        $issues[] = (string) new TranslatableMarkup('Line @l has no description.', ['@l' => $line($i)]);
      }
      if ($cost === '') {
        $issues[] = (string) new TranslatableMarkup('Line @l (@name) has no cost.', ['@l' => $line($i), '@name' => $name]);
      }
      elseif (!static::costLooksRight($cost)) {
        $issues[] = (string) new TranslatableMarkup('Line @l (@name): check the cost “@cost”.', ['@l' => $line($i), '@name' => $name, '@cost' => $cost]);
      }
      if ($desc === '') {
        continue;
      }
      $code = (string) ($r['code'] ?? '');
      $exact[$code . "\0" . $desc][] = $i;
      $loose[mb_strtolower($code . "\0" . preg_replace('/\s+/u', ' ', $desc))][] = $i;
    }
    foreach ($exact as $group) {
      if (count($group) < 2) {
        continue;
      }
      $first = $rows[$group[0]];
      $costs = array_unique(array_map(static fn (int $i): string => (string) ($rows[$i]['fee'] ?? ''), $group));
      $where = implode(', ', array_map($line, $group));
      $label = trim((($first['code'] ?? '') !== '' ? $first['code'] . ' ' : '') . ($first['service'] ?? ''));
      $issues[] = count($costs) > 1
        ? (string) new TranslatableMarkup('Same code and description, different cost (lines @lines): “@label” is @costs.', ['@lines' => $where, '@label' => $label, '@costs' => implode(' and ', array_map([static::class, 'formatCost'], $costs))])
        : (string) new TranslatableMarkup('Duplicate rows (lines @lines): “@label”.', ['@lines' => $where, '@label' => $label]);
    }
    foreach ($loose as $group) {
      if (count($group) < 2) {
        continue;
      }
      $texts = array_unique(array_map(static fn (int $i): string => (string) $rows[$i]['service'], $group));
      if (count($texts) < 2) {
        // Exact duplicates are reported above.
        continue;
      }
      $issues[] = (string) new TranslatableMarkup('Rows that differ only in capitals or spacing (lines @lines): “@texts”.', ['@lines' => implode(', ', array_map($line, $group)), '@texts' => implode('” and “', $texts)]);
    }
    return $issues;
  }

  /**
   * Media types a fee CSV can be: local file-based document types.
   *
   * Acquia DAM documents are left out: the Edit rows page saves a new file,
   * which only a local file can take.
   *
   * @return string[]
   *   Media type IDs.
   */
  public static function mediaTypes(): array {
    $types = [];
    foreach (\Drupal::entityTypeManager()->getStorage('media_type')->loadMultiple() as $id => $type) {
      if (static::isCsvType($type)) {
        $types[] = (string) $id;
      }
    }
    sort($types);
    return $types;
  }

  /**
   * Whether a media type keeps a local file that may be a .csv.
   */
  public static function isCsvType(MediaTypeInterface $type): bool {
    try {
      $source = $type->getSource();
    }
    catch (\Throwable) {
      return FALSE;
    }
    if ($source->getPluginId() !== 'file') {
      return FALSE;
    }
    $field = $source->getSourceFieldDefinition($type);
    if ($field === NULL) {
      return FALSE;
    }
    $extensions = preg_split('/\s+/', (string) $field->getSetting('file_extensions')) ?: [];
    return in_array('csv', $extensions, TRUE);
  }

  /**
   * The CSV file of a media item, or NULL.
   */
  public static function file(?MediaInterface $media): ?FileInterface {
    if ($media === NULL) {
      return NULL;
    }
    try {
      $field = $media->getSource()->getConfiguration()['source_field'] ?? '';
    }
    catch (\Throwable) {
      return NULL;
    }
    if ($field === '' || !$media->hasField($field)) {
      return NULL;
    }
    $file = $media->get($field)->entity;
    return $file instanceof FileInterface ? $file : NULL;
  }

  /**
   * Reads a media item's CSV.
   *
   * @return array{rows: list<array<string, string>>, lines: list<int>, notes: string[], matched: bool, over: int, error: string, file: ?FileInterface}
   *   As parse(), plus an error message ('' when the file was read) and the
   *   file.
   */
  public static function read(?MediaInterface $media): array {
    $empty = ['rows' => [], 'lines' => [], 'notes' => [], 'matched' => FALSE, 'over' => 0, 'error' => '', 'file' => NULL];
    $file = static::file($media);
    if ($file === NULL) {
      return ['error' => (string) new TranslatableMarkup('The fee data file is missing.')] + $empty;
    }
    $empty['file'] = $file;
    if (!preg_match('/\.(csv|txt)$/i', (string) $file->getFilename())) {
      return ['error' => (string) new TranslatableMarkup('The fee data file must be a .csv file (in Excel: Save As, "CSV UTF-8").')] + $empty;
    }
    $size = @filesize($file->getFileUri());
    if ($size === FALSE) {
      return ['error' => (string) new TranslatableMarkup('The fee data file could not be read.')] + $empty;
    }
    if ($size > static::MAX_BYTES) {
      return ['error' => (string) new TranslatableMarkup('The fee data file is larger than 2 MB.')] + $empty;
    }
    $text = @file_get_contents($file->getFileUri());
    if ($text === FALSE) {
      return ['error' => (string) new TranslatableMarkup('The fee data file could not be read.')] + $empty;
    }
    $parsed = static::parse($text);
    if (!$parsed['matched']) {
      return ['error' => (string) new TranslatableMarkup('The first row of the fee data file must name the columns, with at least Description and Cost (also: Code, Program, Service area, Unit, Notes).')] + $parsed + ['file' => $file];
    }
    return $parsed + ['error' => '', 'file' => $file];
  }

  /**
   * Saves rows as a new file on a new revision of the media item.
   *
   * The earlier file stays on the earlier revision, so an editor can go
   * back to it from the media item's Revisions tab.
   */
  public static function save(MediaInterface $media, array $rows, string $log): FileInterface {
    $old = static::file($media);
    $field = $media->getSource()->getConfiguration()['source_field'];
    $dir = $old ? \Drupal::service('file_system')->dirname($old->getFileUri()) : 'public://' . date('Y-m');
    $base = $old ? preg_replace('/(_\d+)?\.(csv|txt)$/i', '', $old->getFilename()) : 'fee-schedule';
    \Drupal::service('file_system')->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);
    /** @var \Drupal\file\FileRepositoryInterface $repository */
    $repository = \Drupal::service('file.repository');
    $file = $repository->writeData(static::write($rows), $dir . '/' . $base . '.csv', FileExists::Rename);
    $file->setPermanent();
    $file->save();
    $media->set($field, ['target_id' => $file->id()]);
    $media->setNewRevision(TRUE);
    $media->setRevisionLogMessage($log);
    $media->setRevisionUserId((int) \Drupal::currentUser()->id());
    $media->setRevisionCreationTime(\Drupal::time()->getRequestTime());
    $media->save();
    return $file;
  }

}
