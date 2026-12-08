<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

/**
 * Phone numbers in one format: nnn-nnn-nnnn (US, 10 digits).
 *
 * Any common way of typing a US number is accepted: 980-314-3366,
 * (980) 314-3366, 980.314.3366, 9803143366, +1 980 314 3366 or
 * 1-980-314-3366. Every non-digit is removed; 10 digits, or 11 digits that
 * start with 1, are kept. 1.4.0: an extension is accepted after "ext.",
 * "ext", "extension" or "x" (1 to 6 digits): it is shown as
 * 980-314-3366 ext. 12 and dialed after a pause (tel:9803143366,12).
 * Anything else (7 digits, other letters, international numbers) is not a
 * phone number here.
 *
 * Pure PHP (no Drupal services), so it can be tested from the command line.
 */
final class StaffDirectoryPhone {

  /**
   * The display format: 980-314-3366 (ext. 12). NULL when it is not valid.
   */
  public static function format(string $value): ?string {
    [$main, $ext] = static::split($value);
    $digits = static::digits($main);
    if ($digits === NULL || $ext === FALSE) {
      return NULL;
    }
    return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6, 4) . ($ext !== '' ? ' ext. ' . $ext : '');
  }

  /**
   * The tel: link target without the scheme.
   *
   * For example +19803143366 or +19803143366,12. NULL if invalid.
   */
  public static function tel(string $value): ?string {
    [$main, $ext] = static::split($value);
    $digits = static::digits($main);
    if ($digits === NULL || $ext === FALSE) {
      return NULL;
    }
    // 1.6.1 (Mike, Dec. 7, 2026): digits only in the tel: link.
    return $digits . ($ext !== '' ? ',' . $ext : '');
  }

  /**
   * Whether the value is a valid 10-digit number.
   *
   * Accepts any common format, with or without an extension.
   */
  public static function isValid(string $value): bool {
    return static::format($value) !== NULL;
  }

  /**
   * The number and its extension.
   *
   * The extension is '' for none, or FALSE when it is not 1 to 6 digits.
   *
   * @return array{0: string, 1: string|false}
   *   The main number and the extension.
   */
  public static function split(string $value): array {
    $parts = preg_split('/\s*,?\s*(?:extension|ext\.?|x|#)\s*(?=\d)/i', trim($value), 2);
    if (!$parts || count($parts) < 2) {
      return [trim($value), ''];
    }
    $ext = trim($parts[1]);
    return [trim($parts[0]), preg_match('/^\d{1,6}$/', $ext) ? $ext : FALSE];
  }

  /**
   * The 10 digits, or NULL.
   */
  public static function digits(string $value): ?string {
    $value = trim($value);
    if ($value === '') {
      return NULL;
    }
    // Excel can hand over a number as 9803143366.0 or 9.803143366E9.
    if (preg_match('/^\d+(\.0+)?$/', $value) || preg_match('/^\d(\.\d+)?E\+?\d+$/i', $value)) {
      $value = number_format((float) $value, 0, '', '');
    }
    // Letters mean an extension or a word: not accepted.
    if (preg_match('/[a-z]/i', $value)) {
      return NULL;
    }
    $digits = (string) preg_replace('/\D+/', '', $value);
    if (strlen($digits) === 11 && $digits[0] === '1') {
      $digits = substr($digits, 1);
    }
    return strlen($digits) === 10 ? $digits : NULL;
  }

}
