<?php

declare(strict_types=1);

namespace Drupal\meck_hero;

use Drupal\Component\Serialization\Yaml;

/**
 * What the meck theme provides: hero styles and Font Awesome.
 */
final class MeckHeroTheme {

  /**
   * Whether the active theme is meck or a meck sub-theme.
   *
   * The meck theme styles usa-hero, meckco-hero__callout, the meckco-heading
   * classes and the USWDS buttons; other themes get css/hero-fallback.css.
   */
  public static function activeIsMeck(): bool {
    if (!\Drupal::hasContainer()) {
      return FALSE;
    }
    $theme = \Drupal::theme()->getActiveTheme();
    $names = array_merge([$theme->getName()], array_keys($theme->getBaseThemeExtensions()));
    return in_array('meck', $names, TRUE);
  }

  /**
   * Whether the meck theme and its icon-fa library are installed.
   */
  public static function fontAwesomeExists(): bool {
    static $exists = NULL;
    if ($exists !== NULL) {
      return $exists;
    }
    $exists = FALSE;
    if (!\Drupal::hasContainer()) {
      return $exists;
    }
    try {
      if (!\Drupal::service('theme_handler')->themeExists('meck')) {
        return $exists;
      }
      $file = \Drupal::service('extension.list.theme')->getPath('meck') . '/meck.libraries.yml';
      if (is_file($file)) {
        $libraries = Yaml::decode((string) file_get_contents($file));
        $exists = is_array($libraries) && isset($libraries['icon-fa']);
      }
    }
    catch (\Throwable) {
      $exists = FALSE;
    }
    return $exists;
  }

}
