<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube_gallery;

/**
 * Parses and validates YouTube links. Never trusts or outputs the input.
 *
 * Accepted (http or https, with or without "www." / "m.", or without a
 * scheme): watch?v=ID, youtu.be/ID, /embed/ID, /shorts/ID, /live/ID, /v/ID,
 * /e/ID, /playlist?list=…, /embed/videoseries?list=…, youtube-nocookie.com
 * embeds, and a bare 11-character video ID. Start times come from t=, start=
 * or #t= (90, 90s, 1m30s, 1h2m3s, 1:30, 1:02:03). A list= playlist is kept.
 *
 * Anything else is rejected: other hosts (including look-alikes such as
 * youtube.com.example.com or user@host tricks), non-http(s) schemes such as
 * javascript: or data:, odd ports, quotes, angle brackets, backslashes,
 * whitespace or control characters, and malformed IDs.
 */
final class YouTubeUrl {

  /**
   * Pattern for a video ID.
   *
   * An ID is 11 URL-safe base64 characters encoding 64 bits, so the last
   * character only carries 4 bits and is one of 16 values.
   */
  public const ID_PATTERN = '/^[A-Za-z0-9_-]{10}[AEIMQUYcgkosw048]$/D';

  /**
   * A playlist ID (PL…, UU…, OLAK5uy_…, RD… mixes and others).
   */
  public const LIST_PATTERN = '/^[A-Za-z0-9_-]{2,64}$/D';

  /**
   * Hosts that may appear in a pasted link.
   */
  private const HOSTS = [
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'music.youtube.com',
    'youtu.be',
    'www.youtu.be',
    'youtube-nocookie.com',
    'www.youtube-nocookie.com',
  ];

  /**
   * Longest start time accepted (24 hours, for long live streams).
   */
  public const MAX_START = 86400;

