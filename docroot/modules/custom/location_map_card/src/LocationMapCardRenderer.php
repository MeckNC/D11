<?php

declare(strict_types=1);

namespace Drupal\location_map_card;

use Drupal\Component\Utility\Html;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\meck_component_base\AltText;
use Drupal\meck_component_base\HeadingSettingsTrait;
use Drupal\responsive_google_map\MapRenderer;

/**
 * Builds the location and map card render array.
 */
final class LocationMapCardRenderer {

  use HeadingSettingsTrait;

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
    $street = trim((string) $section['street']);
    $city = trim((string) $section['city']);
    if ($street === '' && $city === '') {
      $build = [];
      $cacheability->applyTo($build);
      return $build;
    }
    $heading = static::headingProps($section);
    $title = trim((string) $section['heading']);
    $name = static::placeName($section);
    $address = implode(', ', array_filter([$street, $city]));
    // The card itself is white; the directions button sits on white.
    $primary = ButtonStyles::build('primary', $section['button_color'], 'lmc', '#ffffff');
    $new_tab = !empty($section['directions_new_tab']);
    $destination = trim((string) $section['destination']);
    $buttons = [[
      'text' => $section['directions_text'] ?: (string) new TranslatableMarkup('Get directions'),
      'url' => static::directionsUrl($destination ?: $address),
      'classes' => implode(' ', $primary['classes']),
      'style' => $primary['style'],
      'new_tab' => $new_tab,
      'sr' => $new_tab
        ? (string) new TranslatableMarkup('to @name (opens in a new tab)', ['@name' => $name])
        : (string) new TranslatableMarkup('to @name on Google Maps', ['@name' => $name]),
    ]];

    // The map: Embedded Google map, Map image or None.
    $map = NULL;
    $gmap = NULL;
    $type = (string) $section['map_type'];
    if ($type === 'image' && $section['map_image'] !== '') {
      // The shared "Alternative text" choice; '' for decorative. 1.2.5: no
      // "Map of NAME" fallback; with no DAM description the alt stays empty
      // (the block form requires alt text or Decorative).
      $media_alt = AltText::mediaAlt(AltText::loadMedia((string) $section['map_image']));
      $alt = AltText::resolve((string) $section['map_alt'], (string) ($section['map_alt_text'] ?? ''), $media_alt);
      $map = LocationMapCardMedia::image((string) $section['map_image'], $cacheability, 'wide');
      if ($map !== NULL) {
        $map['alt'] = $alt;
      }
    }
    elseif ($type === 'google') {
      $where = $section['map_from'] === 'destination' && $destination !== '' ? $destination : $address;
      $langcode = \Drupal::languageManager()->getCurrentLanguage()->getId();
      $cacheability->addCacheContexts(['languages:language_interface']);
      $cacheability->addCacheTags(['config:responsive_google_map.settings', 'config:core.extension']);
      $load = ButtonStyles::build('primary', $section['button_color'], 'lmc', '#f0f0f0');
      $gmap = [
        'src' => static::embedUrl($where, (string) $section['map_zoom'], $langcode, static::apiKey()),
        'title' => static::mapTitle($name),
        'click_to_load' => !empty($section['map_click_to_load']),
        'button_classes' => implode(' ', $load['classes']),
        'button_style' => $load['style'],
      ];
    }

    // Hours and Contact.
    $hours = LocationMapCardHours::rows($section['hours'] ?? []);
    $hours_more = LocationMapCardData::safeUrl((string) $section['hours_more_url']);
    $contact_url = LocationMapCardData::safeUrl((string) $section['contact_more_url']);
    $contact_text = trim((string) $section['contact_more_text']);
    $contact_more = $contact_url !== NULL && $contact_text !== '' ? ['url' => $contact_url, 'text' => $contact_text] : NULL;

