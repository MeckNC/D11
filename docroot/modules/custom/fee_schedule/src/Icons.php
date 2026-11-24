<?php

declare(strict_types=1);

namespace Drupal\fee_schedule;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Render\Markup;

/**
 * Icons: the meck theme's Font Awesome (icon-fa), with SVG fallbacks.
 *
 * Markup is the theme's icon-fa atom:
 * <i class="meckco-fa-icon fa-solid fa-trophy" aria-hidden="true"></i>.
 * The library fee_schedule/fontawesome depends on meck/icon-fa;
 * fee_schedule_library_info_alter() drops that dependency when the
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
    'sort' => ['sort', 'M12 3 6.5 9.5h11L12 3zm0 18 5.5-6.5h-11L12 21z'],
    'sort-up' => ['sort-up', 'M12 4 6 11h12L12 4z'],
    'sort-down' => ['sort-down', 'M12 20l6-7H6l6 7z'],
    'print' => ['print', 'M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z'],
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
    [$fa, $path] = self::ICONS[$key] ?? self::ICONS[array_key_first(self::ICONS)];
    $class = trim('fee-ico fee-ico--' . $key . ' ' . preg_replace('/[^a-z0-9 _-]/', '', $class));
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
    return self::themeLibraryExists() ? ['fee_schedule/fontawesome'] : [];
  }

}
