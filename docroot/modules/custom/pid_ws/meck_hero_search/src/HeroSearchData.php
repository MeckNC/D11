<?php

declare(strict_types=1);

namespace Drupal\meck_hero_search;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\Heading;
use Drupal\meck_component_base\LinkField;

/**
 * Saved settings of a Hero search block: defaults, cleaning and links.
 *
 * The 'pills' list is written only by the block form. Suggestions live in
 * the site-wide suggestion store; on "Pick pills by hand" (the default) they
 * become pills only when an editor approves them. Since 1.2.0 an editor may
 * instead choose "Top N automatic" (pills_source 'auto') or sort the saved
 * pills "Most popular first" (pills_sort 'popular'); see HeroPills. Blocks
 * saved before 1.2.0 have neither key and read as 'manual' / 'manual'.
 */
final class HeroSearchData {

  /**
   * Most pills a block can show (Mike: 0-8).
   */
  public const MAX_PILLS = 8;

  /**
   * Default site search: the live mecknc.gov search.
   *
   * Verified Nov 16, 2026: views-exposed-form-search-page-1, input
   * name="keyword".
   */
  public const SEARCH_PATH = '/search';
  public const SEARCH_PARAM = 'keyword';

  /**
   * A query parameter name the search form may use.
   */
  public const PARAM_PATTERN = '/^[A-Za-z][A-Za-z0-9_\-]{0,63}$/';

  /**
   * Pill order: 'manual' (My order, default) or 'popular'.
   */
  public const SORTS = ['manual', 'popular'];

  /**
   * Pill source: 'manual' (pick by hand, default) or 'auto' (Top N).
   */
  public const SOURCES = ['manual', 'auto'];

  /**
   * Top N automatic: N is 4 to 12 (Mike, Nov 16, 2026), default 8.
   */
  public const AUTO_MIN = 4;
  public const AUTO_MAX = 12;
  public const AUTO_DEFAULT = 8;

  /**
   * Designs (1.6.0): 'photo' (new blocks) or 'classic'.
   *
   * Photo is the full-width photo, tint and wave. Classic is the flat
   * background of 1.0 to 1.5; blocks saved before 1.6.0 keep it (update
   * 10005) until an editor switches.
   */
  public const DESIGNS = ['photo', 'classic'];

  /**
   * Which part of the background photo stays in view when it is cropped.
   */
  public const FOCUS = ['center', 'left', 'right', 'top', 'bottom'];

  /**
   * A media UUID (the background photo is saved by UUID).
   */
  public const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

  /**
   * The defaults of a new block (the v16 mockup).
   */
  public static function defaults(): array {
    return [
      'heading' => 'How can we help you today?',
      'heading_level' => '1',
      // 1.13.0: heading styles ('' = same as the level, '1'-'6', 'hidden').
      'heading_display' => '',
      'intro' => 'Pay taxes, find records, get health and human services, enjoy parks and follow your County government, all in one place.',
      'search_label' => 'Search mecknc.gov',
      // 1.8.1: short enough to show whole on phones and tablets (#386).
      'search_placeholder' => 'Try “pay taxes”',
      'search_button' => 'Search',
      'search_path' => self::SEARCH_PATH,
      'search_param' => self::SEARCH_PARAM,
      'pills_heading' => 'Popular searches',
      'pills_heading_level' => '2',
      'pills_heading_display' => '',
      'pills' => [],
      'pills_sort' => 'manual',
      'pills_source' => 'manual',
      'auto_count' => (string) self::AUTO_DEFAULT,
      'range_days' => '',
      // 1.5.0: new blocks use the site-wide Meck Search capsules.
      'pills_site' => TRUE,
      // 1.6.0: the photo design (see DESIGNS).
      'design' => 'photo',
      'bg_media' => '',
      'bg_focus' => 'center',
      'wave' => TRUE,
      'card_enabled' => FALSE,
      'card_media' => '',
      'card_alt_mode' => 'media',
      'card_alt_text' => '',
      'card_tag' => 'Featured story',
      'card_heading' => '',
      'card_heading_level' => '2',
      'card_heading_display' => '',
      'card_body' => '',
      'card_button_text' => '',
      'card_button_link' => '',
      // 1.9.0: FALSE for the department home hero (no search box or pills).
      'show_search' => TRUE,
      // 1.10.0: up to two buttons under the intro (department home hero).
      'button1_text' => '',
      'button1_link' => '',
      'button2_text' => '',
      'button2_link' => '',
    ] + HeroColors::DEFAULTS + HeroColors::PHOTO_DEFAULTS;
  }

