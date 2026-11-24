<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

/**
 * LinkedIn profile URLs (1.1.7).
 *
 * Only public profile links on linkedin.com are accepted:
 * https://www.linkedin.com/in/NAME or https://www.linkedin.com/pub/NAME/...
 * Query strings and fragments (tracking) are removed, and the link is saved
 * as https://www.linkedin.com/in/NAME. Pure PHP, so it can be tested from the
 * command line.
 */
final class StaffDirectoryLinkedIn {

  /**
   * Longest accepted URL.
   */
  public const MAXLENGTH = 255;

  /**
   * The clean profile URL, or NULL when it is not a LinkedIn profile link.
   */
  public static function normalize(string $url): ?string {
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\s<>"\'\\\\]/', $url)) {
      return NULL;
    }
    // Typed without the scheme ("linkedin.com/in/name"): add https.
    if (preg_match('#^(www\.)?linkedin\.com/#i', $url)) {
      $url = 'https://' . $url;
    }
    $parts = parse_url($url);
    if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
      return NULL;
    }
    $host = strtolower($parts['host'] ?? '');
    if ($host !== 'linkedin.com' && $host !== 'www.linkedin.com') {
      return NULL;
    }
    $path = rtrim($parts['path'] ?? '', '/');
    $seg = '[A-Za-z0-9\-_.~]|%[0-9A-Fa-f]{2}';
    if (preg_match('#^/in/((?:' . $seg . ')+)$#', $path, $m) && strlen($m[1]) >= 3 && strlen($m[1]) <= 200) {
      $out = 'https://www.linkedin.com/in/' . $m[1];
    }
    elseif (preg_match('#^/pub/((?:' . $seg . ')+)(/(?:(?:' . $seg . ')+)){0,3}$#', $path) && strlen($path) <= 220) {
      $out = 'https://www.linkedin.com' . $path;
    }
    else {
      return NULL;
    }
    return strlen($out) <= self::MAXLENGTH ? $out : NULL;
  }

}
