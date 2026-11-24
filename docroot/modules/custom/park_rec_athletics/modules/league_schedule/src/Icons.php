<?php

declare(strict_types=1);

namespace Drupal\league_schedule;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Render\Markup;

/**
 * Icons: the meck theme's Font Awesome (icon-fa), with SVG fallbacks.
 *
 * Markup is the theme's icon-fa atom:
 * <i class="meckco-fa-icon fa-solid fa-trophy" aria-hidden="true"></i>.
 * The library league_schedule/fontawesome depends on meck/icon-fa;
 * league_schedule_library_info_alter() drops that dependency when the
 * theme or the library is missing, and these built-in SVGs are printed
 * instead. All icons are decorative (aria-hidden); meaning is always in
 * text next to them.
 */
final class Icons {

  public const THEME = 'meck';
  public const LIBRARY = 'icon-fa';

  /**
   * Icon key => [Font Awesome name, SVG path].
   */
  public const ICONS = [
    'check' => ['check', 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z'],
    'trophy' => [
      'trophy',
      'M19 5h-2V3H7v2H5c-1.1 0-2 .9-2 2v1c0 2.55 1.92 4.63 4.39 4.94A5.01 5.01 0 0 0 11 15.9V19H7v2h10v-2h-4v-3.1a5.01 5.01 0 0 0 3.61-2.96C19.08 12.63 21 10.55 21 8V7c0-1.1-.9-2-2-2zM5 8V7h2v3.82C5.84 10.4 5 9.3 5 8zm14 0c0 1.3-.84 2.4-2 2.82V7h2v1z',
    ],
    'play' => ['play', 'M8 5v14l11-7z'],
    'calendar' => [
      'calendar-days',
      'M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10z',
    ],
    'clock' => [
      'clock',
      'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm.5-13H11v6l5.2 3.2.8-1.3-4.5-2.7V7z',
    ],
    'court' => ['table-cells-large', 'M3 3h18v18H3V3zm2 2v6h6V5H5zm8 0v6h6V5h-6zm-8 8v6h6v-6H5zm8 0v6h6v-6h-6z'],
    'location' => [
      'location-dot',
      'M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z',
    ],
    'chevron' => ['chevron-down', 'M7.4 8.6 12 13.2l4.6-4.6L18 10l-6 6-6-6z'],
    'pen' => [
      'pen',
      'M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z',
    ],
    'filter' => ['filter', 'M3 5h18l-7 8v6l-4 2v-8L3 5z'],
    'list' => ['list', 'M3 5h2v2H3V5zm4 0h14v2H7V5zM3 11h2v2H3v-2zm4 0h14v2H7v-2zm-4 6h2v2H3v-2zm4 0h14v2H7v-2z'],
    'warning' => ['triangle-exclamation', 'M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z'],
  ];

  /**
   * Whether the meck theme and its icon-fa library are installed.
   */
  public static function themeLibraryExists(): bool {
    static $exists = NULL;
    if ($exists !== NULL) {
      return $exists;
    }
    $exists = FALSE;
    if (!\Drupal::hasContainer()) {
      return $exists;
    }
    try {
      if (!\Drupal::service('theme_handler')->themeExists(self::THEME)) {
        return $exists;
      }
      $file = \Drupal::service('extension.list.theme')->getPath(self::THEME) . '/' . self::THEME . '.libraries.yml';
      if (is_file($file)) {
        $libraries = Yaml::decode((string) file_get_contents($file));
        $exists = is_array($libraries) && isset($libraries[self::LIBRARY]);
      }
    }
    catch (\Throwable) {
      $exists = FALSE;
    }
    return $exists;
  }

  /**
   * One decorative icon as safe markup (fixed strings, no user data).
   */
  public static function markup(string $key, string $class = ''): Markup {
    [$fa, $path] = self::ICONS[$key] ?? self::ICONS['check'];
    $class = trim('ls-ico ls-ico--' . $key . ' ' . preg_replace('/[^a-z0-9 _-]/', '', $class));
    if (self::themeLibraryExists()) {
      return Markup::create('<i class="meckco-fa-icon fa-solid fa-' . $fa . ' ' . $class . '" aria-hidden="true"></i>');
    }
    return Markup::create('<svg class="' . $class . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>');
  }

  /**
   * All icons as safe markup, keyed by icon key.
   *
   * @return array<string, \Drupal\Core\Render\Markup>
   *   Icons.
   */
  public static function all(): array {
    $out = [];
    foreach (array_keys(self::ICONS) as $key) {
      $out[$key] = self::markup($key);
    }
    return $out;
  }

  /**
   * Libraries to attach for icons.
   *
   * @return string[]
   *   Library names.
   */
  public static function libraries(): array {
    return self::themeLibraryExists() ? ['league_schedule/fontawesome'] : [];
  }

}
