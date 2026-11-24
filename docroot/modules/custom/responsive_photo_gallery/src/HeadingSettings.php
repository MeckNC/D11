<?php

declare(strict_types=1);

namespace Drupal\responsive_photo_gallery;

use Drupal\meck_component_base\HeadingSettingsTrait;

/**
 * Static access to the heading settings helpers for services and hooks.
 *
 * @see \Drupal\responsive_photo_gallery\HeadingSettingsTrait
 */
final class HeadingSettings {

  use HeadingSettingsTrait;

  /**
   * Whether the active theme is (or is based on) the meck theme.
   */
  public static function themeIsMeck(): bool {
    return static::themeHasMeckStyles();
  }

}
