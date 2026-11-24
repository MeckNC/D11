<?php

declare(strict_types=1);

namespace Drupal\meck_icon_card;

use Drupal\meck_fontawesome\Icon;

/**
 * Font Awesome icons through meck_fontawesome (1.1.0).
 *
 * 1.0.0 printed <i class="meckco-fa-icon fa-{style} fa-{icon}"> for the
 * theme's icon-fa kit. 1.1.0 draws the icon with the self-hosted webfont of
 * meck_fontawesome (no kit, no CDN, no key) and the block form uses its
 * visual picker. Saved values did not change shape: icon name + style.
 */
final class FontAwesome {

  /**
   * The 1.0.0 style list, kept so saved 1.0.0 values read the same.
   */
  public const STYLES = [
    'solid' => 'Solid',
    'regular' => 'Regular',
    'light' => 'Light',
    'thin' => 'Thin',
    'duotone' => 'Duotone',
    'brands' => 'Brands',
  ];

  /**
   * Class tokens in pasted markup that are styles or sizes, never names.
   */
  public const NOT_ICONS = [
    'fas', 'far', 'fal', 'fat', 'fad', 'fab', 'fa', 'sharp', 'fw', 'lg', 'xl', '2x', 'classic',
  ];

  /**
   * Whether meck_fontawesome is on (it is after update 10101).
   */
  public static function available(): bool {
    return \Drupal::hasContainer() && \Drupal::getContainer()->has('module_handler') && \Drupal::moduleHandler()->moduleExists('meck_fontawesome');
  }

  /**
   * Cleans a typed or saved icon name ("fa-briefcase" -> "briefcase").
   */
  public static function cleanName(string $name): string {
    $name = strtolower(trim($name));
    if ($name === '') {
      return '';
    }
    if (preg_match('/class\s*=\s*["\']([^"\']*)["\']/', $name, $m)) {
      $name = trim($m[1]);
    }
    $tokens = preg_split('/\s+/', $name) ?: [];
    if (count($tokens) > 1 && str_contains($name, 'fa-')) {
      $skip = array_merge(array_keys(self::STYLES), self::NOT_ICONS);
      $icon = '';
      foreach ($tokens as $token) {
        if (str_starts_with($token, 'fa-') && !in_array(substr($token, 3), $skip, TRUE)) {
          $icon = substr($token, 3);
        }
      }
      $name = $icon !== '' ? $icon : $name;
    }
    return preg_replace('/^fa-/', '', $name) ?? $name;
  }

  /**
   * Whether an icon name has the Font Awesome format.
   */
  public static function isValidName(string $name): bool {
    return strlen($name) <= 60 && (bool) preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name);
  }

  /**
   * A saved style key, or 'solid'.
   *
   * Known Font Awesome style keys, or one the shipped files have.
   */
  public static function style(string $style): string {
    if (preg_match('/^(((sharp-duotone|sharp|duotone)-)?(solid|regular|light|thin)|duotone|brands)$/', $style)) {
      return $style;
    }
    if (static::available() && isset(\Drupal::service('meck_fontawesome.catalog')->styles()[$style])) {
      return $style;
    }
    return 'solid';
  }

  /**
   * The icon markup ('' when it cannot be drawn).
   */
  public static function markup(string $icon, string $style): string {
    if ($icon === '' || !static::available()) {
      return '';
    }
    return Icon::markup($icon, $style);
  }

}
