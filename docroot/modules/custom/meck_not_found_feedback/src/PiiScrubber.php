<?php

declare(strict_types=1);

namespace Drupal\meck_not_found_feedback;

/**
 * Removes personal information from a comment before it is saved.
 *
 * Emails, phone numbers, Social Security numbers and other long numbers
 * (account, card, case or ID numbers) are replaced with
 * "[personal info removed]". The visitor is also told not to type them.
 */
final class PiiScrubber {

  /**
   * The replacement text.
   */
  public const REPLACEMENT = '[personal info removed]';

  /**
   * Longest comment kept, in characters.
   */
  public const MAX_LENGTH = 500;

  /**
   * Patterns, in order.
   */
  private const PATTERNS = [
    // Email addresses.
    '/[^\s@<>()]+\s?@\s?[^\s@<>()]+\.[a-z]{2,}/iu',
    // Spelled-out emails: "jane at gmail dot com", "jane [at] gmail [dot] com".
    '/[\p{L}\p{N}._%+\-]+\s*(?:\sat\s|\(at\)|\[at\])\s*[\p{L}\p{N}\-]+(?:\s*(?:\sdot\s|\(dot\)|\[dot\])\s*[\p{L}\p{N}\-]+)+/iu',
    // Social Security numbers: 123-45-6789, 123 45 6789, 123.45.6789.
    '/(?<!\d)\d{3}[\s.\-]\d{2}[\s.\-]\d{4}(?!\d)/u',
    // Phone numbers: (704) 555-1234, 704.555.1234, +1 704 555 1234, 555-1234.
    '/(?<!\d)(?:\+?1[\s.\-]?)?(?:\(\d{3}\)|\d{3})[\s.\-]?\d{3}[\s.\-]?\d{4}(?!\d)/u',
    '/(?<!\d)\d{3}[\s.\-]\d{4}(?!\d)/u',
    // Any other long number: 7 or more digits, spaces or dashes allowed
    // between them (account, card, case, license or parcel numbers).
    '/(?<!\d)\d(?:[\s\-]?\d){6,}(?!\d)/u',
  ];

  /**
   * Cleans a comment: plain text, personal information removed, 500 max.
   */
  public static function clean(string $text): string {
    // Plain text only: no tags, no control characters.
    $text = strip_tags($text);
    $text = (string) preg_replace('/[^\P{C}\n\t]/u', '', $text);
    $text = str_replace("\t", ' ', $text);
    $text = static::scrub($text);
    $text = (string) preg_replace("/[ ]{2,}/", ' ', $text);
    $text = (string) preg_replace("/\n{3,}/", "\n\n", $text);
    $text = trim($text);
    if (mb_strlen($text) > static::MAX_LENGTH) {
      $text = rtrim(mb_substr($text, 0, static::MAX_LENGTH));
    }
    return $text;
  }

  /**
   * Replaces personal information with the replacement text.
   */
  public static function scrub(string $text): string {
    foreach (static::PATTERNS as $pattern) {
      $text = (string) preg_replace($pattern, static::REPLACEMENT, $text);
    }
    // "[personal info removed] [personal info removed]" reads as one.
    $quoted = preg_quote(static::REPLACEMENT, '/');
    $text = (string) preg_replace('/' . $quoted . '(?:[\s,;\/\-]*' . $quoted . ')+/u', static::REPLACEMENT, $text);
    return $text;
  }

  /**
   * Whether the text still holds something that looks like personal info.
   */
  public static function hasPii(string $text): bool {
    return static::scrub($text) !== $text;
  }

}
