<?php

declare(strict_types=1);

namespace Drupal\office_hours_card;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\ComponentColors;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_google_map\MapRenderer;

/**
 * Builds the office hours card render array.
 *
 * Nothing here depends on the current time: the open/closed badge, today's
 * row are worked out in the visitor's browser (see office-hours-card.js).
 * Closure dates are not listed on the card; they only feed the badge. The render is cached like any content, so it is
 * safe behind Drupal's page cache and Cloudflare.
 */
final class OfficeHoursCardRenderer {

  use HeadingSettingsTrait;

  /**
   * The time zone of the hours.
   */
  public const TZ = 'America/New_York';

  /**
   * Background setting => hex, for button contrast.
   */
  public const BACKGROUNDS = [
    '' => '#ffffff',
    'color-white' => '#ffffff',
    'color-faded-purple' => '#f5f5fa',
    'color-overlay-gray' => '#f5f5f6',
  ];

  /**
   * Builds the block.
   */
  public static function build(array $section, string $seed): array {
    $cacheability = new CacheableMetadata();
    $cacheability->addCacheTags(['config:system.theme']);
    $locs = array_values(array_filter($section['locations'] ?? [], static fn (array $l): bool => !OfficeHoursCardData::isEmptyItem('locations', $l)));
    if (!$locs) {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $variant = in_array($section['variant'], ['single', 'compact', 'grid'], TRUE) ? $section['variant'] : 'single';
    $heading = static::headingProps($section);
    $bg = static::BACKGROUNDS[$section['background']] ?? ComponentColors::hex((string) $section['background']) ?? '#ffffff';
    $id = Html::getUniqueId('ohc-' . substr(hash('sha256', $seed), 0, 8));

    $closures = [];
    foreach ($section['closures'] ?? [] as $c) {
      if (OfficeHoursCardData::isEmptyItem('closures', $c) || !static::isDate($c['start'])) {
        continue;
      }
      $closures[] = [
        'names' => static::names($c['locations']),
        's' => $c['start'],
        'e' => static::isDate($c['end']) && $c['end'] >= $c['start'] ? $c['end'] : $c['start'],
        'name' => $c['name'],
        'message' => $c['message'],
        'kind' => $c['kind'] === 'special' ? 'special' : 'holiday',
      ];
    }
    if (trim($section['hs_source']) !== '' && OfficeHoursCardHolidays::available()) {
      $hs = OfficeHoursCardHolidays::load($section['hs_source'], (int) $section['hs_service']);
      $cacheability->addCacheTags($hs['tags']);
      foreach ($hs['items'] as $h) {
        $closures[] = ['names' => [], 's' => $h['s'], 'e' => $h['e'], 'name' => $h['name'] ?: (string) new TranslatableMarkup('Holiday'), 'message' => $h['note'], 'kind' => 'holiday'];
      }
    }
    usort($closures, static fn (array $a, array $b): int => [$a['s'], $a['e']] <=> [$b['s'], $b['e']]);
    $seen = [];
    $closures = array_values(array_filter($closures, static function (array $c) use (&$seen): bool {
      $key = $c['s'] . '|' . $c['e'] . '|' . mb_strtolower($c['name']) . '|' . implode(',', $c['names']);
      if (isset($seen[$key])) {
        return FALSE;
      }
      return $seen[$key] = TRUE;
    }));

    $items = [];
    $towns = [];
    foreach ($locs as $i => $loc) {
      $items[] = static::location($loc, $i, $id, $closures, $section, $bg, $variant, $heading['sub_level']);
      if (trim($loc['town']) !== '') {
        $towns[mb_strtolower(trim($loc['town']))] = trim($loc['town']);
      }
    }
    natcasesort($towns);
    static::addMaps($items, $locs, $section, $variant, $cacheability);
    $full_url = OfficeHoursCardData::safeUrl($section['full_hours_url']);
    $title = $section['heading'];
    $build = [
      '#type' => 'component',
      '#component' => 'office_hours_card:office-hours-card',
      '#props' => [
        // 1.3.6: '' for the default bar color (same HTML as before).
        // CardBar color plus the theme-independent root picks (palette
        // background, heading highlight); '' for defaults.
        'bar_style' => implode('; ', array_filter([
          CardBar::style($section[CardBar::KEY] ?? ''),
          static::rootStyle($section),
        ])),
        'id' => $id,
        'title' => $title,
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'variant' => $variant,
        'background_class' => static::backgroundClass($section['background']),
        'locations' => $items,
        // One office whose name is the block heading: no second heading.
        'name_is_title' => count($items) === 1 && mb_strtolower(trim($title)) === mb_strtolower(trim($locs[0]['name'])),
        'towns' => array_values($towns),
        'show_filter' => $variant === 'grid' && !empty($section['show_filter']) && count($towns) > 1,
        'show_open_only' => $variant === 'grid' && !empty($section['show_open_only']),
        'full_hours' => $variant === 'compact' && $full_url !== NULL ? ['text' => $section['full_hours_text'] ?: (string) new TranslatableMarkup('See full hours'), 'url' => $full_url] : NULL,
        'soon' => (int) ($section['soon_minutes'] ?: 30),
        'labels' => [
          'open' => $section['label_open'] ?: (string) new TranslatableMarkup('Open now'),
          'soon' => $section['label_soon'] ?: (string) new TranslatableMarkup('Closing soon'),
          'closed' => $section['label_closed'] ?: (string) new TranslatableMarkup('Closed now'),
          'holiday' => $section['label_holiday'] ?: (string) new TranslatableMarkup('Closed today (holiday)'),
          'special' => $section['label_special'] ?: (string) new TranslatableMarkup('Closed today'),
        ],
      ],
      '#attached' => static::headingAttached(),
    ];
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'office_hours_card/button_fallback';
    }
    // Meck Buttons (meck_buttons): ButtonStyles gives the buttons
    // .meck-button classes; their styles come from that module's library.
    if (ButtonStyles::useMeckButtons()) {
      $build['#attached']['library'][] = 'meck_buttons/buttons';
    }
    $cacheability->applyTo($build);
    return $build;
  }

