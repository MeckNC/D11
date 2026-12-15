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
 * - facilities: Facility node UUIDs ([] = all) (1.6.0);
 * - age_groups, program_types: term UUIDs, events only ([] = all) (1.6.0);
 * - count: 3 or 6 (1.6.0; tabs saved before keep news 4, 9 or 10 and
 *   events 1 to 12);
 * - display_images: TRUE or FALSE;
 * - display_address: events, TRUE or FALSE (1.6.0);
 * - show_search: the listing's search bar (1.6.0).
 *
 * 1.6.0 (Mike, Dec. 14, 2026): the same filters as the stand-alone News
 * and Events listings; 3 or 6 items; News pages through the stories with a
 * pager, Events shows the first ones (with its List / Grid toggle) and no
 * pager; both say "Displaying 1 - 6 of 54".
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
   * 1.6.0: the counts the form offers (news per page; events shown).
   */
  public const COUNTS = [3, 6];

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
      'facilities' => [],
      'age_groups' => [],
      'program_types' => [],
      'count' => 0,
      'display_images' => TRUE,
      'display_address' => TRUE,
      'show_search' => FALSE,
    ];
  }

  /**
   * The default count for a type.
   */
  public static function defaultCount(string $type): int {
    return 6;
  }

  /**
   * Normalized listing data (unknown keys dropped, values checked).
   */
  public static function normalize(mixed $listing): array {
    $l = is_array($listing) ? array_replace(static::empty(), array_intersect_key($listing, static::empty())) : static::empty();
    $l['type'] = is_string($l['type']) && isset(self::PLUGINS[$l['type']]) ? $l['type'] : '';
    if ($l['type'] === '') {
      return static::empty();
    }
    $l['categories'] = static::uuids($l['categories']);
    $l['departments'] = static::uuids($l['departments']);
    $l['facilities'] = static::uuids($l['facilities']);
    $events = $l['type'] === 'events';
    $l['age_groups'] = $events ? static::uuids($l['age_groups']) : [];
    $l['program_types'] = $events ? static::uuids($l['program_types']) : [];
    $count = is_numeric($l['count']) ? (int) $l['count'] : 0;
    if (in_array($count, self::COUNTS, TRUE)) {
      $l['count'] = $count;
    }
    elseif ($l['type'] === 'news') {
      $l['count'] = isset(self::NEWS_COUNTS[$count]) ? $count : static::defaultCount('news');
    }
    else {
      $l['count'] = $count >= self::EVENTS_MIN && $count <= self::EVENTS_MAX ? $count : static::defaultCount('events');
    }
    $l['display_images'] = (bool) $l['display_images'];
    $l['display_address'] = (bool) $l['display_address'];
    $l['show_search'] = (bool) $l['show_search'];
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
      'facilities' => $l['facilities'],
      'display_images' => $l['display_images'],
      'show_search' => $l['show_search'],
      'show_count' => TRUE,
    ];
    if ($l['type'] === 'news') {
      // 1.6.0: 3 or 6 stories a page with a pager (Meck News Listing
      // per_page); tabs saved with 4, 9 or 10 keep their layout.
      $paged = in_array($l['count'], [3, 6, 9], TRUE);
      return [self::PLUGINS['news'], $common + [
        'news_categories' => $l['categories'],
        'layout' => $paged ? 'block_1' : self::NEWS_COUNTS[$l['count']],
        'per_page' => $paged ? $l['count'] : 0,
        'card_layout' => 'grid',
        'columns' => 3,
      ]];
    }
    return [self::PLUGINS['events'], $common + [
      'event_categories' => $l['categories'],
      'age_groups' => $l['age_groups'],
      'program_types' => $l['program_types'],
      'display_address' => $l['display_address'],
      'num_display' => $l['count'],
      'pagination' => 'none',
      'columns' => 3,
    ]];
  }

  /**
   * The listing type a shared Views listing shows, or '' (1.7.0).
   *
   * Shared listings look the same everywhere and ignore a tab's filters; the
   * form offers the tab's own listing instead.
   */
  public static function sharedType(string $ref): string {
    return match (TRUE) {
      str_starts_with($ref, 'views:news_listing:') => 'news',
      str_starts_with($ref, 'views:event_listing:') => 'events',
      default => '',
    };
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
    if ($l['facilities']) {
      $parts[] = count($l['facilities']) . ' ' . (count($l['facilities']) === 1 ? 'facility' : 'facilities');
    }
    $parts[] = $l['count'] . ($l['type'] === 'news' ? ' a page' : ' shown');
    return ($l['type'] === 'news' ? 'News' : 'Events') . ': ' . implode(', ', $parts);
  }

}