  /**
   * Cleans saved or submitted settings (never throws on old shapes).
   */
  public static function normalize(array $data): array {
    $d = static::defaults();
    $out = [];
    foreach ($d as $key => $default) {
      $value = $data[$key] ?? $default;
      if (is_bool($default)) {
        $out[$key] = (bool) $value;
      }
      elseif (is_array($default)) {
        $out[$key] = is_array($value) ? $value : [];
      }
      else {
        $out[$key] = is_scalar($value) ? trim((string) $value) : (string) $default;
      }
    }
    foreach (['heading_level', 'pills_heading_level', 'card_heading_level'] as $key) {
      if (!preg_match('/^[1-6]$/', $out[$key])) {
        $out[$key] = $d[$key];
      }
    }
    foreach (['heading_display', 'pills_heading_display', 'card_heading_display'] as $key) {
      if (!isset(static::displayOptions($key)[$out[$key]])) {
        $out[$key] = '';
      }
    }
    foreach (array_keys(HeroColors::DEFAULTS) as $key) {
      if ($out[$key] !== '' && !HeroColors::isRef($out[$key])) {
        $out[$key] = HeroColors::DEFAULTS[$key];
      }
    }
    foreach (HeroColors::PHOTO_DEFAULTS as $key => $default) {
      if (!HeroColors::isRef($out[$key])) {
        $out[$key] = $default;
      }
    }
    // Blocks saved before 1.6.0 have no design key: they stay classic.
    $out['design'] = array_key_exists('design', $data) && in_array($out['design'], self::DESIGNS, TRUE) ? $out['design'] : 'classic';
    $out['bg_media'] = preg_match(self::UUID_PATTERN, strtolower($out['bg_media'])) ? strtolower($out['bg_media']) : '';
    $out['bg_focus'] = in_array($out['bg_focus'], self::FOCUS, TRUE) ? $out['bg_focus'] : 'center';
    if ($out['pill_color'] === '') {
      $out['pill_color'] = HeroColors::DEFAULTS['pill_color'];
    }
    if ($out['button_color'] === '') {
      $out['button_color'] = HeroColors::DEFAULTS['button_color'];
    }
    if ($out['search_path'] === '') {
      $out['search_path'] = self::SEARCH_PATH;
    }
    if (!preg_match(self::PARAM_PATTERN, $out['search_param'])) {
      $out['search_param'] = self::SEARCH_PARAM;
    }
    $out['card_media'] = preg_match('/(\d+)$/', $out['card_media'], $m) ? $m[1] : '';
    $out['card_alt_mode'] = in_array($out['card_alt_mode'], ['media', 'custom'], TRUE) ? $out['card_alt_mode'] : 'media';
    $out['pills'] = static::cleanPills($out['pills']);
    $out['pills_sort'] = in_array($out['pills_sort'], self::SORTS, TRUE) ? $out['pills_sort'] : 'manual';
    $out['pills_source'] = in_array($out['pills_source'], self::SOURCES, TRUE) ? $out['pills_source'] : 'manual';
    $n = preg_match('/^\d{1,2}$/', $out['auto_count']) ? (int) $out['auto_count'] : self::AUTO_DEFAULT;
    $out['auto_count'] = (string) max(self::AUTO_MIN, min(self::AUTO_MAX, $n));
    // Empty = the site default range (Hero search suggestions page).
    $days = preg_match('/^\d{1,3}$/', $out['range_days']) ? (int) $out['range_days'] : 0;
    $out['range_days'] = $days >= 1 && $days <= 730 ? (string) $days : '';
    // Blocks saved before 1.5.0 have no pills_site: they keep their own pills.
    $out['pills_site'] = array_key_exists('pills_site', $data) ? (bool) $data['pills_site'] : FALSE;
    return $out;
  }