  /**
   * Template data for one location.
   */
  public static function location(array $loc, int $i, string $id, array $closures, array $section, string $bg, string $variant, string $sub_level): array {
    $week = OfficeHoursCardHours::week($loc);
    $name = mb_strtolower(trim($loc['name']));
    $mine = [];
    // Closures only drive the status badge ("Closed today"); they are not
    // listed on the card.
    foreach ($closures as $c) {
      if ($c['names'] && !in_array($name, $c['names'], TRUE)) {
        continue;
      }
      $mine[] = [$c['s'], $c['e'], $c['name'], $c['kind']];
    }
    $phone = trim($loc['phone']);
    $tty = trim($loc['tty']);
    $street = trim($loc['street']);
    $city = trim($loc['city']);
    $directions = static::directions($loc, $section);
    $details = NULL;
    $durl = OfficeHoursCardData::safeUrl($loc['details_url']);
    if ($durl !== NULL) {
      $b = ButtonStyles::build('secondary', $section['button_color'], 'ohc', '#ffffff');
      $details = ['text' => $section['details_text'] ?: (string) new TranslatableMarkup('Details'), 'url' => $durl, 'classes' => implode(' ', $b['classes']), 'style' => $b['style']];
    }
    $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\n\s*\n/', str_replace("\r\n", "\n", trim($loc['notes']))) ?: [])));
    return [
      'hid' => $id . '-l' . ($i + 1),
      'name' => $loc['name'],
      'town' => trim($loc['town']),
      'street' => $street,
      'city' => $city,
      'directions' => $directions,
      'phone' => $phone,
      'phone_href' => $phone !== '' ? static::telHref($phone) : '',
      'email' => trim($loc['email']),
      'tty' => $tty,
      'tty_href' => preg_match('/^\+?[0-9 ()\-.]{3,20}$/', $tty) ? static::telHref($tty) : '',
      // "711" alone gets a visible "(TTY / relay)"; "Dial 711 (NC Relay)" does not.
      'tty_suffix' => $tty !== '' && !preg_match('/tty|relay|tdd/i', $tty),
      'fax' => trim($loc['fax']),
      'notes' => $paragraphs,
      'url' => $durl ?? '',
      'details' => $details,
      'rows' => OfficeHoursCardHours::rows($week, !empty($section['group_days'])),
      'summary' => array_values(array_filter(OfficeHoursCardHours::rows($week, TRUE), static fn (array $r): bool => !$r['closed'])),
      'week' => (string) json_encode((object) $week),
      'closed_days' => (string) json_encode($mine),
    ];
  }

