<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

/**
 * A News or Events listing with its own settings, saved in the tab (1.5.0).
 *
 * Mike, Dec. 10, 2026: tabs on different pages need News (and Events) for
 * their own topic, any combination of categories and departments. A tab's
 * other content points at shared components, whose settings are the same
 * everywhere; this listing's settings live in the tab, so every page sets
 * its own, and anyone who may edit the tabs may edit them.
 *
 * Saved shape (tab key "listing"):
 * - type: '' (none), 'news' or 'events';
 * - categories: News Category or Event Category term UUIDs ([] = all);
 * - departments: Department term UUIDs ([] = this site's own rule);
 * - count: news: 4, 6 or 9 newest, or 10 with a pager; events: 1 to 12;
 * - display_images: TRUE or FALSE.
 *
 * It is shown through the Meck News Listing or Meck Events Listing block
 * itself (configuration()), above any other content of the tab, with its
 * title and View all link off (the tab has its own).
 */
final class TabsListing {

  /**
   * Type => block plugin id.
   */
  public const PLUGINS = [
    'news' => 'meck_news_listing',
    'events' => 'meck_events_listing',
  ];

  /**
   * News counts => Meck News Listing layout.
   */
  public const NEWS_COUNTS = [
    4 => 'block_2',
    6 => 'block_3',
    9 => 'grid_3x3',
    10 => 'block_1',
  ];

  /**
   * Events count range.
   */
  public const EVENTS_MIN = 1;
  public const EVENTS_MAX = 12;

  /**
   * Most categories or departments kept.
   */
  public const MAX_TERMS = 100;

  /**
   * No listing.
   */
  public static function empty(): array {
    return [
      'type' => '',
      'categories' => [],
      'departments' => [],
      'count' => 0,
      'display_images' => TRUE,
    ];
  }

  /**
   * The default count for a type.
   */
  public static function defaultCount(string $type): int {
    return $type === 'news' ? 6 : 4;
  }

  /**
   * Normalized listing data (unknown keys dropped, values checked).
   */
  public static function normalize(mixed $listing): array {
    $l = is_array($listing) ? array_intersect_key($listing, static::empty()) + static::empty() : static::empty();
    $l['type'] = is_string($l['type']) && isset(self::PLUGINS[$l['type']]) ? $l['type'] : '';
    if ($l['type'] === '') {
      return static::empty();
    }
    $l['categories'] = static::uuids($l['categories']);
    $l['departments'] = static::uuids($l['departments']);
    $count = is_numeric($l['count']) ? (int) $l['count'] : 0;
    if ($l['type'] === 'news') {
      $l['count'] = isset(self::NEWS_COUNTS[$count]) ? $count : static::defaultCount('news');
    }
    else {
      $l['count'] = $count >= self::EVENTS_MIN && $count <= self::EVENTS_MAX ? $count : static::defaultCount('events');
    }
    $l['display_images'] = (bool) $l['display_images'];
    return $l;
  }

  /**
   * Term UUIDs from a list or a checkboxes value, in order, unique.
   */
  public static function uuids(mixed $value): array {
    $out = [];
    foreach ((array) $value as $key => $v) {
      // Checkboxes: uuid => uuid (ticked) or 0; lists: [uuid, ...].
      $uuid = is_string($v) ? $v : (is_string($key) && $v ? $key : '');
      $uuid = strtolower(trim($uuid));
      if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $uuid) && !in_array($uuid, $out, TRUE)) {
        $out[] = $uuid;
      }
    }
    return array_slice($out, 0, self::MAX_TERMS);
  }

  /**
   * The listing block's configuration, or NULL for no listing.
   *
   * @return array{0: string, 1: array}|null
   *   [plugin id, configuration].
   */
  public static function configuration(array $listing): ?array {
    $l = static::normalize($listing);
    if ($l['type'] === '') {
      return NULL;
    }
    $common = [
      'label_display' => '0',
      'display_title' => FALSE,
      'title' => '',
      'show_link' => FALSE,
      'link_title' => '',
      'link_url' => '',
      'departments' => $l['departments'],
      'display_images' => $l['display_images'],
      'show_search' => FALSE,
    ];
    if ($l['type'] === 'news') {
      return [self::PLUGINS['news'], $common + [
        'news_categories' => $l['categories'],
        'layout' => self::NEWS_COUNTS[$l['count']],
        'card_layout' => 'grid',
        'columns' => 3,
      ]];
    }
    return [self::PLUGINS['events'], $common + [
      'event_categories' => $l['categories'],
      'num_display' => $l['count'],
      'pagination' => 'none',
      'columns' => 3,
    ]];
  }

  /**
   * Short text for the form ("News: 2 categories, 1 department").
   */
  public static function summary(array $listing): string {
    $l = static::normalize($listing);
    if ($l['type'] === '') {
      return '';
    }
    $parts = [];
    $parts[] = $l['categories'] ? count($l['categories']) . ' ' . (count($l['categories']) === 1 ? 'category' : 'categories') : 'all categories';
    $parts[] = $l['departments'] ? count($l['departments']) . ' ' . (count($l['departments']) === 1 ? 'department' : 'departments') : "this site's departments";
    return ($l['type'] === 'news' ? 'News' : 'Events') . ': ' . implode(', ', $parts);
  }

}
