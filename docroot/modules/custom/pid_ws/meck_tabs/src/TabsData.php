<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\meck_component_base\Heading;

/**
 * Meck Tabbed block data: defaults, normalizing and plain structure rules.
 */
final class TabsData {

  /**
   * Tabs per section.
   */
  public const MIN_TABS = 1;
  public const MAX_TABS = 6;

  /**
   * Existing components per tab.
   */
  public const MAX_ITEMS = 4;

  /**
   * Phone layouts.
   */
  public const PHONE_MODES = ['swipe', 'stack'];

  /**
   * A tab link name for ?tab= (lower case letters, digits, hyphens).
   */
  public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

  /**
   * Default block data.
   */
  public static function defaults(): array {
    return [
      'heading' => '',
      'heading_level' => '2',
      // 1.4.0: heading style: '' (same as the level), '1'-'6' or 'hidden'.
      'heading_display' => '',
      'intro' => '',
      'tabs' => [],
      'default_tab' => '',
      'phone_mode' => 'swipe',
      // 1.2.0: the accent saved before update 10102 changed it ('' = none).
      'accent_color_legacy' => '',
    ] + TabsColors::DEFAULTS;
  }

  /**
   * An empty tab.
   */
  public static function emptyTab(): array {
    return [
      'label' => '',
      'slug' => '',
      'icon' => '',
      'icon_style' => 'solid',
      'icon_legacy' => '',
      'intro' => '',
      'view_all_text' => '',
      'view_all_link' => '',
      'items' => [],
      // 1.2.0: per-tab color (palette ref, '' = use the component accent).
      'color' => '',
      // 1.5.0: the tab's own News or Events listing (TabsListing).
      'listing' => TabsListing::empty(),
    ];
  }

  /**
   * A link name from a label ("Get Help" -> "get-help").
   */
  public static function slugify(string $label): string {
    $s = strtolower(trim($label));
    $s = (string) preg_replace('/&/', ' and ', $s);
    $s = (string) preg_replace('/[^a-z0-9]+/', '-', $s);
    $s = trim($s, '-');
    return substr($s, 0, 40) !== '' ? rtrim(substr($s, 0, 40), '-') : 'tab';
  }

  /**
   * Normalized data: known keys, valid enums, tabs with a label, unique slugs.
   */
  public static function normalize(array $data): array {
    $d = array_intersect_key($data, static::defaults()) + static::defaults();
    foreach (['heading', 'intro', 'default_tab', 'accent_color_legacy'] as $k) {
      $d[$k] = trim((string) $d[$k]);
    }
    $d['heading_level'] = in_array((string) $d['heading_level'], ['1', '2', '3', '4', '5', '6'], TRUE) ? (string) $d['heading_level'] : '2';
    $d['heading_display'] = is_scalar($d['heading_display']) && isset(Heading::displayOptions()[(string) $d['heading_display']]) ? (string) $d['heading_display'] : '';
    $d['phone_mode'] = in_array($d['phone_mode'], self::PHONE_MODES, TRUE) ? $d['phone_mode'] : 'swipe';
    foreach (array_keys(TabsColors::DEFAULTS) as $k) {
      $d[$k] = TabsColors::isRef($d[$k]) ? (string) $d[$k] : TabsColors::DEFAULTS[$k];
    }
    $tabs = [];
    $seen = [];
    foreach (array_values((array) $d['tabs']) as $tab) {
      if (!is_array($tab)) {
        continue;
      }
      $t = array_intersect_key(TabsIcons::upgradeTab($tab), static::emptyTab()) + static::emptyTab();
      foreach (['label', 'slug', 'icon', 'intro', 'view_all_text', 'view_all_link'] as $k) {
        $t[$k] = trim((string) $t[$k]);
      }
      if ($t['label'] === '') {
        continue;
      }
      $t['icon'] = TabsIcons::isValidName($t['icon']) ? $t['icon'] : '';
      $t['icon_style'] = TabsIcons::style((string) $t['icon_style']);
      $t['icon_legacy'] = trim((string) $t['icon_legacy']);
      // 1.2.0: tabs saved before 1.2.0 have no color: '' = component accent.
      $t['color'] = TabsColors::isRef(trim((string) $t['color'])) ? trim((string) $t['color']) : '';
      $slug = preg_match(self::SLUG_PATTERN, $t['slug']) ? $t['slug'] : static::slugify($t['label']);
      $base = $slug;
      for ($n = 2; isset($seen[$slug]); $n++) {
        $slug = $base . '-' . $n;
      }
      $seen[$slug] = TRUE;
      $t['slug'] = $slug;
      $items = [];
      foreach ((array) $t['items'] as $ref) {
        $ref = trim((string) $ref);
        if ($ref !== '' && TabsContent::isRef($ref) && !in_array($ref, $items, TRUE)) {
          $items[] = $ref;
        }
      }
      $t['items'] = array_slice($items, 0, self::MAX_ITEMS);
      // 1.5.0: tabs saved before 1.5.0 have no listing.
      $t['listing'] = TabsListing::normalize($t['listing']);
      $tabs[] = $t;
      if (count($tabs) === self::MAX_TABS) {
        break;
      }
    }
    $d['tabs'] = $tabs;
    if (!isset($seen[$d['default_tab']])) {
      $d['default_tab'] = $tabs[0]['slug'] ?? '';
    }
    return $d;
  }

  /**
   * The open tab: ?tab=<slug> when it names a tab, else the default.
   */
  public static function openSlug(array $data, ?string $requested): string {
    foreach ($data['tabs'] as $tab) {
      if ($requested !== NULL && $requested !== '' && $tab['slug'] === strtolower(trim($requested))) {
        return $tab['slug'];
      }
    }
    return $data['default_tab'];
  }

}
