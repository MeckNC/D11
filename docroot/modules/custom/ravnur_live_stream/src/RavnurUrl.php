<?php

declare(strict_types=1);

namespace Drupal\ravnur_live_stream;

/**
 * Parses and builds Ravnur embed URLs.
 *
 * Editors paste either an embed link or the iframe code from Ravnur. Only the
 * parts are kept (host, kind and id); the pasted text itself is never stored
 * or printed. Supported paths, as served by mecklenburg-embed.ravnur.com:
 *
 * - /embed/live/{channelId}: a live channel. When no meeting is live it plays
 *   the channel's recorded programming.
 * - /embed/live/event/{eventId}: one scheduled or finished live event.
 * - /embed/media/{mediaId}: an on-demand video or playlist.
 *
 * Query parameters are rebuilt from the module's own options (see
 * embedUrl()); Ravnur only treats the value "1" as true.
 */
final class RavnurUrl {

  /**
   * Allowed id characters (Ravnur ids are short alphanumeric strings).
   */
  public const ID_PATTERN = '[A-Za-z0-9_-]{1,64}';

  /**
   * Longest accepted input.
   */
  public const MAX_LENGTH = 4096;

  /**
   * Kinds of embed and their path prefixes.
   */
  public const KINDS = [
    'live' => 'live/',
    'event' => 'live/event/',
    'media' => 'media/',
  ];

  /**
   * Parses a pasted embed link or iframe code.
   *
   * @param string $input
   *   The pasted text.
   * @param string[] $allowed_hosts
   *   Allowed embed hosts (each must be a *.ravnur.com host name).
   *
   * @return array{host: string, kind: string, id: string}|null
   *   The parts, or NULL when the input is not an allowed Ravnur embed.
   */
  public static function parse(string $input, array $allowed_hosts): ?array {
    // Only ordinary spaces and line breaks around the paste are ignored; NUL
    // and other control characters anywhere make the input invalid.
    $input = trim($input, " \t\n\r");
    if ($input === '' || strlen($input) > self::MAX_LENGTH) {
      return NULL;
    }
    if ($input[0] === '<') {
      $input = self::srcFromIframe($input);
      if ($input === NULL) {
        return NULL;
      }
    }
    // No whitespace, control characters, quotes, angle brackets, backslashes
    // or backticks anywhere in the link.
    if (preg_match('/[\x00-\x20\x7F"\'<>\\\\`]/', $input)) {
      return NULL;
    }
    $parts = parse_url($input);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
      return NULL;
    }
    if (!in_array(strtolower($parts['scheme']), ['https', 'http'], TRUE)) {
      return NULL;
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
      return NULL;
    }
    if (isset($parts['port']) && (int) $parts['port'] !== 443) {
      return NULL;
    }
    $host = strtolower($parts['host']);
    if (!self::isRavnurHost($host) || !in_array($host, self::cleanHosts($allowed_hosts), TRUE)) {
      return NULL;
    }
    $path = $parts['path'] ?? '';
    $id = self::ID_PATTERN;
    if (preg_match('#^/embed/live/event/(' . $id . ')/?$#', $path, $m)) {
      return ['host' => $host, 'kind' => 'event', 'id' => $m[1]];
    }
    if (preg_match('#^/embed/live/(' . $id . ')/?$#', $path, $m) && $m[1] !== 'event') {
      return ['host' => $host, 'kind' => 'live', 'id' => $m[1]];
    }
    if (preg_match('#^/embed/media/(' . $id . ')/?$#', $path, $m)) {
      return ['host' => $host, 'kind' => 'media', 'id' => $m[1]];
    }
    return NULL;
  }

  /**
   * Returns the src of a single, bare <iframe> element.
   *
   * Anything other than one iframe tag (and its closing tag) is refused, so
   * pasted scripts, extra markup or event handlers never get through. The
   * markup is only read here; it is not kept.
   */
  public static function srcFromIframe(string $html): ?string {
    if (!preg_match('#^<iframe\b([^<>]*)>\s*(?:</iframe\s*>)?$#i', trim($html), $m)) {
      return NULL;
    }
    $attributes = $m[1];
    if (preg_match_all('#(?:^|\s)src\s*=#i', $attributes) !== 1) {
      return NULL;
    }
    if (!preg_match('#(?:^|\s)src\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))#i', $attributes, $s)) {
      return NULL;
    }
    $src = implode('', array_slice($s, 1));
    $src = html_entity_decode($src, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $src === '' ? NULL : trim($src, " \t\n\r");
  }

  /**
   * Whether a host name is a valid *.ravnur.com host.
   */
  public static function isRavnurHost(string $host): bool {
    return strlen($host) <= 253
      && (bool) preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+ravnur\.com$/', $host);
  }

  /**
   * Lowercases the allowed hosts and drops anything that is not *.ravnur.com.
   *
   * @param mixed $hosts
   *   Configured hosts.
   *
   * @return string[]
   *   Clean host names.
   */
  public static function cleanHosts(mixed $hosts): array {
    $clean = [];
    foreach (is_array($hosts) ? $hosts : [] as $host) {
      $host = strtolower(trim((string) $host));
      if (self::isRavnurHost($host)) {
        $clean[$host] = $host;
      }
    }
    return array_values($clean);
  }

  /**
   * Builds the canonical embed URL.
   *
   * @param string $host
   *   The embed host.
   * @param string $kind
   *   One of the KINDS keys.
   * @param string $id
   *   The channel, event or media id.
   * @param array<string, bool> $params
   *   Known Ravnur parameters (autostart, countdown, allowfullscreen).
   *   Each is sent as 1 or 0; countdown only applies to live embeds.
   *   1.4.1: "mute" is never sent (Play starts with sound); a mute key is
   *   ignored.
   */
  public static function embedUrl(string $host, string $kind, string $id, array $params = []): string {
    if (!self::isRavnurHost($host) || !isset(self::KINDS[$kind]) || !preg_match('/^' . self::ID_PATTERN . '$/', $id)) {
      return '';
    }
    $query = [];
    foreach (['autostart', 'countdown', 'allowfullscreen'] as $key) {
      if (!array_key_exists($key, $params) || ($key === 'countdown' && $kind === 'media')) {
        continue;
      }
      $query[$key] = $params[$key] ? 1 : 0;
    }
    return 'https://' . $host . '/embed/' . self::KINDS[$kind] . $id . ($query ? '?' . http_build_query($query) : '');
  }

}
