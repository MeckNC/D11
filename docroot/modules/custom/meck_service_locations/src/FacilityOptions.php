<?php

declare(strict_types=1);

namespace Drupal\meck_service_locations;

use Drupal\meck_listing_filter\Snapshot;
use Drupal\meck_service_locations\Plugin\Field\FieldType\ServiceLocationItem;

/**
 * The facilities a service can be offered at.
 *
 * From Meck Listing Filter's saved facility list (one per building, copies
 * on several sites merged; refreshed on its schedule), so the edit form
 * never queries SearchStax.
 */
class FacilityOptions {

  public function __construct(protected Snapshot $snapshot) {}

  /**
   * Facilities by key, A to Z.
   *
   * @return array<string, array{title: string, url: string, address: string}>
   *   Key (the page address as compared) => facility.
   */
  public function all(): array {
    $out = [];
    foreach ($this->snapshot->peek('facilities') as $item) {
      $key = static::key((string) ($item['url'] ?? ''));
      if ($key === '' || isset($out[$key]) || trim((string) ($item['title'] ?? '')) === '') {
        continue;
      }
      $out[$key] = [
        'title' => trim((string) $item['title']),
        'url' => (string) $item['url'],
        'address' => trim((string) ($item['address'] ?? '')),
      ];
    }
    uasort($out, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));
    return $out;
  }

  /**
   * A facility key from its page address: https, lower case, no slash.
   */
  public static function key(string $url): string {
    $url = strtolower(trim($url));
    if (!preg_match('#^https?://#', $url)) {
      return '';
    }
    $url = (string) preg_replace('~^http://~', 'https://', $url);
    return substr(rtrim((string) strtok($url, '?#'), '/'), 0, 255);
  }

  /**
   * TRUE for the Online key.
   */
  public static function isOnline(string $key): bool {
    return $key === ServiceLocationItem::ONLINE;
  }

}
