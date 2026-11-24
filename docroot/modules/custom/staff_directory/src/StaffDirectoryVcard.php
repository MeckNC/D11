<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Site\Settings;
use Drupal\Core\Url;

/**
 * vCard 3.0 "Save contact" files, built from the block's own data.
 *
 * 1.1.6: the link goes to the staff_directory.vcard route (iOS Safari does
 * not save data: URL downloads). The link carries only what the block
 * already shows (name, job title, division, phone, email) plus an HMAC
 * signature made with the site's hash salt, so the public route serves only
 * cards this site rendered. Nothing is stored.
 */
final class StaffDirectoryVcard {

  /**
   * Query keys: first, last, title, division, phone, email, LinkedIn (1.1.7).
   */
  public const KEYS = ['f', 'l', 't', 'd', 'p', 'e', 'u'];

  /**
   * Longest accepted value for any one field (bytes).
   */
  public const MAX_LENGTH = 255;

  /**
   * The organization on every card.
   */
  public const ORG = 'Mecklenburg County';

  /**
   * The vCard 3.0 text (CRLF line ends, long lines folded).
   */
  public static function build(string $first, string $last, string $title, string $division, string $phone, string $email, string $linkedin = ''): string {
    $name = trim($first . ' ' . $last);
    $lines = [
      'BEGIN:VCARD',
      'VERSION:3.0',
      'N:' . static::escape($last) . ';' . static::escape($first) . ';;;',
      'FN:' . static::escape($name),
      'ORG:' . static::escape(static::ORG) . ($division !== '' ? ';' . static::escape($division) : ''),
    ];
    if ($title !== '') {
      $lines[] = 'TITLE:' . static::escape($title);
    }
    if ($phone !== '') {
      $lines[] = 'TEL;TYPE=WORK,VOICE:' . static::escape(StaffDirectoryPhone::format($phone) ?? $phone);
    }
    if ($email !== '') {
      $lines[] = 'EMAIL;TYPE=INTERNET,WORK:' . static::escape($email);
    }
    // 1.1.7: LinkedIn. URL is standard vCard 3.0; X-SOCIALPROFILE is what
    // iOS Contacts reads as a social profile. URLs are not text-escaped.
    $linkedin = $linkedin !== '' ? (StaffDirectoryLinkedIn::normalize($linkedin) ?? '') : '';
    if ($linkedin !== '') {
      $lines[] = 'URL:' . $linkedin;
      $lines[] = 'X-SOCIALPROFILE;type=linkedin:' . $linkedin;
    }
    $lines[] = 'END:VCARD';
    return implode("\r\n", array_map([static::class, 'fold'], $lines)) . "\r\n";
  }

  /**
   * The signed link to the vCard route.
   */
  public static function url(string $first, string $last, string $title, string $division, string $phone, string $email, string $linkedin = '', ?CacheableMetadata $cacheability = NULL): string {
    $fields = array_combine(static::KEYS, array_map(
      static fn (string $v): string => substr($v, 0, static::MAX_LENGTH),
      [$first, $last, $title, $division, $phone, $email, $linkedin],
    ));
    // Long values are cut at a byte limit; keep them valid UTF-8.
    $fields = array_map(static fn (string $v): string => mb_convert_encoding($v, 'UTF-8', 'UTF-8'), $fields);
    $fields = array_filter($fields, static fn (string $v): bool => $v !== '');
    $query = $fields + ['s' => static::sign($fields)];
    $url = Url::fromRoute('staff_directory.vcard', [], ['query' => $query])->toString(TRUE);
    $cacheability?->addCacheableDependency($url);
    return $url->getGeneratedUrl();
  }

  /**
   * HMAC-SHA256 of the fields, keyed with the site's hash salt.
   */
  public static function sign(array $fields): string {
    $data = [];
    foreach (static::KEYS as $key) {
      $data[] = (string) ($fields[$key] ?? '');
    }
    $key = 'staff_directory.vcard:' . Settings::getHashSalt();
    return hash_hmac('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $key);
  }

  /**
   * Whether the signature matches the fields.
   */
  public static function verify(array $fields, string $signature): bool {
    return $signature !== '' && hash_equals(static::sign($fields), $signature);
  }

  /**
   * A data: URL (1.1.2 to 1.1.5; kept for reference, no longer used).
   */
  public static function dataUrl(string $vcard): string {
    return 'data:text/vcard;charset=utf-8,' . rawurlencode($vcard);
  }

  /**
   * A safe file name: "leslie-rhodes.vcf" (ASCII, no path characters).
   */
  public static function filename(string $name): string {
    $t = class_exists('\\Drupal') && \Drupal::hasContainer() ? \Drupal::transliteration()->transliterate($name, 'en', '') : $name;
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
    return ($slug !== '' ? substr($slug, 0, 60) : 'contact') . '.vcf';
  }

  /**
   * Escapes a text value (RFC 2426 section 4).
   */
  public static function escape(string $value): string {
    $value = (string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u', '', $value);
    $value = str_replace(['\\', ',', ';'], ['\\\\', '\\,', '\\;'], $value);
    return (string) preg_replace('/\r\n|\r|\n/', '\\n', $value);
  }

  /**
   * Folds a line at 75 octets without splitting a UTF-8 character.
   */
  public static function fold(string $line): string {
    if (strlen($line) <= 75) {
      return $line;
    }
    $out = [];
    $cur = '';
    $max = 75;
    foreach (mb_str_split($line) as $ch) {
      if (strlen($cur) + strlen($ch) > $max) {
        $out[] = $cur;
        $cur = ' ';
        $max = 75;
      }
      $cur .= $ch;
    }
    $out[] = $cur;
    return implode("\r\n", $out);
  }

}