  /**
   * The Get directions button for one location, or NULL without an address.
   *
   * Default: Google Maps directions to the Map address, else the street
   * address and city (Maps URLs, no API key). A custom Directions link
   * replaces it. Links to other sites open in a new tab and say so to screen
   * readers; the component adds no external-link icon of its own.
   *
   * @see https://developers.google.com/maps/documentation/urls/get-started
   */
  public static function directions(array $loc, array $section): ?array {
    $name = trim((string) $loc['name']);
    $url = OfficeHoursCardData::safeUrl((string) ($loc['map_url'] ?? ''));
    if ($url === NULL) {
      $place = static::mapPlace($loc);
      if ($place === '') {
        return NULL;
      }
      $url = static::directionsUrl($place);
    }
    $new_tab = (bool) preg_match('#^https?://#i', $url);
    $b = ButtonStyles::build('primary', $section['button_color'], 'ohc', '#ffffff');
    return [
      'text' => $section['directions_text'] ?: (string) new TranslatableMarkup('Get directions'),
      'url' => $url,
      'new_tab' => $new_tab,
      'sr' => $new_tab
        ? (string) new TranslatableMarkup('to @name (opens in a new tab)', ['@name' => $name])
        : (string) new TranslatableMarkup('to @name', ['@name' => $name]),
      'classes' => implode(' ', $b['classes']),
      'style' => $b['style'],
    ];
  }