    $routes = array_values(array_filter(array_map('trim', explode(',', (string) $section['routes'])), static fn (string $r): bool => $r !== ''));
    $link_url = LocationMapCardData::safeUrl((string) $section['transit_link_url']);
    $transit_link = $link_url !== NULL && trim((string) $section['transit_link_text']) !== '' ? ['url' => $link_url, 'text' => $section['transit_link_text']] : NULL;
    $phone = trim((string) ($section['phone'] ?? ''));
    $email = trim((string) ($section['email'] ?? ''));
    $phone = $phone !== '' && PhoneNumber::isValid($phone) ? PhoneNumber::link($phone) : NULL;
    $email = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    $build = [
      '#type' => 'component',
      '#component' => 'location_map_card:location-map-card',
      '#props' => [
        'id' => Html::getUniqueId('lmc-' . substr(hash('sha256', $seed), 0, 8)),
        'title' => $title,
        'title_level' => $heading['level'],
        'heading_classes' => $heading['classes'],
        'sub_level' => $heading['sub_level'],
        'intro' => $section['intro'],
        'background_class' => static::backgroundClass($section['background']),
        // Theme-independent root picks (palette background, heading
        // highlight): inline --meck-block-* only, '' for defaults.
        'block_style' => static::rootStyle($section),
        'layout' => $map || $gmap ? ($section['layout'] === 'top' ? 'top' : 'left') : 'none',
        'name' => $name,
        'street' => $street,
        'city' => $city,
        'phone' => $phone,
        'email' => $email,
        'map' => $map,
        'gmap' => $gmap,
        'hours' => $hours,
        'hours_notes' => static::lines((string) $section['hours_notes']),
        'hours_more' => $hours_more ?? '',
        'contact_more' => $contact_more,
        'map_description' => trim((string) $section['map_description']),
        'buttons' => $buttons,
        'parking' => static::lines((string) $section['parking']),
        'routes' => $routes,
        'transit' => static::lines((string) $section['transit']),
        'transit_link' => $transit_link,
        'accessibility' => static::lines((string) $section['accessibility']),
      ],
      '#attached' => static::headingAttached(),
    ];
    if ($gmap) {
      $build['#attached']['library'][] = 'location_map_card/map';
    }
    if (!ButtonStyles::themeHasMeckButtons()) {
      $build['#attached']['library'][] = 'location_map_card/button_fallback';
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
   * The place name: Location name, else the title, else the address.
   */
  public static function placeName(array $section): string {
    $address = implode(', ', array_filter([trim((string) ($section['street'] ?? '')), trim((string) ($section['city'] ?? ''))]));
    return trim((string) ($section['name'] ?? '')) ?: (trim((string) ($section['heading'] ?? '')) ?: $address);
  }

  /**
   * The map's accessible name: "Google map of NAME".
   */
  public static function mapTitle(string $name): string {
    return $name === ''
      ? (string) new TranslatableMarkup('Google map')
      : (string) new TranslatableMarkup('Google map of @name', ['@name' => $name]);
  }

  /**
   * The Maps Embed API key of Responsive Google Map, if it is enabled.
   *
   * A soft reuse: no dependency on responsive_google_map. Reads its
   * configuration (settings.php overrides apply) only when the module is
   * enabled, and returns '' when there is no usable key. The key is only
   * ever placed in the embed URL; it is never logged or shown to editors.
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
   * A Google Maps directions link (Maps URLs: no API key needed).
   *
   * @see https://developers.google.com/maps/documentation/urls/get-started
   */
  public static function directionsUrl(string $destination): string {
    return 'https://www.google.com/maps/dir/?' . http_build_query(['api' => '1', 'destination' => $destination], '', '&', PHP_QUERY_RFC3986);
  }

  /**
   * Splits a textarea into list items: one per line, leading bullets removed.
   *
   * @return string[]
   *   Items.
   */
  public static function lines(string $text): array {
    $out = [];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
      $line = trim((string) preg_replace('/^\s*(?:[-*\x{2022}\x{2013}]\s+)/u', '', $line));
      if ($line !== '') {
        $out[] = $line;
      }
    }
    return $out;
  }

}
