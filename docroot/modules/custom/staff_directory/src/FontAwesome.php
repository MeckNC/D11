<?php

declare(strict_types=1);

namespace Drupal\staff_directory;

use Drupal\Component\Serialization\Yaml;

/**
 * Font Awesome from the meck theme's icon-fa library (1.1.8).
 *
 * meck/icon-fa loads Font Awesome Pro with the SVG+JS method and registers
 * the free brands set (fab), so <span class="fa-brands fa-linkedin"> becomes
 * an inline <svg> that keeps the span's classes and uses currentColor.
 */
final class FontAwesome {

  /**
   * The theme that provides Font Awesome.
   */
  public const THEME = 'meck';

  /**
   * The library name in the theme.
   */
  public const LIBRARY = 'icon-fa';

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

}
