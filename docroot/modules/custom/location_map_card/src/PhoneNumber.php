<?php

declare(strict_types=1);

namespace Drupal\location_map_card;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Phone number checks and tel: links, including N11 short numbers.
 *
 * Full numbers ("980-314-1000", "(704) 555-0123", "704-555-0130 x 45") and the
 * N11 short numbers 211, 311, 411, 511, 711 and 911 are accepted. Short
 * numbers become tel:311 style links. 711 (the TTY relay service) and the
 * other short numbers get a short spoken and visible hint, for example
 * "711 (TTY relay)", so the link text makes sense on its own.
 *
 * Kept inside this module on purpose: no cross-module dependency.
 */
final class PhoneNumber {

  /**
   * Accepted N11 short numbers => hint shown after the number.
   */
  public const SHORT_CODES = [
    '211' => 'community help line',
    '311' => 'city and county services',
    '411' => 'directory help',
    '511' => 'travel and traffic',
    '711' => 'TTY relay',
    '911' => 'emergency',
  ];

  /**
   * Whether a value is one of the accepted N11 short numbers.
   */
  public static function isShortCode(string $value): bool {
    return isset(static::SHORT_CODES[trim($value)]) && preg_match('/^[2-9]11$/', trim($value)) === 1;
  }

  /**
   * Whether a value is a full phone number or an accepted short number.
   */
  public static function isValid(string $value): bool {
    $value = trim($value);
    if (static::isShortCode($value)) {
      return TRUE;
    }
    // The same full-number rule as version 1.0.0, plus an optional
    // extension ("704-555-0130 x 45"), which tel() already turned into
    // "tel:+17045550130,45" but the 1.0.0 check wrongly rejected.
    $parts = preg_split('/\s*(?:x|ext\.?|extension)\s*/i', $value, 2);
    if (isset($parts[1]) && !preg_match('/^[0-9]{1,6}$/', $parts[1])) {
      return FALSE;
    }
    return preg_match('/^[0-9 ()+.\-]{7,25}$/', trim($parts[0])) === 1;
  }

  /**
   * The validation message, for example for the "Phone" field.
   */
  public static function errorMessage(string $title): TranslatableMarkup {
    return new TranslatableMarkup('@title must be a phone number, for example 980-314-3164, or a short number: 211, 311, 411, 511, 711 or 911.', ['@title' => $title]);
  }

  /**
   * A tel: link ("704-555-0123 x 45" and "311" work too).
   */
  public static function tel(string $phone): string {
    $phone = trim($phone);
    if (static::isShortCode($phone)) {
      return 'tel:' . $phone;
    }
    $parts = preg_split('/\s*(?:x|ext\.?|extension)\s*/i', $phone, 2);
    $digits = preg_replace('/[^0-9+]/', '', $parts[0]);
    if (preg_match('/^[0-9]{10}$/', $digits)) {
      $digits = '+1' . $digits;
    }
    elseif (preg_match('/^1[0-9]{10}$/', $digits)) {
      $digits = '+' . $digits;
    }
    if (isset($parts[1]) && preg_match('/^[0-9]+$/', $parts[1])) {
      $digits .= ',' . $parts[1];
    }
    return 'tel:' . $digits;
  }

  /**
   * The hint for a short number ("TTY relay" for 711), or ''.
   */
  public static function hint(string $phone): string {
    $phone = trim($phone);
    return static::isShortCode($phone) ? (string) new TranslatableMarkup(static::SHORT_CODES[$phone]) : '';
  }

  /**
   * Link props for templates: text, hint and href.
   *
   * @return array{text: string, hint: string, href: string}
   *   The number as typed, the short-number hint ('' for full numbers) and
   *   the tel: link.
   */
  public static function link(string $phone): array {
    $phone = trim($phone);
    return ['text' => $phone, 'hint' => static::hint($phone), 'href' => static::tel($phone)];
  }

}