  /**
   * Pills: label + (term or link), in saved order, empty rows dropped, max 8.
   *
   * @return array<int, array{label: string, type: string, term: string, link: string}>
   *   Clean pills.
   */
  public static function cleanPills(array $pills): array {
    $rows = [];
    foreach (array_values($pills) as $i => $pill) {
      if (!is_array($pill)) {
        continue;
      }
      $label = trim((string) ($pill['label'] ?? ''));
      $term = trim((string) ($pill['term'] ?? ''));
      $link = trim((string) ($pill['link'] ?? ''));
      $type = ($pill['type'] ?? '') === 'link' ? 'link' : 'term';
      if ($label === '' && $term === '' && $link === '') {
        continue;
      }
      $rows[] = [
        'weight' => is_numeric($pill['weight'] ?? NULL) ? (int) $pill['weight'] : $i,
        'i' => $i,
        'pill' => [
          'label' => $label,
          'type' => $type,
          'term' => $type === 'term' ? $term : '',
          'link' => $type === 'link' ? $link : '',
        ],
      ];
    }
    usort($rows, static fn(array $a, array $b): int => [$a['weight'], $a['i']] <=> [$b['weight'], $b['i']]);
    return array_slice(array_column($rows, 'pill'), 0, self::MAX_PILLS);
  }

  /**
   * Problems with a pill row: field => message (empty when fine).
   */
  public static function pillErrors(array $pill): array {
    $errors = [];
    if ($pill['label'] === '') {
      $errors['label'] = new TranslatableMarkup('Popular searches: each pill needs its text.');
    }
    if ($pill['type'] === 'term' && $pill['term'] === '') {
      $errors['term'] = new TranslatableMarkup('Popular searches: "@label" needs a search term (or choose "Link" and add a link).', ['@label' => $pill['label']]);
    }
    if ($pill['type'] === 'link' && LinkField::safe($pill['link']) === NULL) {
      $errors['link'] = new TranslatableMarkup('Popular searches: "@label" needs a page or a full web address starting with https://.', ['@label' => $pill['label']]);
    }
    return $errors;
  }

  /**
   * A search path is a site path ("/search") or a full https:// address.
   */
  public static function searchPathOk(string $path): bool {
    if (preg_match('@^/(?!/)[^\s?#]*$@', $path)) {
      return TRUE;
    }
    return (bool) preg_match('@^https://[^\s?#/]+(/[^\s?#]*)?$@i', $path);
  }

  /**
   * The search results URL for a term: "/search?keyword=pay%20taxes".
   */
  public static function searchUrl(array $data, string $term): string {
    return $data['search_path'] . '?' . http_build_query([$data['search_param'] => $term], '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * The href of a pill (search URL, or the safe link), or NULL.
   */
  public static function pillHref(array $data, array $pill): ?string {
    if ($pill['type'] === 'link') {
      return LinkField::safe($pill['link']);
    }
    return $pill['term'] !== '' ? static::searchUrl($data, $pill['term']) : NULL;
  }

  /**
   * Heading style options of one heading (1.13.0).
   *
   * The main and Popular searches headings may be screen reader only; the
   * feature card heading may not.
   *
   * @param string $key
   *   The setting key: heading_display, pills_heading_display or
   *   card_heading_display.
   */
  public static function displayOptions(string $key = 'heading_display'): array {
    $options = Heading::displayOptions();
    if ($key === 'card_heading_display') {
      unset($options[Heading::HIDDEN]);
    }
    return $options;
  }

  /**
   * The class of a heading style: '', visually-hidden or meckco-heading-N.
   */
  public static function headingClass(string $display): string {
    if ($display === Heading::HIDDEN) {
      return 'visually-hidden';
    }
    return preg_match('/^[1-6]$/', $display) ? 'meckco-heading-' . $display : '';
  }

  /**
   * Heading-order warnings (not errors): a sub-heading above the main heading.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup[]
   *   Warnings for the editor.
   */
  public static function headingWarnings(array $data): array {
    $main = (int) $data['heading_level'];
    $out = [];
    $subs = [
      'pills_heading_level' => [
        'Popular searches heading',
        $data['pills_heading'] !== '' && ($data['pills'] !== [] || ($data['pills_source'] ?? '') === 'auto'),
      ],
    ];
    $subs['card_heading_level'] = [
      'Feature card heading',
      !empty($data['card_enabled']) && $data['card_heading'] !== '',
    ];
    foreach ($subs as $key => [$name, $shown]) {
      $level = (int) $data[$key];
      if ($shown && $level < $main) {
        $out[] = new TranslatableMarkup('Heading levels: the @name is H@sub, a higher level than the main heading (H@main). Screen reader users move through headings in order, so pick H@next or lower for it, or raise the main heading.', [
          '@name' => $name,
          '@sub' => $level,
          '@main' => $main,
          '@next' => min(6, $main + 1),
        ]);
      }
    }
    return $out;
  }

}