  /**
   * Parses a pasted link or a bare video ID.
   *
   * @return array{id: ?string, list: ?string, start: int, shorts: bool}|null
   *   The video ID (NULL for a playlist-only link), playlist ID, start time
   *   in seconds and whether it was a Shorts link; NULL if not valid.
   */
  public static function parse(string $input): ?array {
    $s = trim($input);
    if ($s === '' || strlen($s) > 2048) {
      return NULL;
    }
    // Whitespace, control characters, quotes, angle brackets, backslashes and
    // backticks never appear in a real YouTube link; reject rather than
    // guess (they are also the usual ingredients of injection attempts).
    if (preg_match('/[\x00-\x20\x7F"\'<>\\\\`{}|^]/', $s) || !mb_check_encoding($s, 'UTF-8') || preg_match('/[^\x21-\x7E]/', $s)) {
      return NULL;
    }
    if (preg_match(self::ID_PATTERN, $s)) {
      return ['id' => $s, 'list' => NULL, 'start' => 0, 'shorts' => FALSE];
    }
    if (str_starts_with($s, '//')) {
      $s = 'https:' . $s;
    }
    elseif (!preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $s)) {
      $s = 'https://' . $s;
    }
    $p = parse_url($s);
    if (!is_array($p) || empty($p['host']) || empty($p['scheme'])) {
      return NULL;
    }
    if (!in_array(strtolower($p['scheme']), ['http', 'https'], TRUE)) {
      return NULL;
    }
    if (isset($p['user']) || isset($p['pass']) || (isset($p['port']) && !in_array($p['port'], [80, 443], TRUE))) {
      return NULL;
    }
    $host = strtolower($p['host']);
    if (!in_array($host, self::HOSTS, TRUE)) {
      return NULL;
    }
    $query = [];
    parse_str($p['query'] ?? '', $query);
    $segments = array_values(array_filter(explode('/', $p['path'] ?? ''), static fn($v) => $v !== ''));
    if (count($segments) > 2) {
      return NULL;
    }
    $id = NULL;
    $shorts = FALSE;
    if ($host === 'youtu.be' || $host === 'www.youtu.be') {
      if (count($segments) !== 1) {
        return NULL;
      }
      $id = $segments[0];
    }
    else {
      $first = strtolower($segments[0] ?? '');
      $second = $segments[1] ?? NULL;
      switch ($first) {
        case 'watch':
          if ($second !== NULL) {
            return NULL;
          }
          $id = $query['v'] ?? NULL;
          if (!is_string($id)) {
            return NULL;
          }
          break;

        case 'embed':
          if ($second === NULL) {
            return NULL;
          }
          $id = $second === 'videoseries' ? NULL : $second;
          break;

        case 'shorts':
        case 'live':
        case 'v':
        case 'e':
          if ($second === NULL) {
            return NULL;
          }
          $id = $second;
          $shorts = $first === 'shorts';
          break;

        case 'playlist':
          if ($second !== NULL) {
            return NULL;
          }
          break;

        default:
          return NULL;
      }
    }
    if ($id !== NULL && !preg_match(self::ID_PATTERN, $id)) {
      return NULL;
    }
    // A malformed list= is dropped (it is never output); a playlist-only link
    // needs a valid one.
    $list = isset($query['list']) && is_string($query['list']) && preg_match(self::LIST_PATTERN, $query['list']) ? $query['list'] : NULL;
    if ($id === NULL && $list === NULL) {
      return NULL;
    }
    $start = 0;
    $fragment = [];
    parse_str($p['fragment'] ?? '', $fragment);
    foreach ([$query['t'] ?? NULL, $query['start'] ?? NULL, $fragment['t'] ?? NULL] as $t) {
      if (is_string($t) && ($seconds = self::parseTime($t)) !== NULL) {
        $start = $seconds;
        break;
      }
    }
    return ['id' => $id, 'list' => $list, 'start' => $start, 'shorts' => $shorts];
  }

  /**
   * Parses a start time: 90, 90s, 1m30s, 1h2m3s, 1:30 or 1:02:03.
   *
   * @return int|null
   *   Seconds (0 to MAX_START), or NULL if the text is not a time.
   */
  public static function parseTime(string $text): ?int {
    $t = strtolower(trim($text));
    if ($t === '') {
      return NULL;
    }
    if (preg_match('/^\d{1,6}$/D', $t)) {
      $seconds = (int) $t;
    }
    elseif (preg_match('/^(?:(\d{1,2})h)?(?:(\d{1,4})m)?(?:(\d{1,6})s)?$/D', $t, $m)) {
      $seconds = ((int) ($m[1] ?? 0)) * 3600 + ((int) ($m[2] ?? 0)) * 60 + (int) ($m[3] ?? 0);
    }
    elseif (preg_match('/^(?:(\d{1,2}):)?(\d{1,2}):(\d{2})$/D', $t, $m)) {
      if ((int) $m[3] > 59 || ($m[1] !== '' && (int) $m[2] > 59)) {
        return NULL;
      }
      $seconds = ((int) $m[1]) * 3600 + ((int) $m[2]) * 60 + (int) $m[3];
    }
    else {
      return NULL;
    }
    return $seconds <= self::MAX_START ? $seconds : NULL;
  }

  /**
   * Formats seconds for the start time field ("1m30s", "1h2m3s", "45s").
   */
  public static function formatTime(int $seconds): string {
    if ($seconds <= 0) {
      return '';
    }
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    return ($h ? $h . 'h' : '') . ($m ? $m . 'm' : '') . ($s ? $s . 's' : '');
  }

  /**
   * The canonical link stored for a parsed video (no start time).
   *
   * @param array{id: ?string, list: ?string, start: int, shorts: bool} $parsed
   *   Result of parse().
   */
  public static function canonical(array $parsed): string {
    if ($parsed['id'] === NULL) {
      return 'https://www.youtube.com/playlist?list=' . $parsed['list'];
    }
    if ($parsed['shorts'] && $parsed['list'] === NULL) {
      return 'https://www.youtube.com/shorts/' . $parsed['id'];
    }
    return 'https://www.youtube.com/watch?v=' . $parsed['id'] . ($parsed['list'] !== NULL ? '&list=' . $parsed['list'] : '');
  }

  /**
   * The public watch link (used without JavaScript), with the start time.
   *
   * @param array{id: ?string, list: ?string, start: int, shorts: bool} $parsed
   *   Result of parse().
   * @param int $start
   *   Start time in seconds.
   */
  public static function watchUrl(array $parsed, int $start = 0): string {
    if ($parsed['id'] === NULL) {
      return self::canonical($parsed);
    }
    $url = 'https://www.youtube.com/watch?v=' . $parsed['id'];
    if ($parsed['list'] !== NULL) {
      $url .= '&list=' . $parsed['list'];
    }
    return $url . ($start > 0 ? '&t=' . $start . 's' : '');
  }

  /**
   * The iframe src.
   *
   * @param array{id: ?string, list: ?string, start: int, shorts: bool} $parsed
   *   Result of parse().
   * @param array{privacy: bool, start: int, captions: bool, lang: string, autoplay: bool} $options
   *   Embed options.
   */
  public static function embedUrl(array $parsed, array $options): string {
    $base = $options['privacy'] ? 'https://www.youtube-nocookie.com/embed/' : 'https://www.youtube.com/embed/';
    $params = [];
    if ($parsed['list'] !== NULL) {
      $params['list'] = $parsed['list'];
    }
    if ($options['start'] > 0) {
      $params['start'] = $options['start'];
    }
    // rel=0: related videos come only from the same channel.
    // playsinline=1: iOS plays in the page instead of forcing fullscreen.
    // iv_load_policy=3: no video annotations covering the picture.
    $params['rel'] = 0;
    $params['playsinline'] = 1;
    $params['iv_load_policy'] = 3;
    if ($options['captions']) {
      $params['cc_load_policy'] = 1;
    }
    if ($options['lang'] !== '') {
      $params['cc_lang_pref'] = $options['lang'];
      $params['hl'] = $options['lang'];
    }
    if ($options['autoplay']) {
      // Only used after the visitor pressed the Play button.
      $params['autoplay'] = 1;
    }
    return $base . ($parsed['id'] ?? 'videoseries') . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Validates a caption/player language code ("en", "es", "pt-BR", "zh-Hant").
   */
  public static function isLanguageCode(string $code): bool {
    return (bool) preg_match('/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})?$/D', $code);
  }

}