  /**
   * A Google Maps directions link (Maps URLs: no API key needed).
   */
  public static function directionsUrl(string $destination): string {
    return 'https://www.google.com/maps/dir/?' . http_build_query(['api' => '1', 'destination' => $destination], '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Adds map data to each location.
   *
   * Maps show only in the Single card and Compact sidebar layouts. The
   * Multi-location grid keeps its Get directions links, so a page with many
   * offices does not load many maps.
   */
  public static function addMaps(array &$items, array $locs, array $section, string $variant, CacheableMetadata $cacheability): void {
    $type = $section['map_type'] ?? 'none';
    if (!OfficeHoursCardSpec::mapShown($section + ['variant' => $variant])) {
      return;
    }
    $key = '';
    $langcode = '';
    $load = NULL;
    if ($type === 'google') {
      $cacheability->addCacheTags(['config:responsive_google_map.settings', 'config:core.extension']);
      $cacheability->addCacheContexts(['languages:language_interface']);
      $key = static::apiKey();
      $langcode = \Drupal::languageManager()->getCurrentLanguage()->getId();
      // "Primary" is the theme's usa-button--secondary (solid) style.
      $load = ButtonStyles::build('primary', $section['button_color'], 'ohc', '#ffffff');
    }
    foreach ($locs as $i => $loc) {
      $item = &$items[$i];
      $item['map'] = NULL;
      $item['map_description'] = trim((string) ($loc['map_description'] ?? ''));
      $name = trim((string) $loc['name']);
      if ($type === 'google') {
        $place = static::mapPlace($loc);
        if ($place === '') {
          continue;
        }
        $item['map'] = [
          'type' => 'google',
          'src' => static::embedUrl($place, (string) ($section['map_zoom'] ?? ''), $langcode, $key),
          'title' => static::mapTitle($name),
          'click_to_load' => !empty($section['map_click_to_load']),
          'load_classes' => implode(' ', $load['classes']),
          'load_style' => $load['style'],
        ];
      }
      else {
        $image = OfficeHoursCardMedia::image((string) ($loc['map_image'] ?? ''), $cacheability, 'wide');
        if ($image === NULL) {
          continue;
        }
        // 1.3.2: the shared "Alternative text" choice. The Skip map link
        // still names the map when the image is decorative.
        $image['alt'] = AltText::resolve((string) ($loc['map_alt'] ?? 'media'), (string) ($loc['map_alt_text'] ?? ''), AltText::mediaAlt(AltText::loadMedia((string) ($loc['map_image'] ?? ''))), (string) $image['alt']);
        $item['map'] = [
          'type' => 'image',
          'image' => $image,
          'title' => $image['alt'] !== '' ? $image['alt'] : (string) new TranslatableMarkup('Map of @name', ['@name' => $name]),
        ];
      }
    }
    unset($item);
  }

  /**
   * The place to map: the Map address, else the street address and city.
   */
  public static function mapPlace(array $loc): string {
    $address = trim((string) ($loc['map_address'] ?? ''));
    if ($address !== '') {
      return $address;
    }
    return trim(trim((string) ($loc['street'] ?? '')) . ', ' . trim((string) ($loc['city'] ?? '')), ', ');
  }

  /**
   * The accessible name of a Google map (iframe title).
   */
  public static function mapTitle(string $name): string {
    return $name !== ''
      ? (string) new TranslatableMarkup('Google map of @name', ['@name' => $name])
      : (string) new TranslatableMarkup('Google map');
  }

  /**
   * The Maps Embed API key from Responsive Google Map, or ''.
   *
   * A soft reuse: the module is not a dependency. The key only ever goes
   * into the iframe src; it is never logged or shown in the form.
   */
  public static function apiKey(): string {
    if (!\Drupal::moduleHandler()->moduleExists('responsive_google_map')) {
      return '';
    }
    // The same key as the Google Map block (settings.php, then Meck Keys,
    // then the old stored setting), not only the stored setting.
    $key = class_exists(MapRenderer::class) ? MapRenderer::apiKey() : (string) \Drupal::config('responsive_google_map.settings')->get('api_key');
    $key = trim($key);
    return preg_match('/^[A-Za-z0-9_\-]{20,100}$/', $key) ? $key : '';
  }

  /**
   * The Google map embed URL for a place.
   *
   * With an API key: the Maps Embed API place mode (no charge from Google).
   * Without one: the keyless "output=embed" map, which Google does not
   * document and may change.
   *
   * @see https://developers.google.com/maps/documentation/embed/embedding-map
   */
  public static function embedUrl(string $place, string $zoom, string $langcode, string $key = ''): string {
    $zoom = preg_match('/^\d{1,2}$/', $zoom) && (int) $zoom <= 21 ? $zoom : '';
    if ($key !== '') {
      $query = array_filter(['key' => $key, 'q' => $place, 'zoom' => $zoom, 'maptype' => 'roadmap', 'language' => $langcode], 'strlen');
      return 'https://www.google.com/maps/embed/v1/place?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    $query = array_filter(['q' => $place, 'z' => $zoom, 'hl' => $langcode, 'output' => 'embed'], 'strlen');
    return 'https://www.google.com/maps?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * A tel: link for a phone number; "x123" or "ext. 123" dials after a pause.
   */
  public static function telHref(string $phone): string {
    $parts = preg_split('/\s*(?:x|ext\.?|extension)\s*/i', $phone, 2) ?: [$phone];
    $main = (string) preg_replace('/[^0-9+]/', '', $parts[0]);
    if (strlen($main) === 10 && $main[0] !== '+') {
      $main = '+1' . $main;
    }
    $ext = isset($parts[1]) ? (string) preg_replace('/\D/', '', $parts[1]) : '';
    return 'tel:' . $main . ($ext !== '' ? ',' . $ext : '');
  }

  /**
   * Location names typed in a closure, lower case.
   *
   * @return string[]
   *   Names.
   */
  public static function names(string $text): array {
    return array_values(array_filter(array_map(static fn (string $n): string => mb_strtolower(trim($n)), explode(',', $text)), static fn (string $n): bool => $n !== ''));
  }

  /**
   * Whether a value is a Y-m-d date.
   */
  public static function isDate(string $v): bool {
    $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    return $d !== FALSE && $d->format('Y-m-d') === $v;
  }

  /**
   * Formats a Y-m-d date with translated names.
   */
  public static function format(string $ymd, string $format): string {
    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, new \DateTimeZone(static::TZ));
    if (!$date) {
      return $ymd;
    }
    return \Drupal::service('date.formatter')->format($date->getTimestamp(), 'custom', $format, static::TZ);
  }

}
