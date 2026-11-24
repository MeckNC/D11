<?php

declare(strict_types=1);

namespace Drupal\responsive_youtube;

use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * The stored shape of one video and its display options.
 *
 * Shared by the block (configuration) and the field (one column per key).
 */
final class VideoData {

  /**
   * Maximum length of the accessible title.
   */
  public const TITLE_MAX = 255;

  /**
   * Default video values.
   *
   * @return array<string, mixed>
   *   Keys: url, title, aspect, start, captions_verified, transcript_value,
   *   transcript_format, transcript_url, described_url.
   */
  public static function defaults(): array {
    return [
      'url' => '',
      'title' => '',
      'aspect' => '',
      'start' => 0,
      'captions_verified' => FALSE,
      'transcript_value' => '',
      'transcript_format' => '',
      'transcript_url' => '',
      'described_url' => '',
    ];
  }

  /**
   * Default display options (block configuration, formatter settings).
   *
   * @return array<string, mixed>
   *   Keys: facade, captions, cc_lang, show_title, skip_link.
   */
  public static function displayDefaults(): array {
    return [
      'facade' => TRUE,
      'captions' => TRUE,
      'cc_lang' => '',
      'show_title' => TRUE,
      'skip_link' => FALSE,
    ];
  }

  /**
   * Aspect ratio options. Key '' picks 9:16 for Shorts links, else 16:9.
   *
   * @return array<string, \Drupal\Core\StringTranslation\TranslatableMarkup>
   *   Options keyed by the CSS modifier.
   */
  public static function aspectOptions(): array {
    return [
      '' => new TranslatableMarkup('Automatic (16:9, or 9:16 for Shorts links)'),
      '16x9' => new TranslatableMarkup('16:9 widescreen'),
      '4x3' => new TranslatableMarkup('4:3 standard'),
      '9x16' => new TranslatableMarkup('9:16 vertical (Shorts)'),
      '1x1' => new TranslatableMarkup('1:1 square'),
    ];
  }

  /**
   * Cleans a stored or submitted video array (safety net for API/config).
   *
   * @param array<string, mixed> $video
   *   Raw values.
   *
   * @return array<string, mixed>
   *   Normalized values; 'url' is the canonical link or '' when invalid.
   */
  public static function normalize(array $video): array {
    $v = $video + self::defaults();
    $parsed = is_string($v['url']) ? YouTubeUrl::parse($v['url']) : NULL;
    // No explicit start time: keep the one from the link (t=…), if any.
    $start = is_numeric($video['start'] ?? NULL) ? (int) $video['start'] : ($parsed['start'] ?? 0);
    return [
      'url' => $parsed ? YouTubeUrl::canonical($parsed) : '',
      'title' => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v['title'])) ?? ''), 0, self::TITLE_MAX),
      'aspect' => array_key_exists((string) $v['aspect'], self::aspectOptions()) ? (string) $v['aspect'] : '',
      'start' => max(0, min(YouTubeUrl::MAX_START, $start)),
      'captions_verified' => (bool) $v['captions_verified'],
      'transcript_value' => (string) $v['transcript_value'],
      'transcript_format' => (string) $v['transcript_format'],
      'transcript_url' => self::safeLink((string) $v['transcript_url']),
      'described_url' => self::safeLink((string) $v['described_url']),
    ];
  }

  /**
   * Normalizes display options.
   *
   * @param array<string, mixed> $display
   *   Raw options.
   *
   * @return array<string, mixed>
   *   Clean options.
   */
  public static function normalizeDisplay(array $display): array {
    $d = $display + self::displayDefaults();
    $lang = trim((string) $d['cc_lang']);
    return [
      'facade' => (bool) $d['facade'],
      'captions' => (bool) $d['captions'],
      'cc_lang' => YouTubeUrl::isLanguageCode($lang) ? $lang : '',
      'show_title' => (bool) $d['show_title'],
      'skip_link' => (bool) $d['skip_link'],
    ];
  }

  /**
   * Returns the link if it is an absolute http(s) URL or a site path.
   */
  public static function safeLink(string $link): string {
    $link = trim($link);
    if ($link === '') {
      return '';
    }
    if (preg_match('/[\x00-\x20\x7F"<>\\\\`]/', $link)) {
      return '';
    }
    if (str_starts_with($link, '/') && !str_starts_with($link, '//')) {
      return UrlHelper::isValid($link) ? $link : '';
    }
    $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
    if (in_array($scheme, ['http', 'https'], TRUE) && UrlHelper::isValid($link, TRUE) && parse_url($link, PHP_URL_HOST)) {
      return $link;
    }
    return '';
  }

}
