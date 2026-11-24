<?php

declare(strict_types=1);

namespace Drupal\faq_list;

use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Render\Markup;

/**
 * Icons: the meck theme's Font Awesome (icon-fa), with SVG fallbacks.
 *
 * Markup is the theme's icon-fa atom:
 * <i class="meckco-fa-icon fa-solid fa-trophy" aria-hidden="true"></i>.
 * The library faq_list/fontawesome depends on meck/icon-fa;
 * faq_list_library_info_alter() drops that dependency when the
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
    'link' => ['link', 'M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z'],
    'check' => ['check', 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z'],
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
    $class = trim('faq-ico faq-ico--' . $key . ' ' . preg_replace('/[^a-z0-9 _-]/', '', $class));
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
    return self::themeLibraryExists() ? ['faq_list/fontawesome'] : [];
  }

}
