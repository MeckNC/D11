<?php

declare(strict_types=1);

namespace Drupal\meck_text;

use Drupal\Component\Utility\Html;

/**
 * Keeps only safe embeds: HTTPS iframes from allowed sites.
 *
 * Runs after the format's HTML filter as a second line of defense:
 * - An iframe stays only when its src is https:// on an allowed host
 *   ("example.com" or "*.example.com"). Any other iframe is removed.
 * - Kept iframes get only src, title, width, height, allow (a fixed list of
 *   features), allowfullscreen, plus loading="lazy",
 *   referrerpolicy="strict-origin-when-cross-origin" and a sandbox. A
 *   missing title becomes "Embedded content from <host>" (screen readers
 *   need a name).
 * - script, object, embed, base, form and style elements, on* attributes and
 *   javascript:/data:/vbscript: URLs are removed everywhere in the text.
 */
final class SafeEmbed {

  /**
   * Hosts allowed when the settings list is empty or missing.
   */
  public const DEFAULT_HOSTS = [
    'www.youtube.com',
    'www.youtube-nocookie.com',
    'player.vimeo.com',
    'www.google.com',
    '*.arcgis.com',
    '*.mecknc.gov',
  ];

  /**
   * Features an embed may ask for in its allow attribute.
   */
  public const ALLOW = ['accelerometer', 'autoplay', 'clipboard-write', 'encrypted-media', 'fullscreen', 'gyroscope', 'picture-in-picture', 'web-share'];

  /**
   * The sandbox every kept iframe gets (video players and maps need these).
   */
  public const SANDBOX = 'allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox allow-presentation allow-forms';

  /**
   * Elements removed with their content wherever they appear.
   */
  public const BANNED = ['script', 'object', 'embed', 'applet', 'base', 'form', 'style', 'link', 'meta', 'frame', 'frameset'];

  /**
   * Cleans one HTML fragment.
   *
   * @param string $html
   *   The text (already through the format's HTML filter).
   * @param string[] $hosts
   *   Allowed hosts.
   */
  public static function clean(string $html, array $hosts): string {
    if (trim($html) === '') {
      return $html;
    }
    $hosts = array_values(array_filter(array_map(static fn($h) => strtolower(trim((string) $h)), $hosts), 'strlen')) ?: self::DEFAULT_HOSTS;
    $dom = Html::load($html);
    $xpath = new \DOMXPath($dom);
    foreach (self::BANNED as $tag) {
      foreach (iterator_to_array($dom->getElementsByTagName($tag)) as $node) {
        $node->parentNode?->removeChild($node);
      }
    }
    foreach (iterator_to_array($xpath->query('//*')) as $el) {
      /** @var \DOMElement $el */
      foreach (iterator_to_array($el->attributes) as $attr) {
        $name = strtolower($attr->nodeName);
        if (str_starts_with($name, 'on') || ($name === 'style' && preg_match('/expression|url\s*\(|javascript:/i', $attr->nodeValue))) {
          $el->removeAttribute($attr->nodeName);
        }
        elseif (in_array($name, ['href', 'src', 'action', 'formaction', 'xlink:href', 'poster', 'srcset'], TRUE) && self::isScriptUrl($attr->nodeValue)) {
          $el->removeAttribute($attr->nodeName);
        }
      }
    }
    foreach (iterator_to_array($dom->getElementsByTagName('iframe')) as $frame) {
      self::iframe($frame, $hosts);
    }
    return Html::serialize($dom);
  }

  /**
   * TRUE for javascript:, data:, vbscript: (ignoring spaces and entities).
   */
  public static function isScriptUrl(string $url): bool {
    $u = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    return (bool) preg_match('/^(javascript|data|vbscript):/', $u);
  }

  /**
   * The host when $url is an https URL on an allowed host, else NULL.
   */
  public static function allowedHost(string $url, array $hosts): ?string {
    $url = trim($url);
    if (str_starts_with($url, '//')) {
      $url = 'https:' . $url;
    }
    $parts = parse_url($url);
    if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
      return NULL;
    }
    $host = strtolower($parts['host']);
    foreach ($hosts as $allowed) {
      $allowed = strtolower(trim((string) $allowed));
      if ($allowed === '') {
        continue;
      }
      if (str_starts_with($allowed, '*.')) {
        $suffix = substr($allowed, 1);
        if (str_ends_with($host, $suffix) && strlen($host) > strlen($suffix)) {
          return $host;
        }
      }
      elseif ($host === $allowed) {
        return $host;
      }
    }
    return NULL;
  }

  /**
   * Keeps or removes one iframe.
   */
  protected static function iframe(\DOMElement $frame, array $hosts): void {
    $src = $frame->getAttribute('src');
    $host = self::allowedHost($src, $hosts);
    if ($host === NULL) {
      $frame->parentNode?->removeChild($frame);
      return;
    }
    $keep = [
      'src' => $src,
      'title' => trim($frame->getAttribute('title')),
      'width' => preg_match('/^\d{1,4}%?$/', $frame->getAttribute('width')) ? $frame->getAttribute('width') : '',
      'height' => preg_match('/^\d{1,4}$/', $frame->getAttribute('height')) ? $frame->getAttribute('height') : '',
      'allow' => '',
    ];
    $features = [];
    foreach (preg_split('/\s*;\s*/', strtolower($frame->getAttribute('allow'))) ?: [] as $f) {
      $f = trim(explode(' ', trim($f))[0]);
      if (in_array($f, self::ALLOW, TRUE)) {
        $features[$f] = $f;
      }
    }
    $keep['allow'] = implode('; ', $features);
    $fullscreen = $frame->hasAttribute('allowfullscreen');
    foreach (iterator_to_array($frame->attributes) as $attr) {
      $frame->removeAttribute($attr->nodeName);
    }
    while ($frame->firstChild) {
      $frame->removeChild($frame->firstChild);
    }
    if ($keep['title'] === '') {
      $keep['title'] = 'Embedded content from ' . $host;
    }
    foreach ($keep as $k => $v) {
      if ($v !== '') {
        $frame->setAttribute($k, $v);
      }
    }
    if ($fullscreen) {
      $frame->setAttribute('allowfullscreen', '');
    }
    $frame->setAttribute('loading', 'lazy');
    $frame->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    $frame->setAttribute('sandbox', self::SANDBOX);
  }

}
