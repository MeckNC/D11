<?php

namespace Drupal\meck_regions;

use Drupal\Component\Render\MarkupInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/**
 * Converts the Main navigation between Drupal menu items and public JSON.
 */
final class MainNavigation {

  public const REGION = 'header_main_nav';
  public const MENU_TAG = 'config:system.menu.main';
  public const TTL = 1800;

  public static function local(): array {
    return \Drupal::service('plugin.manager.block')
      ->createInstance('system_menu_block:main', ['expand_all_items' => TRUE])
      ->build();
  }

  public static function export(array $items, string $origin, CacheableMetadata $cache): array {
    $exported = [];
    foreach ($items as $item) {
      $url = clone $item['url'];
      $href = '';
      if (!$url->isRouted() || !in_array($url->getRouteName(), ['<nolink>', '<button>'], TRUE)) {
        $generated = $url->setAbsolute()->toString(TRUE);
        $cache->addCacheableDependency($generated);
        $href = self::absoluteUrl($generated->getGeneratedUrl(), $origin);
      }
      $entry = [
        'title' => (string) $item['title'],
        'url' => $href,
        'in_active_trail' => (bool) $item['in_active_trail'],
        'children' => self::export($item['below'], $origin, $cache),
      ];
      $promo = self::exportPromo($item['content']['field_mega_menu_promo'][0]['#values'] ?? [], $origin, $cache);
      if ($promo) {
        $entry['promo'] = $promo;
      }
      $exported[] = $entry;
    }
    return $exported;
  }

  private static function exportPromo(array $promo, string $origin, CacheableMetadata $cache): array {
    if (!$promo) {
      return [];
    }
    $image = $promo['image'] ?? [];
    $button = $promo['button']['link'] ?? $promo['button'] ?? [];
    $text = $promo['text'] ?? '';
    if (is_array($text)) {
      $rendered = \Drupal::service('renderer')->renderInIsolation($text);
      $cache->addCacheableDependency(CacheableMetadata::createFromRenderArray($text));
      $text = $rendered;
    }
    if ($text instanceof MarkupInterface) {
      $text = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'));
    }
    $src = $image['src'] ?? $image['#uri'] ?? '';
    if (is_string($src) && str_starts_with($src, 'public://')) {
      $src = \Drupal::service('file_url_generator')->generateAbsoluteString($src);
    }
    return self::cleanPromo([
      'text' => $text,
      'image' => ['src' => self::absoluteUrl($src, $origin), 'alt' => $image['alt'] ?? $image['#alt'] ?? ''],
      'button' => [
        'url' => self::absoluteUrl($button['url'] ?? '', $origin),
        'title' => (string) ($button['title'] ?? t('Read')),
      ],
    ]);
  }

  private static function absoluteUrl(mixed $url, string $origin): string {
    if ($url instanceof Url) {
      $url = (clone $url)->setAbsolute()->toString();
    }
    if (!is_string($url) || $url === '') {
      return '';
    }
    try {
      return self::safeUrl((string) UriResolver::resolve(new Uri($origin . '/'), new Uri($url)));
    }
    catch (\InvalidArgumentException) {
      return '';
    }
  }

  public static function import(array $items): array {
    $imported = [];
    foreach ($items as $item) {
      if (!is_string($item['title'] ?? NULL) || !is_string($item['url'] ?? NULL) || !is_array($item['children'] ?? NULL)) {
        continue;
      }
      $href = self::safeUrl($item['url']);
      $imported[] = [
        'title' => $item['title'],
        'url' => $href === '' ? Url::fromRoute('<nolink>') : Url::fromUri($href),
        'in_active_trail' => ($item['in_active_trail'] ?? FALSE) === TRUE,
        'below' => self::import($item['children']),
        'promo' => self::cleanPromo(is_array($item['promo'] ?? NULL) ? $item['promo'] : []),
      ];
    }
    return $imported;
  }

  private static function cleanPromo(array $promo): array {
    $clean = [];
    if (is_string($promo['text'] ?? NULL) && trim($promo['text']) !== '') {
      $clean['text'] = $promo['text'];
    }
    $image = self::safeUrl($promo['image']['src'] ?? NULL, TRUE);
    if ($image !== '') {
      $clean['image'] = [
        'src' => $image,
        'alt' => is_string($promo['image']['alt'] ?? NULL) ? $promo['image']['alt'] : '',
      ];
    }
    $button = self::safeUrl($promo['button']['url'] ?? NULL);
    if ($button !== '') {
      $clean['button'] = ['url' => $button];
      if (is_string($promo['button']['title'] ?? NULL)) {
        $clean['button']['title'] = $promo['button']['title'];
      }
    }
    return $clean;
  }

  public static function safeUrl(mixed $value, bool $web_only = FALSE): string {
    if (!is_string($value) || preg_match('/[\\x00-\\x20\\x7f]/', $value) || str_contains($value, '\\')) {
      return '';
    }
    $parts = parse_url($value);
    $scheme = strtolower($parts['scheme'] ?? '');
    if (in_array($scheme, ['http', 'https'], TRUE) && !empty($parts['host']) && !isset($parts['user'])) {
      return $value;
    }
    return !$web_only && in_array($scheme, ['mailto', 'tel'], TRUE) && !empty($parts['path']) ? $value : '';
  }

}
