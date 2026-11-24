<?php

declare(strict_types=1);

namespace Drupal\meck_tabs;

use Drupal\meck_fontawesome\Icon;

/**
 * Tab icons (1.1.0): Font Awesome through meck_fontawesome.
 *
 * 1.0.0 had a built-in set of 16 SVG line icons saved by id ("news",
 * "calendar"...). 1.1.0 draws Font Awesome webfont icons picked with the
 * meck_fontawesome picker; a tab saves icon (Font Awesome name) and
 * icon_style. A 1.0.0 id maps to the Font Awesome icon below (solid); the
 * update hook writes the mapped name and keeps the 1.0.0 id in icon_legacy,
 * and a value still in the 1.0.0 form (an older revision) is mapped when it
 * is shown. Icons are decorative; the tab label is the name.
 */
final class TabsIcons {

  /**
   * Maps 1.0.0 ids to Font Awesome names.
   *
   * All are in the Free solid set as well as Pro.
   */
  public const LEGACY = [
    'news' => 'newspaper',
    'calendar' => 'calendar-days',
    'building' => 'building',
    'list' => 'list',
    'help' => 'circle-question',
    'info' => 'circle-info',
    'pay' => 'credit-card',
    'apply' => 'file-lines',
    'report' => 'flag',
    'location' => 'location-dot',
    'phone' => 'phone',
    'person' => 'user',
    'home' => 'house',
    'alert' => 'triangle-exclamation',
    'star' => 'star',
    'link' => 'link',
  ];

  /**
   * The style 1.0.0 icons map to.
   */
  public const LEGACY_STYLE = 'solid';

  /**
   * Maps a tab still in the 1.0.0 form (no icon_style key) to 1.1.0.
   *
   * @return array
   *   The tab with icon, icon_style and icon_legacy set.
   */
  public static function upgradeTab(array $tab): array {
    if (!array_key_exists('icon_style', $tab)) {
      $old = trim((string) ($tab['icon'] ?? ''));
      $tab['icon_legacy'] = $old;
      $tab['icon'] = self::LEGACY[$old] ?? '';
      $tab['icon_style'] = self::LEGACY_STYLE;
    }
    return $tab;
  }

  /**
   * Whether a name has the Font Awesome format.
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
   * Whether meck_fontawesome is on (it is after update 10101).
   */
  public static function available(): bool {
    return \Drupal::hasContainer() && \Drupal::getContainer()->has('module_handler') && \Drupal::moduleHandler()->moduleExists('meck_fontawesome');
  }

  /**
   * The icon markup ('' when it cannot be drawn).
   */
  public static function markup(string $icon, string $style): string {
    if ($icon === '' || !static::isValidName($icon) || !static::available()) {
      return '';
    }
    return Icon::markup($icon, $style, ['meck-tabs__icon']);
  }

}
