<?php

declare(strict_types=1);

namespace Drupal\meck_hero;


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
   * Whether Meck Font Awesome (meck_fontawesome) is installed.
   *
   * 1.0.3: the icons come from Meck Font Awesome, not the old meck theme's
   * icon-fa library, so the old theme can be retired. Without the module the
   * form uses the same icons as inline SVG.
   */
  public static function fontAwesomeExists(): bool {
    return \Drupal::hasContainer() && \Drupal::moduleHandler()->moduleExists('meck_fontawesome');
  }

}
