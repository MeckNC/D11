<?php

declare(strict_types=1);

namespace Drupal\meck_service_locations;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\meck_service_locations\Plugin\Field\FieldType\ServiceLocationItem;

/**
 * The facilities a service can be offered at.
 *
 * 1.1.0 (Mike, Dec. 12, 2026): the shared Facilities vocabulary, kept on
 * County and followed by every site (meck_shared_terms), so a facility has
 * the same ID on every site and in every environment. The key is the
 * term's UUID; renaming a term or moving its page keeps every service's
 * link. Before 1.1.0 the key was the facility page's address, read from
 * Meck Listing Filter's facility list: it broke when a page moved and
 * differed between Stage and Prod (key() still reads those old keys).
 */
class FacilityOptions {

  public const VOCABULARY = 'meck_facilities';

  public const CACHE_TAG = 'taxonomy_term_list:' . self::VOCABULARY;

  public function __construct(protected EntityTypeManagerInterface $entityTypeManager) {}

  /**
   * Facilities by key (term UUID), A to Z; published terms only.
   *
   * @return array<string, array{title: string, url: string, address: string}>
   *   Term UUID => facility.
   */
  public function all(): array {
    static $memo = NULL;
    if ($memo !== NULL) {
      return $memo;
    }
    $out = [];
    if (!$this->entityTypeManager->getStorage('taxonomy_vocabulary')->load(self::VOCABULARY)) {
      return $memo = $out;
    }
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    foreach ($storage->loadTree(self::VOCABULARY, 0, NULL, TRUE) as $term) {
      /** @var \Drupal\taxonomy\TermInterface $term */
      if (!$term->isPublished() || trim((string) $term->label()) === '') {
        continue;
      }
      $out[$term->uuid()] = [
        'title' => trim((string) $term->label()),
        'url' => $term->hasField('field_facility_page') && !$term->get('field_facility_page')->isEmpty() ? (string) $term->get('field_facility_page')->uri : '',
        'address' => $term->hasField('field_facility_address') ? trim((string) $term->get('field_facility_address')->value) : '',
      ];
    }
    uasort($out, static fn(array $a, array $b): int => strnatcasecmp($a['title'], $b['title']));
    return $memo = $out;
  }

  /**
   * An old (before 1.1.0) facility key from a page address: https, lower
   * case, no query or trailing slash. Used to move old keys to terms.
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
   * The path of an old key or page address, without the site's host: the
   * same facility page on Stage and Prod has the same path.
   */
  public static function path(string $url): string {
    $key = static::key($url);
    return $key === '' ? '' : (string) (parse_url($key, PHP_URL_PATH) ?? '');
  }

  /**
   * TRUE for a term UUID key.
   */
  public static function isUuid(string $key): bool {
    return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $key);
  }

  /**
   * TRUE for the Online key.
   */
  public static function isOnline(string $key): bool {
    return $key === ServiceLocationItem::ONLINE;
  }

}
